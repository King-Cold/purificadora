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
use App\Models\PlantCounterRefill;
use App\Models\PlantProductionBatch;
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
}
