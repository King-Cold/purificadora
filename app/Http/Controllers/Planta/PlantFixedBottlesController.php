<?php

namespace App\Http\Controllers\Planta;

use App\Exceptions\OrderBusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\BottleCustodyMovement;
use App\Models\BottleIncident;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\PlantInventoryService;
use App\Services\TruckInventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PlantFixedBottlesController extends Controller
{
    public function __construct(
        protected PlantInventoryService $plantInventoryService,
        protected TruckInventoryService $truckInventoryService
    ) {}

    /**
     * Pantalla unificada de Botellones Fijos del Repartidor en Planta.
     * Tablas compactas:
     * - Pestaña 1: Por recibir (cotejo físico de fijos que llegaron de ruta)
     * - Pestaña 2: Por llenar (lavado y llenado físico de fijos aptos)
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        if (!$user->hasRole(['Operador Planta', 'Administrador', 'Super Admin']) && !$user->can('bottles.manage')) {
            abort(403, 'No autorizado para acceder a la gestión de botellones fijos.');
        }

        $tab = $request->query('tab', 'por-recibir');
        if (!in_array($tab, ['por-recibir', 'por-llenar'], true)) {
            $tab = 'por-recibir';
        }

        // 1. Datos para "Por recibir": fijos recogidos en camión pendientes de recepcionar
        $fixedPendingItems = OrderItem::with(['order.customer', 'order.deliveryRoute.driver', 'incidents'])
            ->where('type', OrderItem::TYPE_FIXED)
            ->where('collected_quantity', '>', 0)
            ->whereColumn('collected_quantity', '>', 'received_at_plant_quantity')
            ->get();

        $fixedPending = [];
        foreach ($fixedPendingItems as $item) {
            $order = $item->order;
            $customer = $order?->customer;
            if (!$customer) {
                continue;
            }

            $pendingToReceive = $item->getPendingToReceiveQuantity();
            if ($pendingToReceive <= 0) {
                continue;
            }

            $fixedPending[] = [
                'order_item_id' => $item->id,
                'order_id' => $order->id,
                'order_folio' => $order->folio,
                'customer_id' => $customer->id,
                'customer_code' => $customer->code ?? "CLI-{$customer->id}",
                'customer_nickname' => $customer->nickname ?? '',
                'customer_name' => $customer->name ?? '',
                'expected_quantity' => $pendingToReceive,
                'collected_quantity' => (int) $item->collected_quantity,
                'received_at_plant_quantity' => (int) $item->received_at_plant_quantity,
                'damaged_quantity' => (int) $item->damaged_quantity,
                'status' => $item->status,
                'driver_name' => $order->deliveryRoute?->driver?->name ?? 'Repartidor',
                'created_at' => $order->created_at?->copy()->setTimezone('America/Merida')->format('d/m/Y H:i'),
            ];
        }

        // 2. Datos para "Por llenar": fijos recibidos aptos en planta pendientes de llenarse
        $fixedToFillItems = OrderItem::with(['order.customer', 'incidents'])
            ->where('type', OrderItem::TYPE_FIXED)
            ->where('received_at_plant_quantity', '>', 0)
            ->whereHas('order', function ($q) {
                $q->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_DELIVERED]);
            })
            ->get();

        $fixedToFill = [];
        foreach ($fixedToFillItems as $item) {
            $order = $item->order;
            $customer = $order?->customer;
            if (!$customer) {
                continue;
            }

            $pendingToFill = $item->getPendingToFillQuantity();
            if ($pendingToFill <= 0) {
                continue;
            }

            $fixedToFill[] = [
                'order_item_id' => $item->id,
                'order_id' => $order->id,
                'order_folio' => $order->folio,
                'customer_id' => $customer->id,
                'customer_code' => $customer->code ?? "CLI-{$customer->id}",
                'customer_nickname' => $customer->nickname ?? '',
                'customer_name' => $customer->name ?? '',
                'pending_quantity' => $pendingToFill,
                'received_total' => (int) $item->received_at_plant_quantity,
                'prepared_total' => (int) $item->prepared_quantity,
                'damaged_total' => (int) $item->damaged_quantity,
                'status' => $item->status,
            ];
        }

        return Inertia::render('Planta/Fijos/Index', [
            'activeTab' => $tab,
            'fixedPending' => $fixedPending,
            'fixedPendingCount' => count($fixedPending),
            'fixedToFill' => $fixedToFill,
            'fixedToFillCount' => count($fixedToFill),
            // Compatibilidad hacia atrás para pruebas legacy
            'fixedPendingPrepare' => $fixedToFill,
            'fixedInWashing' => [],
            'fixedReadyToLoad' => [],
            'isOperator' => $user->hasRole('Operador Planta') || $user->hasRole('Super Admin'),
            'isAdmin' => $user->hasRole('Administrador'),
        ]);
    }

    /**
     * Confirma el llenado físico de botellones fijos (individual, total o parcial).
     */
    public function markFilled(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:order_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $qty = (int) $validated['quantity'];

        try {
            DB::transaction(function () use ($validated, $qty, $request) {
                $lockedItem = OrderItem::with('order')->lockForUpdate()->findOrFail($validated['order_item_id']);
                $pendingToFill = $lockedItem->getPendingToFillQuantity();

                if ($qty > $pendingToFill) {
                    throw new OrderBusinessRuleException(
                        "No se pueden marcar {$qty} como llenados; solo hay {$pendingToFill} pendientes.",
                        'fill',
                        422
                    );
                }

                $this->markOrderItemAsFilled(
                    $lockedItem,
                    $qty,
                    $request->user(),
                    "Llenado finalizado en Planta ({$qty} u.) - Listos para cargar"
                );
            });

            return back()->with('success', "{$qty} botellón(es) fijos marcados como llenados. Aparecen listos para cargar en Reparto.");
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors([$e->getErrorKey() => $e->getMessage()]);
        }
    }

    /**
     * Marca como llenados todos los botellones fijos elegibles visibles en Planta.
     */
    public function markAllFilled(Request $request): RedirectResponse
    {
        $items = OrderItem::with('order')
            ->where('type', OrderItem::TYPE_FIXED)
            ->where('received_at_plant_quantity', '>', 0)
            ->whereHas('order', function ($q) {
                $q->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_DELIVERED]);
            })
            ->get();

        $confirmedOrders = 0;
        $confirmedBottles = 0;

        DB::transaction(function () use ($items, $request, &$confirmedOrders, &$confirmedBottles) {
            foreach ($items as $item) {
                $lockedItem = OrderItem::with('order')->lockForUpdate()->find($item->id);
                if (!$lockedItem) {
                    continue;
                }
                $pending = $lockedItem->getPendingToFillQuantity();
                if ($pending <= 0) {
                    continue;
                }

                $this->markOrderItemAsFilled(
                    $lockedItem,
                    $pending,
                    $request->user(),
                    "Llenado masivo en Planta ({$pending} u.) - Listos para cargar"
                );

                $confirmedOrders++;
                $confirmedBottles += $pending;
            }
        });

        return back()->with('success', "{$confirmedBottles} fijos marcados como llenados ({$confirmedOrders} pedidos). Disponibles en Reparto.");
    }

    /**
     * Flujo rápido en un paso: confirma recepción física y deja los fijos llenados y listos para cargar.
     */
    public function receiveAndFill(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:order_items,id'],
        ]);

        $processedQty = 0;

        try {
            DB::transaction(function () use ($validated, $request, &$processedQty) {
                $lockedItem = OrderItem::with('order')->lockForUpdate()->findOrFail($validated['order_item_id']);
                $pending = $lockedItem->getPendingToReceiveQuantity();

                if ($pending <= 0) {
                    throw new OrderBusinessRuleException(
                        'No hay botellones pendientes por recibir en este pedido.',
                        'received_quantity',
                        422
                    );
                }

                $user = $request->user();
                $this->plantInventoryService->confirmFixedReception(
                    $user,
                    $lockedItem,
                    $pending,
                    null,
                    true,
                    0,
                    null,
                    null
                );

                $freshItem = OrderItem::with('order')->lockForUpdate()->findOrFail($lockedItem->id);
                $readyToFill = $freshItem->getPendingToFillQuantity();
                if ($readyToFill > 0) {
                    $this->markOrderItemAsFilled(
                        $freshItem,
                        $readyToFill,
                        $user,
                        "Recepción y llenado directo en Planta ({$readyToFill} u.)"
                    );
                }

                $processedQty = $pending;
            });

            return back()->with('success', "{$processedQty} botellón(es) fijos recibidos y llenados. Listos en Reparto.");
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors([$e->getErrorKey() => $e->getMessage()]);
        }
    }

    /**
     * Flujo rápido masivo: recibe y deja llenos todos los fijos pendientes sin incidencias previas.
     */
    public function receiveAndFillAll(Request $request): RedirectResponse
    {
        $items = OrderItem::with('order')
            ->where('type', OrderItem::TYPE_FIXED)
            ->where('collected_quantity', '>', 0)
            ->whereColumn('collected_quantity', '>', 'received_at_plant_quantity')
            ->get();

        $processedOrders = 0;
        $processedBottles = 0;
        $excludedCount = 0;

        DB::transaction(function () use ($items, $request, &$processedOrders, &$processedBottles, &$excludedCount) {
            $user = $request->user();

            foreach ($items as $item) {
                $lockedItem = OrderItem::with('order')->lockForUpdate()->find($item->id);
                if (!$lockedItem) {
                    continue;
                }

                $pending = $lockedItem->getPendingToReceiveQuantity();
                if ($pending <= 0) {
                    continue;
                }

                if ((int) $lockedItem->damaged_quantity > 0) {
                    $excludedCount++;
                    continue;
                }

                $this->plantInventoryService->confirmFixedReception(
                    $user,
                    $lockedItem,
                    $pending,
                    null,
                    true,
                    0,
                    null,
                    null
                );

                $freshItem = OrderItem::with('order')->lockForUpdate()->findOrFail($lockedItem->id);
                $readyToFill = $freshItem->getPendingToFillQuantity();
                if ($readyToFill > 0) {
                    $this->markOrderItemAsFilled(
                        $freshItem,
                        $readyToFill,
                        $user,
                        "Recepción y llenado masivo en Planta ({$readyToFill} u.)"
                    );
                }

                $processedOrders++;
                $processedBottles += $pending;
            }
        });

        $msg = "{$processedBottles} fijos recibidos y llenados ({$processedOrders} pedidos). Disponibles en Reparto.";
        if ($excludedCount > 0) {
            $msg .= " Se omitieron {$excludedCount} con incidencias previas.";
        }

        return back()->with('success', $msg);
    }

    /**
     * Registra el avance físico de lavado/llenado y su movimiento de custodia en Planta.
     */
    private function markOrderItemAsFilled(OrderItem $item, int $qty, User $operator, string $note): void
    {
        $order = $item->order;
        $newWashing = max((int) $item->washing_quantity, (int) $item->prepared_quantity + $qty);
        $newPrepared = (int) $item->prepared_quantity + $qty;
        $damagedAfterReception = max(
            0,
            (int) $item->damaged_quantity
                - $item->getDamagedAtReceptionQuantity()
                - $item->getDamagedAfterPrepQuantity()
                - $item->getDamagedInTruckQuantity()
        );
        $isFinished = ($newPrepared + $damagedAfterReception) >= (int) $item->received_at_plant_quantity;

        $item->update([
            'washing_quantity' => $newWashing,
            'prepared_quantity' => $newPrepared,
            'status' => $isFinished ? OrderItem::STATUS_READY_FOR_DELIVERY : OrderItem::STATUS_WASHING,
        ]);

        BottleCustodyMovement::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'customer_id' => $order->customer_id,
            'user_id' => $operator->id,
            'movement_type' => BottleCustodyMovement::TYPE_PLANT_PREPARED_FIXED,
            'bottle_type' => OrderItem::TYPE_FIXED,
            'bottle_condition' => BottleCustodyMovement::CONDITION_FULL,
            'quantity' => $qty,
            'origin' => 'plant',
            'destination' => 'plant',
            'status' => BottleCustodyMovement::STATUS_ACCEPTED,
            'notes' => $note,
            'confirmed_by_user_id' => $operator->id,
            'confirmed_at' => now(),
            'created_at' => now(),
        ]);
    }

    /**
     * Reporta daño o rotura en botellones fijos durante el proceso de lavado/llenado.
     */
    public function reportIncident(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:order_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'damage_type' => ['required', 'string', 'in:rotura,fisura,contaminacion,deformacion,otro'],
            'notes' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $qty = (int) $validated['quantity'];

        try {
            DB::transaction(function () use ($validated, $qty, $request) {
                $lockedItem = OrderItem::with('order')->lockForUpdate()->findOrFail($validated['order_item_id']);
                $available = $lockedItem->getPendingToFillQuantity() + $lockedItem->getPendingToReceiveQuantity();

                if ($qty > $available) {
                    throw new OrderBusinessRuleException(
                        "No se pueden reportar {$qty} botellones dañados; disponibles en Planta: {$available}.",
                        'quantity',
                        422
                    );
                }

                $lockedItem->increment('damaged_quantity', $qty);

                BottleIncident::create([
                    'customer_id' => $lockedItem->order->customer_id,
                    'order_id' => $lockedItem->order_id,
                    'order_item_id' => $lockedItem->id,
                    'reported_by_user_id' => $request->user()->id,
                    'bottle_type' => OrderItem::TYPE_FIXED,
                    'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                    'quantity' => $qty,
                    'stage' => BottleIncident::STAGE_PRODUCTION,
                    'damage_type' => $validated['damage_type'],
                    'status' => BottleIncident::STATUS_PENDING,
                    'notes' => $validated['notes'],
                ]);
            });

            return back()->with('success', "Incidencia registrada: {$qty} botellón(es) fijos dañados en producción.");
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors([$e->getErrorKey() => $e->getMessage()]);
        }
    }
}
