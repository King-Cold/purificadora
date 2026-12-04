<?php

namespace App\Services\Repartidor;

use App\Models\BottleCustodyMovement;
use App\Models\CustomerAddress;
use App\Models\DeliveryRoute;
use App\Models\Order;
use App\Models\OrderCharge;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\RouteStop;
use App\Models\User;
use App\Services\DebtAndCreditService;
use App\Services\DeliveryRouteService;
use App\Services\SettingService;
use App\Services\StoreScheduleService;
use App\Services\TruckInventoryService;
use App\Support\BusinessDate;
use Carbon\Carbon;

/**
 * Construye los payloads de consulta para los tableros operativos del Repartidor
 * (Dashboard de jornada y tablero unificado Reparto).
 */
class RepartoBoardService
{
    public function __construct(
        protected DeliveryRouteService $routeService,
        protected DebtAndCreditService $debtService,
        protected TruckInventoryService $truckInventoryService,
        protected SettingService $settingService,
        protected StoreScheduleService $scheduleService
    ) {}

    public function buildDashboardProps(User $actor, mixed $selectedRouteId = null): array
    {
        $driver = $actor;
        if (!$actor->hasRole('Repartidor')) {
            try {
                $driver = $this->routeService->resolveSoleActiveDriver();
            } catch (\Throwable) {
                $driver = $actor;
            }
        }

        $allDriverRoutes = DeliveryRoute::with([
            'stops' => fn ($q) => $q->orderBy('stop_number', 'asc')->with([
                'order.customer',
                'order.items',
            ]),
        ])
            ->where('driver_user_id', $driver->id)
            ->orderBy('id', 'desc')
            ->get();

        $activeRouteModel = $allDriverRoutes->first(function ($r) {
            return in_array($r->status, [
                DeliveryRoute::STATUS_IN_PROGRESS,
                DeliveryRoute::STATUS_INCIDENT,
                DeliveryRoute::STATUS_ASSIGNED,
            ], true);
        }) ?? $allDriverRoutes->first();

        if ($selectedRouteId) {
            $matched = $allDriverRoutes->firstWhere('id', (int) $selectedRouteId);
            if ($matched) {
                $activeRouteModel = $matched;
            }
        }

        $availableRoutes = $allDriverRoutes->map(fn ($r) => [
            'id' => $r->id,
            'folio' => $r->folio,
            'date' => $r->date?->format('d/m/Y'),
            'status' => $r->status,
            'status_label' => match ($r->status) {
                DeliveryRoute::STATUS_ASSIGNED => 'Asignada',
                DeliveryRoute::STATUS_IN_PROGRESS => 'En curso',
                DeliveryRoute::STATUS_INCIDENT => 'Avería / En pausa',
                DeliveryRoute::STATUS_COMPLETED => 'Completada',
                default => ucfirst($r->status),
            },
            'total_stops' => $r->stops->count(),
            'is_active' => in_array($r->status, [
                DeliveryRoute::STATUS_ASSIGNED,
                DeliveryRoute::STATUS_IN_PROGRESS,
                DeliveryRoute::STATUS_INCIDENT,
            ], true),
        ])->values()->all();

        $formattedActiveRoute = null;
        if ($activeRouteModel) {
            $stops = $activeRouteModel->stops;
            $configuredZones = $this->settingService->getDeliveryZones();

            $zonesSummary = [[
                'key' => 'all',
                'label' => 'Todas las zonas',
                'total_stops' => $stops->count(),
                'pending_stops' => $stops->where('status', RouteStop::STATUS_PENDING)->count(),
                'completed_stops' => $stops->where('status', RouteStop::STATUS_COMPLETED)->count(),
                'failed_stops' => $stops->where('status', RouteStop::STATUS_FAILED)->count(),
            ]];

            foreach ($configuredZones as $zone) {
                $zKey = $zone['key'];
                $zLabel = $zone['name'];
                $zStops = $stops->filter(function ($stop) use ($zKey) {
                    return $this->settingService->normalizeDeliveryZoneKey($stop->order?->delivery_zone) === $zKey;
                });
                if ($zStops->count() > 0) {
                    $zonesSummary[] = [
                        'key' => $zKey,
                        'label' => "Zona {$zLabel}",
                        'total_stops' => $zStops->count(),
                        'pending_stops' => $zStops->where('status', RouteStop::STATUS_PENDING)->count(),
                        'completed_stops' => $zStops->where('status', RouteStop::STATUS_COMPLETED)->count(),
                        'failed_stops' => $zStops->where('status', RouteStop::STATUS_FAILED)->count(),
                    ];
                }
            }

            $noneStops = $stops->filter(fn ($s) => $this->settingService->normalizeDeliveryZoneKey($s->order?->delivery_zone) === 'none');
            if ($noneStops->count() > 0) {
                $zonesSummary[] = [
                    'key' => 'none',
                    'label' => 'Sin zona asignada',
                    'total_stops' => $noneStops->count(),
                    'pending_stops' => $noneStops->where('status', RouteStop::STATUS_PENDING)->count(),
                    'completed_stops' => $noneStops->where('status', RouteStop::STATUS_COMPLETED)->count(),
                    'failed_stops' => $noneStops->where('status', RouteStop::STATUS_FAILED)->count(),
                ];
            }

            $formattedActiveRoute = [
                'id' => $activeRouteModel->id,
                'folio' => $activeRouteModel->folio,
                'date' => $activeRouteModel->date?->format('d/m/Y'),
                'status' => $activeRouteModel->status,
                'status_label' => match ($activeRouteModel->status) {
                    DeliveryRoute::STATUS_ASSIGNED => 'Asignada (Pendiente de inicio)',
                    DeliveryRoute::STATUS_IN_PROGRESS => 'En curso',
                    DeliveryRoute::STATUS_INCIDENT => 'Avería / Incidencia en pausa',
                    DeliveryRoute::STATUS_COMPLETED => 'Completada',
                    default => ucfirst($activeRouteModel->status),
                },
                'notes' => $activeRouteModel->notes,
                'started_at' => $activeRouteModel->started_at?->copy()->setTimezone(BusinessDate::TIMEZONE)->format('H:i'),
                'total_stops' => $stops->count(),
                'pending_stops_count' => $stops->where('status', RouteStop::STATUS_PENDING)->count(),
                'completed_stops_count' => $stops->where('status', RouteStop::STATUS_COMPLETED)->count(),
                'failed_stops_count' => $stops->where('status', RouteStop::STATUS_FAILED)->count(),
                'zones' => $zonesSummary,
                'is_in_progress' => $activeRouteModel->status === DeliveryRoute::STATUS_IN_PROGRESS,
                'is_assigned' => $activeRouteModel->status === DeliveryRoute::STATUS_ASSIGNED,
                'is_incident' => $activeRouteModel->status === DeliveryRoute::STATUS_INCIDENT,
                'is_completed' => $activeRouteModel->status === DeliveryRoute::STATUS_COMPLETED,
            ];
        }

        $truckState = $this->truckInventoryService->getTruckInventoryState($driver);

        $fixedCustody = [];
        $totalFixedInTruck = 0;
        foreach ($truckState['fixed_by_customer'] ?? [] as $custCustody) {
            $emptyQty = (int) ($custCustody['fixed_empty_collected'] ?? 0);
            $fullQty = (int) ($custCustody['fixed_full_to_deliver'] ?? 0);
            if ($emptyQty > 0 || $fullQty > 0) {
                $totalFixedInTruck += ($emptyQty + $fullQty);
                $fixedCustody[] = [
                    'customer_id' => $custCustody['customer_id'],
                    'customer_name' => $custCustody['customer_name'],
                    'customer_nickname' => $custCustody['customer_nickname'],
                    'empty_collected' => $emptyQty,
                    'full_to_deliver' => $fullQty,
                    'total_bottles' => $emptyQty + $fullQty,
                ];
            }
        }

        Carbon::setLocale('es');
        $now = BusinessDate::now();
        $formattedDate = ucfirst($now->translatedFormat('l, j \d\e F \d\e Y'));
        [$todayStartUtc, $todayEndUtc] = BusinessDate::dayBoundsUtc($now);

        $receptionStatus = $this->scheduleService->checkOrderReception($now);
        $scheduleSummary = $this->scheduleService->getScheduleSummary();

        $activeStatuses = $this->settingService->requiresConfirmedOrderForRoute()
            ? [Order::STATUS_CONFIRMED, Order::STATUS_IN_ROUTE, Order::STATUS_IN_PROCESS]
            : [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_IN_ROUTE, Order::STATUS_IN_PROCESS];

        $collectionsCount = Order::whereIn('status', $activeStatuses)
            ->whereHas('items', fn ($q) => $q->where('type', OrderItem::TYPE_FIXED)->whereRaw('(quantity - collected_quantity - cancelled_quantity) > 0'))
            ->count();

        $readyInPlantCount = Order::whereIn('status', $activeStatuses)
            ->with(['items' => fn ($q) => $q->where('type', OrderItem::TYPE_FIXED)])
            ->whereHas('items', fn ($q) => $q->where('type', OrderItem::TYPE_FIXED)->where('prepared_quantity', '>', 0))
            ->get()
            ->filter(function (Order $ord) {
                $fixed = $ord->items->firstWhere('type', OrderItem::TYPE_FIXED);
                return $fixed && $fixed->getReadyToLoadQuantity() > 0;
            })
            ->count();

        $deliveriesCount = Order::whereIn('status', $activeStatuses)
            ->where(function ($q) {
                $q->whereHas('items', fn ($sub) => $sub->where('type', OrderItem::TYPE_EXCHANGE)->whereRaw('(quantity - delivered_quantity - cancelled_quantity) > 0'))
                    ->orWhereHas('items', fn ($sub) => $sub->where('type', OrderItem::TYPE_FIXED)->whereRaw('(loaded_quantity - delivered_quantity) > 0'));
            })
            ->count();

        // Resumen vivo de pedidos pendientes por zona (sin depender de hoja de ruta formal)
        $configuredZones = $this->settingService->getDeliveryZones();
        $activeOrdersForZones = Order::with(['customer.address', 'items'])
            ->whereIn('status', $activeStatuses)
            ->get()
            ->filter(function (Order $ord) {
                $exchange = $ord->items->firstWhere('type', OrderItem::TYPE_EXCHANGE);
                $fixed = $ord->items->firstWhere('type', OrderItem::TYPE_FIXED);
                $hasExchange = $exchange && ((int) $exchange->quantity - (int) $exchange->delivered_quantity - (int) $exchange->cancelled_quantity) > 0;
                $hasFixedPending = $fixed && (
                    ((int) $fixed->quantity - (int) $fixed->collected_quantity - (int) $fixed->cancelled_quantity) > 0 ||
                    $fixed->getReadyToLoadQuantity() > 0 ||
                    $fixed->getInTruckQuantity() > 0
                );
                return $hasExchange || $hasFixedPending;
            });

        $pendingByZone = [];
        foreach ($configuredZones as $zone) {
            $zKey = $zone['key'];
            $zLabel = $zone['name'];
            $countInZone = $activeOrdersForZones->filter(function (Order $ord) use ($zKey) {
                $raw = $ord->delivery_zone ?: ($ord->customer?->address?->delivery_zone ?? '');
                return $this->settingService->normalizeDeliveryZoneKey($raw) === $zKey;
            })->count();

            if ($countInZone > 0) {
                $pendingByZone[] = [
                    'key' => $zKey,
                    'label' => $zLabel,
                    'pending' => $countInZone,
                ];
            }
        }
        $noZonePendingCount = $activeOrdersForZones->filter(function (Order $ord) {
            $raw = $ord->delivery_zone ?: ($ord->customer?->address?->delivery_zone ?? '');
            return $this->settingService->normalizeDeliveryZoneKey($raw) === 'none';
        })->count();
        if ($noZonePendingCount > 0) {
            $pendingByZone[] = [
                'key' => 'none',
                'label' => 'Sin zona',
                'pending' => $noZonePendingCount,
            ];
        }

        $pendingDebtCount = OrderCharge::whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
            ->distinct('customer_id')
            ->count('customer_id');

        $pendingReceivableAmount = round((float) (OrderCharge::whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as balance')
            ->value('balance') ?? 0), 2);

        $deliveredTodayCount = Order::where('status', Order::STATUS_DELIVERED)
            ->whereBetween('updated_at', [$todayStartUtc, $todayEndUtc])
            ->count();

        $collectedTodayAmount = round((float) OrderPayment::whereBetween('created_at', [$todayStartUtc, $todayEndUtc])->sum('amount'), 2);
        $pendingTransfersCount = count($truckState['pending_transfers'] ?? []);

        return [
            'driver' => [
                'id' => $driver->id,
                'name' => $driver->name,
            ],
            'formattedDate' => $formattedDate,
            'meta' => [
                'is_store_open' => (bool) ($receptionStatus['open'] ?? false),
                'schedule_hours' => $scheduleSummary['formatted_hours'] ?? '07:00 – 19:00',
            ],
            'activeRoute' => $formattedActiveRoute,
            'availableRoutes' => $availableRoutes,
            'counters' => [
                'por_recoger' => $collectionsCount,
                'por_subir' => $readyInPlantCount,
                'por_entregar' => $deliveriesCount,
                'cobrar_pendientes' => $pendingDebtCount,
                'transferencias_pendientes' => $pendingTransfersCount,
            ],
            'pendingByZone' => $pendingByZone,
            'todaySummary' => [
                'delivered_orders' => $deliveredTodayCount,
                'collected_amount' => $collectedTodayAmount,
                'pending_receivable_amount' => $pendingReceivableAmount,
            ],
            'truckInventory' => [
                'exchange_full_available' => (int) $truckState['truck_inventory']['exchange_full_available'],
                'exchange_empty_collected' => (int) $truckState['truck_inventory']['exchange_empty_collected'],
                'total_fixed_in_truck' => $totalFixedInTruck,
                'fixed_custody' => $fixedCustody,
                'pending_transfers_count' => $pendingTransfersCount,
            ],
        ];
    }

