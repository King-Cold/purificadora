<?php

namespace App\Http\Controllers\Repartidor;

use App\Exceptions\OrderBusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\BottleCustodyMovement;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\DeliveryRoute;
use App\Models\OfflineSyncOperation;
use App\Models\Order;
use App\Models\OrderCharge;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderStatusHistory;
use App\Models\RouteStop;
use App\Models\User;
use App\Rules\ValidGoogleMapsUrl;
use App\Services\DebtAndCreditService;
use App\Services\DeliveryRouteService;
use App\Services\OrderCustodyService;
use App\Services\OrderService;
use App\Services\Repartidor\RepartoBoardService;
use App\Services\SettingService;
use App\Services\TruckInventoryService;
use App\Services\WeeklyPromotionService;
use App\Support\BusinessDate;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RouteExecutionController extends Controller
{
    public function __construct(
        protected DeliveryRouteService $routeService,
        protected DebtAndCreditService $debtService,
        protected WeeklyPromotionService $promotionService,
        protected TruckInventoryService $truckInventoryService,
        protected SettingService $settingService,
        protected OrderCustodyService $custodyService,
        protected OrderService $orderService,
        protected RepartoBoardService $repartoBoardService
    ) {}

    /**
     * Pantalla principal del Repartidor ("Mi jornada de reparto").
     */
    public function dashboard(Request $request): Response
    {
        return Inertia::render(
            'Repartidor/Dashboard',
            $this->repartoBoardService->buildDashboardProps($request->user(), $request->query('route_id'))
        );
    }

    /**
     * Pantalla móvil "Mi Ruta" para el Repartidor.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Buscar ruta activa del repartidor (en curso, en incidencia o asignada)
        $activeRoute = DeliveryRoute::with([
            'stops' => fn ($q) => $q->orderBy('stop_number', 'asc')->with([
                'order.customer',
                'order.items',
            ]),
        ])
            ->where('driver_user_id', $user->id)
            ->whereIn('status', [
                DeliveryRoute::STATUS_IN_PROGRESS,
                DeliveryRoute::STATUS_INCIDENT,
                DeliveryRoute::STATUS_ASSIGNED,
            ])
            ->orderBy('id', 'desc')
            ->first();

        $formattedRoute = null;

        if ($activeRoute) {
            $stops = $activeRoute->stops->map(function ($stop) {
                $order = $stop->order;
                $customer = $order?->customer;

                $exchangeItem = $order?->items->firstWhere('type', 'cambio');
                $fixedItem = $order?->items->firstWhere('type', 'fijo');

                $exchangeQty = (int) ($exchangeItem?->quantity ?? 0);
                $fixedQty = (int) ($fixedItem?->quantity ?? 0);

                if ($fixedQty > 0) {
                    if ($fixedItem && $fixedItem->prepared_quantity > 0) {
                        $opType = 'devolucion_fijos';
                        $opLabel = 'Devolución de fijos rellenados';
                    } else {
                        $opType = 'recoleccion_fijos';
                        $opLabel = 'Recolección de fijos vacíos';
                    }
                } else {
                    $opType = 'intercambio';
                    $opLabel = 'Intercambio de botellones de cambio';
                }

                // Ubicación real o sin registrar
                $loc = $order ? $this->formatOrderLocationData($order, 'Sin ubicación registrada') : [
                    'summary' => 'Sin ubicación registrada',
                    'has_address' => false,
                    'maps_url' => null,
                    'maps_is_exact' => false,
                    'has_real_street' => false,
                ];
                $hasAddress = $loc['has_address'];
                $address = $loc['summary'];

                // Normalización dinámica de zona de reparto desde SettingService
                $rawZone = $order?->delivery_zone;
                $zoneKey = $this->settingService->normalizeDeliveryZoneKey($rawZone ?: '');
                $zonesMap = $this->settingService->getDeliveryZonesMap();
                $zoneLabel = $zonesMap[$zoneKey] ?? 'Sin zona';

                // Semáforo de deuda con límite configurable
                $limit = $this->settingService->getMaxPendingPaymentBottles();
                $trafficLight = $customer ? $this->debtService->getTrafficLight($customer) : [
                    'pending_bottles' => 0,
                    'limit' => $limit,
                    'color' => 'green',
                    'status' => $limit === 0 ? 'credit_disabled' : 'no_debt',
                    'label' => $limit === 0 ? 'Fiado deshabilitado' : "Al día · Sin pendientes (0/{$limit})",
                    'can_receive_more_debt' => $limit > 0,
                ];

                // Teléfono limpio
                $rawPhone = $order?->recipient_phone ?: $customer?->phone;
                $phone = !empty($rawPhone) ? trim($rawPhone) : null;

                return [
                    'id' => $stop->id,
                    'stop_number' => $stop->stop_number,
                    'status' => $stop->status,
                    'status_label' => match ($stop->status) {
                        RouteStop::STATUS_PENDING => 'Pendiente',
                        RouteStop::STATUS_COMPLETED => 'Atendida',
                        RouteStop::STATUS_FAILED => 'Fallida',
                        default => ucfirst($stop->status),
                    },
                    'failure_reason' => $stop->failure_reason,
                    'notes' => $stop->notes,
                    'completed_at' => $stop->completed_at?->copy()->setTimezone('America/Merida')->format('H:i'),
                    'order_id' => $order?->id,
                    'order_folio' => $order?->folio,
                    'order_status' => $order?->status,
                    'customer_id' => $customer?->id,
                    'customer_code' => $customer?->code ?? "CLI-{$customer?->id}",
                    'customer_name' => $customer?->name,
                    'customer_nickname' => $customer?->nickname,
                    'customer_phone' => $phone,
                    'has_phone' => !empty($phone),
                    'delivery_zone' => $zoneLabel,
                    'delivery_zone_key' => $zoneKey,
                    'delivery_zone_label' => $zoneLabel,
                    'address_summary' => $address,
                    'has_address' => $hasAddress,
                    'maps_url' => $loc['maps_url'],
                    'maps_is_exact' => $loc['maps_is_exact'],
                    'operation_type' => $opType,
                    'operation_label' => $opLabel,
                    'exchange_quantity' => $exchangeQty,
                    'fixed_quantity' => $fixedQty,
                    'total_bottles' => $exchangeQty + $fixedQty,
                    'traffic_light' => $trafficLight,
                ];
            });

            $formattedRoute = [
                'id' => $activeRoute->id,
                'folio' => $activeRoute->folio,
                'date' => $activeRoute->date?->format('Y-m-d'),
                'status' => $activeRoute->status,
                'status_label' => match ($activeRoute->status) {
                    DeliveryRoute::STATUS_ASSIGNED => 'Asignada (Lista para iniciar)',
                    DeliveryRoute::STATUS_IN_PROGRESS => 'En curso',
                    DeliveryRoute::STATUS_INCIDENT => 'Avería / Incidencia en pausa',
                    DeliveryRoute::STATUS_COMPLETED => 'Completada',
                    default => ucfirst($activeRoute->status),
                },
                'notes' => $activeRoute->notes,
                'started_at' => $activeRoute->started_at?->copy()->setTimezone('America/Merida')->format('H:i'),
                'total_stops' => $stops->count(),
                'pending_stops_count' => $stops->where('status', RouteStop::STATUS_PENDING)->count(),
                'completed_stops_count' => $stops->where('status', RouteStop::STATUS_COMPLETED)->count(),
                'failed_stops_count' => $stops->where('status', RouteStop::STATUS_FAILED)->count(),
                'stops' => $stops,
            ];
        }

        return Inertia::render('Repartidor/Route/Index', [
            'activeRoute' => $formattedRoute,
            'driver' => [
                'id' => $user->id,
                'name' => $user->name,
            ],
        ]);
    }

    private function assertRouteAccess(DeliveryRoute $route, User $user): void
    {
        if ($route->driver_user_id !== $user->id && !$user->hasRole(['Administrador', 'Super Admin'])) {
            abort(403, 'No tienes autorización para operar sobre esta hoja de ruta.');
        }
    }

    /**
     * Inicia la ruta formalmente.
     */
    public function start(DeliveryRoute $route, Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->assertRouteAccess($route, $user);

        try {
            $driver = $this->routeService->resolveActiveDriver($user->hasRole('Repartidor') ? $user : ($route->driver ?? null));
            $this->routeService->startRoute($route, $driver);
            return back()->with('success', 'Ruta iniciada correctamente. ¡Buen viaje!');
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['route' => $e->getMessage()]);
        }
    }

    /**
     * Registra una avería de unidad o incidencia en ruta.
     */
    public function recordBreakdown(DeliveryRoute $route, Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->assertRouteAccess($route, $user);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $this->routeService->recordRouteBreakdown($route, $validated['reason'], $user);
            return back()->with('success', 'Avería / Incidencia registrada. Las paradas pendientes se conservaron para su reanudación.');
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['route' => $e->getMessage()]);
        }
    }

    /**
     * Reanuda la ruta tras resolver la avería.
     */
    public function resume(DeliveryRoute $route, Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->assertRouteAccess($route, $user);

        try {
            $this->routeService->resumeRoute($route, $user, $request->input('notes'));
            return back()->with('success', 'Ruta reanudada exitosamente.');
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['route' => $e->getMessage()]);
        }
    }

    /**
     * Completa formalmente la hoja de ruta.
     */
    public function complete(DeliveryRoute $route, Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->assertRouteAccess($route, $user);

        try {
            $driver = $this->routeService->resolveActiveDriver($user->hasRole('Repartidor') ? $user : ($route->driver ?? null));
            $this->routeService->completeRoute($route, $driver);
            return back()->with('success', 'Hoja de ruta completada con éxito.');
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['route' => $e->getMessage()]);
        }
    }

    /**
     * Marca una parada como visita fallida con motivo obligatorio.
     * No cancela automáticamente el pedido.
     */
    public function failStop(RouteStop $stop, Request $request): RedirectResponse
    {
        $user = $request->user();
        $stop->loadMissing('deliveryRoute');
        if ($stop->deliveryRoute) {
            $this->assertRouteAccess($stop->deliveryRoute, $user);
        }

        $validated = $request->validate([
            'failure_reason' => ['required', 'string', 'min:3', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->routeService->recordStopFailed(
                $stop,
                $validated['failure_reason'],
                $validated['notes'] ?? null,
                $user
            );

            return back()->with('success', 'Parada registrada como visita fallida. El pedido no ha sido cancelado.');
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['stop' => $e->getMessage()]);
        }
    }

    /**
     * Pantalla táctil móvil para atender una parada específica.
     */
    public function serve(RouteStop $stop, Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $stop->load([
            'deliveryRoute',
            'order.customer.address',
            'order.items',
        ]);

        $route = $stop->deliveryRoute;

        // Validar que la ruta pertenezca al chofer o a roles autorizados
        if ($route->driver_user_id !== $user->id && !$user->hasRole(['Administrador', 'Super Admin'])) {
            abort(403, 'No tienes autorización para atender paradas de esta ruta.');
        }

        // Bloquear si la ruta está detenida por incidencia
        if ($route->status === DeliveryRoute::STATUS_INCIDENT) {
            return redirect()->route('repartidor.route.index')
                ->withErrors(['stop' => 'La ruta se encuentra en pausa por avería mecánica o incidencia. Reanúdala para atender paradas.']);
        }

        if ($route->status !== DeliveryRoute::STATUS_IN_PROGRESS) {
            return redirect()->route('repartidor.route.index')
                ->withErrors(['stop' => 'Solo se pueden atender paradas cuando la ruta se encuentre en curso.']);
        }

        // Validar que la parada se encuentre pendiente
        if ($stop->status !== RouteStop::STATUS_PENDING) {
            return redirect()->route('repartidor.route.index')
                ->withErrors(['stop' => 'Esta parada ya ha sido atendida previamente y no permite modificaciones.']);
        }

        $order = $stop->order;
        $customer = $order->customer;

        // Semáforo, adeudos y promoción semanal
        $trafficLight = $this->debtService->getTrafficLight($customer);
        $pendingDebtBottles = $this->debtService->getPendingDebtBottles($customer);
        $pendingDebtAmount = $this->debtService->getPendingDebtAmount($customer);
        $promoProgress = $this->promotionService->getWeeklyProgress($customer);

        // Inventario continuo del camión del chofer asignado a la ruta
        $truckDriver = $route->driver ?? $user;
        $truckState = $this->truckInventoryService->getTruckInventoryState($truckDriver);

        // Fijos del camión cargados específicamente para este cliente propietario
        $loadedFixed = (int) BottleCustodyMovement::where('customer_id', $customer->id)
            ->where('bottle_type', OrderItem::TYPE_FIXED)
            ->where('movement_type', BottleCustodyMovement::TYPE_TRUCK_LOAD_FIXED)
            ->where('destination', 'truck')
            ->whereIn('status', [BottleCustodyMovement::STATUS_ACCEPTED, BottleCustodyMovement::STATUS_ACCEPTED_WITH_DISCREPANCY])
            ->sum('quantity');

        $deliveredFixed = (int) BottleCustodyMovement::where('customer_id', $customer->id)
            ->where('bottle_type', OrderItem::TYPE_FIXED)
            ->where('movement_type', BottleCustodyMovement::TYPE_DELIVERY_REFILL_TO_CUSTOMER)
            ->where('origin', 'truck')
            ->whereIn('status', [BottleCustodyMovement::STATUS_ACCEPTED, BottleCustodyMovement::STATUS_ACCEPTED_WITH_DISCREPANCY])
            ->sum('quantity');

        $availableFixedOnTruck = max(0, $loadedFixed - $deliveredFixed);

        $exchangeItem = $order->items->firstWhere('type', OrderItem::TYPE_EXCHANGE);
        $fixedItem = $order->items->firstWhere('type', OrderItem::TYPE_FIXED);

        $exchangeRequested = (int) ($exchangeItem?->quantity ?? 0);
        $fixedRequested = (int) ($fixedItem?->quantity ?? 0);
        $fixedPrepared = (int) ($fixedItem?->prepared_quantity ?? 0);

        // Domicilio y teléfono limpios sin fabricar datos
        $loc = $this->formatOrderLocationData($order, 'Sin domicilio registrado');
        $hasAddress = $loc['has_address'];
        $address = $loc['summary'];

        $phone = $order->recipient_phone ?: $customer->phone;

        $zonesMap = $this->settingService->getDeliveryZonesMap();
        $zoneKey = $this->settingService->normalizeDeliveryZoneKey($order->delivery_zone ?: '');
        $zoneLabel = $zonesMap[$zoneKey] ?? ($order->delivery_zone ?: 'Sin zona');

        return Inertia::render('Repartidor/Route/ServeStop', [
            'stop' => [
                'id' => $stop->id,
                'stop_number' => $stop->stop_number,
                'status' => $stop->status,
                'notes' => $stop->notes,
            ],
            'route' => [
                'id' => $route->id,
                'folio' => $route->folio,
                'status' => $route->status,
            ],
            'order' => [
                'id' => $order->id,
                'folio' => $order->folio,
                'status' => $order->status,
                'exchange_requested' => $exchangeRequested,
                'fixed_requested' => $fixedRequested,
                'fixed_prepared' => $fixedPrepared,
                'notes' => $order->notes,
                'delivery_zone' => $zoneLabel,
                'address_summary' => $address,
                'has_address' => $hasAddress,
                'reference' => $order->address_snapshot['delivery_reference'] ?? null,
                'maps_url' => $loc['maps_url'],
                'maps_is_exact' => $loc['maps_is_exact'],
                'has_real_street' => $loc['has_real_street'],
            ],
            'customer' => [
                'id' => $customer->id,
                'code' => $customer->code ?? "CLI-{$customer->id}",
                'name' => $customer->name,
                'nickname' => $customer->nickname,
                'phone' => $phone,
                'has_phone' => !empty($phone),
                'fixed_bottles_count' => (int) $customer->fixed_bottles_count,
                'exchange_bottles_count' => (int) $customer->exchange_bottles_count,
            ],
            'traffic_light' => $trafficLight,
            'pending_debt' => [
                'bottles' => $pendingDebtBottles,
                'amount' => $pendingDebtAmount,
            ],
            'weekly_promo' => $promoProgress,
            'truck' => [
                'exchange_full_available' => (int) $truckState['truck_inventory']['exchange_full_available'],
                'exchange_empty_collected' => (int) $truckState['truck_inventory']['exchange_empty_collected'],
                'fixed_available_for_customer' => $availableFixedOnTruck,
            ],
            'unit_price' => $this->settingService->getCurrentRefillPrice(),
            'return_tab' => $request->query('return_tab', 'pendientes'),
            'return_zone' => $request->query('return_zone', 'all'),
        ]);
    }

    /**
     * Procesa la atención de la parada registrando entregas, cancelaciones y cobro.
     */
    public function processServe(RouteStop $stop, Request $request): RedirectResponse
    {
        $user = $request->user();
        $stop->loadMissing('deliveryRoute.driver');
        $route = $stop->deliveryRoute;
        if ($route) {
            $this->assertRouteAccess($route, $user);
        }

        $validated = $request->validate([
            'exchange_delivered' => ['nullable', 'integer', 'min:0'],
            'exchange_empty_received' => ['nullable', 'integer', 'min:0'],
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
            'fixed_collected' => ['nullable', 'integer', 'min:0'],
            'fixed_uncollected_cancelled_reason' => ['nullable', 'string', 'max:255'],
            'fixed_cancellation_reason' => ['nullable', 'string', 'max:255'],
            'fixed_delivered' => ['nullable', 'integer', 'min:0'],
            'units_paid_cash' => ['nullable', 'integer', 'min:0'],
            'cash_tendered' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $driver = $this->routeService->resolveActiveDriver($user->hasRole('Repartidor') ? $user : ($route?->driver ?? null));
            $this->routeService->recordStopCompleted($stop, $validated, $driver);

            if ($request->filled('return_tab') || $request->filled('return_zone')) {
                return redirect()->route('repartidor.reparto', [
                    'tab' => $request->input('return_tab', 'pendientes'),
                    'zone' => $request->input('return_zone', 'all'),
                ])->with('success', 'Parada atendida y registrada exitosamente.');
            }

            return redirect()->route('repartidor.route.index')->with('success', 'Parada atendida y registrada exitosamente.');
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['serve' => $e->getMessage()]);
        }
    }

    /**
     * Liquida saldos o botellones anteriores de forma completa según sus precios históricos.
     */
    public function settleDebt(Customer $customer, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bottles_count' => ['required', 'integer', 'min:1'],
            'cash_tendered' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $payment = $this->debtService->recordPayment(
                $customer,
                (float) $validated['cash_tendered'],
                $request->user(),
                null,
                $validated['notes'] ?? 'Cobro de saldo anterior en ruta',
                (int) $validated['bottles_count']
            );

            $changeMsg = $payment->change_returned > 0 
                ? " Cambio a devolver: \${$payment->change_returned}."
                : '';

            return back()->with('success', "Se liquidaron {$payment->bottles_covered_count} botellón(es) pendiente(s) por un importe exacto de \${$payment->amount}.{$changeMsg}");
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['debt' => $e->getMessage()]);
        }
    }

    /**
     * Pantalla móvil para registro de servicio directo en ruta ("Atender cliente al paso").
     */
    public function directService(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        $activeRoute = DeliveryRoute::where('driver_user_id', $user->id)
            ->whereIn('status', [DeliveryRoute::STATUS_IN_PROGRESS, DeliveryRoute::STATUS_ASSIGNED])
            ->orderBy('id', 'desc')
            ->first();

        $truckState = $this->truckInventoryService->getTruckInventoryState($user);

        $customerId = $request->query('customer_id');
        $initialCustomer = null;
        if ($customerId) {
            $c = Customer::find($customerId);
            if ($c) {
                $initialCustomer = [
                    'id' => $c->id,
                    'code' => $c->code ?? "CLI-{$c->id}",
                    'name' => $c->name,
                    'nickname' => $c->nickname,
                    'phone' => $c->phone,
                    'has_account' => $c->user_id !== null,
                    'fixed_bottles_count' => (int) $c->fixed_bottles_count,
                    'exchange_bottles_count' => (int) $c->exchange_bottles_count,
                    'bottle_type' => $c->bottle_type,
                    'bottle_type_label' => $c->bottle_type_label,
                    'assigned_bottles_count' => $c->assigned_bottles_count,
                    'traffic_light' => $this->debtService->getTrafficLight($c),
                    'pending_debt' => [
                        'bottles' => $this->debtService->getPendingDebtBottles($c),
                        'amount' => $this->debtService->getPendingDebtAmount($c),
                    ],
                ];
            }
        }

        return Inertia::render('Repartidor/Route/DirectService', [
            'activeRoute' => $activeRoute ? [
                'id' => $activeRoute->id,
                'folio' => $activeRoute->folio,
                'status' => $activeRoute->status,
            ] : null,
            'truck' => [
                'exchange_full_available' => (int) $truckState['truck_inventory']['exchange_full_available'],
                'exchange_empty_collected' => (int) $truckState['truck_inventory']['exchange_empty_collected'],
            ],
            'unit_price' => $this->settingService->getCurrentRefillPrice(),
            'max_pending_payment_bottles' => $this->settingService->getMaxPendingPaymentBottles(),
            'initialCustomer' => $initialCustomer,
        ]);
    }

    /**
     * Guarda y ejecuta atómicamente el servicio directo al paso.
     */
    public function storeDirectService(Request $request): RedirectResponse
    {
        $user = $request->user();
        $customerId = $request->input('customer_id');

        $orderInput = $request->validate([
            'exchange_quantity' => ['nullable', 'integer', 'min:0', 'max:100'],
            'fixed_quantity' => ['nullable', 'integer', 'min:0', 'max:100'],
            'exchange_empty_received' => ['nullable', 'integer', 'min:0', 'max:100'],
            'units_paid_cash' => ['nullable', 'integer', 'min:0', 'max:100'],
            'cash_tendered' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $driver = $this->routeService->resolveActiveDriver($user->hasRole('Repartidor') ? $user : null);

            if ($customerId) {
                $customer = Customer::findOrFail($customerId);

                $exchangeQty = (int) ($orderInput['exchange_quantity'] ?? 0);
                $fixedQty = (int) ($orderInput['fixed_quantity'] ?? 0);

                if ($fixedQty > 0 && $exchangeQty > 0) {
                    return back()->withErrors(['direct' => 'No se permiten servicios combinados de botellones fijos y de cambio.']);
                }

                // Clientes CON cuenta respetan estrictamente la modalidad y el límite registrados en su perfil;
                // Clientes SIN cuenta (user_id === null) operan libremente sin modificar ni amarrar su ficha.
                if ($customer->user_id !== null) {
                    if ($customer->bottle_type === Customer::BOTTLE_TYPE_UNASSIGNED) {
                        return back()->withErrors(['direct' => 'Este cliente con cuenta aún no ha configurado su modalidad ni cantidad de botellones en su perfil.']);
                    }
                    if ($customer->bottle_type === Customer::BOTTLE_TYPE_FIXED && $exchangeQty > 0) {
                        return back()->withErrors(['direct' => 'El cliente está registrado exclusivamente para botellones fijos.']);
                    }
                    if ($customer->bottle_type === Customer::BOTTLE_TYPE_EXCHANGE && $fixedQty > 0) {
                        return back()->withErrors(['direct' => 'El cliente está registrado exclusivamente para botellones de cambio.']);
                    }
                    if ($fixedQty > (int) $customer->fixed_bottles_count) {
                        return back()->withErrors(['direct' => "La cantidad solicitada ({$fixedQty}) supera los fijos registrados del cliente ({$customer->fixed_bottles_count})."]);
                    }
                    if ($exchangeQty > (int) $customer->exchange_bottles_count) {
                        return back()->withErrors(['direct' => "La cantidad solicitada ({$exchangeQty}) supera los cambios registrados del cliente ({$customer->exchange_bottles_count})."]);
                    }
                }
            } else {
                $geoNormalized = CustomerAddress::normalizeGeoInput($request->only(['latitude', 'longitude', 'google_maps_url']));
                $request->merge($geoNormalized);

                $custValidated = $request->validate([
                    'nickname' => ['required', 'string', 'max:100'],
                    'name' => ['nullable', 'string', 'max:150'],
                    'phone' => ['nullable', 'string', 'max:25'],
                    'street' => ['nullable', 'string', 'max:150'],
                    'exterior_number' => ['nullable', 'string', 'max:20'],
                    'neighborhood' => ['nullable', 'string', 'max:100'],
                    'delivery_zone' => ['nullable', 'string', \Illuminate\Validation\Rule::in(app(\App\Services\SettingService::class)->getDeliveryZoneKeys())],
                    'reference' => ['nullable', 'string', 'max:500'],
                    'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
                    'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
                    'google_maps_url' => ['nullable', 'string', 'max:500', 'url', new ValidGoogleMapsUrl()],
                ]);

                // Cliente nuevo sin cuenta: no se guarda inventario fijo ni de cambio en su ficha
                $custValidated['exchange_bottles_count'] = 0;
                $custValidated['fixed_bottles_count'] = 0;

                $customer = $this->routeService->registerDirectRouteCustomer($driver, $custValidated);
            }

            $activeRoute = DeliveryRoute::where('driver_user_id', $driver->id)
                ->where('status', DeliveryRoute::STATUS_IN_PROGRESS)
                ->orderBy('id', 'desc')
                ->first();

            $order = $this->routeService->registerDirectRouteOrder($driver, $customer, array_merge($request->all(), $orderInput), $activeRoute);

            return redirect()->route('repartidor.reparto')->with('success', "Servicio directo registrado exitosamente (Folio {$order->folio}).");
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['direct' => $e->getMessage()]);
        }
    }

    /**
     * Pantalla móvil "Por Recoger": Lista pedidos confirmados con fijos pendientes de recoger.
     */
    public function porRecoger(Request $request): Response
    {
        $user = $request->user();

        // Ruta activa del chofer
        $activeRoute = DeliveryRoute::with('stops')
            ->where('driver_user_id', $user->id)
            ->whereIn('status', [DeliveryRoute::STATUS_IN_PROGRESS, DeliveryRoute::STATUS_INCIDENT, DeliveryRoute::STATUS_ASSIGNED])
            ->orderBy('id', 'desc')
            ->first();

        // Pedidos pendientes / confirmados / en ruta / en proceso con botellones fijos pendientes de recolectar
        $orders = Order::with(['customer.address', 'items', 'deliveryRoute.stops'])
            ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_IN_ROUTE, Order::STATUS_IN_PROCESS])
            ->whereHas('items', function ($q) {
                $q->where('type', OrderItem::TYPE_FIXED)
                  ->whereRaw('(quantity - collected_quantity - cancelled_quantity) > 0');
            })
            ->orderBy('id', 'desc')
            ->get();

        $activeRouteStopsByOrderId = $activeRoute ? $activeRoute->stops->keyBy('order_id') : collect();

        $configuredZones = $this->settingService->getDeliveryZones();
        $zonesNameMap = [];
        foreach ($configuredZones as $cz) {
            $zonesNameMap[$cz['key']] = $cz['name'];
        }
        $zoneCounts = ['all' => $orders->count(), 'none' => 0];
        foreach (array_keys($zonesNameMap) as $zk) {
            $zoneCounts[$zk] = 0;
        }

        $formattedOrders = $orders->map(function ($order) use ($activeRoute, $activeRouteStopsByOrderId, &$zoneCounts, $zonesNameMap) {
            $fixedItem = $order->items->firstWhere('type', OrderItem::TYPE_FIXED);
            $pendingToCollect = max(0, (int) ($fixedItem?->quantity ?? 0) - (int) ($fixedItem?->collected_quantity ?? 0) - (int) ($fixedItem?->cancelled_quantity ?? 0));

            $customer = $order->customer;

            // Domicilio o sin registrar
            $loc = $this->formatOrderLocationData($order, 'Sin domicilio registrado (Servicio al paso)');
            $addressSummary = $loc['summary'];

            // Normalización de zona dinámica
            $rawZone = $order->delivery_zone ?: $customer?->address?->delivery_zone;
            $zoneKey = $this->settingService->normalizeDeliveryZoneKey($rawZone);
            $zoneLabel = $zoneKey !== 'none' ? ($zonesNameMap[$zoneKey] ?? $zoneKey) : 'Sin zona';

            if (isset($zoneCounts[$zoneKey])) {
                $zoneCounts[$zoneKey]++;
            } else {
                $zoneCounts['none']++;
            }

            // Asignación a ruta
            $activeStop = $activeRouteStopsByOrderId->get($order->id);
            $isAssignedToCurrentRoute = $activeStop !== null;
            $isAssignedOtherRoute = !$isAssignedToCurrentRoute && $order->delivery_route_id !== null;

            $phone = $order->recipient_phone ?: $customer?->phone;

            return [
                'id' => $order->id,
                'folio' => $order->folio,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'customer' => [
                    'id' => $customer?->id,
                    'code' => $customer?->code ?? "CLI-{$customer?->id}",
                    'name' => $customer?->name,
                    'nickname' => $customer?->nickname,
                    'phone' => $phone,
                    'has_phone' => !empty($phone),
                ],
                'fixed_quantity_pending' => $pendingToCollect,
                'total_fixed_in_order' => (int) ($fixedItem?->quantity ?? 0),
                'address_summary' => $addressSummary,
                'maps_url' => $loc['maps_url'],
                'maps_is_exact' => $loc['maps_is_exact'],
                'delivery_zone' => $zoneLabel,
                'delivery_zone_key' => $zoneKey,
                'is_assigned_to_current_route' => $isAssignedToCurrentRoute,
                'is_assigned_to_other_route' => $isAssignedOtherRoute,
                'assigned_route_folio' => $order->deliveryRoute?->folio,
                'stop_id' => $activeStop?->id,
                'stop_number' => $activeStop?->stop_number,
                'stop_status' => $activeStop?->status,
            ];
        });

        return Inertia::render('Repartidor/Collections/Index', [
            'orders' => $formattedOrders,
            'zoneCounts' => $zoneCounts,
            'activeRoute' => $activeRoute ? [
                'id' => $activeRoute->id,
                'folio' => $activeRoute->folio,
                'status' => $activeRoute->status,
                'is_in_progress' => $activeRoute->status === DeliveryRoute::STATUS_IN_PROGRESS,
                'is_assigned' => $activeRoute->status === DeliveryRoute::STATUS_ASSIGNED,
                'is_incident' => $activeRoute->status === DeliveryRoute::STATUS_INCIDENT,
            ] : null,
        ]);
    }

    /**
     * Confirma la recolección física de botellones fijos vacíos.
     * Soporta recogida regular y recogida con pago anticipado simultáneo.
     */
    public function collectFixed(Order $order, Request $request): RedirectResponse
    {
        $operationUuid = $request->filled('client_operation_id')
            ? trim((string) $request->input('client_operation_id'))
            : null;

        try {
            $result = $this->executeCollectFixed($order, $request->all(), $request->user(), $operationUuid);

            return back()->with('success', $result['message']);
        } catch (OrderBusinessRuleException $e) {
            $errorKey = $e->getErrorKey() === 'order' ? 'order' : 'collect';

            return back()->withErrors([$errorKey => $e->getMessage()]);
        }
    }

    /**
     * Ejecuta la recolección física de envases fijos de forma atómica e idempotente.
     */
    protected function executeCollectFixed(Order $order, array $rawInput, User $user, ?string $operationUuid = null): array
    {
        if (!array_key_exists('quantity', $rawInput) && array_key_exists('collected_quantity', $rawInput)) {
            $rawInput['quantity'] = $rawInput['collected_quantity'];
        }

        $validated = Validator::make($rawInput, [
            'quantity' => ['required', 'integer', 'min:1'],
            'is_advance_payment' => ['nullable', 'boolean'],
            'cash_tendered' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'collection_notes' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $quantity = (int) $validated['quantity'];
        $isAdvance = !empty($validated['is_advance_payment']);
        $notes = $validated['notes'] ?? $validated['collection_notes'] ?? null;
        $refillPrice = $this->settingService->getCurrentRefillPrice();

        return $this->runIdempotentOfflineOperation(
            $operationUuid,
            OfflineSyncOperation::ACTION_COLLECT_FIXED,
            $order->id,
            $user,
            $validated,
            function () use ($order, $quantity, $isAdvance, $validated, $refillPrice, $user, $notes) {
                $lockedOrder = Order::with('customer')->lockForUpdate()->findOrFail($order->id);

                if ($lockedOrder->isCancelled() || $lockedOrder->isDelivered()) {
                    throw new OrderBusinessRuleException(
                        "El pedido {$lockedOrder->folio} ya se encuentra cerrado o cancelado.",
                        'collect',
                        422
                    );
                }

                if ($this->settingService->requiresConfirmedOrderForRoute() && $lockedOrder->isPending()) {
                    throw new OrderBusinessRuleException(
                        "El pedido {$lockedOrder->folio} requiere confirmación administrativa antes de recolectar.",
                        'order',
                        422
                    );
                }

                $fixedItem = $lockedOrder->items()->where('type', OrderItem::TYPE_FIXED)->lockForUpdate()->firstOrFail();
                $pendingToCollect = max(0, (int) $fixedItem->quantity - (int) $fixedItem->collected_quantity - (int) $fixedItem->cancelled_quantity);

                if ($pendingToCollect <= 0) {
                    throw new OrderBusinessRuleException(
                        'Este pedido no tiene envases fijos pendientes por recoger.',
                        'collect',
                        422
                    );
                }

                if ($quantity > $pendingToCollect) {
                    throw ValidationException::withMessages([
                        'quantity' => ["No se pueden recoger {$quantity} botellón(es). Pendientes por recoger: {$pendingToCollect}."],
                    ]);
                }

                // 1. Recolección física en custodia (sin cerrar la parada de ruta para no ocultar el pedido de Por subir / Por entregar)
                $this->custodyService->recordFixedBottlesCollected(
                    $lockedOrder,
                    $quantity,
                    $user,
                    $notes ?: ($isAdvance ? 'Recolección física con pago anticipado' : 'Recolección física en domicilio - Llevando a planta')
                );

                // 2. Si es pago anticipado, registrar cargo y pago en la misma transacción atómica
                if ($isAdvance) {
                    $exactAmount = round($quantity * $refillPrice, 2);
                    $cashTendered = isset($validated['cash_tendered']) ? (float) $validated['cash_tendered'] : $exactAmount;

                    if ($cashTendered < $exactAmount) {
                        throw new OrderBusinessRuleException(
                            "El efectivo recibido (\${$cashTendered}) es menor al total requerido (\${$exactAmount}).",
                            'cash_tendered',
                            422
                        );
                    }

                    OrderCharge::create([
                        'order_id' => $lockedOrder->id,
                        'order_item_id' => $fixedItem->id,
                        'customer_id' => $lockedOrder->customer_id,
                        'bottle_type' => OrderItem::TYPE_FIXED,
                        'quantity_delivered' => $quantity,
                        'unit_price' => $refillPrice,
                        'total_amount' => $exactAmount,
                        'paid_amount' => 0.00,
                        'status' => OrderCharge::STATUS_PENDING,
                    ]);

                    $this->debtService->recordPayment(
                        $lockedOrder->customer,
                        $cashTendered,
                        $user,
                        $lockedOrder,
                        "Pago anticipado por {$quantity} botellones fijos de 20 L",
                        $quantity
                    );

                    $totalPaid = round($quantity * $refillPrice, 2);

                    return "Se recolectaron exitosamente {$quantity} botellón(es) fijos con pago anticipado (\${$totalPaid}). En camión rumbo a Planta.";
                }

                return "Se recolectaron exitosamente {$quantity} botellón(es) fijos. En camión rumbo a Planta.";
            }
        );
    }

    /**
     * Cancela un pedido de botellones fijos antes de recoger envases o según las reglas vigentes.
     */
    public function cancelOrder(Order $order, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'El motivo de cancelación es obligatorio.',
            'reason.min' => 'El motivo debe tener al menos 5 caracteres.',
        ]);

        try {
            $this->orderService->cancelOrder($order, $request->user(), $validated['reason']);
            return back()->with('success', "Pedido {$order->folio} cancelado exitosamente.");
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        } catch (\Exception $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }
    }

    /**
     * Registra una incidencia de recogida o entrega directamente sobre un pedido (con o sin parada de ruta).
     */
    public function reportOrderIncident(Order $order, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'stage' => ['nullable', 'string', 'in:por_recoger,por_entregar'],
        ]);

        $user = $request->user();
        $stageLabel = ($validated['stage'] ?? 'por_recoger') === 'por_entregar' ? 'entrega' : 'recogida';
        $detail = trim((string) ($validated['notes'] ?? ''));
        $summary = "Incidencia en {$stageLabel}: {$validated['reason']}" . ($detail !== '' ? " — {$detail}" : '');

        \Illuminate\Support\Facades\DB::transaction(function () use ($order, $user, $summary, $validated) {
            $timestamp = now('America/Merida')->format('d/m H:i');
            $existingNotes = trim((string) $order->notes);
            $newNotes = $existingNotes !== ''
                ? "{$existingNotes}\n[{$timestamp}] {$summary}"
                : "[{$timestamp}] {$summary}";

            $order->update([
                'notes' => $newNotes,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'previous_status' => $order->status,
                'new_status' => $order->status,
                'user_id' => $user->id,
                'reason' => $summary,
                'created_at' => now(),
            ]);

            $pendingStop = RouteStop::where('order_id', $order->id)
                ->where('status', RouteStop::STATUS_PENDING)
                ->latest('id')
                ->first();

            if ($pendingStop) {
                $pendingStop->update([
                    'status' => RouteStop::STATUS_FAILED,
                    'failure_reason' => $validated['reason'],
                    'notes' => $validated['notes'] ?: $validated['reason'],
                ]);
            }
        });

        return back()->with('warning', "Incidencia guardada en el pedido {$order->folio}: {$validated['reason']}.");
    }

    /**
     * Pantalla de fijos preparados en Planta listos para cargar al camión.
     */
    public function listosParaCargar(Request $request): Response
    {
        $user = $request->user();

        $items = OrderItem::with(['order.customer.address', 'incidents'])
            ->where('type', OrderItem::TYPE_FIXED)
            ->where('prepared_quantity', '>', 0)
            ->whereHas('order', function ($q) {
                $q->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_DELIVERED]);
            })
            ->get()
            ->filter(fn (OrderItem $item) => $item->getReadyToLoadQuantity() > 0)
            ->values();

        $formattedReady = $items->map(function ($item) {
            $order = $item->order;
            $customer = $order?->customer;
            $readyQty = $item->getReadyToLoadQuantity();

            $loc = $this->formatOrderLocationData($order, 'Sin domicilio registrado');
            $addressSummary = $loc['summary'];

            $phone = $order->recipient_phone ?: $customer?->phone;

            return [
                'item_id' => $item->id,
                'order_id' => $order->id,
                'order_folio' => $order->folio,
                'customer' => [
                    'id' => $customer?->id,
                    'name' => $customer?->name,
                    'nickname' => $customer?->nickname,
                    'phone' => $phone,
                    'code' => $customer?->code,
                ],
                'address_summary' => $addressSummary,
                'delivery_zone' => $order->delivery_zone ?: 'Sin zona',
                'ready_quantity' => $readyQty,
                'prepared_total' => (int) $item->prepared_quantity,
                'loaded_quantity' => (int) $item->loaded_quantity,
            ];
        })->filter(fn ($i) => $i['ready_quantity'] > 0)->values();

        return Inertia::render('Repartidor/ReadyToLoad/Index', [
            'readyItems' => $formattedReady,
            'totalOrders' => $formattedReady->count(),
            'totalBottles' => $formattedReady->sum('ready_quantity'),
        ]);
    }

    /**
     * Confirma la carga física de botellones fijos de un pedido hacia el camión.
     */
    public function acceptTruckLoadFixed(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'difference_reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $order = Order::findOrFail($validated['order_id']);
        $item = $order->items()->where('type', OrderItem::TYPE_FIXED)->firstOrFail();
        $readyQty = $item->getReadyToLoadQuantity();
        $quantity = (int) $validated['quantity'];

        if ($quantity > $readyQty) {
            return back()->withErrors(['load' => "No se pueden cargar {$quantity} fijos. Solo hay {$readyQty} listos para cargar."]);
        }

        $notes = $validated['notes'] ?? 'Fijos llenos cargados al camión';
        if ($quantity < $readyQty && !empty($validated['difference_reason'])) {
            $notes .= " | Discrepancia: {$validated['difference_reason']}";
        }

        try {
            $this->custodyService->recordFixedBottlesLoadedOnTruck($order, $quantity, $request->user(), $notes);

            $plural = $quantity === 1 ? '1 fijo cargado' : "{$quantity} fijos cargados";
            if ($quantity < $readyQty) {
                $diff = $readyQty - $quantity;
                return back()->with('success', "{$plural}. Ya aparecen en Por entregar ({$diff} restante en Planta).");
            }

            return back()->with('success', "{$plural}. Ya aparecen en Por entregar.");
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['load' => $e->getMessage()]);
        }
    }

    /**
     * Reporta incidencia o daño de botellones fijos en Planta durante la carga.
     */
    public function reportFixedLoadIncident(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'damage_type' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $order = Order::findOrFail($validated['order_id']);
        $item = $order->items()->where('type', OrderItem::TYPE_FIXED)->firstOrFail();
        $readyQty = $item->getReadyToLoadQuantity();
        $qty = min($readyQty, (int) $validated['quantity']);

        if ($qty <= 0) {
            return back()->withErrors(['incident' => 'No hay unidades disponibles para reportar incidencia.']);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($order, $item, $qty, $validated, $request) {
            $item->increment('damaged_quantity', $qty);

            \App\Models\BottleIncident::create([
                'customer_id' => $order->customer_id,
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'reported_by_user_id' => $request->user()->id,
                'bottle_type' => OrderItem::TYPE_FIXED,
                'bottle_condition' => \App\Models\BottleCustodyMovement::CONDITION_FULL,
                'quantity' => $qty,
                'stage' => \App\Models\BottleIncident::STAGE_DELIVERY,
                'damage_type' => $validated['damage_type'],
                'status' => \App\Models\BottleIncident::STATUS_PENDING,
                'notes' => $validated['notes'] ?? "Incidencia reportada en carga en Planta ({$validated['damage_type']})",
            ]);
        });

        $plural = $qty === 1 ? '1 fijo' : "{$qty} fijos";
        return back()->with('success', "Incidencia registrada para {$plural}. Se apartó de los disponibles para cargar.");
    }

    /**
     * Confirma la carga física masiva de todos los botellones fijos listos visibles.
     */
    public function acceptAllTruckLoadFixed(Request $request): RedirectResponse
    {
        $items = OrderItem::with('order')
            ->where('type', OrderItem::TYPE_FIXED)
            ->where('prepared_quantity', '>', 0)
            ->whereHas('order', function ($q) {
                $q->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_DELIVERED]);
            })
            ->get();

        $confirmedOrders = 0;
        $confirmedBottles = 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($items, $request, &$confirmedOrders, &$confirmedBottles) {
            foreach ($items as $item) {
                $lockedItem = OrderItem::lockForUpdate()->find($item->id);
                if (!$lockedItem) {
                    continue;
                }
                $ready = $lockedItem->getReadyToLoadQuantity();
                if ($ready <= 0) {
                    continue;
                }

                $this->custodyService->recordFixedBottlesLoadedOnTruck(
                    $lockedItem->order,
                    $ready,
                    $request->user(),
                    'Carga masiva física al camión'
                );
                $confirmedOrders++;
                $confirmedBottles += $ready;
            }
        });

        return back()->with('success', "{$confirmedBottles} fijos cargados al camión ({$confirmedOrders} pedidos).");
    }

    /**
     * Confirma la entrega física de botellones fijos de 20 L al cliente con su estado de cobro.
     */
    public function deliverFixed(Order $order, Request $request): RedirectResponse
    {
        $operationUuid = $request->filled('client_operation_id')
            ? trim((string) $request->input('client_operation_id'))
            : null;

        try {
            $result = $this->executeDeliverFixed($order, $request->all(), $request->user(), $operationUuid);

            return back()->with('success', $result['message']);
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['deliver' => $e->getMessage()]);
        }
    }

    /**
     * Ejecuta la entrega física de botellones fijos de forma atómica e idempotente.
     */
    protected function executeDeliverFixed(Order $order, array $rawInput, User $user, ?string $operationUuid = null): array
    {
        $validated = $this->validateRepartoDeliveryData($rawInput);
        $delivered = (int) $validated['quantity_delivered'];
        $refillPrice = $this->settingService->getCurrentRefillPrice();

        return $this->runIdempotentOfflineOperation(
            $operationUuid,
            OfflineSyncOperation::ACTION_DELIVER_FIXED,
            $order->id,
            $user,
            $validated,
            function () use ($order, $delivered, $validated, $refillPrice, $user) {
                $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);
                if ($lockedOrder->isCancelled() || $lockedOrder->isDelivered()) {
                    throw new OrderBusinessRuleException("El pedido {$lockedOrder->folio} ya fue entregado o cancelado.", 'deliver', 422);
                }

                $item = $lockedOrder->items()->where('type', OrderItem::TYPE_FIXED)->lockForUpdate()->firstOrFail();
                $customer = Customer::lockForUpdate()->findOrFail($lockedOrder->customer_id);
                $inTruck = $item->getInTruckQuantity();

                if ($delivered > $inTruck) {
                    throw new OrderBusinessRuleException(
                        "No se pueden entregar {$delivered} botellón(es) fijo(s). Disponibles en camión: {$inTruck}.",
                        'quantity_delivered',
                        422
                    );
                }

                // 1. Movimiento de custodia de entrega
                BottleCustodyMovement::create([
                    'order_id' => $lockedOrder->id,
                    'order_item_id' => $item->id,
                    'customer_id' => $customer->id,
                    'user_id' => $user->id,
                    'movement_type' => BottleCustodyMovement::TYPE_DELIVERY_REFILL_TO_CUSTOMER,
                    'bottle_type' => OrderItem::TYPE_FIXED,
                    'bottle_condition' => BottleCustodyMovement::CONDITION_FULL,
                    'quantity' => $delivered,
                    'origin' => 'truck',
                    'destination' => 'customer',
                    'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                    'notes' => $validated['notes'] ?? 'Devolución de fijos llenos entregados al cliente',
                    'created_at' => now(),
                ]);

                $this->processRepartoDeliveryBillingAndCompletion(
                    $lockedOrder,
                    $item,
                    $customer,
                    $delivered,
                    $validated,
                    $refillPrice,
                    $user,
                    false
                );

                return "{$delivered} botellón(es) fijos entregados exitosamente al cliente.";
            }
        );
    }

    /**
     * Confirma la entrega física de botellones de cambio de 20 L bajo política estricta 1:1
     * (por cada lleno entregado se recibe 1 vacío) con el mismo flujo de cobro que Fijos.
     */
    public function deliverExchange(Order $order, Request $request): RedirectResponse
    {
        $operationUuid = $request->filled('client_operation_id')
            ? trim((string) $request->input('client_operation_id'))
            : null;

        try {
            $result = $this->executeDeliverExchange($order, $request->all(), $request->user(), $operationUuid);

            return back()->with('success', $result['message']);
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['deliver' => $e->getMessage()]);
        }
    }

    /**
     * Ejecuta la entrega física de botellones de cambio 1:1 de forma atómica e idempotente.
     */
    protected function executeDeliverExchange(Order $order, array $rawInput, User $user, ?string $operationUuid = null): array
    {
        $validated = $this->validateRepartoDeliveryData($rawInput);
        $delivered = (int) $validated['quantity_delivered'];
        $refillPrice = $this->settingService->getCurrentRefillPrice();

        return $this->runIdempotentOfflineOperation(
            $operationUuid,
            OfflineSyncOperation::ACTION_DELIVER_EXCHANGE,
            $order->id,
            $user,
            $validated,
            function () use ($order, $delivered, $validated, $refillPrice, $user) {
                $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);
                if ($lockedOrder->isCancelled() || $lockedOrder->isDelivered()) {
                    throw new OrderBusinessRuleException("El pedido {$lockedOrder->folio} ya fue entregado o cancelado.", 'deliver', 422);
                }

                $item = $lockedOrder->items()->where('type', OrderItem::TYPE_EXCHANGE)->lockForUpdate()->firstOrFail();
                $customer = Customer::lockForUpdate()->findOrFail($lockedOrder->customer_id);
                $pendingExchange = max(0, (int) $item->quantity - (int) $item->delivered_quantity - (int) $item->cancelled_quantity);

                if ($delivered > $pendingExchange) {
                    throw new OrderBusinessRuleException(
                        "No se pueden entregar {$delivered} botellón(es) de cambio. Pendientes del pedido: {$pendingExchange}.",
                        'quantity_delivered',
                        422
                    );
                }

                $driver = $this->routeService->resolveActiveDriver($user->hasRole('Repartidor') ? $user : null);

                // Política 1:1: se descuentan N llenos del camión y entran exactamente N vacíos
                $this->truckInventoryService->decrementExchangeFullForDelivery($driver, $delivered);
                $this->truckInventoryService->incrementExchangeEmptyCollected($driver, $delivered);

                BottleCustodyMovement::create([
                    'order_id' => $lockedOrder->id,
                    'order_item_id' => $item->id,
                    'customer_id' => $customer->id,
                    'user_id' => $driver->id,
                    'movement_type' => BottleCustodyMovement::TYPE_COLLECTION_EXCHANGE_EMPTY,
                    'bottle_type' => OrderItem::TYPE_EXCHANGE,
                    'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                    'quantity' => $delivered,
                    'origin' => 'customer',
                    'destination' => 'truck',
                    'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                    'notes' => 'Recolección de vacíos de cambio (1:1) al entregar',
                    'created_at' => now(),
                ]);

                BottleCustodyMovement::create([
                    'order_id' => $lockedOrder->id,
                    'order_item_id' => $item->id,
                    'customer_id' => $customer->id,
                    'user_id' => $driver->id,
                    'movement_type' => BottleCustodyMovement::TYPE_DELIVERY_REFILL_TO_CUSTOMER,
                    'bottle_type' => OrderItem::TYPE_EXCHANGE,
                    'bottle_condition' => BottleCustodyMovement::CONDITION_FULL,
                    'quantity' => $delivered,
                    'origin' => 'truck',
                    'destination' => 'customer',
                    'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                    'notes' => $validated['notes'] ?? 'Entrega de botellones de cambio llenos (1:1)',
                    'created_at' => now(),
                ]);

                $this->processRepartoDeliveryBillingAndCompletion(
                    $lockedOrder,
                    $item,
                    $customer,
                    $delivered,
                    $validated,
                    $refillPrice,
                    $user,
                    true
                );

                return "{$delivered} botellón(es) de cambio entregados exitosamente al cliente.";
            }
        );
    }

    /**
     * Valida la carga útil común de entrega y cobro desde Reparto.
     */
    protected function validateRepartoDeliveryData(array $data): array
    {
        return Validator::make($data, [
            'quantity_delivered' => ['required', 'integer', 'min:1'],
            'payment_action' => ['required', 'string', 'in:already_paid,full_cash,partial_cash,defer'],
            'cash_tendered' => ['nullable', 'numeric', 'min:0'],
            'units_paid_cash' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ])->validate();
    }

    /**
     * Garantiza ejecución atómica e idempotente para operaciones online y offline.
     */
    protected function runIdempotentOfflineOperation(
        ?string $operationUuid,
        string $actionType,
        int $orderId,
        User $user,
        array $payload,
        callable $callback
    ): array {
        $normalizedUuid = ($operationUuid !== null && $operationUuid !== '') ? $operationUuid : null;

        try {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($normalizedUuid, $actionType, $orderId, $user, $payload, $callback) {
                if ($normalizedUuid !== null) {
                    $existing = OfflineSyncOperation::where('operation_uuid', $normalizedUuid)
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {
                        return [
                            'message' => $existing->result_message ?: 'Operación ya sincronizada previamente.',
                            'idempotent_replay' => true,
                        ];
                    }
                }

                $message = $callback();

                if ($normalizedUuid !== null) {
                    $driver = $this->routeService->resolveActiveDriver($user->hasRole('Repartidor') ? $user : null);

                    OfflineSyncOperation::create([
                        'operation_uuid' => $normalizedUuid,
                        'driver_user_id' => $driver->id,
                        'action_type' => $actionType,
                        'order_id' => $orderId,
                        'payload' => $payload,
                        'status' => OfflineSyncOperation::STATUS_COMPLETED,
                        'result_message' => mb_substr((string) $message, 0, 500),
                        'processed_at' => now(),
                    ]);
                }

                return [
                    'message' => $message,
                    'idempotent_replay' => false,
                ];
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($normalizedUuid !== null) {
                $existing = OfflineSyncOperation::where('operation_uuid', $normalizedUuid)->first();
                if ($existing) {
                    return [
                        'message' => $existing->result_message ?: 'Operación ya sincronizada previamente.',
                        'idempotent_replay' => true,
                    ];
                }
            }

            throw $e;
        }
    }

    /**
     * Procesa cobros, anticipos, promoción 9+1 y cierre del ítem/pedido de forma uniforme para Fijos y Cambios.
     */
    protected function processRepartoDeliveryBillingAndCompletion(
        Order $lockedOrder,
        OrderItem $item,
        Customer $customer,
        int $delivered,
        array $validated,
        float $refillPrice,
        User $user,
        bool $isExchange
    ): void {
        $action = $validated['payment_action'];
        $previousOrderStatus = $lockedOrder->status;
        $label = $isExchange ? 'cambios' : 'fijos';

        $advancePaidBottles = (int) $lockedOrder->payments()->sum('bottles_covered_count');
        $alreadyDeliveredBefore = (int) $item->delivered_quantity;
        $coveredRemainingByAdvance = max(0, $advancePaidBottles - $alreadyDeliveredBefore);
        $unpaidBottles = max(0, $delivered - $coveredRemainingByAdvance);

        if ($action === 'already_paid') {
            if ($unpaidBottles > 0) {
                throw new OrderBusinessRuleException(
                    "Faltan {$unpaidBottles} botellón(es) por cobrar; el anticipo registrado no cubre toda esta entrega.",
                    'deliver',
                    422
                );
            }
        } elseif ($unpaidBottles > 0) {
            $unitsToCharge = $unpaidBottles;
            $promo = $this->promotionService->checkOrGenerateWeeklyPromotion($customer);
            if ($promo && $promo->isAvailable() && $unitsToCharge > 0) {
                $this->promotionService->redeemPromotion($promo, $lockedOrder, $item);
                $this->debtService->recordCharge($lockedOrder, $item, 1, $refillPrice, true);
                $unitsToCharge -= 1;
            }

            if ($unitsToCharge > 0) {
                $paidUnits = match ($action) {
                    'full_cash' => $unitsToCharge,
                    'partial_cash' => min($unitsToCharge, max(0, (int) ($validated['units_paid_cash'] ?? 0))),
                    default => 0,
                };
                $deferUnits = $unitsToCharge - $paidUnits;

                if ($deferUnits > 0 && !$this->debtService->canChargeDebt($customer, $deferUnits)) {
                    $limit = $this->settingService->getMaxPendingPaymentBottles();
                    $pending = $this->debtService->getPendingDebtBottles($customer);
                    throw new OrderBusinessRuleException(
                        "No se pueden fiar {$deferUnits} botellones. El cliente cuenta con {$pending} pendientes y el límite es {$limit}.",
                        'debt_limit',
                        422
                    );
                }

                $charge = $this->debtService->recordCharge($lockedOrder, $item, $unitsToCharge, $refillPrice, false);
                if ($paidUnits > 0) {
                    $cash = isset($validated['cash_tendered']) ? (float) $validated['cash_tendered'] : round($paidUnits * $refillPrice, 2);
                    $this->debtService->recordPayment(
                        $customer,
                        $cash,
                        $user,
                        $lockedOrder,
                        $action === 'partial_cash'
                            ? "Pago parcial de {$paidUnits} {$label} en efectivo al entregar"
                            : "Cobro de {$paidUnits} {$label} al entregar",
                        $paidUnits
                    );

                    if ($deferUnits > 0) {
                        $newPromo = $this->promotionService->checkOrGenerateWeeklyPromotion($customer);
                        if ($newPromo && $newPromo->isAvailable()) {
                            $this->promotionService->redeemPromotion($newPromo, $lockedOrder, $item);
                            $this->debtService->recordCharge($lockedOrder, $item, 1, $refillPrice, true);
                            $charge->refresh();
                            $remainingUnits = $unitsToCharge - 1;
                            $charge->update([
                                'quantity_delivered' => $remainingUnits,
                                'total_amount' => round($remainingUnits * $refillPrice, 2),
                                'status' => ($charge->paid_amount >= round($remainingUnits * $refillPrice, 2))
                                    ? OrderCharge::STATUS_PAID
                                    : OrderCharge::STATUS_PARTIALLY_PAID,
                            ]);
                        }
                    }
                }
            }
        }

        $newDelivered = $alreadyDeliveredBefore + $delivered;
        $resolvedUnits = $newDelivered + (int) $item->cancelled_quantity + (int) $item->damaged_quantity;
        $allDelivered = $resolvedUnits >= (int) $item->quantity;

        $itemUpdate = [
            'delivered_quantity' => $newDelivered,
            'unit_price' => $refillPrice,
            'status' => $allDelivered ? OrderItem::STATUS_DELIVERED : OrderItem::STATUS_OUT_FOR_DELIVERY,
        ];
        if ($isExchange) {
            $itemUpdate['collected_quantity'] = (int) $item->collected_quantity + $delivered;
        }
        $item->update($itemUpdate);

        $lockedOrder->refresh();
        $orderCompleted = true;
        foreach ($lockedOrder->items as $it) {
            $itResolved = (int) $it->delivered_quantity + (int) $it->cancelled_quantity + (int) $it->damaged_quantity;
            if ($itResolved < (int) $it->quantity) {
                $orderCompleted = false;
                break;
            }
        }

        if ($orderCompleted && !$lockedOrder->hasCollectedFixedCustody()) {
            $lockedOrder->update(['status' => Order::STATUS_DELIVERED]);
            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'previous_status' => $previousOrderStatus,
                'new_status' => Order::STATUS_DELIVERED,
                'user_id' => $user->id,
                'reason' => "Entrega de {$delivered} {$label} concluida exitosamente",
                'created_at' => now(),
            ]);

            RouteStop::where('order_id', $lockedOrder->id)
                ->where('status', RouteStop::STATUS_PENDING)
                ->update([
                    'status' => RouteStop::STATUS_COMPLETED,
                    'completed_at' => now(),
                    'notes' => "Entrega de {$label} concluida desde Reparto",
                ]);
        }
    }

    /**
     * Formatea la dirección legible y metadatos de Google Maps para las vistas de Reparto.
     *
     * @return array{summary: string, has_address: bool, maps_url: ?string, maps_is_exact: bool, has_real_street: bool}
     */
    private function formatOrderLocationData(Order $order, string $emptyFallback): array
    {
        $customer = $order->customer;
        $mapsData = CustomerAddress::resolveOrderMapsData($order);
        $summary = CustomerAddress::formatDisplayAddress(
            $order->delivery_street ?: $customer?->address?->street,
            $order->delivery_exterior_number ?: $customer?->address?->exterior_number,
            $order->delivery_neighborhood ?: $customer?->address?->neighborhood,
            $order->delivery_city ?: $customer?->address?->city,
            $order->delivery_postal_code ?: $customer?->address?->postal_code,
            false,
            $mapsData['maps_is_exact'],
            $emptyFallback
        );

        return [
            'summary' => $summary,
            'has_address' => $mapsData['has_real_street'] || $mapsData['maps_is_exact'],
            'maps_url' => $mapsData['maps_url'],
            'maps_is_exact' => $mapsData['maps_is_exact'],
            'has_real_street' => $mapsData['has_real_street'],
        ];
    }

    /**
     * Pantalla móvil "Por Entregar": Muestra pedidos de cambio y fijos preparados para devolución.
     */
    public function porEntregar(Request $request): Response
    {
        $user = $request->user();

        // 1. Inventario del camión
        $truckState = $this->truckInventoryService->getTruckInventoryState($user);
        $exchangeAvailable = (int) $truckState['truck_inventory']['exchange_full_available'];

        // 2. Ruta activa
        $activeRoute = DeliveryRoute::with('stops')
            ->where('driver_user_id', $user->id)
            ->whereIn('status', [DeliveryRoute::STATUS_IN_PROGRESS, DeliveryRoute::STATUS_INCIDENT, DeliveryRoute::STATUS_ASSIGNED])
            ->orderBy('id', 'desc')
            ->first();

        $activeRouteStopsByOrderId = $activeRoute ? $activeRoute->stops->keyBy('order_id') : collect();

        // 3. Pedidos con entregas pendientes
        $orders = Order::with([
            'customer.address',
            'customer.charges' => fn ($q) => $q->whereIn('status', [
                OrderCharge::STATUS_PENDING,
                OrderCharge::STATUS_PARTIALLY_PAID,
            ]),
            'items',
            'deliveryRoute.stops',
            'charges',
            'payments',
        ])
            ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_IN_ROUTE, Order::STATUS_IN_PROCESS])
            ->where(function ($q) {
                $q->whereHas('items', fn ($sub) => $sub->where('type', OrderItem::TYPE_EXCHANGE)->whereRaw('(quantity - delivered_quantity - cancelled_quantity) > 0'))
                  ->orWhereHas('items', fn ($sub) => $sub->where('type', OrderItem::TYPE_FIXED)->whereRaw('(loaded_quantity - delivered_quantity) > 0'));
            })
            ->orderBy('id', 'desc')
            ->get();

        $configuredZones = $this->settingService->getDeliveryZones();
        $zonesNameMap = [];
        foreach ($configuredZones as $cz) {
            $zonesNameMap[$cz['key']] = $cz['name'];
        }
        $zoneCounts = ['all' => $orders->count(), 'none' => 0];
        foreach (array_keys($zonesNameMap) as $zk) {
            $zoneCounts[$zk] = 0;
        }

        $refillPrice = $this->settingService->getCurrentRefillPrice();

        $formattedDeliveries = $orders->map(function ($order) use ($activeRoute, $activeRouteStopsByOrderId, $exchangeAvailable, &$zoneCounts, $refillPrice, $zonesNameMap) {
            $customer = $order->customer;
            $exchangeItem = $order->items->firstWhere('type', OrderItem::TYPE_EXCHANGE);
            $fixedItem = $order->items->firstWhere('type', OrderItem::TYPE_FIXED);

            $exchangeQty = max(0, (int) ($exchangeItem?->quantity ?? 0) - (int) ($exchangeItem?->delivered_quantity ?? 0) - (int) ($exchangeItem?->cancelled_quantity ?? 0));
            $fixedQty = max(0, (int) ($fixedItem?->quantity ?? 0) - (int) ($fixedItem?->delivered_quantity ?? 0) - (int) ($fixedItem?->cancelled_quantity ?? 0));
            $fixedPrepared = (int) ($fixedItem?->prepared_quantity ?? 0);
            $fixedInTruck = $fixedItem ? max(0, (int)$fixedItem->loaded_quantity - (int)$fixedItem->delivered_quantity) : 0;

            // Análisis de pagos anticipados para botellones fijos
            $advancePaidBottles = (int) $order->payments->sum('bottles_covered_count');
            $paidChargesBottles = (int) $order->charges->where('status', OrderCharge::STATUS_PAID)->sum('quantity_delivered');
            $coveredBottles = max($advancePaidBottles, $paidChargesBottles);

            $alreadyDelivered = (int) ($fixedItem?->delivered_quantity ?? 0);
            $coveredRemaining = max(0, $coveredBottles - $alreadyDelivered);
            $unpaidInTruck = max(0, $fixedInTruck - $coveredRemaining);
            $isAdvancePaid = ($fixedInTruck > 0 && $unpaidInTruck === 0);
            $unpaidAmount = round($unpaidInTruck * $refillPrice, 2);

            // Ubicación
            $loc = $this->formatOrderLocationData($order, 'Sin domicilio registrado');
            $addressSummary = $loc['summary'];

            // Normalización de zona dinámica
            $rawZone = $order->delivery_zone ?: $customer?->address?->delivery_zone;
            $zoneKey = $this->settingService->normalizeDeliveryZoneKey($rawZone);
            $zoneLabel = $zoneKey !== 'none' ? ($zonesNameMap[$zoneKey] ?? $zoneKey) : 'Sin zona';

            if (isset($zoneCounts[$zoneKey])) {
                $zoneCounts[$zoneKey]++;
            } else {
                $zoneCounts['none']++;
            }

            // Semáforo de deuda
            $trafficLight = $customer ? $this->debtService->getTrafficLight($customer) : null;

            // Evaluación de disponibilidad y bloqueos
            $isBlocked = false;
            $blockReason = null;

            if ($exchangeQty > 0 && $exchangeAvailable < $exchangeQty) {
                $isBlocked = true;
                $blockReason = "Falta carga en camión: Requiere {$exchangeQty} garrafón(es) de cambio, pero hay {$exchangeAvailable} disponibles.";
            }

            if ($fixedQty > 0 && $fixedInTruck === 0) {
                $isBlocked = true;
                $blockReason = "Pendiente de cargar en camión: {$fixedQty} fijos del cliente aún no han sido cargados y aceptados en 'Listos para cargar'.";
            }

            $activeStop = $activeRouteStopsByOrderId->get($order->id);
            $isAssignedToCurrentRoute = $activeStop !== null;

            $phone = $order->recipient_phone ?: $customer?->phone;

            return [
                'id' => $order->id,
                'folio' => $order->folio,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'customer' => [
                    'id' => $customer?->id,
                    'code' => $customer?->code ?? "CLI-{$customer?->id}",
                    'name' => $customer?->name,
                    'nickname' => $customer?->nickname,
                    'phone' => $phone,
                    'has_phone' => !empty($phone),
                ],
                'fixed_item_id' => $fixedItem?->id,
                'exchange_quantity' => $exchangeQty,
                'fixed_quantity' => $fixedQty,
                'fixed_prepared' => $fixedPrepared,
                'fixed_in_truck' => $fixedInTruck,
                'quantity_to_deliver' => $fixedInTruck > 0 ? $fixedInTruck : ($exchangeQty + $fixedQty),
                'total_bottles_to_deliver' => $exchangeQty + $fixedQty,
                'is_advance_paid' => $isAdvancePaid,
                'advance_paid_bottles' => $coveredRemaining,
                'unpaid_bottles' => $unpaidInTruck,
                'unpaid_amount' => $unpaidAmount,
                'unit_price' => $refillPrice,
                'address_summary' => $addressSummary,
                'maps_url' => $loc['maps_url'],
                'maps_is_exact' => $loc['maps_is_exact'],
                'delivery_zone' => $zoneLabel,
                'delivery_zone_key' => $zoneKey,
                'traffic_light' => $trafficLight,
                'is_blocked' => $isBlocked,
                'block_reason' => $blockReason,
                'is_assigned_to_current_route' => $isAssignedToCurrentRoute,
                'stop_id' => $activeStop?->id,
                'stop_number' => $activeStop?->stop_number,
                'stop_status' => $activeStop?->status,
            ];
        });

        return Inertia::render('Repartidor/Deliveries/Index', [
            'deliveries' => $formattedDeliveries,
            'zoneCounts' => $zoneCounts,
            'truckExchangeAvailable' => $exchangeAvailable,
            'activeRoute' => $activeRoute ? [
                'id' => $activeRoute->id,
                'folio' => $activeRoute->folio,
                'status' => $activeRoute->status,
                'is_in_progress' => $activeRoute->status === DeliveryRoute::STATUS_IN_PROGRESS,
                'is_assigned' => $activeRoute->status === DeliveryRoute::STATUS_ASSIGNED,
                'is_incident' => $activeRoute->status === DeliveryRoute::STATUS_INCIDENT,
            ] : null,
        ]);
    }

    /**
     * Pantalla móvil "Cobrar Pendientes": Acceso independiente para liquidar saldos de clientes.
     */
    public function cobrarPendientes(Request $request): Response
    {
        $searchTerm = trim((string) $request->query('q', $request->query('search', '')));

        $customersQuery = Customer::query()
            ->whereHas('charges', function ($q) {
                $q->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID]);
            })
            ->with(['charges' => function ($q) {
                $q->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
                    ->with('order:id,folio')
                    ->orderBy('created_at', 'asc');
            }, 'address']);

        if (!empty($searchTerm)) {
            $customersQuery->where(function ($q) use ($searchTerm) {
                $q->where('code', 'like', "%{$searchTerm}%")
                  ->orWhere('name', 'like', "%{$searchTerm}%")
                  ->orWhere('nickname', 'like', "%{$searchTerm}%")
                  ->orWhere('phone', 'like', "%{$searchTerm}%");
            });
        }

        $customersWithDebt = $customersQuery
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Customer $cust) => $this->debtService->formatCustomerDebtRecord($cust, $this->promotionService));

        $selectedCustomerId = $request->query('customer_id');
        $selectedCustomer = null;
        if ($selectedCustomerId) {
            $selectedCustomer = $customersWithDebt->getCollection()->firstWhere('id', (int) $selectedCustomerId);
            if (!$selectedCustomer) {
                $single = Customer::with(['charges' => function ($q) {
                    $q->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
                        ->with('order:id,folio')
                        ->orderBy('created_at', 'asc');
                }])->find($selectedCustomerId);

                if ($single) {
                    $selectedCustomer = $this->debtService->formatCustomerDebtRecord($single, $this->promotionService);
                }
            }
        }

        return Inertia::render('Repartidor/Debt/Index', [
            'customersWithDebt' => $customersWithDebt,
            'selectedCustomer' => $selectedCustomer,
            'searchTerm' => $searchTerm,
        ]);
    }

    /**
     * Inicia explícitamente el recorrido del repartidor único activo.
     */
    public function startTodayRoute(Request $request): RedirectResponse
    {
        try {
            $route = $this->routeService->startOrCreateSoleDriverRoute($request->user());
            return redirect()->route('repartidor.route.index')->with('success', "¡Jornada de reparto iniciada con la hoja de ruta {$route->folio}!");
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['route' => $e->getMessage()]);
        }
    }

    /**
     * Pantalla unificada: REPARTO
     * Reúne las pestañas operativas (por_recoger, por_recoger_planta, por_entregar)
     * y el filtrado por zonas en una sola vista móvil optimizada.
     */
    public function reparto(Request $request): Response
    {
        return Inertia::render(
            'Repartidor/Reparto/Index',
            $this->repartoBoardService->buildRepartoProps(
                $request->user(),
                (string) $request->query('tab', 'por_recoger'),
                (string) $request->query('zone', 'all')
            )
        );
    }

    /**
     * Renueva token CSRF y entrega el último snapshot operativo de Reparto para modo offline.
     */
    public function offlineSyncState(Request $request): JsonResponse
    {
        $board = $this->repartoBoardService->buildRepartoProps(
            $request->user(),
            'por_recoger',
            'all'
        );

        return response()->json([
            'csrf_token' => csrf_token(),
            'offlineSnapshot' => $board['offlineSnapshot'],
            'tabCounts' => $board['tabCounts'],
            'truckState' => $board['truckState'],
        ]);
    }

    /**
     * Sincroniza en orden FIFO operaciones de recogida y entrega realizadas sin internet.
     */
    public function syncOfflineOperations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'operations' => ['required', 'array', 'min:1', 'max:50'],
            'operations.*.operation_uuid' => ['required', 'string', 'max:64'],
            'operations.*.action_type' => ['required', 'string', 'in:collect_fixed,deliver_fixed,deliver_exchange'],
            'operations.*.order_id' => ['required', 'integer'],
            'operations.*.payload' => ['required', 'array'],
        ]);

        $user = $request->user();
        $results = [];

        foreach ($validated['operations'] as $op) {
            $uuid = trim((string) $op['operation_uuid']);
            $actionType = (string) $op['action_type'];
            $orderId = (int) $op['order_id'];
            $payload = (array) $op['payload'];

            $order = Order::find($orderId);
            if (!$order) {
                $results[] = [
                    'operation_uuid' => $uuid,
                    'order_id' => $orderId,
                    'action_type' => $actionType,
                    'status' => 'conflict',
                    'idempotent_replay' => false,
                    'message' => null,
                    'error_message' => 'El pedido ya no existe en el sistema.',
                ];
                continue;
            }

            try {
                $execResult = match ($actionType) {
                    OfflineSyncOperation::ACTION_COLLECT_FIXED => $this->executeCollectFixed($order, $payload, $user, $uuid),
                    OfflineSyncOperation::ACTION_DELIVER_FIXED => $this->executeDeliverFixed($order, $payload, $user, $uuid),
                    OfflineSyncOperation::ACTION_DELIVER_EXCHANGE => $this->executeDeliverExchange($order, $payload, $user, $uuid),
                };

                $results[] = [
                    'operation_uuid' => $uuid,
                    'order_id' => $orderId,
                    'action_type' => $actionType,
                    'status' => 'synced',
                    'idempotent_replay' => (bool) ($execResult['idempotent_replay'] ?? false),
                    'message' => $execResult['message'] ?? 'Operación sincronizada.',
                    'error_message' => null,
                ];
            } catch (OrderBusinessRuleException $e) {
                $results[] = [
                    'operation_uuid' => $uuid,
                    'order_id' => $orderId,
                    'action_type' => $actionType,
                    'status' => 'conflict',
                    'idempotent_replay' => false,
                    'message' => null,
                    'error_message' => $e->getMessage(),
                ];
            } catch (ValidationException $e) {
                $firstError = collect($e->errors())->flatten()->first() ?: 'Datos inválidos para sincronizar este pedido.';
                $results[] = [
                    'operation_uuid' => $uuid,
                    'order_id' => $orderId,
                    'action_type' => $actionType,
                    'status' => 'conflict',
                    'idempotent_replay' => false,
                    'message' => null,
                    'error_message' => $firstError,
                ];
            } catch (ModelNotFoundException $e) {
                $results[] = [
                    'operation_uuid' => $uuid,
                    'order_id' => $orderId,
                    'action_type' => $actionType,
                    'status' => 'conflict',
                    'idempotent_replay' => false,
                    'message' => null,
                    'error_message' => 'El pedido no tiene registros válidos para completar esta operación.',
                ];
            }
        }

        $board = $this->repartoBoardService->buildRepartoProps($user, 'por_recoger', 'all');

        return response()->json([
            'results' => $results,
            'offlineSnapshot' => $board['offlineSnapshot'],
            'tabCounts' => $board['tabCounts'],
            'truckState' => $board['truckState'],
        ]);
    }

    /**
     * Incorpora un pedido disponible a la ruta activa del repartidor.
     */
    public function addToRoute(Order $order, Request $request): RedirectResponse
    {
        $user = $request->user();
        $driver = $this->routeService->resolveActiveDriver($user->hasRole('Repartidor') ? $user : null);

        $activeRoute = DeliveryRoute::where('driver_user_id', $driver->id)
            ->whereIn('status', [DeliveryRoute::STATUS_ASSIGNED, DeliveryRoute::STATUS_IN_PROGRESS])
            ->orderBy('id', 'desc')
            ->first();

        if (!$activeRoute) {
            try {
                // Solo crea el contenedor operativo del día sin arrastrar ni bloquear los demás pedidos pendientes.
                $activeRoute = $this->routeService->startOrCreateSoleDriverRoute($user, false);
            } catch (OrderBusinessRuleException $e) {
                return back()->withErrors(['route' => $e->getMessage()]);
            }
        }

        try {
            $this->routeService->addOrderToActiveRoute($activeRoute, $order, $user);
            return back()->with('success', "Pedido {$order->folio} incorporado a tu ruta activa ({$activeRoute->folio}).");
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['route' => $e->getMessage()]);
        }
    }

    /**
     * Atiende directamente un pedido: si la ruta activa existe y está en curso,
     * auto-incorpora el pedido y redirige inmediatamente a la pantalla táctil de atención de parada.
     */
    public function serveOrder(Order $order, Request $request): RedirectResponse
    {
        $user = $request->user();
        $driver = $this->routeService->resolveActiveDriver($user->hasRole('Repartidor') ? $user : null);

        $activeRoute = DeliveryRoute::where('driver_user_id', $driver->id)
            ->whereIn('status', [DeliveryRoute::STATUS_ASSIGNED, DeliveryRoute::STATUS_IN_PROGRESS, DeliveryRoute::STATUS_INCIDENT])
            ->orderBy('id', 'desc')
            ->first();

        if (!$activeRoute) {
            try {
                // Solo crea el contenedor operativo del día sin arrastrar ni bloquear los demás pedidos pendientes.
                $activeRoute = $this->routeService->startOrCreateSoleDriverRoute($user, false);
            } catch (OrderBusinessRuleException $e) {
                return back()->withErrors(['route' => $e->getMessage()]);
            }
        }

        if ($activeRoute->status === DeliveryRoute::STATUS_INCIDENT) {
            return back()->withErrors(['stop' => 'La ruta se encuentra en pausa por avería mecánica. Reanúdala para atender pedidos.']);
        }

        if ($activeRoute->status === DeliveryRoute::STATUS_ASSIGNED) {
            $activeRoute = $this->routeService->startRoute($activeRoute, $user);
        }

        try {
            $stop = $this->routeService->addOrderToActiveRoute($activeRoute, $order, $user);
            $redirectParams = ['stop' => $stop->id];
            if ($request->filled('tab')) {
                $redirectParams['return_tab'] = $request->input('tab');
            }
            if ($request->filled('zone')) {
                $redirectParams['return_zone'] = $request->input('zone');
            }
            return redirect()->route('repartidor.stops.serve', $redirectParams);
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['stop' => $e->getMessage()]);
        }
    }
}
