<?php

namespace Tests\Feature;

use App\Models\BottlePresentation;
use App\Models\BranchSchedule;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\StoreScheduleService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $superAdminUser;
    protected User $clientUser;
    protected User $driverUser;
    protected User $plantUser;

    protected Customer $customerWithoutAccount;
    protected CustomerAddress $customerAddress;

    protected Customer $customerWithAccount;
    protected CustomerAddress $clientAddress;

    protected OrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->orderService = app(OrderService::class);

        // Configuración de horario de atención comercial (8:00 a 19:00, corte 18:00)
        BranchSchedule::updateOrCreate(
            ['id' => 1],
            [
                'opening_time' => '08:00:00',
                'break_start_time' => '14:00:00',
                'break_end_time' => '15:00:00',
                'closing_time' => '19:00:00',
                'order_cutoff_advance_minutes' => 60,
                'is_active' => true,
            ]
        );

        // Catálogo de garrafón 20L
        BottlePresentation::updateOrCreate(
            ['name' => 'Garrafón 20 Litros'],
            [
                'capacity' => 20,
                'unit' => 'Litros',
                'refill_price' => 15.00,
                'store_price' => 10.00,
                'is_available_for_delivery' => true,
                'is_active' => true,
            ]
        );

        // Usuarios y Roles
        $this->adminUser = User::factory()->create(['name' => 'Admin Test', 'status' => 'active']);
        $this->adminUser->assignRole('Administrador');

        $this->superAdminUser = User::factory()->create(['name' => 'Super Admin Test', 'status' => 'active']);
        $this->superAdminUser->assignRole('Super Admin');

        $this->clientUser = User::factory()->create(['name' => 'Cliente Test', 'status' => 'active']);
        $this->clientUser->assignRole('Cliente');

        $this->driverUser = User::factory()->create(['name' => 'Repartidor Test', 'status' => 'active']);
        $this->driverUser->assignRole('Repartidor');

        $this->plantUser = User::factory()->create(['name' => 'Operador Planta Test', 'status' => 'active']);
        $this->plantUser->assignRole('Operador Planta');

        // Cliente SIN cuenta vinculada (para pedidos administrativos)
        $this->customerWithoutAccount = Customer::create([
            'user_id' => null,
            'code' => 'CLI-SINCTA-01',
            'name' => 'Don Manuel Chan',
            'nickname' => 'Don Manolo',
            'phone' => '9991112233',
            'fixed_bottles_count' => 4,
            'exchange_bottles_count' => 0,
        ]);

        $this->customerAddress = CustomerAddress::create([
            'customer_id' => $this->customerWithoutAccount->id,
            'recipient_name' => 'Don Manuel Chan',
            'recipient_phone' => '9991112233',
            'street' => 'Calle 15',
            'exterior_number' => '40',
            'neighborhood' => 'San Juan',
            'city' => 'Hocabá',
            'state' => 'Yucatán',
            'postal_code' => '97450',
            'delivery_zone' => CustomerAddress::ZONE_NORTH,
            'is_default' => true,
        ]);

        // Cliente CON cuenta vinculada
        $this->customerWithAccount = Customer::create([
            'user_id' => $this->clientUser->id,
            'code' => 'CLI-CONCTA-01',
            'name' => 'María Pech',
            'nickname' => 'Mary',
            'phone' => '9994445566',
            'fixed_bottles_count' => 2,
            'exchange_bottles_count' => 0,
        ]);

        $this->clientAddress = CustomerAddress::create([
            'customer_id' => $this->customerWithAccount->id,
            'recipient_name' => 'María Pech',
            'recipient_phone' => '9994445566',
            'street' => 'Calle 20',
            'exterior_number' => '102',
            'neighborhood' => 'Centro',
            'city' => 'Hocabá',
            'state' => 'Yucatán',
            'postal_code' => '97450',
            'delivery_zone' => CustomerAddress::ZONE_SOUTH,
            'is_default' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Helper para simular horario dentro de la ventana de recepción (10:00 hrs Merida).
     */
    protected function travelToOpenSchedule(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 26, 10, 0, 0, StoreScheduleService::TIMEZONE));
    }

    /**
     * Helper para simular horario fuera de recepción (22:00 hrs Merida).
     */
    protected function travelToClosedSchedule(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 26, 22, 0, 0, StoreScheduleService::TIMEZONE));
    }

    // =========================================================================
    // 1. LISTADO GLOBAL, BÚSQUEDA Y FILTROS
    // =========================================================================

    public function test_admin_can_view_orders_index_with_orders_from_both_account_types(): void
    {
        $this->travelToOpenSchedule();

        // Pedido de cliente sin cuenta registrado por admin
        $orderSinCuenta = $this->orderService->createOrder($this->adminUser, [
            'customer_id' => $this->customerWithoutAccount->id,
            'fixed_quantity' => 2,
            'exchange_quantity' => 0,
            'notes' => 'Tocar fuerte',
        ]);

        // Pedido de cliente con cuenta creado por el cliente
        $orderConCuenta = $this->orderService->createOrder($this->clientUser, [
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.orders.index'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Index')
                ->has('orders.data', 2)
                ->where('orders.data.0.folio', $orderConCuenta->folio)
                ->where('orders.data.0.customer.has_account', true)
                ->where('orders.data.1.folio', $orderSinCuenta->folio)
                ->where('orders.data.1.customer.has_account', false)
            );
    }

    public function test_admin_can_filter_orders_by_search_term_folio_or_customer(): void
    {
        $this->travelToOpenSchedule();

        $order1 = $this->orderService->createOrder($this->adminUser, [
            'customer_id' => $this->customerWithoutAccount->id,
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        // Cancelamos en visita (repartidor) para permitir crear otro
        $this->orderService->cancelOrder($order1, $this->driverUser, 'Prueba búsqueda');

        $order2 = $this->orderService->createOrder($this->clientUser, [
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        // Buscar por apodo "Don Manolo"
        $response = $this->actingAs($this->adminUser)->get(route('admin.orders.index', ['search' => 'Don Manolo']));
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Index')
                ->has('orders.data', 1)
                ->where('orders.data.0.folio', $order1->folio)
            );

        // Buscar por código de cliente
        $response = $this->actingAs($this->adminUser)->get(route('admin.orders.index', ['search' => 'CLI-CONCTA-01']));
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Index')
                ->has('orders.data', 1)
                ->where('orders.data.0.folio', $order2->folio)
            );
    }

    public function test_admin_can_filter_orders_by_status(): void
    {
        $this->travelToOpenSchedule();

        $order1 = $this->orderService->createOrder($this->adminUser, [
            'customer_id' => $this->customerWithoutAccount->id,
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        $order2 = $this->orderService->createOrder($this->clientUser, [
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        // Simular cambio a en proceso en order2 para probar filtro por estado
        $order2->update(['status' => Order::STATUS_IN_PROCESS]);

        // Filtrar en proceso (solo order2)
        $response = $this->actingAs($this->adminUser)->get(route('admin.orders.index', ['status' => Order::STATUS_IN_PROCESS]));
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Index')
                ->has('orders.data', 1)
                ->where('orders.data.0.folio', $order2->folio)
            );

        // El filtro 'pending' ya no se aplica en el listado administrativo (retorna todos los pedidos)
        $order2->update(['status' => Order::STATUS_PENDING]);
        $responsePendingIgnored = $this->actingAs($this->adminUser)->get(route('admin.orders.index', ['status' => Order::STATUS_PENDING]));
        $responsePendingIgnored->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Index')
                ->has('orders.data', 2)
            );

        // Filtrar confirmados (solo order1)
        $response = $this->actingAs($this->adminUser)->get(route('admin.orders.index', ['status' => Order::STATUS_CONFIRMED]));
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Index')
                ->has('orders.data', 1)
                ->where('orders.data.0.folio', $order1->folio)
            );
    }

    // =========================================================================
    // 2. VERIFICACIÓN DE RUTAS ADMINISTRATIVAS SIMPLIFICADAS Y REGLAS EN SERVICIO
    // =========================================================================

    public function test_search_customers_returns_only_customers_without_account(): void
    {
        // Las rutas de alta/búsqueda administrativa de pedidos fueron removidas del flujo actual
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.orders.search-customers'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.orders.create'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.orders.store'));

        // La búsqueda de clientes sin cuenta permanece operativa en Admin -> Clientes
        $response = $this->actingAs($this->adminUser)->get(route('admin.customers.index', [
            'access' => 'without_account',
            'search' => 'Manuel',
        ]));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Customers/Index')
                ->has('customers.data', 1)
                ->where('customers.data.0.code', 'CLI-SINCTA-01')
                ->where('customers.data.0.has_account', false)
            );
    }

    // =========================================================================
    // 3. VALIDACIONES DE SERVICIO AL REGISTRAR PEDIDOS ADMINISTRATIVOS
    // =========================================================================

    public function test_admin_can_successfully_register_order_for_customer_without_account(): void
    {
        $this->travelToOpenSchedule();

        $order = $this->orderService->createOrder($this->adminUser, [
            'customer_id' => $this->customerWithoutAccount->id,
            'fixed_quantity' => 2,
            'exchange_quantity' => 0,
            'notes' => 'Entregar por la tarde',
        ]);

        $this->assertNotNull($order);
        $this->assertEquals($this->customerWithoutAccount->id, $order->customer_id);
        $this->assertEquals($this->adminUser->id, $order->created_by_user_id);
        $this->assertEquals($this->adminUser->name, $order->creator->name);
        $this->assertEquals(2, $order->fixed_quantity);
        $this->assertEquals(0, $order->exchange_quantity);
        $this->assertEquals(2, $order->total_bottles);
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->status);
        $this->assertEquals('Calle 15', $order->delivery_street);
        $this->assertEquals('40', $order->delivery_exterior_number);

        // Los conteos del cliente no se alteran
        $this->customerWithoutAccount->refresh();
        $this->assertEquals(4, $this->customerWithoutAccount->fixed_bottles_count);
        $this->assertEquals(0, $this->customerWithoutAccount->exchange_bottles_count);
    }

    public function test_admin_order_creation_strictly_rejects_customer_with_account(): void
    {
        $this->travelToOpenSchedule();

        try {
            $this->orderService->createOrder($this->adminUser, [
                'customer_id' => $this->customerWithAccount->id,
                'fixed_quantity' => 1,
                'exchange_quantity' => 0,
            ]);
            $this->fail('Debió rechazar pedido administrativo para cliente con cuenta.');
        } catch (\App\Exceptions\OrderBusinessRuleException $e) {
            $this->assertEquals('customer_id', $e->getErrorKey());
        }
        $this->assertEquals(0, Order::count());
    }

    public function test_admin_order_creation_rejects_when_outside_store_schedule(): void
    {
        $this->travelToClosedSchedule();

        try {
            $this->orderService->createOrder($this->adminUser, [
                'customer_id' => $this->customerWithoutAccount->id,
                'fixed_quantity' => 1,
                'exchange_quantity' => 0,
            ]);
            $this->fail('Debió rechazar pedido fuera de horario.');
        } catch (\App\Exceptions\OrderBusinessRuleException $e) {
            $this->assertEquals('schedule', $e->getErrorKey());
        }
        $this->assertEquals(0, Order::count());
    }

    public function test_admin_order_creation_rejects_quantities_exceeding_registered_counts(): void
    {
        $this->travelToOpenSchedule();

        // Regla actual: clientes sin cuenta (user_id = null) no están amarrados a tope en ficha;
        // los clientes CON cuenta sí respetan el tope registrado.
        try {
            $this->orderService->createOrder($this->clientUser, [
                'fixed_quantity' => 3, // El cliente con cuenta tiene 2 fijos registrados
                'exchange_quantity' => 0,
            ]);
            $this->fail('Debió rechazar cantidad superior al registro del cliente con cuenta.');
        } catch (\App\Exceptions\OrderBusinessRuleException $e) {
            $this->assertEquals('fixed_quantity', $e->getErrorKey());
        }
        $this->assertEquals(0, Order::count());
    }

    public function test_admin_order_creation_rejects_total_zero_bottles(): void
    {
        $this->travelToOpenSchedule();

        try {
            $this->orderService->createOrder($this->adminUser, [
                'customer_id' => $this->customerWithoutAccount->id,
                'fixed_quantity' => 0,
                'exchange_quantity' => 0,
            ]);
            $this->fail('Debió rechazar pedido sin botellones.');
        } catch (\App\Exceptions\OrderBusinessRuleException $e) {
            $this->assertEquals('quantity', $e->getErrorKey());
        }
        $this->assertEquals(0, Order::count());
    }

    public function test_admin_order_creation_rejects_when_customer_already_has_active_order(): void
    {
        $this->travelToOpenSchedule();

        // Creamos el primer pedido
        $this->orderService->createOrder($this->adminUser, [
            'customer_id' => $this->customerWithoutAccount->id,
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        // Intentar registrar un segundo pedido mientras el primero sigue activo
        try {
            $this->orderService->createOrder($this->adminUser, [
                'customer_id' => $this->customerWithoutAccount->id,
                'fixed_quantity' => 1,
                'exchange_quantity' => 0,
            ]);
            $this->fail('Debió rechazar segundo pedido mientras exista uno activo.');
        } catch (\App\Exceptions\OrderBusinessRuleException $e) {
            $this->assertEquals('active_order', $e->getErrorKey());
        }
        $this->assertEquals(1, Order::count());
    }

    public function test_admin_order_creation_rejects_when_customer_has_no_active_address(): void
    {
        $this->travelToOpenSchedule();

        // Eliminamos el domicilio
        $this->customerAddress->delete();

        try {
            $this->orderService->createOrder($this->adminUser, [
                'customer_id' => $this->customerWithoutAccount->id,
                'fixed_quantity' => 1,
                'exchange_quantity' => 0,
            ]);
            $this->fail('Debió rechazar pedido sin domicilio activo.');
        } catch (\App\Exceptions\OrderBusinessRuleException $e) {
            $this->assertEquals('address', $e->getErrorKey());
        }
        $this->assertEquals(0, Order::count());
    }

    // =========================================================================
    // 4. DETALLE ADMINISTRATIVO
    // =========================================================================

    public function test_admin_can_view_order_show_with_historical_snapshot(): void
    {
        $this->travelToOpenSchedule();

        $order = $this->orderService->createOrder($this->adminUser, [
            'customer_id' => $this->customerWithoutAccount->id,
            'fixed_quantity' => 2,
            'exchange_quantity' => 0,
            'notes' => 'Nota especial',
        ]);

        // Modificamos el cliente actual para verificar que los datos históricos del pedido se conservan intactos
        $this->customerWithoutAccount->update(['name' => 'Manuel Chan Modificado']);
        $this->customerAddress->update(['street' => 'Calle Nueva Modificada 99']);

        $response = $this->actingAs($this->adminUser)->get(route('admin.orders.show', $order->id));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Show')
                ->where('order.folio', $order->folio)
                ->where('order.status', Order::STATUS_CONFIRMED)
                ->where('order.fixed_quantity', 2)
                ->where('order.exchange_quantity', 0)
                ->where('order.total_bottles', 2)
                ->where('order.notes', 'Nota especial')
                ->where('order.address.street', 'Calle 15') // Preservado histórico
                ->where('order.creator.name', $this->adminUser->name)
                ->where('order.customer.has_account', false)
            );
    }

    // =========================================================================
    // 5. CONFIRMACIÓN Y CANCELACIÓN ADMINISTRATIVA DESHABILITADAS
    // =========================================================================

    public function test_admin_cannot_confirm_orders(): void
    {
        $this->travelToOpenSchedule();

        $order = $this->orderService->createOrder($this->adminUser, [
            'customer_id' => $this->customerWithoutAccount->id,
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        // Incluso ante un registro heredado pendiente, Admin no confirma pedidos
        $order->update(['status' => Order::STATUS_PENDING]);

        $response = $this->actingAs($this->adminUser)->post(route('admin.orders.confirm', $order->id), [
            'comment' => 'Intento de confirmación',
        ]);
        $response->assertForbidden();
        $this->assertEquals(Order::STATUS_PENDING, $order->fresh()->status);

        $superResponse = $this->actingAs($this->superAdminUser)->post(route('admin.orders.confirm', $order->id));
        $superResponse->assertForbidden();
    }

    public function test_admin_cannot_confirm_already_confirmed_or_cancelled_order(): void
    {
        $this->travelToOpenSchedule();

        $order = $this->orderService->createOrder($this->adminUser, [
            'customer_id' => $this->customerWithoutAccount->id,
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('admin.orders.confirm', $order->id));
        $response->assertForbidden();
    }

    // =========================================================================
    // 6. CANCELACIÓN ADMINISTRATIVA PROHIBIDA
    // =========================================================================

    public function test_admin_and_super_admin_cannot_cancel_orders(): void
    {
        $this->travelToOpenSchedule();

        $order = $this->orderService->createOrder($this->adminUser, [
            'customer_id' => $this->customerWithoutAccount->id,
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        $this->actingAs($this->adminUser)
            ->get(route('admin.orders.show', $order->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.can_confirm', false)
                ->where('order.can_cancel', false)
            );

        $responseAdmin = $this->actingAs($this->adminUser)->post(route('admin.orders.cancel', $order->id), [
            'reason' => 'Intento de cancelación administrativa',
        ]);
        $responseAdmin->assertForbidden();
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->fresh()->status);

        $responseSuper = $this->actingAs($this->superAdminUser)->post(route('admin.orders.cancel', $order->id), [
            'reason' => 'Intento de cancelación Super Admin',
        ]);
        $responseSuper->assertForbidden();
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->fresh()->status);
    }

    public function test_driver_and_client_cancellation_remain_operational_with_reason_and_terminal_guard(): void
    {
        $this->travelToOpenSchedule();

        $order = $this->orderService->createOrder($this->clientUser, [
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        // Motivo vacío rechazado en cancelación del cliente
        $this->actingAs($this->clientUser)->post(route('cliente.orders.cancel', $order->id), [
            'reason' => '',
        ])->assertSessionHasErrors(['reason']);

        // Cliente sí puede cancelar antes de atención física
        $this->actingAs($this->clientUser)->post(route('cliente.orders.cancel', $order->id), [
            'reason' => 'Ya no necesito el pedido hoy',
        ])->assertRedirect(route('cliente.orders.show', $order->id));

        $this->assertEquals(Order::STATUS_CANCELLED, $order->fresh()->status);

        // No se puede cancelar nuevamente un pedido ya cancelado
        $this->actingAs($this->clientUser)->post(route('cliente.orders.cancel', $order->id), [
            'reason' => 'Segunda cancelación',
        ])->assertForbidden();
    }

    // =========================================================================
    // 7. CONSULTAR PEDIDOS FUERA DE HORARIO
    // =========================================================================

    public function test_admin_can_view_orders_outside_store_schedule_without_cancelling(): void
    {
        $this->travelToOpenSchedule();

        $order = $this->orderService->createOrder($this->adminUser, [
            'customer_id' => $this->customerWithoutAccount->id,
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        // Cambiamos a fuera de horario (22:00 hrs)
        $this->travelToClosedSchedule();

        // Consultar funciona fuera de horario (solo lectura / supervisión)
        $responseShow = $this->actingAs($this->adminUser)->get(route('admin.orders.show', $order->id));
        $responseShow->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.can_confirm', false)
                ->where('order.can_cancel', false)
            );

        $this->assertEquals(Order::STATUS_CONFIRMED, $order->status);

        // Cancelar sigue bloqueado para Admin también fuera de horario
        $this->actingAs($this->adminUser)->post(route('admin.orders.cancel', $order->id), [
            'reason' => 'Cancelación nocturna',
        ])->assertForbidden();
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->fresh()->status);
    }

    // =========================================================================
    // 8. PROTECCIÓN DE RUTAS Y ROLES NO AUTORIZADOS
    // =========================================================================

    public function test_client_cannot_access_admin_orders(): void
    {
        $this->actingAs($this->clientUser)->get(route('admin.orders.index'))->assertForbidden();
    }

    public function test_driver_cannot_access_admin_orders(): void
    {
        $this->actingAs($this->driverUser)->get(route('admin.orders.index'))->assertForbidden();
    }

    public function test_plant_operator_cannot_access_admin_orders(): void
    {
        $this->actingAs($this->plantUser)->get(route('admin.orders.index'))->assertForbidden();
    }

    public function test_super_admin_has_full_view_access_to_admin_orders(): void
    {
        $this->travelToOpenSchedule();

        $responseIndex = $this->actingAs($this->superAdminUser)->get(route('admin.orders.index'));
        $responseIndex->assertOk();
    }

    // =========================================================================
    // 9. REFLEJO DE CANCELACIÓN DE CLIENTE O REPARTIDOR EN "MIS PEDIDOS"
    // =========================================================================

    public function test_client_and_driver_cancellation_reflected_in_client_orders(): void
    {
        $this->travelToOpenSchedule();

        // Cliente crea su propio pedido
        $order = $this->orderService->createOrder($this->clientUser, [
            'fixed_quantity' => 1,
            'exchange_quantity' => 0,
        ]);

        // Cliente ve su pedido inmediatamente como Confirmado sin intervención de Admin
        $clientResponse2 = $this->actingAs($this->clientUser)->get(route('cliente.orders.show', $order->id));
        $clientResponse2->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cliente/Orders/Show')
                ->where('order.status', Order::STATUS_CONFIRMED)
            );

        // Cliente cancela su pedido
        $this->actingAs($this->clientUser)->post(route('cliente.orders.cancel', $order->id), [
            'reason' => 'Cambio de planes del cliente',
        ]);

        // Cliente ve su pedido Cancelado con el motivo
        $clientResponse3 = $this->actingAs($this->clientUser)->get(route('cliente.orders.show', $order->id));
        $clientResponse3->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Cliente/Orders/Show')
                ->where('order.status', Order::STATUS_CANCELLED)
                ->where('order.cancellation_reason', 'Cambio de planes del cliente')
            );
    }
}
