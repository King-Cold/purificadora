<?php

namespace Tests\Feature;

use App\Exceptions\OrderBusinessRuleException;
use App\Models\BottleCustodyMovement;
use App\Models\BottlePresentation;
use App\Models\BranchSchedule;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderCharge;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderStatusHistory;
use App\Models\PlantCounterRefill;
use App\Models\PlantInventory;
use App\Models\PlantProductionBatch;
use App\Models\TruckInventory;
use App\Models\User;
use App\Services\DebtAndCreditService;
use App\Services\DeliveryRouteService;
use App\Services\OrderService;
use App\Services\SettingService;
use App\Services\TruckInventoryService;
use App\Support\BusinessDate;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlatformProcessImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $driverUser;
    private User $operatorUser;
    private Customer $customer;
    private CustomerAddress $address;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'orders.view',
            'orders.create',
            'orders.confirm',
            'orders.cancel',
            'routes.manage',
            'routes.execute',
            'settings.view',
            'settings.manage',
            'bottles.manage',
            'customers.view',
            'customers.create',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $adminRole = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $driverRole = Role::firstOrCreate(['name' => 'Repartidor', 'guard_name' => 'web']);
        $plantRole = Role::firstOrCreate(['name' => 'Operador Planta', 'guard_name' => 'web']);
        $clientRole = Role::firstOrCreate(['name' => 'Cliente', 'guard_name' => 'web']);

        $adminRole->syncPermissions($permissions);
        $driverRole->syncPermissions(['routes.execute', 'orders.view', 'customers.view', 'customers.create']);
        $plantRole->syncPermissions(['bottles.manage', 'orders.view']);

        $this->adminUser = User::factory()->create(['name' => 'Admin Test', 'status' => 'active']);
        $this->adminUser->assignRole('Administrador');

        $this->driverUser = User::factory()->create(['name' => 'Repartidor Uno', 'status' => 'active']);
        $this->driverUser->assignRole('Repartidor');

        $this->operatorUser = User::factory()->create(['name' => 'Operador Planta', 'status' => 'active']);
        $this->operatorUser->assignRole('Operador Planta');

        $clientUser = User::factory()->create(['name' => 'Cliente Test', 'status' => 'active']);
        $clientUser->assignRole($clientRole);

        $this->customer = Customer::create([
            'user_id' => $clientUser->id,
            'name' => 'Cliente Prueba',
            'nickname' => 'Casa Prueba',
            'phone' => '9991234567',
            'fixed_bottles_count' => 0,
            'exchange_bottles_count' => 5,
        ]);

        $this->address = CustomerAddress::create([
            'customer_id' => $this->customer->id,
            'street' => 'Calle 20',
            'exterior_number' => '100',
            'neighborhood' => 'Centro',
            'city' => 'Hocabá',
            'state' => 'Yucatán',
            'delivery_zone' => 'north',
            'is_default' => true,
            'is_active' => true,
        ]);

        BranchSchedule::create([
            'opening_time' => '07:00:00',
            'break_start_time' => '13:00:00',
            'break_end_time' => '15:00:00',
            'closing_time' => '19:00:00',
            'order_cutoff_advance_minutes' => 30,
            'is_active' => true,
        ]);

        BottlePresentation::create([
            'name' => 'Botellón 20 Litros',
            'capacity' => 20.00,
            'unit' => 'Litros',
            'refill_price' => 15.00,
            'store_price' => 10.00,
            'new_bottle_price' => 120.00,
            'is_available_for_delivery' => true,
            'is_active' => true,
        ]);
    }

    public function test_plant_quick_refill_uses_america_merida_day_bounds_after_6pm(): void
    {
        // 2026-11-25 21:30 America/Merida == 2026-11-26 03:30 UTC (ya es el día siguiente en UTC)
        $lateEveningMerida = Carbon::create(2026, 11, 25, 21, 30, 0, BusinessDate::TIMEZONE);
        Carbon::setTestNow($lateEveningMerida->copy()->utc());

        try {
            $refill = PlantCounterRefill::create([
                'operator_id' => $this->operatorUser->id,
                'quantity' => 4,
                'unit_price' => 10.00,
                'total_amount' => 40.00,
                'notes' => 'Venta nocturna local',
            ]);
            // Simular un registro previo a las 10:00 AM Merida del mismo día local
            PlantCounterRefill::create([
                'operator_id' => $this->operatorUser->id,
                'quantity' => 2,
                'unit_price' => 10.00,
                'total_amount' => 20.00,
                'notes' => 'Venta matutina local',
                'created_at' => Carbon::create(2026, 11, 25, 10, 0, 0, BusinessDate::TIMEZONE)->utc(),
            ]);

            $response = $this->actingAs($this->operatorUser)
                ->get(route('planta.quick-refill.index'));

            $response->assertStatus(200);
            $response->assertInertia(fn ($page) => $page
                ->component('Planta/QuickRefill/Index')
                ->where('todaySummary.bottles_refilled', 6)
                ->where('todaySummary.total_amount', fn ($val) => (float) $val === 60.0)
                ->where('todaySummary.services_count', 2)
                ->has('recentRefills', 2)
            );

            $batchNumber = PlantProductionBatch::generateBatchNumber();
            $this->assertStringStartsWith('LOT-20261125-', $batchNumber);
            $this->assertNotNull($refill->id);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_driver_dashboard_includes_dynamically_configured_zones(): void
    {
        $settingService = app(SettingService::class);
        $zones = $settingService->getDeliveryZones();
        $zones[] = [
            'key' => 'centro_sur',
            'name' => 'Centro Sur',
            'color' => '#336699',
            'is_active' => true,
        ];
        $settingService->saveDeliveryZones($zones);

        $this->address->update(['delivery_zone' => 'centro_sur']);

        $orderService = app(OrderService::class);
        $order = $orderService->createOrder(
            $this->customer->user,
            ['exchange_quantity' => 2, 'customer_address_id' => $this->address->id],
            Carbon::create(2026, 11, 25, 10, 0, 0, BusinessDate::TIMEZONE)
        );

        app(DeliveryRouteService::class)->createRoute($this->adminUser, $this->driverUser, BusinessDate::now(), [$order->id]);

        $response = $this->actingAs($this->driverUser)->get(route('repartidor.dashboard'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Repartidor/Dashboard')
            ->where('activeRoute.zones', function ($routeZones) {
                $keys = collect($routeZones)->pluck('key')->all();
                $labels = collect($routeZones)->pluck('label')->all();
                return in_array('centro_sur', $keys, true) && in_array('Zona Centro Sur', $labels, true);
            })
        );
    }

    public function test_debt_service_direct_payment_uses_dynamic_refill_price_and_customer_summary(): void
    {
        BottlePresentation::getTwentyLiters()->update(['refill_price' => 22.00]);

        $debtService = app(DebtAndCreditService::class);

        // Pago directo sin cargos previos usando la tarifa configurada ($22.00 x 2 = $44.00)
        $payment = $debtService->recordPayment($this->customer, 44.00, $this->driverUser, null, 'Pago anticipado');
        $this->assertEquals(2, (int) $payment->bottles_covered_count);
        $this->assertEquals(44.00, (float) $payment->amount);

        // Crear cargo pendiente de 2 botellones a $22 y verificar resumen + listado de clientes
        $order = Order::create([
            'folio' => 'PED-9001',
            'customer_id' => $this->customer->id,
            'created_by_user_id' => $this->adminUser->id,
            'recipient_name' => $this->customer->name,
            'address_snapshot' => ['street' => 'Calle 20'],
            'status' => Order::STATUS_DELIVERED,
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'type' => OrderItem::TYPE_EXCHANGE,
            'quantity' => 2,
            'delivered_quantity' => 2,
        ]);
        OrderCharge::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'customer_id' => $this->customer->id,
            'bottle_type' => OrderItem::TYPE_EXCHANGE,
            'quantity_delivered' => 2,
            'unit_price' => 22.00,
            'total_amount' => 44.00,
            'paid_amount' => 0.00,
            'status' => OrderCharge::STATUS_PENDING,
        ]);

        $this->actingAs($this->driverUser)
            ->get(route('repartidor.customers.index'))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('customers.data.0.pending_debt_bottles', 2)
                ->where('customers.data.0.pending_debt_amount', fn ($v) => (float) $v === 44.0)
                ->where('customers.data.0.traffic_light.color', 'yellow')
            );
    }

    public function test_all_orders_are_auto_confirmed_without_admin_authorization_and_folios_scale(): void
    {
        $orderService = app(OrderService::class);
        $atMorning = Carbon::create(2026, 11, 25, 10, 0, 0, BusinessDate::TIMEZONE);

        $clientRole = Role::firstOrCreate(['name' => 'Cliente', 'guard_name' => 'web']);
        $fixedClientUser = User::factory()->create(['name' => 'Cliente Fijos', 'status' => 'active']);
        $fixedClientUser->assignRole($clientRole);
        $fixedCustomer = Customer::create([
            'user_id' => $fixedClientUser->id,
            'name' => 'Cliente Fijos',
            'nickname' => 'Casa Fijos',
            'phone' => '9997654321',
            'fixed_bottles_count' => 5,
            'exchange_bottles_count' => 0,
        ]);
        $fixedAddress = CustomerAddress::create([
            'customer_id' => $fixedCustomer->id,
            'street' => 'Calle 22',
            'exterior_number' => '200',
            'neighborhood' => 'Centro',
            'city' => 'Hocabá',
            'state' => 'Yucatán',
            'delivery_zone' => 'south',
            'is_default' => true,
            'is_active' => true,
        ]);

        // Todos los pedidos se autorizan automáticamente como confirmed sin esperar al Admin
        $autoOrder = $orderService->createOrder(
            $fixedClientUser,
            ['fixed_quantity' => 2, 'customer_address_id' => $fixedAddress->id],
            $atMorning
        );
        $this->assertEquals(Order::STATUS_CONFIRMED, $autoOrder->status);

        // Aparece inmediatamente en Reparto sin autorización previa de Admin
        $this->actingAs($this->driverUser)
            ->get(route('repartidor.reparto'))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->has('items', 1));

        // Verificar generación de folio consecutivo más allá de PED-9999
        Order::create([
            'folio' => 'PED-9999',
            'customer_id' => $this->customer->id,
            'created_by_user_id' => $this->adminUser->id,
            'recipient_name' => $this->customer->name,
            'address_snapshot' => ['street' => 'Calle 20'],
            'status' => Order::STATUS_CANCELLED,
        ]);

        $orderTenThousand = $orderService->createOrder(
            $this->customer->user,
            ['exchange_quantity' => 1, 'customer_address_id' => $this->address->id],
            $atMorning
        );
        $this->assertEquals('PED-10000', $orderTenThousand->folio);
    }

    public function test_multi_driver_truck_isolation_and_cambios_selection(): void
    {
        $driverTwo = User::factory()->create(['name' => 'Repartidor Dos', 'status' => 'active']);
        $driverTwo->assignRole('Repartidor');

        // Agregar movimiento de custodia fijo únicamente al camión del driver 1
        BottleCustodyMovement::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->driverUser->id,
            'driver_user_id' => $this->driverUser->id,
            'movement_type' => BottleCustodyMovement::TYPE_COLLECTION_FIXED_FROM_CUSTOMER,
            'bottle_type' => OrderItem::TYPE_FIXED,
            'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
            'quantity' => 3,
            'origin' => 'customer',
            'destination' => 'truck',
            'status' => BottleCustodyMovement::STATUS_ACCEPTED,
            'created_at' => now(),
        ]);

        $truckService = app(TruckInventoryService::class);
        $stateOne = $truckService->getTruckInventoryState($this->driverUser);
        $stateTwo = $truckService->getTruckInventoryState($driverTwo);

        $this->assertEquals(3, $stateOne['truck_inventory']['fixed_empty_collected_total']);
        $this->assertEquals(0, $stateTwo['truck_inventory']['fixed_empty_collected_total']);

        // Driver 2 puede abrir Reparto y crear ruta explícita sin que bloquee el antiguo candado de 1 solo repartidor
        $this->actingAs($driverTwo)->get(route('repartidor.reparto'))->assertStatus(200);

        $this->actingAs($this->operatorUser)
            ->get(route('planta.cambios.index', ['driver_id' => $driverTwo->id]))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('truckSummary.driver_id', $driverTwo->id)
                ->has('activeDrivers', 2)
            );
    }

    public function test_fixed_orders_stay_visible_in_reparto_after_collection_even_after_serving_exchange_order(): void
    {
        $orderService = app(OrderService::class);
        $atMorning = Carbon::create(2026, 11, 26, 10, 0, 0, BusinessDate::TIMEZONE);

        TruckInventory::create([
            'driver_user_id' => $this->driverUser->id,
            'exchange_full_available' => 10,
            'exchange_full_initial' => 10,
            'exchange_full_delivered' => 0,
            'exchange_empty_collected' => 0,
        ]);

        // Pedido A: Cambio
        $exchangeOrder = $orderService->createOrder(
            $this->customer->user,
            ['exchange_quantity' => 1, 'customer_address_id' => $this->address->id],
            $atMorning
        );

        // Pedido B: Juan con 3 Fijos
        $juanUser = User::factory()->create(['name' => 'Juan Fijos', 'status' => 'active']);
        $juanUser->assignRole('Cliente');
        $juan = Customer::create([
            'user_id' => $juanUser->id,
            'name' => 'Juan Fijos',
            'nickname' => 'Juan',
            'phone' => '9998887777',
            'fixed_bottles_count' => 3,
            'exchange_bottles_count' => 0,
        ]);
        $juanAddress = CustomerAddress::create([
            'customer_id' => $juan->id,
            'street' => 'Calle 30',
            'exterior_number' => '15',
            'neighborhood' => 'Centro',
            'city' => 'Hocabá',
            'state' => 'Yucatán',
            'delivery_zone' => 'north',
            'is_default' => true,
            'is_active' => true,
        ]);

        $juanOrder = $orderService->createOrder(
            $juanUser,
            ['fixed_quantity' => 3, 'customer_address_id' => $juanAddress->id],
            $atMorning
        );

        // 1. Repartidor atiende primero el pedido de Cambio desde Reparto
        $this->actingAs($this->driverUser)
            ->post(route('repartidor.orders.serve', $exchangeOrder->id))
            ->assertRedirect();

        // Juan NO debe ser arrastrado a STATUS_IN_ROUTE
        $this->assertEquals(Order::STATUS_CONFIRMED, $juanOrder->fresh()->status);

        // 2. Repartidor recoge los 3 fijos de Juan
        $this->actingAs($this->driverUser)
            ->post(route('repartidor.orders.collect-fixed', $juanOrder->id), ['quantity' => 3])
            ->assertSessionHasNoErrors();

        // 3. Planta los recibe y llena
        $juanItem = $juanOrder->items()->where('type', OrderItem::TYPE_FIXED)->firstOrFail();
        $this->actingAs($this->operatorUser)
            ->post(route('planta.fijos.receive-and-fill'), ['order_item_id' => $juanItem->id])
            ->assertSessionHasNoErrors();

        // 4. Siguen visibles en Reparto -> Por subir y luego Por entregar
        $this->actingAs($this->driverUser)
            ->get(route('repartidor.reparto', ['tab' => 'por_recoger_planta']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('tabCounts.por_recoger_planta', 1)
                ->where('items.0.id', $juanOrder->id)
            );

        $this->actingAs($this->driverUser)
            ->post(route('repartidor.ready-to-load.accept'), [
                'order_id' => $juanOrder->id,
                'quantity' => 3,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->driverUser)
            ->get(route('repartidor.reparto', ['tab' => 'por_entregar']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('tabCounts.por_entregar', 2) // cambio pendiente + fijos de Juan listos
            );
    }

    public function test_reception_damaged_fixed_does_not_double_subtract_or_block_customer_and_deliver_fixed_respects_advances_and_promo(): void
    {
        $orderService = app(OrderService::class);
        $atMorning = Carbon::create(2026, 11, 26, 10, 0, 0, BusinessDate::TIMEZONE);

        $clientUser = User::factory()->create(['name' => 'María Fijos', 'status' => 'active']);
        $clientUser->assignRole('Cliente');
        $maria = Customer::create([
            'user_id' => $clientUser->id,
            'name' => 'María Fijos',
            'nickname' => 'María',
            'phone' => '9994443322',
            'fixed_bottles_count' => 5,
            'exchange_bottles_count' => 0,
        ]);
        $mariaAddress = CustomerAddress::create([
            'customer_id' => $maria->id,
            'street' => 'Calle 10',
            'exterior_number' => '55',
            'neighborhood' => 'Sur',
            'city' => 'Hocabá',
            'state' => 'Yucatán',
            'delivery_zone' => 'south',
            'is_default' => true,
            'is_active' => true,
        ]);

        // Pre-cargar 9 pagos previos en la semana para validar que el 10.º (en deliverFixed) sea gratis
        OrderPayment::create([
            'customer_id' => $maria->id,
            'received_by_user_id' => $this->driverUser->id,
            'amount' => 135.00,
            'cash_tendered' => 135.00,
            'change_returned' => 0,
            'bottles_covered_count' => 9,
            'notes' => 'Pagos previos de la semana',
            'created_at' => $atMorning,
        ]);

        $order = $orderService->createOrder(
            $clientUser,
            ['fixed_quantity' => 5, 'customer_address_id' => $mariaAddress->id],
            $atMorning
        );
        $fixedItem = $order->items()->where('type', OrderItem::TYPE_FIXED)->firstOrFail();

        // Recolecta 5 con anticipo de solo 2? collectFixed soporta anticipo total o normal; probamos recolección normal y luego entrega
        $this->actingAs($this->driverUser)
            ->post(route('repartidor.orders.collect-fixed', $order->id), [
                'quantity' => 5,
                'is_advance_payment' => false,
            ])
            ->assertSessionHasNoErrors();

        // En Planta: 4 aptos y 1 dañado en recepción
        $this->actingAs($this->operatorUser)
            ->post(route('planta.reception.confirm-fixed'), [
                'order_item_id' => $fixedItem->id,
                'received_quantity' => 4,
                'damaged_quantity' => 1,
                'damage_type' => 'rotura',
                'damage_notes' => 'Estrellado de la base en recepción',
            ])
            ->assertSessionHasNoErrors();

        // Verificar que "Por llenar" muestre los 4 aptos completos (sin restar el dañado dos veces)
        $this->actingAs($this->operatorUser)
            ->get(route('planta.fijos.index', ['tab' => 'por-llenar']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('fixedToFillCount', 1)
                ->where('fixedToFill.0.pending_quantity', 4)
            );

        // Llenar los 4 aptos y subir al camión
        $this->actingAs($this->operatorUser)
            ->post(route('planta.fijos.mark-filled'), [
                'order_item_id' => $fixedItem->id,
                'quantity' => 4,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->driverUser)
            ->post(route('repartidor.ready-to-load.accept'), [
                'order_id' => $order->id,
                'quantity' => 4,
            ])
            ->assertSessionHasNoErrors();

        // No debe permitir marcar 'already_paid' si no hubo anticipo del pedido
        $this->actingAs($this->driverUser)
            ->post(route('repartidor.orders.deliver-fixed', $order->id), [
                'quantity_delivered' => 4,
                'payment_action' => 'already_paid',
            ])
            ->assertSessionHasErrors('deliver');

        // Entregar los 4 sobrevivientes con cobro en efectivo -> 1 gratis por promo 9+1 y 3 cobrados ($45)
        $this->actingAs($this->driverUser)
            ->post(route('repartidor.orders.deliver-fixed', $order->id), [
                'quantity_delivered' => 4,
                'payment_action' => 'full_cash',
                'cash_tendered' => 45.00,
            ])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertEquals(Order::STATUS_DELIVERED, $order->status);
        $this->assertFalse($order->hasCollectedFixedCustody());

        $history = OrderStatusHistory::where('order_id', $order->id)
            ->where('new_status', Order::STATUS_DELIVERED)
            ->firstOrFail();
        $this->assertEquals(Order::STATUS_IN_PROCESS, $history->previous_status);

        // María ya puede hacer un nuevo pedido sin quedar bloqueada por el envase roto
        $nextOrder = $orderService->createOrder(
            $clientUser,
            ['fixed_quantity' => 2, 'customer_address_id' => $mariaAddress->id],
            $atMorning
        );
        $this->assertEquals(Order::STATUS_CONFIRMED, $nextOrder->status);
    }

    public function test_cambios_recount_preserves_washing_and_direct_receive_settles_proposed_unload(): void
    {
        PlantInventory::updateOrCreate(['id' => 1], [
            'exchange_empty_available' => 5,
            'exchange_washing_filling' => 7,
            'exchange_full_available' => 10,
            'exchange_full_reserved' => 0,
        ]);

        TruckInventory::updateOrCreate(
            ['driver_user_id' => $this->driverUser->id],
            [
                'exchange_full_available' => 4,
                'exchange_full_initial' => 4,
                'exchange_full_delivered' => 0,
                'exchange_empty_collected' => 6,
            ]
        );

        // 1. Repartidor propone descarga de 6 vacíos desde Mi Carga
        $this->actingAs($this->driverUser)
            ->post(route('repartidor.truck-load.propose-unload'), [
                'bottle_type' => OrderItem::TYPE_EXCHANGE,
                'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                'quantity' => 6,
            ])
            ->assertSessionHasNoErrors();

        $proposed = BottleCustodyMovement::where('status', BottleCustodyMovement::STATUS_PROPOSED)->firstOrFail();

        // 2. Operador recibe directo esos 6 vacíos desde Planta -> Cambios
        $this->actingAs($this->operatorUser)
            ->post(route('planta.cambios.receive-empties'), ['quantity' => 6])
            ->assertSessionHasNoErrors();

        $this->assertEquals(BottleCustodyMovement::STATUS_ACCEPTED, $proposed->fresh()->status);
        $this->assertEquals(11, PlantInventory::find(1)->exchange_empty_available);
        $this->assertEquals(0, TruckInventory::where('driver_user_id', $this->driverUser->id)->first()->exchange_empty_collected);

        // Intentar aceptar nuevamente la descarga ya liquidada debe fallar sin duplicar
        $this->actingAs($this->operatorUser)
            ->post(route('planta.reception.confirm-exchange'), ['movement_id' => $proposed->id])
            ->assertSessionHasErrors();

        // 3. Reconteo sin washing_count conserva los 7 en lavado
        $this->actingAs($this->operatorUser)
            ->post(route('planta.inventory.reconcile'), [
                'empty_count' => 12,
                'full_count' => 10,
                'reason' => 'Ajuste parcial sin tocar lavado',
            ])
            ->assertSessionHasNoErrors();

        $this->assertEquals(7, PlantInventory::find(1)->exchange_washing_filling);
    }

    public function test_deep_cleanup_security_delivery_pause_and_quick_refill_guards(): void
    {
        // 1. Bloquear subida de SVG en presentaciones de botellón
        $presentation = BottlePresentation::firstOrCreate(
            ['capacity' => 20.00],
            [
                'name' => 'Garrafón 20L',
                'unit' => 'Litros',
                'refill_price' => 15.00,
                'store_price' => 10.00,
                'new_bottle_price' => 100.00,
                'is_available_for_delivery' => true,
                'is_active' => true,
            ]
        );

        $svgFile = \Illuminate\Http\UploadedFile::fake()->create('xss.svg', 2, 'image/svg+xml');
        $this->actingAs($this->adminUser)
            ->put(route('admin.settings.bottle-presentations.update', $presentation->id), [
                'refill_price' => 15.00,
                'store_price' => 10.00,
                'image' => $svgFile,
            ])
            ->assertSessionHasErrors('image');

        // 2. Pausar entrega a domicilio bloquea creación de pedidos de Cliente
        $presentation->update(['is_available_for_delivery' => false]);
        $atMorning = Carbon::create(2026, 11, 26, 10, 0, 0, BusinessDate::TIMEZONE);

        try {
            app(OrderService::class)->createOrder(
                $this->customer->user,
                ['exchange_quantity' => 1, 'customer_address_id' => $this->address->id],
                $atMorning
            );
            $this->fail('Se esperaba bloqueo cuando el servicio a domicilio está pausado.');
        } catch (OrderBusinessRuleException $e) {
            $this->assertEquals('delivery_unavailable', $e->getErrorKey());
        }

        // Reactivar para las siguientes pruebas
        $presentation->update(['is_available_for_delivery' => true]);

        // 3. Dashboard Admin estima total real en pedidos recientes (no $0.00)
        app(OrderService::class)->createOrder(
            $this->customer->user,
            ['exchange_quantity' => 2, 'customer_address_id' => $this->address->id],
            $atMorning
        );

        $this->actingAs($this->adminUser)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('recentOrders.0.total_amount', 30)
            );

        // 4. Operador de Planta no puede borrar ventas de mostrador de días anteriores
        $oldRefill = PlantCounterRefill::create([
            'operator_id' => $this->operatorUser->id,
            'quantity' => 3,
            'unit_price' => 10.00,
            'total_amount' => 30.00,
            'notes' => 'Venta de ayer',
        ]);
        $oldRefill->created_at = Carbon::now(BusinessDate::TIMEZONE)->subDays(2)->utc();
        $oldRefill->save();

        $this->actingAs($this->operatorUser)
            ->delete(route('planta.quick-refill.destroy', $oldRefill->id))
            ->assertSessionHas('error');

        $this->assertNotNull(PlantCounterRefill::find($oldRefill->id));
    }

    public function test_point_two_backend_precision_zones_schedule_and_incident_guards(): void
    {
        // 1. DebtAndCreditService usa aritmética en centavos enteros (sin deriva de punto flotante con 14.10)
        $order = Order::create([
            'folio' => 'PED-CENTS-01',
            'customer_id' => $this->customer->id,
            'created_by_user_id' => $this->adminUser->id,
            'recipient_name' => $this->customer->name,
            'address_snapshot' => ['street' => 'Calle 20'],
            'status' => Order::STATUS_DELIVERED,
            'delivery_zone' => 'north',
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'type' => OrderItem::TYPE_EXCHANGE,
            'quantity' => 3,
            'delivered_quantity' => 3,
            'unit_price' => 14.10,
        ]);
        OrderCharge::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'customer_id' => $this->customer->id,
            'bottle_type' => OrderItem::TYPE_EXCHANGE,
            'quantity_delivered' => 3,
            'unit_price' => 14.10,
            'total_amount' => 42.30,
            'paid_amount' => 0.00,
            'status' => OrderCharge::STATUS_PENDING,
        ]);

        $debtService = app(DebtAndCreditService::class);
        $calc = $debtService->calculateExactAmountForBottles($this->customer, 3);
        $this->assertEquals(42.30, $calc['exact_amount']);

        $payment = $debtService->recordPayment($this->customer, 50.00, $this->driverUser, $order, 'Pago decimal exacto', 3);
        $this->assertEquals(42.30, (float) $payment->amount);
        $this->assertEquals(7.70, (float) $payment->change_returned);
        $this->assertEquals(3, (int) $payment->bottles_covered_count);
        $this->assertEquals(0, $debtService->getPendingDebtBottles($this->customer));

        // 2. BranchSchedule->order_cutoff_time calcula el corte desde closing_time en timezone del negocio
        $schedule = BranchSchedule::create([
            'opening_time' => '08:00:00',
            'break_start_time' => '13:00:00',
            'break_end_time' => '15:00:00',
            'closing_time' => '18:00:00',
            'order_cutoff_advance_minutes' => 30,
        ]);
        $this->assertSame('17:30', $schedule->order_cutoff_time);

        // 3. RouteCustomerController valida zonas activas/pausadas y crea Customer + CustomerAddress atómicos
        $settingService = app(SettingService::class);
        $settingService->saveDeliveryZones([
            ['key' => 'north', 'name' => 'Norte', 'is_active' => true],
            ['key' => 'south', 'name' => 'Sur', 'is_active' => false],
        ]);

        $this->actingAs($this->driverUser)
            ->post(route('repartidor.customers.store-quick'), [
                'nickname' => 'Cliente Zona Pausada',
                'delivery_zone' => 'south',
            ])
            ->assertSessionHasErrors('delivery_zone');

        $this->actingAs($this->driverUser)
            ->post(route('repartidor.customers.store-quick'), [
                'nickname' => 'Cliente Zona Activa',
                'name' => 'Juan Pérez',
                'delivery_zone' => 'north',
            ])
            ->assertRedirect(route('repartidor.customers.create'))
            ->assertSessionHasNoErrors();

        $createdCustomer = Customer::where('nickname', 'Cliente Zona Activa')->firstOrFail();
        $this->assertNotNull($createdCustomer->address);
        $this->assertSame('north', $createdCustomer->address->delivery_zone);
        $this->assertSame('Sin calle registrada', $createdCustomer->address->street);

        // 4. PlantInventoryService rechaza order_item_id ajeno y PlantInventoryController limpia foto si falla
        $otherFixedOrder = Order::create([
            'folio' => 'PED-FIJO-OTRO',
            'customer_id' => $createdCustomer->id,
            'created_by_user_id' => $this->driverUser->id,
            'recipient_name' => $createdCustomer->name ?? $createdCustomer->nickname,
            'address_snapshot' => ['street' => 'Sin calle registrada'],
            'status' => Order::STATUS_IN_PROCESS,
            'delivery_zone' => 'north',
        ]);
        $otherFixedItem = OrderItem::create([
            'order_id' => $otherFixedOrder->id,
            'type' => OrderItem::TYPE_FIXED,
            'quantity' => 2,
            'unit_price' => 15.00,
            'received_at_plant_quantity' => 2,
        ]);

        \Illuminate\Support\Facades\Storage::fake('public');
        $photo = \Illuminate\Http\UploadedFile::fake()->image('evidencia.jpg');

        $this->actingAs($this->operatorUser)
            ->post(route('planta.inventory.incidents.store'), [
                'bottle_type' => 'fijo',
                'customer_id' => $this->customer->id,
                'order_item_id' => $otherFixedItem->id,
                'quantity' => 1,
                'stage' => 'recepcion',
                'bottle_condition' => 'empty',
                'location_status' => 'separado',
                'damage_type' => 'rotura',
                'notes' => 'Intento cruzado',
                'photo' => $photo,
            ])
            ->assertSessionHasErrors('order_item_id');

        $this->assertEmpty(\Illuminate\Support\Facades\Storage::disk('public')->allFiles('bottle-incidents'));
    }
}
