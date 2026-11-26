<?php

namespace App\Services\Planta;

use App\Exceptions\OrderBusinessRuleException;
use App\Models\BottleCustodyMovement;
use App\Models\BottleIncident;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Support\Facades\DB;

/**
 * Servicio dedicado a la recepción y preparación de botellones fijos de clientes en Planta.
 */
class FixedPlantPreparationService
{
    /**
     * Consulta las propuestas de entrega y botellones pendientes de recepción física en Planta.
     */
    public function getPendingReceptions(): array
    {
        $fixedItems = OrderItem::with(['order.customer', 'order.deliveryRoute.driver'])
            ->where('type', OrderItem::TYPE_FIXED)
            ->where('collected_quantity', '>', 0)
            ->whereColumn('collected_quantity', '>', 'received_at_plant_quantity')
            ->get();

        $fixedPending = [];
        foreach ($fixedItems as $item) {
            $order = $item->order;
            $customer = $order?->customer;
            if (!$customer) {
                continue;
            }

            $pendingToReceive = max(0, (int) $item->collected_quantity - (int) $item->received_at_plant_quantity - (int) $item->damaged_quantity);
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
                'collected_quantity' => (int) $item->collected_quantity,
                'received_at_plant_quantity' => (int) $item->received_at_plant_quantity,
                'damaged_quantity' => (int) $item->damaged_quantity,
                'pending_quantity' => $pendingToReceive,
                'status' => $item->status,
                'driver_name' => $order->deliveryRoute?->driver?->name ?? 'Repartidor',
                'created_at' => BusinessDate::format($order->created_at),
            ];
        }

        $exchangeMovements = BottleCustodyMovement::with(['user'])
            ->where('bottle_type', OrderItem::TYPE_EXCHANGE)
            ->where('bottle_condition', BottleCustodyMovement::CONDITION_EMPTY)
            ->where('destination', 'plant')
            ->where('status', BottleCustodyMovement::STATUS_PROPOSED)
            ->orderBy('id', 'desc')
            ->get();

        $exchangePending = [];
        foreach ($exchangeMovements as $mov) {
            $exchangePending[] = [
                'movement_id' => $mov->id,
                'reference' => "TRF-{$mov->id}",
                'driver_id' => $mov->user_id,
                'driver_name' => $mov->user?->name ?? 'Repartidor',
                'quantity_declared' => (int) ($mov->proposed_quantity ?? $mov->quantity),
                'notes' => $mov->notes,
                'created_at' => BusinessDate::format($mov->created_at),
                'status' => $mov->status,
            ];
        }

        $recentReceptions = BottleCustodyMovement::with(['customer', 'order', 'user', 'confirmedByUser'])
            ->where('destination', 'plant')
            ->whereIn('movement_type', [
                BottleCustodyMovement::TYPE_PLANT_RECEPTION_FIXED,
                BottleCustodyMovement::TYPE_TRUCK_UNLOAD_EXCHANGE,
            ])
            ->whereIn('status', [BottleCustodyMovement::STATUS_ACCEPTED, 'accepted_with_discrepancy'])
            ->orderBy('id', 'desc')
            ->limit(25)
            ->get();

