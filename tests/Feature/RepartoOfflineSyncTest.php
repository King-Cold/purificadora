<?php

namespace Tests\Feature;

use App\Models\BottleCustodyMovement;
use App\Models\BottlePresentation;
use App\Models\Customer;
use App\Models\OfflineSyncOperation;
use App\Models\Order;
use App\Models\OrderCharge;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\TruckInventory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RepartoOfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    protected User $driverUser;
    protected User $clientUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        BottlePresentation::firstOrCreate(
            ['capacity' => 20.00],
            [
                'name' => 'Garrafón 20L',
                'refill_price' => 15.00,
                'bottle_price' => 120.00,
                'is_available_for_delivery' => true,
                'is_active' => true,
            ]
        );

        $this->driverUser = User::factory()->create(['email' => 'repartidor@offline.test', 'status' => 'active']);
        $this->driverUser->assignRole('Repartidor');

        $this->clientUser = User::factory()->create(['email' => 'cliente@offline.test', 'status' => 'active']);
        $this->clientUser->assignRole('Cliente');

        TruckInventory::updateOrCreate(
            ['driver_user_id' => $this->driverUser->id],
            ['exchange_full_available' => 10, 'exchange_empty_collected' => 0]
        );
    }

    public function test_reparto_preloads_offline_snapshot_with_both_lists_and_sync_state_endpoint(): void
    {
        $cust1 = Customer::create(['nickname' => 'Doña Offline 1', 'fixed_bottles_count' => 0, 'exchange_bottles_count' => 0]);
        $cust2 = Customer::create(['nickname' => 'Don Offline 2', 'fixed_bottles_count' => 0, 'exchange_bottles_count' => 0]);

        $orderCollect = Order::create([
            'folio' => 'PED-OFF-001',
            'customer_id' => $cust1->id,
            'created_by_user_id' => $this->driverUser->id,
            'recipient_name' => 'Doña Offline 1',
            'address_snapshot' => ['delivery_zone' => 'north'],
            'status' => Order::STATUS_CONFIRMED,
        ]);
        OrderItem::create([
            'order_id' => $orderCollect->id,
            'type' => OrderItem::TYPE_FIXED,
            'quantity' => 2,
            'collected_quantity' => 0,
            'prepared_quantity' => 0,
            'loaded_quantity' => 0,
            'delivered_quantity' => 0,
        ]);

        $orderExchange = Order::create([
            'folio' => 'PED-OFF-002',
            'customer_id' => $cust2->id,
            'created_by_user_id' => $this->driverUser->id,
            'recipient_name' => 'Don Offline 2',
            'address_snapshot' => ['delivery_zone' => 'south'],
            'status' => Order::STATUS_CONFIRMED,
        ]);
        OrderItem::create([
            'order_id' => $orderExchange->id,
            'type' => OrderItem::TYPE_EXCHANGE,
            'quantity' => 3,
            'collected_quantity' => 0,
            'prepared_quantity' => 0,
            'loaded_quantity' => 0,
            'delivered_quantity' => 0,
        ]);

        $this->actingAs($this->driverUser)
            ->get(route('repartidor.reparto', ['tab' => 'por_recoger']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('offlineSnapshot.por_recoger', 1)
                ->has('offlineSnapshot.por_entregar', 1)
                ->where('offlineSnapshot.por_recoger.0.id', $orderCollect->id)
                ->where('offlineSnapshot.por_entregar.0.id', $orderExchange->id)
                ->where('offlineSnapshot.truck_state.exchange_full_available', 10)
            );

        $this->actingAs($this->driverUser)
            ->getJson(route('repartidor.reparto.sync-state'))
            ->assertOk()
            ->assertJsonStructure([
                'csrf_token',
                'offlineSnapshot' => ['driver_id', 'synced_at', 'por_recoger', 'por_entregar', 'truck_state', 'zones'],
            ]);

        $this->actingAs($this->clientUser)
            ->getJson(route('repartidor.reparto.sync-state'))
            ->assertForbidden();
    }

    public function test_offline_sync_executes_collect_and_deliveries_idempotently(): void
    {
        $custCollect = Customer::create(['nickname' => 'Fijo Recoger', 'fixed_bottles_count' => 0, 'exchange_bottles_count' => 0]);
        $custFixedDeliver = Customer::create(['nickname' => 'Fijo Entregar', 'fixed_bottles_count' => 0, 'exchange_bottles_count' => 0]);
        $custExchange = Customer::create(['nickname' => 'Cambio Entregar', 'fixed_bottles_count' => 0, 'exchange_bottles_count' => 0]);

        $orderCollect = Order::create([
            'folio' => 'PED-SYNC-001',
            'customer_id' => $custCollect->id,
            'created_by_user_id' => $this->driverUser->id,
            'recipient_name' => 'Fijo Recoger',
            'address_snapshot' => ['delivery_zone' => 'north'],
            'status' => Order::STATUS_CONFIRMED,
        ]);
        OrderItem::create([
            'order_id' => $orderCollect->id,
            'type' => OrderItem::TYPE_FIXED,
            'quantity' => 2,
            'collected_quantity' => 0,
            'prepared_quantity' => 0,
            'loaded_quantity' => 0,
            'delivered_quantity' => 0,
        ]);

        $orderDeliverFixed = Order::create([
            'folio' => 'PED-SYNC-002',
            'customer_id' => $custFixedDeliver->id,
            'created_by_user_id' => $this->driverUser->id,
            'recipient_name' => 'Fijo Entregar',
            'address_snapshot' => ['delivery_zone' => 'north'],
            'status' => Order::STATUS_IN_PROCESS,
        ]);
        OrderItem::create([
            'order_id' => $orderDeliverFixed->id,
            'type' => OrderItem::TYPE_FIXED,
            'quantity' => 2,
            'collected_quantity' => 2,
            'received_at_plant_quantity' => 2,
            'prepared_quantity' => 2,
            'loaded_quantity' => 2,
            'delivered_quantity' => 0,
        ]);

        $orderExchange = Order::create([
            'folio' => 'PED-SYNC-003',
            'customer_id' => $custExchange->id,
            'created_by_user_id' => $this->driverUser->id,
            'recipient_name' => 'Cambio Entregar',
            'address_snapshot' => ['delivery_zone' => 'south'],
            'status' => Order::STATUS_CONFIRMED,
        ]);
        OrderItem::create([
            'order_id' => $orderExchange->id,
            'type' => OrderItem::TYPE_EXCHANGE,
            'quantity' => 3,
            'collected_quantity' => 0,
            'prepared_quantity' => 0,
            'loaded_quantity' => 0,
            'delivered_quantity' => 0,
        ]);

        $payload = [
            'operations' => [
                [
                    'operation_uuid' => '11111111-1111-4111-8111-111111111111',
                    'action_type' => OfflineSyncOperation::ACTION_COLLECT_FIXED,
                    'order_id' => $orderCollect->id,
                    'payload' => [
                        'quantity' => 2,
                        'is_advance_payment' => true,
                        'cash_tendered' => 30,
                        'notes' => 'Recogido sin internet',
                    ],
                ],
                [
                    'operation_uuid' => '22222222-2222-4222-8222-222222222222',
                    'action_type' => OfflineSyncOperation::ACTION_DELIVER_FIXED,
                    'order_id' => $orderDeliverFixed->id,
                    'payload' => [
                        'quantity_delivered' => 2,
                        'payment_action' => 'full_cash',
                        'cash_tendered' => 30,
                        'units_paid_cash' => 2,
                    ],
                ],
                [
                    'operation_uuid' => '33333333-3333-4333-8333-333333333333',
                    'action_type' => OfflineSyncOperation::ACTION_DELIVER_EXCHANGE,
                    'order_id' => $orderExchange->id,
                    'payload' => [
                        'quantity_delivered' => 3,
                        'payment_action' => 'defer',
                        'cash_tendered' => 0,
                        'units_paid_cash' => 0,
                    ],
                ],
            ],
        ];

        $firstResponse = $this->actingAs($this->driverUser)
            ->postJson(route('repartidor.reparto.offline-sync'), $payload)
            ->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.idempotent_replay', false)
            ->assertJsonPath('results.1.status', 'synced')
            ->assertJsonPath('results.1.idempotent_replay', false)
            ->assertJsonPath('results.2.status', 'synced')
            ->assertJsonPath('results.2.idempotent_replay', false);

        $this->assertCount(0, $firstResponse->json('offlineSnapshot.por_recoger'));
        $this->assertCount(0, $firstResponse->json('offlineSnapshot.por_entregar'));
        $this->assertSame(7, $firstResponse->json('offlineSnapshot.truck_state.exchange_full_available'));

        $this->assertEquals(Order::STATUS_DELIVERED, $orderDeliverFixed->fresh()->status);
        $this->assertEquals(Order::STATUS_DELIVERED, $orderExchange->fresh()->status);
        $this->assertEquals(30.00, (float) OrderPayment::where('order_id', $orderCollect->id)->sum('amount'));
        $this->assertEquals(30.00, (float) OrderPayment::where('order_id', $orderDeliverFixed->id)->sum('amount'));
        $this->assertEquals(3, (int) OrderCharge::where('order_id', $orderExchange->id)->value('quantity_delivered'));

        $truck = TruckInventory::where('driver_user_id', $this->driverUser->id)->firstOrFail();
        $this->assertSame(7, (int) $truck->exchange_full_available);
        $this->assertSame(3, (int) $truck->exchange_empty_collected);

        $movementCountBefore = BottleCustodyMovement::count();

        // Reenvío duplicado con los mismos UUIDs: no debe duplicar movimientos ni pagos ni bajar más el camión
        $this->actingAs($this->driverUser)
            ->postJson(route('repartidor.reparto.offline-sync'), $payload)
            ->assertOk()
            ->assertJsonPath('results.0.status', 'synced')
            ->assertJsonPath('results.0.idempotent_replay', true)
            ->assertJsonPath('results.1.status', 'synced')
            ->assertJsonPath('results.1.idempotent_replay', true)
            ->assertJsonPath('results.2.status', 'synced')
            ->assertJsonPath('results.2.idempotent_replay', true);

        $this->assertSame($movementCountBefore, BottleCustodyMovement::count());
        $this->assertEquals(30.00, (float) OrderPayment::where('order_id', $orderCollect->id)->sum('amount'));
        $this->assertEquals(30.00, (float) OrderPayment::where('order_id', $orderDeliverFixed->id)->sum('amount'));
        $this->assertSame(7, (int) $truck->fresh()->exchange_full_available);
    }

    public function test_offline_sync_isolates_conflicting_operations_without_blocking_valid_ones(): void
    {
        $custCancelled = Customer::create(['nickname' => 'Cancelado', 'fixed_bottles_count' => 0, 'exchange_bottles_count' => 0]);
        $custValid = Customer::create(['nickname' => 'Valido', 'fixed_bottles_count' => 0, 'exchange_bottles_count' => 0]);

        $cancelledOrder = Order::create([
            'folio' => 'PED-CANC-001',
            'customer_id' => $custCancelled->id,
            'created_by_user_id' => $this->driverUser->id,
            'recipient_name' => 'Cancelado',
            'address_snapshot' => ['delivery_zone' => 'north'],
            'status' => Order::STATUS_CANCELLED,
        ]);
        OrderItem::create([
            'order_id' => $cancelledOrder->id,
            'type' => OrderItem::TYPE_EXCHANGE,
            'quantity' => 1,
        ]);

        $validOrder = Order::create([
            'folio' => 'PED-VAL-002',
            'customer_id' => $custValid->id,
            'created_by_user_id' => $this->driverUser->id,
            'recipient_name' => 'Valido',
            'address_snapshot' => ['delivery_zone' => 'north'],
            'status' => Order::STATUS_CONFIRMED,
        ]);
        OrderItem::create([
            'order_id' => $validOrder->id,
            'type' => OrderItem::TYPE_FIXED,
            'quantity' => 2,
            'collected_quantity' => 0,
        ]);

        $this->actingAs($this->driverUser)
            ->postJson(route('repartidor.reparto.offline-sync'), [
                'operations' => [
                    [
                        'operation_uuid' => '44444444-4444-4444-8444-444444444444',
                        'action_type' => OfflineSyncOperation::ACTION_DELIVER_EXCHANGE,
                        'order_id' => $cancelledOrder->id,
                        'payload' => [
                            'quantity_delivered' => 1,
                            'payment_action' => 'full_cash',
                            'cash_tendered' => 15,
                            'units_paid_cash' => 1,
                        ],
                    ],
                    [
                        'operation_uuid' => '55555555-5555-4555-8555-555555555555',
                        'action_type' => OfflineSyncOperation::ACTION_COLLECT_FIXED,
                        'order_id' => $validOrder->id,
                        'payload' => [
                            'quantity' => 2,
                            'is_advance_payment' => false,
                            'cash_tendered' => 0,
                        ],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'conflict')
            ->assertJsonPath('results.1.status', 'synced')
            ->assertJsonPath('results.1.idempotent_replay', false);

        $this->assertSame(0, OfflineSyncOperation::where('operation_uuid', '44444444-4444-4444-8444-444444444444')->count());
        $this->assertSame(1, OfflineSyncOperation::where('operation_uuid', '55555555-5555-4555-8555-555555555555')->count());
        $this->assertSame(2, (int) $validOrder->items()->first()->collected_quantity);
    }
}
