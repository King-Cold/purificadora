<?php

namespace App\Http\Controllers\Repartidor;

use App\Exceptions\OrderBusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DeliveryRoute;
use App\Models\OrderCharge;
use App\Models\RouteStop;
use App\Services\DebtAndCreditService;
use App\Services\DeliveryRouteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryOperationController extends Controller
{
    public function __construct(
        protected DeliveryRouteService $deliveryRouteService,
        protected DebtAndCreditService $debtService
    ) {}

    /**
     * Búsqueda ágil de clientes en ruta por código, nombre, apodo o teléfono.
     */
    public function searchCustomers(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $termLower = mb_strtolower($term, 'UTF-8');

        $orderService = app(\App\Services\OrderService::class);
        $promoService = app(\App\Services\WeeklyPromotionService::class);

        $customers = Customer::query()
            ->where(function ($q) use ($termLower) {
                $q->whereRaw('LOWER(code) LIKE ?', ["%{$termLower}%"])
                    ->orWhereRaw('LOWER(name) LIKE ?', ["%{$termLower}%"])
                    ->orWhereRaw('LOWER(nickname) LIKE ?', ["%{$termLower}%"])
                    ->orWhereRaw('LOWER(phone) LIKE ?', ["%{$termLower}%"]);
            })
            ->with([
                'address',
                'charges' => fn ($q) => $q->whereIn('status', [
                    OrderCharge::STATUS_PENDING,
                    OrderCharge::STATUS_PARTIALLY_PAID,
                ]),
            ])
            ->limit(10)
            ->get()
            ->map(function (Customer $customer) use ($orderService, $promoService) {
                $debtSummary = $this->debtService->summarizeCustomerDebt($customer);
                $activeOrder = $orderService->getActiveOrderForCustomer($customer);
                if ($activeOrder) {
                    $activeOrder->load(['items', 'stops.deliveryRoute']);
                }
                $weeklyPromo = $promoService->getWeeklyProgress($customer);

                $stopId = null;
                if ($activeOrder) {
                    $inProgressStop = $activeOrder->stops->first(
                        fn ($s) => $s->deliveryRoute?->status === DeliveryRoute::STATUS_IN_PROGRESS
                    );
                    $stopId = $inProgressStop?->id ?: $activeOrder->stops->first()?->id;
                }

                return [
                    'id' => $customer->id,
                    'code' => $customer->code,
                    'name' => $customer->name,
                    'nickname' => $customer->nickname,
                    'phone' => $customer->phone,
                    'has_account' => $customer->user_id !== null,
                    'bottle_type' => $customer->bottle_type,
                    'bottle_type_label' => $customer->bottle_type_label,
                    'assigned_bottles_count' => $customer->assigned_bottles_count,
                    'fixed_bottles_count' => (int) $customer->fixed_bottles_count,
                    'exchange_bottles_count' => (int) $customer->exchange_bottles_count,
                    'address' => $customer->address ? [
                        'street' => $customer->address->street,
                        'exterior_number' => $customer->address->exterior_number,
                        'zone_label' => $customer->address->zone_label,
                        'reference' => $customer->address->reference,
                    ] : null,
                    'traffic_light' => $debtSummary['traffic_light'],
                    'active_order' => $activeOrder ? [
                        'id' => $activeOrder->id,
                        'folio' => $activeOrder->folio,
                        'status' => $activeOrder->status,
                        'status_label' => $activeOrder->status_label,
                        'stop_id' => $stopId,
                        'is_fixed' => $activeOrder->items->contains('type', \App\Models\OrderItem::TYPE_FIXED),
                        'is_exchange' => $activeOrder->items->contains('type', \App\Models\OrderItem::TYPE_EXCHANGE),
                    ] : null,
                    'weekly_promo' => $weeklyPromo,
                    'pending_debt' => [
                        'bottles' => $debtSummary['pending_bottles'],
                        'amount' => $debtSummary['pending_amount'],
                    ],
                ];
            });

        return response()->json($customers);
    }

    /**
     * Obtiene el semáforo y saldo de un cliente.
     */
    public function trafficLight(Customer $customer): JsonResponse
    {
        return response()->json($this->debtService->getTrafficLight($customer));
    }

    /**
     * Registra un cliente nuevo sin cuenta durante la ruta.
     */
    public function storeCustomer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nickname' => ['required', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:25'],
            'fixed_bottles_count' => ['required', 'integer', 'min:0'],
            'exchange_bottles_count' => ['required', 'integer', 'min:0'],
            'street' => ['nullable', 'string', 'max:150'],
            'exterior_number' => ['nullable', 'string', 'max:20'],
            'neighborhood' => ['nullable', 'string', 'max:100'],
            'delivery_zone' => ['nullable', 'string', \Illuminate\Validation\Rule::in(app(\App\Services\SettingService::class)->getDeliveryZoneKeys(true))],
            'between_streets' => ['nullable', 'string', 'max:200'],
            'reference' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = $this->deliveryRouteService->registerDirectRouteCustomer($request->user(), $validated);

        return response()->json([
            'message' => 'Cliente registrado exitosamente.',
            'customer' => $customer,
        ], 201);
    }

    /**
     * Registra un servicio directo en ruta.
     */
    public function storeDirectOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'fixed_quantity' => ['nullable', 'integer', 'min:0'],
            'exchange_quantity' => ['nullable', 'integer', 'min:0'],
            'exchange_empty_received' => ['nullable', 'integer', 'min:0'],
            'units_paid_cash' => ['nullable', 'integer', 'min:0'],
            'delivery_route_id' => ['nullable', 'exists:delivery_routes,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $route = !empty($validated['delivery_route_id']) ? DeliveryRoute::find($validated['delivery_route_id']) : null;
        $user = $request->user();

        try {
            $driver = $this->deliveryRouteService->resolveActiveDriver($user->hasRole('Repartidor') ? $user : null);
            $order = $this->deliveryRouteService->registerDirectRouteOrder($driver, $customer, $validated, $route);

            return response()->json([
                'message' => 'Servicio en ruta registrado exitosamente.',
                'order' => $order,
            ], 201);
        } catch (OrderBusinessRuleException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error_key' => $e->getErrorKey(),
            ], $e->getStatusCode());
        }
    }

    /**
     * Atiende con éxito una parada de ruta.
     */
    public function completeStop(Request $request, RouteStop $stop): JsonResponse
    {
        $user = $request->user();
        $stop->loadMissing('deliveryRoute.driver');
        $route = $stop->deliveryRoute;
        if ($route && $route->driver_user_id !== $user->id && !$user->hasRole(['Administrador', 'Super Admin'])) {
            return response()->json(['message' => 'No tienes autorización para operar sobre esta parada.'], 403);
        }
        if ($route && $route->status !== DeliveryRoute::STATUS_IN_PROGRESS) {
            return response()->json(['message' => 'Solo se pueden completar paradas cuando la ruta está en curso.'], 422);
        }

        $validated = $request->validate([
            'exchange_delivered' => ['nullable', 'integer', 'min:0'],
            'exchange_empty_received' => ['nullable', 'integer', 'min:0'],
            'fixed_collected' => ['nullable', 'integer', 'min:0'],
            'fixed_delivered' => ['nullable', 'integer', 'min:0'],
            'units_paid_cash' => ['nullable', 'integer', 'min:0'],
            'cash_tendered' => ['nullable', 'numeric', 'min:0'],
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $driver = $this->deliveryRouteService->resolveActiveDriver($user->hasRole('Repartidor') ? $user : ($route?->driver ?? null));
            $this->deliveryRouteService->recordStopCompleted($stop, $validated, $driver);

            return response()->json(['message' => 'Parada completada exitosamente.']);
        } catch (OrderBusinessRuleException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error_key' => $e->getErrorKey(),
            ], $e->getStatusCode());
        }
    }
}