        return [
            'fixed_pending' => $fixedPending,
            'exchange_pending' => $exchangePending,
            'recent_receptions' => $recentReceptions,
            'total_pending_count' => count($fixedPending) + count($exchangePending),
        ];
    }

    /**
     * Confirma la recepción física presencial de botellones fijos de un cliente en Planta.
     */
    public function confirmFixedReception(
        User $operator,
        OrderItem $item,
        int $receivedQuantity,
        ?string $differenceReason = null,
        bool $startWashing = false,
        int $damagedQuantity = 0,
        ?string $damageType = null,
        ?string $damageNotes = null
    ): array {
        if ($receivedQuantity < 0) {
            throw new OrderBusinessRuleException('La cantidad recibida no puede ser negativa.', 'received_quantity', 422);
        }

        if ($damagedQuantity < 0) {
            throw new OrderBusinessRuleException('La cantidad dañada no puede ser negativa.', 'damaged_quantity', 422);
        }

        return DB::transaction(function () use (
            $operator,
            $item,
            $receivedQuantity,
            $differenceReason,
            $startWashing,
            $damagedQuantity,
            $damageType,
            $damageNotes
        ) {
            $lockedItem = OrderItem::lockForUpdate()->findOrFail($item->id);
            $lockedOrder = Order::lockForUpdate()->findOrFail($lockedItem->order_id);

            $pendingToReceive = max(0, (int) $lockedItem->collected_quantity - (int) $lockedItem->received_at_plant_quantity - (int) $lockedItem->damaged_quantity);

            $totalHandled = $receivedQuantity + $damagedQuantity;
            if ($totalHandled > $pendingToReceive) {
                throw new OrderBusinessRuleException(
                    "La cantidad total procesada ({$totalHandled}) excede lo pendiente de recibir ({$pendingToReceive}).",
                    'received_quantity',
                    422
                );
            }

            $shortage = $pendingToReceive - $totalHandled;
            $trimmedReason = trim((string) $differenceReason);

            if ($shortage > 0 && strlen($trimmedReason) < 5) {
                throw new OrderBusinessRuleException(
                    "Debe especificar el motivo obligatorio de la diferencia ({$shortage} envase(s) faltante(s)).",
                    'difference_reason',
                    422
                );
            }

            if ($damagedQuantity > 0) {
                $trimmedDamageNotes = trim((string) $damageNotes);
                if (strlen($trimmedDamageNotes) < 5) {
                    throw new OrderBusinessRuleException('Debe describir el daño físico detectado al recibir (mínimo 5 caracteres).', 'damage_notes', 422);
                }

                $validDamage = in_array($damageType, [
                    BottleIncident::DAMAGE_BROKEN,
                    BottleIncident::DAMAGE_CRACKED,
                    BottleIncident::DAMAGE_CONTAMINATED,
                    BottleIncident::DAMAGE_DEFORMED,
                    BottleIncident::DAMAGE_OTHER,
                ], true) ? $damageType : BottleIncident::DAMAGE_BROKEN;

                BottleIncident::create([
                    'customer_id' => $lockedOrder->customer_id,
                    'order_id' => $lockedOrder->id,
                    'order_item_id' => $lockedItem->id,
                    'reported_by_user_id' => $operator->id,
                    'bottle_type' => OrderItem::TYPE_FIXED,
                    'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                    'quantity' => $damagedQuantity,
                    'stage' => BottleIncident::STAGE_RECEPTION,
                    'damage_type' => $validDamage,
                    'status' => BottleIncident::STATUS_PENDING,
                    'notes' => $trimmedDamageNotes,
                ]);

                $lockedItem->increment('damaged_quantity', $damagedQuantity);
            }

            if ($receivedQuantity > 0) {
                $lockedItem->increment('received_at_plant_quantity', $receivedQuantity);
            }

            if ($startWashing && $receivedQuantity > 0) {
                $lockedItem->increment('washing_quantity', $receivedQuantity);
                $lockedItem->update(['status' => OrderItem::STATUS_WASHING]);
            }

            $movementStatus = ($shortage === 0) ? BottleCustodyMovement::STATUS_ACCEPTED : 'accepted_with_discrepancy';

            $notes = "Recepción física de fijos: {$receivedQuantity} aptos recibidos";
            if ($damagedQuantity > 0) {
                $notes .= ", {$damagedQuantity} dañados en recepción";
            }
            if ($shortage > 0) {
                $notes .= " | Discrepancia pendiente de aclaración ({$shortage} faltantes): {$trimmedReason}";
            }

            $movement = BottleCustodyMovement::create([
                'order_id' => $lockedOrder->id,
                'order_item_id' => $lockedItem->id,
                'customer_id' => $lockedOrder->customer_id,
                'user_id' => $operator->id,
                'movement_type' => BottleCustodyMovement::TYPE_PLANT_RECEPTION_FIXED,
                'bottle_type' => OrderItem::TYPE_FIXED,
                'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                'quantity' => $receivedQuantity,
                'proposed_quantity' => $pendingToReceive,
                'origin' => 'truck',
                'destination' => 'plant',
                'status' => $movementStatus,
                'confirmed_by_user_id' => $operator->id,
                'confirmed_at' => now(),
                'difference_reason' => $shortage > 0 ? $trimmedReason : null,
                'notes' => $notes,
                'created_at' => now(),
            ]);

            if ($lockedOrder->status !== Order::STATUS_IN_PROCESS && !$lockedOrder->isCancelled() && !$lockedOrder->isDelivered()) {
                $previousStatus = $lockedOrder->status;
                $lockedOrder->update(['status' => Order::STATUS_IN_PROCESS]);

                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'previous_status' => $previousStatus,
                    'new_status' => Order::STATUS_IN_PROCESS,
                    'user_id' => $operator->id,
                    'reason' => "Fijos recibidos en planta ({$receivedQuantity} u.)" . ($startWashing ? ' - Lavado iniciado' : ''),
                    'created_at' => now(),
                ]);
            }

            $customer = $lockedOrder->customer;
            $customerLabel = $customer ? ($customer->nickname ?: $customer->name) . " ({$customer->code})" : 'Cliente';

            return [
                'receipt_folio' => "REC-FIJ-{$movement->id}",
                'timestamp' => BusinessDate::now()->format('d/m/Y H:i'),
                'operator_name' => $operator->name,
                'type' => 'fijo',
                'customer' => $customerLabel,
                'order_folio' => $lockedOrder->folio,
                'proposed_quantity' => $pendingToReceive,
                'received_quantity' => $receivedQuantity,
                'damaged_quantity' => $damagedQuantity,
                'shortage_quantity' => $shortage,
                'difference_reason' => $shortage > 0 ? $trimmedReason : null,
                'washing_started' => $startWashing && $receivedQuantity > 0,
                'status' => $movementStatus,
            ];
        });
    }

    /**
     * Inicia el lavado de botellones fijos pertenecientes a un cliente/pedido.
     */
    public function startFixedWashing(User $operator, OrderItem $item, int $quantity): OrderItem
    {
        if ($quantity <= 0) {
            throw new OrderBusinessRuleException('La cantidad a ingresar a lavado debe ser mayor a cero.', 'quantity', 422);
        }

        return DB::transaction(function () use ($operator, $item, $quantity) {
            $lockedItem = OrderItem::lockForUpdate()->find($item->id);
            if (!$lockedItem) {
                throw new OrderBusinessRuleException('El renglón del pedido no existe.', 'item', 404);
            }

            $order = $lockedItem->order;
            if (!$order) {
                throw new OrderBusinessRuleException('El pedido asociado no existe.', 'order', 404);
            }

            $pendingToWash = max(0, (int) $lockedItem->received_at_plant_quantity - (int) $lockedItem->washing_quantity);
            if ($quantity > $pendingToWash) {
                throw new OrderBusinessRuleException(
                    "No se pueden lavar {$quantity} botellones fijos; solo hay {$pendingToWash} pendientes de preparar para este pedido.",
                    'quantity',
                    422
                );
            }

            $lockedItem->increment('washing_quantity', $quantity);
            $lockedItem->update(['status' => OrderItem::STATUS_WASHING]);

            BottleCustodyMovement::create([
                'order_id' => $order->id,
                'order_item_id' => $lockedItem->id,
                'customer_id' => $order->customer_id,
                'user_id' => $operator->id,
                'movement_type' => BottleCustodyMovement::TYPE_PLANT_WASHING_STARTED,
                'bottle_type' => OrderItem::TYPE_FIXED,
                'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                'quantity' => $quantity,
                'origin' => 'plant_reception_area',
                'destination' => 'plant_washing_line',
                'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                'confirmed_by_user_id' => $operator->id,
                'confirmed_at' => now(),
                'notes' => "Inicio de lavado de {$quantity} botellones fijos de {$order->customer?->name}",
                'created_at' => now(),
            ]);

            return $lockedItem->fresh(['order.customer']);
        });
    }

    /**
     * Finaliza la preparación (lavado, llenado y sellado) de botellones fijos.
     */
    public function finishFixedPreparation(User $operator, OrderItem $item, int $quantity): OrderItem
    {
        if ($quantity <= 0) {
            throw new OrderBusinessRuleException('La cantidad preparada debe ser mayor a cero.', 'quantity', 422);
        }

        return DB::transaction(function () use ($operator, $item, $quantity) {
            $lockedItem = OrderItem::lockForUpdate()->find($item->id);
            if (!$lockedItem) {
                throw new OrderBusinessRuleException('El renglón del pedido no existe.', 'item', 404);
            }

            $order = $lockedItem->order;
            if (!$order) {
                throw new OrderBusinessRuleException('El pedido asociado no existe.', 'order', 404);
            }

            $inWashing = $lockedItem->getInWashingQuantity();
            if ($quantity > $inWashing) {
                throw new OrderBusinessRuleException(
                    "No se pueden marcar {$quantity} botellones como preparados; solo hay {$inWashing} en proceso de lavado.",
                    'quantity',
                    422
                );
            }

            $lockedItem->increment('prepared_quantity', $quantity);

            $aptosRecepcion = max(0, (int) $lockedItem->received_at_plant_quantity - $lockedItem->getDamagedInWashingQuantity());
            if ($aptosRecepcion > 0 && $lockedItem->prepared_quantity >= $aptosRecepcion) {
                $lockedItem->update(['status' => OrderItem::STATUS_READY_FOR_DELIVERY]);
            }

            BottleCustodyMovement::create([
                'order_id' => $order->id,
                'order_item_id' => $lockedItem->id,
                'customer_id' => $order->customer_id,
                'user_id' => $operator->id,
                'movement_type' => BottleCustodyMovement::TYPE_PLANT_PREPARED_FIXED,
                'bottle_type' => OrderItem::TYPE_FIXED,
                'bottle_condition' => BottleCustodyMovement::CONDITION_FULL,
                'quantity' => $quantity,
                'origin' => 'plant_washing_line',
                'destination' => 'plant_prepared_storage',
                'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                'confirmed_by_user_id' => $operator->id,
                'confirmed_at' => now(),
                'notes' => "Preparación finalizada para {$quantity} botellones fijos de {$order->customer?->name}",
                'created_at' => now(),
            ]);

            return $lockedItem->fresh(['order.customer']);
        });
    }

    /**
     * Reporta daño en botellones fijos durante el proceso de lavado/llenado.
     */
    public function reportFixedWashingDamage(
        User $operator,
        OrderItem $item,
        int $quantity,
        string $damageType,
        ?string $notes = null
    ): BottleIncident {
        if ($quantity <= 0) {
            throw new OrderBusinessRuleException('La cantidad de botellones dañados debe ser mayor a cero.', 'quantity', 422);
        }

        return DB::transaction(function () use ($operator, $item, $quantity, $damageType, $notes) {
            $lockedItem = OrderItem::lockForUpdate()->find($item->id);
            if (!$lockedItem) {
                throw new OrderBusinessRuleException('El renglón del pedido no existe.', 'item', 404);
            }

            $order = $lockedItem->order;
            if (!$order) {
                throw new OrderBusinessRuleException('El pedido asociado no existe.', 'order', 404);
            }

            $inWashing = $lockedItem->getInWashingQuantity();
            if ($quantity > $inWashing) {
                throw new OrderBusinessRuleException(
                    "No se pueden reportar {$quantity} botellones dañados; solo hay {$inWashing} en lavado.",
                    'quantity',
                    422
                );
            }

            $lockedItem->increment('damaged_quantity', $quantity);

            $incident = BottleIncident::create([
                'order_id' => $order->id,
                'order_item_id' => $lockedItem->id,
                'customer_id' => $order->customer_id,
                'bottle_type' => OrderItem::TYPE_FIXED,
                'stage' => 'lavado',
                'damage_type' => $damageType,
                'quantity' => $quantity,
                'reported_by_user_id' => $operator->id,
                'responsible_user_id' => $operator->id,
                'status' => BottleIncident::STATUS_PENDING,
                'notes' => $notes ?? 'Envase fijo dañado durante el proceso de lavado/llenado.',
            ]);

            $aptosRecepcion = max(0, (int) $lockedItem->received_at_plant_quantity - $lockedItem->getDamagedInWashingQuantity());
            if ($aptosRecepcion > 0 && $lockedItem->prepared_quantity >= $aptosRecepcion) {
                $lockedItem->update(['status' => OrderItem::STATUS_READY_FOR_DELIVERY]);
            }

            BottleCustodyMovement::create([
                'order_id' => $order->id,
                'order_item_id' => $lockedItem->id,
                'customer_id' => $order->customer_id,
                'user_id' => $operator->id,
                'movement_type' => BottleCustodyMovement::TYPE_BOTTLE_INCIDENT,
                'bottle_type' => OrderItem::TYPE_FIXED,
                'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                'quantity' => $quantity,
                'origin' => 'plant_washing_line',
                'destination' => 'quarantine_damaged',
                'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                'confirmed_by_user_id' => $operator->id,
                'confirmed_at' => now(),
                'notes' => "Envase fijo dañado en lavado ({$quantity} unidades). Incidencia #{$incident->id}",
                'created_at' => now(),
            ]);

            return $incident;
        });
    }
}