    public function buildRepartoProps(User $actor, string $activeTab, string $activeZone): array
    {
        if (!in_array($activeTab, ['por_recoger', 'por_recoger_planta', 'por_entregar'], true)) {
            $activeTab = 'por_recoger';
        }

        $configuredZones = $this->settingService->getDeliveryZones();
        $validZoneKeys = array_column($configuredZones, 'key');

        if (!in_array($activeZone, array_merge(['all', 'none'], $validZoneKeys), true)) {
            $activeZone = 'all';
        }

        $driver = $this->routeService->resolveActiveDriver($actor->hasRole('Repartidor') ? $actor : null);

        $activeRoute = DeliveryRoute::with([
            'stops' => fn ($q) => $q->orderBy('stop_number', 'asc')->with([
                'order.customer',
                'order.items',
                'order.charges',
            ]),
        ])
            ->where('driver_user_id', $driver->id)
            ->whereIn('status', [
                DeliveryRoute::STATUS_ASSIGNED,
                DeliveryRoute::STATUS_IN_PROGRESS,
                DeliveryRoute::STATUS_INCIDENT,
            ])
            ->orderBy('id', 'desc')
            ->first();

        $completedTodayRoute = null;
        if (!$activeRoute) {
            $completedTodayRoute = DeliveryRoute::with([
                'stops' => fn ($q) => $q->orderBy('stop_number', 'asc')->with([
                    'order.customer',
                    'order.items',
                ]),
            ])
                ->where('driver_user_id', $driver->id)
                ->where('status', DeliveryRoute::STATUS_COMPLETED)
                ->whereDate('date', BusinessDate::todayString())
                ->orderBy('id', 'desc')
                ->first();
        }

        $journeyStatus = 'sin_iniciar';
        $journeyStatusLabel = 'Sin iniciar';
        if ($activeRoute) {
            if ($activeRoute->status === DeliveryRoute::STATUS_IN_PROGRESS) {
                $journeyStatus = 'en_ruta';
                $journeyStatusLabel = 'En ruta';
            } elseif ($activeRoute->status === DeliveryRoute::STATUS_INCIDENT) {
                $journeyStatus = 'detenida';
                $journeyStatusLabel = 'Detenida por avería';
            } elseif ($activeRoute->status === DeliveryRoute::STATUS_ASSIGNED) {
                $journeyStatus = 'sin_iniciar';
                $journeyStatusLabel = 'Ruta asignada (lista para iniciar)';
            }
        } elseif ($completedTodayRoute) {
            $journeyStatus = 'cerrada';
            $journeyStatusLabel = 'Jornada cerrada';
        }

        $truckState = $this->truckInventoryService->getTruckInventoryState($driver);
        $exchangeAvailable = (int) ($truckState['truck_inventory']['exchange_full_available'] ?? $truckState['exchange_full_available'] ?? 0);
        $exchangeEmpty = (int) ($truckState['truck_inventory']['exchange_empty_collected'] ?? $truckState['exchange_empty_collected'] ?? 0);
        $fixedTransporting = (int) ($truckState['truck_inventory']['fixed_empty_collected_total'] ?? $truckState['fixed_transporting_to_plant'] ?? 0);

        $pendingStopMap = $activeRoute ? $activeRoute->stops->where('status', RouteStop::STATUS_PENDING)->keyBy('order_id') : collect();

        $allowedStatuses = $this->settingService->requiresConfirmedOrderForRoute()
            ? [Order::STATUS_CONFIRMED, Order::STATUS_IN_PROCESS, Order::STATUS_IN_ROUTE]
            : [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_IN_PROCESS, Order::STATUS_IN_ROUTE];

        $allOrders = Order::with([
            'customer.address',
            'customer.charges' => fn ($q) => $q->whereIn('status', [
                OrderCharge::STATUS_PENDING,
                OrderCharge::STATUS_PARTIALLY_PAID,
            ]),
            'items.incidents',
            'charges',
            'payments',
        ])
            ->whereIn('status', $allowedStatuses)
            ->orderBy('id', 'asc')
            ->get();

        $refillPrice = $this->settingService->getCurrentRefillPrice();
        $customerIds = $allOrders->pluck('customer_id')->filter()->unique()->values()->all();

        $loadedFixedByCustomer = $this->sumFixedMovementsByCustomer($customerIds, BottleCustodyMovement::TYPE_TRUCK_LOAD_FIXED, 'destination', 'truck', [
            BottleCustodyMovement::STATUS_ACCEPTED,
            BottleCustodyMovement::STATUS_ACCEPTED_WITH_DISCREPANCY,
        ]);
        $deliveredFixedByCustomer = $this->sumFixedMovementsByCustomer($customerIds, BottleCustodyMovement::TYPE_DELIVERY_REFILL_TO_CUSTOMER, 'origin', 'truck', [
            BottleCustodyMovement::STATUS_ACCEPTED,
            BottleCustodyMovement::STATUS_ACCEPTED_WITH_DISCREPANCY,
        ]);
        $proposedFixedByCustomer = $this->sumFixedMovementsByCustomer($customerIds, BottleCustodyMovement::TYPE_TRUCK_LOAD_FIXED, 'destination', 'truck', [
            BottleCustodyMovement::STATUS_PROPOSED,
        ]);

        $mapOrderZone = function (Order $order) {
            $raw = $order->delivery_zone ?: ($order->customer?->address?->delivery_zone ?? '');
            return $this->settingService->normalizeDeliveryZoneKey($raw);
        };

        $zonesMap = $this->settingService->getDeliveryZonesMap();
        $formatOrderCard = function (Order $order, ?RouteStop $stop = null) use (
            $mapOrderZone,
            $zonesMap,
            $exchangeAvailable,
            $loadedFixedByCustomer,
            $deliveredFixedByCustomer,
            $proposedFixedByCustomer,
            $refillPrice
        ) {
            $customer = $order->customer;
            $exchangeItem = $order->items->firstWhere('type', OrderItem::TYPE_EXCHANGE);
            $fixedItem = $order->items->firstWhere('type', OrderItem::TYPE_FIXED);

            $exchangeQty = (int) ($exchangeItem?->quantity ?? 0);
            $exchangeDelivered = (int) ($exchangeItem?->delivered_quantity ?? 0);
            $exchangeCancelled = (int) ($exchangeItem?->cancelled_quantity ?? 0);
            $exchangePending = max(0, $exchangeQty - $exchangeDelivered - $exchangeCancelled);

            $fixedQty = (int) ($fixedItem?->quantity ?? 0);
            $fixedCollected = (int) ($fixedItem?->collected_quantity ?? 0);
            $fixedCancelled = (int) ($fixedItem?->cancelled_quantity ?? 0);
            $fixedDamaged = (int) ($fixedItem?->damaged_quantity ?? 0);
            $fixedPrepared = (int) ($fixedItem?->prepared_quantity ?? 0);
            $fixedDelivered = (int) ($fixedItem?->delivered_quantity ?? 0);
            $fixedToCollect = max(0, $fixedQty - $fixedCollected - $fixedCancelled);
            $fixedEffectiveTarget = max(0, $fixedQty - $fixedCancelled - $fixedDamaged);
            $fixedToDeliver = max(0, min($fixedEffectiveTarget, $fixedPrepared) - $fixedDelivered);

            $customerId = $order->customer_id;
            $custLoaded = (int) ($loadedFixedByCustomer[$customerId] ?? 0);
            $custDelivered = (int) ($deliveredFixedByCustomer[$customerId] ?? 0);
            $fixedAvailableOnTruck = max(0, $custLoaded - $custDelivered);
            $fixedProposedOnTruck = (int) ($proposedFixedByCustomer[$customerId] ?? 0);

            $fixedInTruck = $fixedItem ? $fixedItem->getInTruckQuantity() : 0;
            if ($fixedInTruck === 0 && $fixedItem && (int) $fixedItem->loaded_quantity === 0 && $fixedPrepared > 0 && $fixedAvailableOnTruck > 0) {
                $fixedInTruck = min($fixedToDeliver, $fixedAvailableOnTruck);
            }
            $fixedReadyToLoad = $fixedItem ? $fixedItem->getReadyToLoadQuantity() : 0;

            $advancePaidBottles = (int) $order->payments->sum('bottles_covered_count');
            $paidChargesBottles = (int) $order->charges->where('status', OrderCharge::STATUS_PAID)->sum('quantity_delivered');
            $coveredBottles = max($advancePaidBottles, $paidChargesBottles);

            $targetDeliverableCount = $fixedQty > 0
                ? $fixedInTruck
                : ($exchangeAvailable > 0 ? min($exchangePending, $exchangeAvailable) : $exchangePending);
            $alreadyDelivered = $fixedQty > 0
                ? (int) ($fixedItem?->delivered_quantity ?? 0)
                : $exchangeDelivered;
            $coveredRemaining = max(0, $coveredBottles - $alreadyDelivered);
            $unpaidInTruck = max(0, $targetDeliverableCount - $coveredRemaining);
            $isAdvancePaid = ($targetDeliverableCount > 0 && $unpaidInTruck === 0);
            $unpaidAmount = round($unpaidInTruck * $refillPrice, 2);

            $hasExchange = ($exchangePending > 0);
            $hasFixedCollect = ($fixedToCollect > 0);
            $hasFixedDeliver = ($fixedToDeliver > 0);

            $canDeliverFixed = ($hasFixedDeliver && $fixedAvailableOnTruck > 0);
            $hasFixedPendingAcceptance = ($hasFixedDeliver && $fixedAvailableOnTruck == 0 && $fixedProposedOnTruck > 0);

            $actionType = 'serve_order';
            $actionLabel = 'Atender pedido';
            $canExecute = true;
            $blockedReason = null;
            $situationLabel = '';
            $isPartial = false;
            $breakdown = [];

            if ($fixedQty > 0) {
                if ($hasFixedCollect) {
                    $opType = 'recoleccion_fijos';
                    $opLabel = 'Recolección de fijos';
                    $actionType = 'collect_fixed';
                    $actionLabel = "Recoger {$fixedToCollect} fijos";
                } elseif ($hasFixedDeliver) {
                    $opType = 'devolucion_fijos';
                    $opLabel = 'Devolución de fijos';
                    if ($canDeliverFixed) {
                        $deliverable = min($fixedToDeliver, $fixedAvailableOnTruck);
                        $actionType = 'deliver_fixed';
                        $actionLabel = "Entregar {$deliverable} fijos";
                        if ($fixedAvailableOnTruck < $fixedToDeliver) {
                            $isPartial = true;
                        }
                    } elseif ($hasFixedPendingAcceptance) {
                        $actionType = 'review_load';
                        $actionLabel = 'Revisar carga';
                        $situationLabel = 'Fijos pendientes de aceptar en Mi Carga';
                    } else {
                        $actionType = 'blocked';
                        $canExecute = false;
                        $blockedReason = 'En preparación en Planta';
                    }
                } else {
                    $opType = 'recoleccion_fijos';
                    $opLabel = 'Fijos procesados';
                    $actionType = 'completed';
                    $actionLabel = 'Completado';
                    $canExecute = false;
                }
            } else {
                $opType = 'intercambio';
                $opLabel = 'Cambio de botellones';
                if ($hasExchange) {
                    if ($exchangeAvailable >= $exchangePending) {
                        $actionType = 'deliver_exchange';
                        $actionLabel = "Entregar {$exchangePending} de cambio";
                    } elseif ($exchangeAvailable > 0) {
                        $actionType = 'deliver_exchange';
                        $actionLabel = "Entregar {$exchangeAvailable} de cambio";
                        $isPartial = true;
                    } else {
                        $actionType = 'blocked';
                        $canExecute = false;
                        $blockedReason = 'Sin botellones de cambio en camión';
                    }
                } else {
                    $actionType = 'completed';
                    $actionLabel = 'Completado';
                    $canExecute = false;
                }
            }

            $debtSummary = $customer ? $this->debtService->summarizeCustomerDebt($customer) : null;
            $tl = $debtSummary['traffic_light'] ?? null;
            $debtAmount = $debtSummary['pending_amount'] ?? 0;
            $debtBottles = $debtSummary['pending_bottles'] ?? 0;

            $street = trim((string) ($order->delivery_street ?: ($customer?->address?->street ?? '')));
            $ext = trim((string) ($order->delivery_exterior_number ?: ($customer?->address?->exterior_number ?? '')));
            $col = trim((string) ($order->delivery_neighborhood ?: ($customer?->address?->neighborhood ?? '')));
            $city = trim((string) ($order->delivery_city ?: ($customer?->address?->city ?? '')));
            $cp = trim((string) ($order->delivery_postal_code ?: ($customer?->address?->postal_code ?? '')));

            $mapsData = CustomerAddress::resolveOrderMapsData($order);

            $addressShort = CustomerAddress::formatDisplayAddress(
                $street,
                $ext,
                $col,
                $city,
                $cp,
                true,
                $mapsData['maps_is_exact'],
                'Sin ubicación registrada'
            );

            $addressFull = CustomerAddress::formatDisplayAddress(
                $street,
                $ext,
                $col,
                $city,
                $cp,
                false,
                $mapsData['maps_is_exact'],
                'Sin ubicación registrada'
            );

            $zoneKey = $mapOrderZone($order);

            return [
                'id' => $order->id,
                'folio' => $order->folio,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'customer_id' => $order->customer_id,
                'customer_code' => $customer?->code ?? "CLI-{$order->customer_id}",
                'customer_name' => $customer?->name,
                'customer_nickname' => $customer?->nickname ?? 'Cliente',
                'customer_phone' => $order->recipient_phone ?: $customer?->phone,
                'notes' => $order->notes,
                'address_short' => $addressShort,
                'address_summary' => $addressFull,
                'address_reference' => $order->address_snapshot['delivery_reference'] ?? $order->delivery_notes ?? null,
                'maps_url' => $mapsData['maps_url'],
                'maps_is_exact' => $mapsData['maps_is_exact'],
                'has_real_street' => $mapsData['has_real_street'],
                'zone_key' => $zoneKey,
                'zone_label' => $zonesMap[$zoneKey] ?? 'Sin zona',
                'operation_type' => $opType,
                'operation_label' => $opLabel,
                'exchange_quantity' => $exchangeQty,
                'exchange_pending' => $exchangePending,
                'fixed_quantity' => $fixedQty,
                'fixed_to_collect' => $fixedToCollect,
                'fixed_to_deliver' => $fixedToDeliver,
                'fixed_item_id' => $fixedItem?->id,
                'order_item_id' => $fixedItem?->id,
                'fixed_in_truck' => $fixedInTruck,
                'fixed_ready_to_load' => $fixedReadyToLoad,
                'ready_state' => $fixedInTruck > 0 ? 'in_truck' : ($fixedReadyToLoad > 0 ? 'in_plant' : null),
                'is_advance_paid' => $isAdvancePaid,
                'advance_paid_bottles' => $coveredRemaining,
                'unpaid_bottles' => $unpaidInTruck,
                'unpaid_amount' => $unpaidAmount,
                'unit_price' => $refillPrice,
                'total_bottles' => $exchangeQty + $fixedQty,
                'traffic_light' => $tl,
                'pending_debt_amount' => $debtAmount,
                'pending_debt_bottles' => $debtBottles,
                'action_type' => $actionType,
                'action_label' => $actionLabel,
                'can_execute' => $canExecute,
                'blocked_reason' => $blockedReason,
                'situation_label' => $situationLabel,
                'is_partial' => $isPartial,
                'breakdown' => $breakdown,
                'fixed_available_on_truck' => $fixedAvailableOnTruck,
                'created_at' => BusinessDate::format($order->created_at),
                'stop_id' => $stop?->id,
                'stop_number' => $stop?->stop_number,
                'stop_status' => $stop?->status,
                'failure_reason' => $stop?->failure_reason,
                'completed_at' => $stop?->completed_at ? BusinessDate::format($stop->completed_at, 'H:i') : null,
            ];
        };

        $porRecogerList = $allOrders->filter(function (Order $order) {
            $fixedItem = $order->items->firstWhere('type', OrderItem::TYPE_FIXED);
            return $fixedItem && ((int) $fixedItem->quantity - (int) $fixedItem->collected_quantity - (int) $fixedItem->cancelled_quantity) > 0;
        })->map(fn (Order $order) => $formatOrderCard($order, $pendingStopMap->get($order->id)))->values();

        $porRecogerPlantaList = $allOrders->filter(function (Order $order) {
            $fixedItem = $order->items->firstWhere('type', OrderItem::TYPE_FIXED);
            return $fixedItem && $fixedItem->getReadyToLoadQuantity() > 0;
        })->map(function (Order $order) use ($formatOrderCard, $pendingStopMap) {
            $card = $formatOrderCard($order, $pendingStopMap->get($order->id));
            $fixedItem = $order->items->firstWhere('type', OrderItem::TYPE_FIXED);
            $readyToLoad = $fixedItem->getReadyToLoadQuantity();
            $card['fixed_ready_to_load'] = $readyToLoad;
            $card['fixed_quantity'] = $readyToLoad;
            $card['order_item_id'] = $fixedItem->id;
            return $card;
        })->values();

        $porEntregarList = $allOrders->filter(function (Order $order) {
            $exchangeItem = $order->items->firstWhere('type', OrderItem::TYPE_EXCHANGE);
            $fixedItem = $order->items->firstWhere('type', OrderItem::TYPE_FIXED);
            $hasExchange = $exchangeItem && ((int) $exchangeItem->quantity - (int) $exchangeItem->delivered_quantity - (int) $exchangeItem->cancelled_quantity) > 0;
            $fixedInTruck = $fixedItem ? $fixedItem->getInTruckQuantity() : 0;
            return $hasExchange || ($fixedInTruck > 0);
        })->map(fn (Order $order) => $formatOrderCard($order, $pendingStopMap->get($order->id)))->values();

        $tabCounts = [
            'por_recoger' => $porRecogerList->count(),
            'por_recoger_planta' => $porRecogerPlantaList->count(),
            'por_entregar' => $porEntregarList->count(),
            'ready_in_plant_orders' => $porRecogerPlantaList->count(),
            'ready_in_plant_bottles' => (int) $porRecogerPlantaList->sum('fixed_ready_to_load'),
            'pendientes' => $allOrders->count(),
            'en_proceso' => 0,
            'atendidos' => 0,
        ];

        $currentCollection = match ($activeTab) {
            'por_recoger_planta' => $porRecogerPlantaList,
            'por_entregar' => $porEntregarList,
            default => $porRecogerList,
        };

        $zoneCounts = [
            'all' => $currentCollection->count(),
            'none' => $currentCollection->where('zone_key', 'none')->count(),
        ];
        foreach ($validZoneKeys as $zKey) {
            $zoneCounts[$zKey] = $currentCollection->where('zone_key', $zKey)->count();
        }

        $filteredItems = $activeZone === 'all'
            ? $currentCollection->values()->all()
            : $currentCollection->where('zone_key', $activeZone)->values()->all();

        return [
            'driver' => [
                'id' => $driver->id,
                'name' => $driver->name,
                'email' => $driver->email,
            ],
            'activeRoute' => $activeRoute ? [
                'id' => $activeRoute->id,
                'folio' => $activeRoute->folio,
                'status' => $activeRoute->status,
                'total_stops' => $activeRoute->stops->count(),
                'pending_stops' => $activeRoute->stops->where('status', RouteStop::STATUS_PENDING)->count(),
                'completed_stops' => $activeRoute->stops->where('status', RouteStop::STATUS_COMPLETED)->count(),
                'failed_stops' => $activeRoute->stops->where('status', RouteStop::STATUS_FAILED)->count(),
            ] : null,
            'journeyStatus' => $journeyStatus,
            'journeyStatusLabel' => $journeyStatusLabel,
            'truckState' => [
                'exchange_full_available' => $exchangeAvailable,
                'exchange_empty_collected' => $exchangeEmpty,
                'fixed_transporting_to_plant' => $fixedTransporting,
            ],
            'activeTab' => $activeTab,
            'activeZone' => $activeZone,
            'tabCounts' => $tabCounts,
            'zoneCounts' => $zoneCounts,
            'zones' => $configuredZones,
            'items' => $filteredItems,
            'lastUpdatedAt' => BusinessDate::now()->format('d/m/Y H:i:s'),
            'offlineSnapshot' => [
                'driver_id' => $driver->id,
                'synced_at' => now('UTC')->toIso8601String(),
                'por_recoger' => $porRecogerList->values()->all(),
                'por_entregar' => $porEntregarList->values()->all(),
                'truck_state' => [
                    'exchange_full_available' => $exchangeAvailable,
                    'exchange_empty_collected' => $exchangeEmpty,
                    'fixed_transporting_to_plant' => $fixedTransporting,
                ],
                'zones' => $configuredZones,
                'max_pending_payment_bottles' => $this->settingService->getMaxPendingPaymentBottles(),
            ],
        ];
    }

    /**
     * Agrega cantidades de movimientos de fijos agrupados por cliente en una sola consulta SQL.
     *
     * @param array<int, int> $customerIds
     * @param array<int, string> $statuses
     * @return array<int, int|string>
     */
    protected function sumFixedMovementsByCustomer(
        array $customerIds,
        string $movementType,
        string $column,
        string $locationValue,
        array $statuses
    ): array {
        if ($customerIds === []) {
            return [];
        }

        return BottleCustodyMovement::where('bottle_type', OrderItem::TYPE_FIXED)
            ->where('movement_type', $movementType)
            ->where($column, $locationValue)
            ->whereIn('status', $statuses)
            ->whereIn('customer_id', $customerIds)
            ->groupBy('customer_id')
            ->selectRaw('customer_id, SUM(quantity) as total')
            ->pluck('total', 'customer_id')
            ->all();
    }
}
