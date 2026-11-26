<?php

namespace App\Services\Planta;

use App\Exceptions\OrderBusinessRuleException;
use App\Models\BottleCustodyMovement;
use App\Models\BottleIncident;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\PlantInventory;
use App\Models\RouteStop;
use App\Models\TruckInventory;
use App\Models\User;
use App\Services\PlantInventoryService;
use App\Services\SettingService;
use App\Services\TruckInventoryService;
use App\Support\BusinessDate;
use Illuminate\Support\Facades\DB;

/**
 * Servicio dedicado a la supervisión, conciliación física, incidencias y trazabilidad
 * del circuito de botellones de cambio de 20L (Planta + Camión) y resolución de incidencias.
 */
class ExchangeSupervisionService
{
    /**
     * Calcula el total actual de botellones de cambio activos en el circuito (Planta + Camión),
     * contando cada unidad una sola vez y excluyendo fijos de clientes y unidades en revisión.
     */
    public function getActiveExchangeCount(?PlantInventory $inv = null): int
    {
        $inv = $inv ?: app(PlantInventoryService::class)->getOrCreatePlantInventory();

        $plantActive = (int) $inv->exchange_empty_available
            + (int) $inv->exchange_washing_filling
            + (int) $inv->exchange_full_available
            + (int) $inv->exchange_full_reserved;

        $truckFull = (int) TruckInventory::sum('exchange_full_available');
        $truckEmpty = (int) TruckInventory::sum('exchange_empty_collected');

        return $plantActive + $truckFull + $truckEmpty;
    }

    /**
     * Estado consolidado para Administración → Supervisión → Inventario de cambios.
     */
    public function getExchangeSupervisionState(array $filters = []): array
    {
        $inv = app(PlantInventoryService::class)->getOrCreatePlantInventory();
        $settingService = app(SettingService::class);
        $targetMeta = $settingService->getExchangeBottlesTargetMetadata();
        $targetQuantity = (int) $targetMeta['target'];

        // Existencias en Planta (20L cambio)
        $plantEmptyAvailable = (int) $inv->exchange_empty_available;
        $plantInPreparation = (int) $inv->exchange_washing_filling;
        $plantFullAvailable = (int) $inv->exchange_full_available;
        $plantFullReserved = (int) $inv->exchange_full_reserved;
        $plantSubtotal = $plantEmptyAvailable + $plantInPreparation + $plantFullAvailable + $plantFullReserved;

        // Existencias en Camión (20L cambio)
        $truckFullAvailable = (int) TruckInventory::sum('exchange_full_available');
        $truckEmptyCollected = (int) TruckInventory::sum('exchange_empty_collected');

        // Vacíos comprometidos en una entrega a Planta pendiente de confirmar
        $truckEmptyCommittedInUnload = (int) BottleCustodyMovement::where('bottle_type', OrderItem::TYPE_EXCHANGE)
            ->where('movement_type', BottleCustodyMovement::TYPE_TRUCK_UNLOAD_EXCHANGE)
            ->where('bottle_condition', BottleCustodyMovement::CONDITION_EMPTY)
            ->where('status', BottleCustodyMovement::STATUS_PROPOSED)
            ->sum('quantity');

        $truckEmptyFree = max(0, $truckEmptyCollected - $truckEmptyCommittedInUnload);
        $truckSubtotal = $truckFullAvailable + $truckEmptyCollected;

        // Cambios activos totales (Planta + Camión, cada unidad contada una sola vez)
        $activeTotal = $plantSubtotal + $truckSubtotal;

        // Llenos disponibles (aptos para usar en ese momento: libres en Planta + disponibles en camión)
        $availableFullTotal = $plantFullAvailable + $truckFullAvailable;

        // Unidades en revisión (separadas de los activos)
        $damagedInReview = (int) BottleIncident::where('bottle_type', OrderItem::TYPE_EXCHANGE)
            ->where('status', BottleIncident::STATUS_PENDING)
            ->sum('quantity');
        $unlocatedInReview = (int) ($inv->exchange_unlocated ?? 0);
        $inReviewTotal = $damagedInReview + $unlocatedInReview;

        // Diferencia frente a la meta
        $diffFromTarget = $activeTotal - $targetQuantity;
        if ($diffFromTarget < 0) {
            $missing = abs($diffFromTarget);
            $diffLabel = $missing === 1
                ? 'Falta 1 para la meta'
                : "Faltan {$missing} para la meta";
            $diffStatus = 'below';
        } elseif ($diffFromTarget > 0) {
            $diffLabel = "{$diffFromTarget} por encima de la meta";
            $diffStatus = 'above';
        } else {
            $diffLabel = 'En la meta';
            $diffStatus = 'exact';
        }

        // Acumulados históricos de altas, bajas y recuperaciones
        $totalNewEntries = (int) BottleCustodyMovement::where('bottle_type', OrderItem::TYPE_EXCHANGE)
            ->where('movement_type', BottleCustodyMovement::TYPE_EXCHANGE_NEW_ENTRY)
            ->sum('quantity');
        $totalWriteOffs = (int) BottleCustodyMovement::where('bottle_type', OrderItem::TYPE_EXCHANGE)
            ->where('movement_type', BottleCustodyMovement::TYPE_EXCHANGE_WRITE_OFF)
            ->sum('quantity');
        $totalRecoveries = (int) BottleCustodyMovement::where('bottle_type', OrderItem::TYPE_EXCHANGE)
            ->where('movement_type', BottleCustodyMovement::TYPE_EXCHANGE_RECOVERY)
            ->sum('quantity');

        // Conciliación con conteo inicial si existe
        $initialCountTotal = is_null($inv->initial_count_completed_at)
            ? null
            : ((int) $inv->initial_empty_count + (int) $inv->initial_full_count);

        // Incidencias pendientes de resolución (solo de cambio)
        $pendingIncidents = BottleIncident::with(['reportedByUser', 'resolvedByUser'])
            ->where('bottle_type', OrderItem::TYPE_EXCHANGE)
            ->where('status', BottleIncident::STATUS_PENDING)
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn (BottleIncident $inc) => [
                'id' => $inc->id,
                'quantity' => (int) $inc->quantity,
                'bottle_condition' => $inc->bottle_condition ?? 'empty',
                'stage' => $inc->stage,
                'damage_type' => $inc->damage_type,
                'status' => $inc->status,
                'notes' => $inc->notes,
                'photo_url' => $inc->photo_url,
                'reported_by_name' => $inc->reportedByUser?->name ?? 'Operador',
                'created_at' => BusinessDate::format($inc->created_at),
            ]);

        // Incidencias resueltas recientes (solo de cambio)
        $resolvedIncidents = BottleIncident::with(['reportedByUser', 'resolvedByUser'])
            ->where('bottle_type', OrderItem::TYPE_EXCHANGE)
            ->whereIn('status', [BottleIncident::STATUS_RESOLVED, 'descartada'])
            ->orderBy('resolved_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit(20)
            ->get()
            ->map(fn (BottleIncident $inc) => [
                'id' => $inc->id,
                'quantity' => (int) $inc->quantity,
                'bottle_condition' => $inc->bottle_condition ?? 'empty',
                'stage' => $inc->stage,
                'damage_type' => $inc->damage_type,
                'status' => $inc->status,
                'notes' => $inc->notes,
                'photo_url' => $inc->photo_url,
                'resolution_notes' => $inc->resolution_notes,
                'reported_by_name' => $inc->reportedByUser?->name ?? 'Operador',
                'resolved_by_name' => $inc->resolvedByUser?->name ?? 'Administrador',
                'created_at' => BusinessDate::format($inc->created_at),
                'resolved_at' => BusinessDate::format($inc->resolved_at),
            ]);

        // Consulta filtrada de movimientos de cambios
        $movementsQuery = BottleCustodyMovement::with(['user', 'confirmedByUser', 'customer'])
            ->where('bottle_type', OrderItem::TYPE_EXCHANGE);

        $typeFilter = trim((string) ($filters['movement_type'] ?? ''));
        if ($typeFilter !== '' && $typeFilter !== 'all') {
            $typeMap = [
                'alta' => [BottleCustodyMovement::TYPE_EXCHANGE_NEW_ENTRY],
                'baja' => [BottleCustodyMovement::TYPE_EXCHANGE_WRITE_OFF],
                'recuperacion' => [BottleCustodyMovement::TYPE_EXCHANGE_RECOVERY],
                'incidencia' => [BottleCustodyMovement::TYPE_BOTTLE_INCIDENT, BottleCustodyMovement::TYPE_EXCHANGE_INCONVENIENCE_REPORTED],
                'preparacion' => [BottleCustodyMovement::TYPE_PLANT_WASHING_STARTED, BottleCustodyMovement::TYPE_PLANT_WASHING_FINISHED],
                'carga' => [BottleCustodyMovement::TYPE_TRUCK_LOAD_EXCHANGE],
                'descarga' => [BottleCustodyMovement::TYPE_TRUCK_UNLOAD_EXCHANGE],
                'domicilio' => [BottleCustodyMovement::TYPE_DELIVERY_REFILL_TO_CUSTOMER, BottleCustodyMovement::TYPE_COLLECTION_EXCHANGE_EMPTY],
                'meta' => [BottleCustodyMovement::TYPE_EXCHANGE_TARGET_UPDATED],
                'conteo_inicial' => [BottleCustodyMovement::TYPE_PLANT_INITIAL_COUNT],
                'reconteo' => [BottleCustodyMovement::TYPE_PLANT_PHYSICAL_RECOUNT],
            ];
            if (isset($typeMap[$typeFilter])) {
                $movementsQuery->whereIn('movement_type', $typeMap[$typeFilter]);
            } else {
                $movementsQuery->where('movement_type', $typeFilter);
            }
        }

        [$fromUtc, $toUtc] = BusinessDate::dateRangeBoundsUtc(
            $filters['date_from'] ?? null,
            $filters['date_to'] ?? null
        );
        if ($fromUtc) {
            $movementsQuery->where('created_at', '>=', $fromUtc);
        }
        if ($toUtc) {
            $movementsQuery->where('created_at', '<=', $toUtc);
        }

        $movements = $movementsQuery
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (BottleCustodyMovement $m) => [
                'id' => $m->id,
                'movement_type' => $m->movement_type,
                'bottle_condition' => $m->bottle_condition,
                'quantity' => (int) $m->quantity,
                'proposed_quantity' => (int) ($m->proposed_quantity ?? $m->quantity),
                'origin' => $m->origin,
                'destination' => $m->destination,
                'status' => $m->status,
                'difference_reason' => $m->difference_reason,
                'notes' => $m->notes,
                'user_name' => $m->user?->name ?? 'Sistema',
                'confirmed_by_name' => $m->confirmedByUser?->name,
                'customer_name' => $m->customer ? ($m->customer->nickname ?: $m->customer->name) : null,
                'created_at' => BusinessDate::format($m->created_at),
            ]);

        return [
            'summary' => [
                'target_quantity' => $targetQuantity,
                'target_updated_by' => $targetMeta['updated_by'],
                'target_updated_at' => $targetMeta['updated_at'],
                'active_total' => $activeTotal,
                'available_full_total' => $availableFullTotal,
                'plant_full_available' => $plantFullAvailable,
                'truck_full_available' => $truckFullAvailable,
                'in_review_total' => $inReviewTotal,
                'damaged_in_review' => $damagedInReview,
                'unlocated_in_review' => $unlocatedInReview,
                'diff_from_target' => $diffFromTarget,
                'diff_label' => $diffLabel,
                'diff_status' => $diffStatus,
            ],
            'breakdown' => [
                'plant' => [
                    'empty_available' => $plantEmptyAvailable,
                    'in_preparation' => $plantInPreparation,
                    'full_available' => $plantFullAvailable,
                    'full_reserved' => $plantFullReserved,
                    'subtotal' => $plantSubtotal,
                ],
                'truck' => [
                    'full_available' => $truckFullAvailable,
                    'empty_collected' => $truckEmptyCollected,
                    'empty_free' => $truckEmptyFree,
                    'empty_committed_in_unload' => $truckEmptyCommittedInUnload,
                    'subtotal' => $truckSubtotal,
                ],
                'in_review' => [
                    'damaged_separated' => $damagedInReview,
                    'unlocated' => $unlocatedInReview,
                    'subtotal' => $inReviewTotal,
                ],
                'history_totals' => [
                    'initial_count_total' => $initialCountTotal,
                    'initial_empty_count' => (int) ($inv->initial_empty_count ?? 0),
                    'initial_full_count' => (int) ($inv->initial_full_count ?? 0),
                    'initial_count_completed_at' => BusinessDate::format($inv->initial_count_completed_at),
                    'new_entries' => $totalNewEntries,
                    'write_offs' => $totalWriteOffs,
                    'recoveries' => $totalRecoveries,
                ],
            ],
            'pending_incidents' => $pendingIncidents,
            'resolved_incidents' => $resolvedIncidents,
            'pending_fixed_incidents' => BottleIncident::with(['customer:id,name,nickname', 'order:id,folio', 'reportedByUser:id,name'])
                ->where('bottle_type', OrderItem::TYPE_FIXED)
                ->where('status', BottleIncident::STATUS_PENDING)
                ->orderBy('id', 'desc')
                ->get()
                ->map(fn (BottleIncident $inc) => [
                    'id' => $inc->id,
                    'bottle_type' => 'fijo',
                    'quantity' => (int) $inc->quantity,
                    'stage' => $inc->stage,
                    'damage_type' => $inc->damage_type,
                    'status' => $inc->status,
                    'notes' => $inc->notes,
                    'photo_url' => $inc->photo_url,
                    'customer_name' => $inc->customer?->nickname ?: ($inc->customer?->name ?? 'Cliente'),
                    'order_folio' => $inc->order?->folio,
                    'reported_by_name' => $inc->reportedByUser?->name ?? 'Operador',
                    'created_at' => BusinessDate::format($inc->created_at),
                ]),
            'resolved_fixed_incidents' => BottleIncident::with(['customer:id,name,nickname', 'order:id,folio', 'reportedByUser:id,name', 'resolvedByUser:id,name'])
                ->where('bottle_type', OrderItem::TYPE_FIXED)
                ->whereIn('status', [BottleIncident::STATUS_RESOLVED, BottleIncident::STATUS_DISMISSED])
                ->orderBy('resolved_at', 'desc')
                ->orderBy('id', 'desc')
                ->limit(20)
                ->get()
                ->map(fn (BottleIncident $inc) => [
                    'id' => $inc->id,
                    'bottle_type' => 'fijo',
                    'quantity' => (int) $inc->quantity,
                    'stage' => $inc->stage,
                    'damage_type' => $inc->damage_type,
                    'status' => $inc->status,
                    'notes' => $inc->notes,
                    'photo_url' => $inc->photo_url,
                    'resolution_notes' => $inc->resolution_notes,
                    'customer_name' => $inc->customer?->nickname ?: ($inc->customer?->name ?? 'Cliente'),
                    'order_folio' => $inc->order?->folio,
                    'reported_by_name' => $inc->reportedByUser?->name ?? 'Operador',
                    'resolved_by_name' => $inc->resolvedByUser?->name ?? 'Administrador',
                    'created_at' => BusinessDate::format($inc->created_at),
                    'resolved_at' => BusinessDate::format($inc->resolved_at),
                ]),
            'movements' => $movements,
            'filters' => [
                'movement_type' => $typeFilter ?: 'all',
                'date_from' => $filters['date_from'] ?? '',
                'date_to' => $filters['date_to'] ?? '',
            ],
        ];
    }

    /**
     * Acción del Administrador: Editar la meta de botellones de cambio.
     */
    public function updateExchangeTarget(User $admin, int $targetQuantity, ?string $notes = null): array
    {
        if ($targetQuantity < 1) {
            throw new OrderBusinessRuleException('La meta operativa debe ser de al menos 1 botellón de 20L.', 'target_quantity', 422);
        }

        return DB::transaction(function () use ($admin, $targetQuantity, $notes) {
            $settingService = app(SettingService::class);
            $previousTarget = $settingService->getExchangeBottlesTarget();
            $activeNow = $this->getActiveExchangeCount();

            $settingService->setExchangeBottlesTarget($targetQuantity, $admin->name);

            $auditNote = "Meta de botellones de cambio actualizada: {$previousTarget} → {$targetQuantity} u. (Cambios activos sin alterar: {$activeNow} u.)";
            if ($notes && trim($notes) !== '') {
                $auditNote .= ' | ' . trim($notes);
            }

            BottleCustodyMovement::create([
                'user_id' => $admin->id,
                'movement_type' => BottleCustodyMovement::TYPE_EXCHANGE_TARGET_UPDATED,
                'bottle_type' => OrderItem::TYPE_EXCHANGE,
                'bottle_condition' => BottleCustodyMovement::CONDITION_FULL,
                'quantity' => $targetQuantity,
                'proposed_quantity' => $previousTarget,
                'origin' => 'plant',
                'destination' => 'plant',
                'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                'confirmed_by_user_id' => $admin->id,
                'confirmed_at' => now(),
                'difference_reason' => "Cambio de meta: {$previousTarget} → {$targetQuantity}",
                'notes' => $auditNote,
                'created_at' => now(),
            ]);

            return $settingService->getExchangeBottlesTargetMetadata();
        });
    }

    /**
     * Acción del Administrador: Registrar botellones nuevos (Alta física en inventario de cambios).
     */
    public function registerNewExchangeBottles(
        User $admin,
        int $quantity,
        string $condition,
        string $reason,
        ?string $notes = null,
        bool $syncTarget = false
    ): BottleCustodyMovement {
        if ($quantity <= 0) {
            throw new OrderBusinessRuleException('La cantidad de botellones nuevos a dar de alta debe ser un entero positivo.', 'quantity', 422);
        }

        if (!in_array($condition, [BottleCustodyMovement::CONDITION_EMPTY, BottleCustodyMovement::CONDITION_FULL], true)) {
            throw new OrderBusinessRuleException('La condición inicial del botellón nuevo debe ser vacío apto o lleno listo.', 'bottle_condition', 422);
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new OrderBusinessRuleException('Debe indicar el motivo del alta (compra, reposición o incorporación).', 'reason', 422);
        }

        return DB::transaction(function () use ($admin, $quantity, $condition, $trimmedReason, $notes, $syncTarget) {
            $inv = PlantInventory::lockForUpdate()->firstOrCreate(['id' => 1]);
            $activeBefore = $this->getActiveExchangeCount($inv);

            if ($condition === BottleCustodyMovement::CONDITION_EMPTY) {
                $inv->increment('exchange_empty_available', $quantity);
                $condLabel = 'vacíos aptos en Planta';
                $dest = 'plant_empty_storage';
            } else {
                $inv->increment('exchange_full_available', $quantity);
                $condLabel = 'llenos libres en Planta';
                $dest = 'plant_full_storage';
            }

            $activeAfter = $activeBefore + $quantity;

            $targetNote = '';
            if ($syncTarget) {
                $settingService = app(SettingService::class);
                $previousTarget = $settingService->getExchangeBottlesTarget();
                $newTarget = $previousTarget > 0 ? ($previousTarget + $quantity) : $activeAfter;
                $settingService->setExchangeBottlesTarget($newTarget, $admin->name);
                $targetNote = " Meta: {$previousTarget} → {$newTarget} u.";
            }

            $auditNote = "Alta de {$quantity} botellón(es) nuevos de 20L ({$condLabel}) por {$trimmedReason}. Activos: {$activeBefore} → {$activeAfter}.{$targetNote}";
            if ($notes && trim($notes) !== '') {
                $auditNote .= ' | ' . trim($notes);
            }

            return BottleCustodyMovement::create([
                'user_id' => $admin->id,
                'movement_type' => BottleCustodyMovement::TYPE_EXCHANGE_NEW_ENTRY,
                'bottle_type' => OrderItem::TYPE_EXCHANGE,
                'bottle_condition' => $condition,
                'quantity' => $quantity,
                'proposed_quantity' => $quantity,
                'origin' => 'external_purchase',
                'destination' => $dest,
                'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                'confirmed_by_user_id' => $admin->id,
                'confirmed_at' => now(),
                'difference_reason' => "Alta ({$trimmedReason}): {$activeBefore} → {$activeAfter} activos",
                'notes' => $auditNote,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Reconteo / ajuste o reinicio físico editable de botellones de cambio de 20L.
     */
    public function reconcilePhysicalCount(
        User $actor,
        int $emptyCount,
        ?int $washingCount,
        int $fullCount,
        string $reason,
        ?string $notes = null,
        bool $syncTarget = false,
        ?int $truckFullCount = null,
        ?int $truckEmptyCount = null
    ): array {
        if ($emptyCount < 0) {
            throw new OrderBusinessRuleException('La cantidad de botellones vacíos en Planta no puede ser negativa.', 'empty_count', 422);
        }
        if ($washingCount !== null && $washingCount < 0) {
            throw new OrderBusinessRuleException('La cantidad de botellones en lavado no puede ser negativa.', 'washing_count', 422);
        }
        if ($fullCount < 0) {
            throw new OrderBusinessRuleException('La cantidad de botellones llenos en Planta no puede ser negativa.', 'full_count', 422);
        }
        if ($truckFullCount !== null && $truckFullCount < 0) {
            throw new OrderBusinessRuleException('La cantidad de botellones llenos en Camión no puede ser negativa.', 'truck_full_count', 422);
        }
        if ($truckEmptyCount !== null && $truckEmptyCount < 0) {
            throw new OrderBusinessRuleException('La cantidad de botellones vacíos en Camión no puede ser negativa.', 'truck_empty_count', 422);
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new OrderBusinessRuleException('Indica el motivo del ajuste o reinicio físico.', 'reason', 422);
        }

        return DB::transaction(function () use (
            $actor,
            $emptyCount,
            $washingCount,
            $fullCount,
            $trimmedReason,
            $notes,
            $syncTarget,
            $truckFullCount,
            $truckEmptyCount
        ) {
            $inv = PlantInventory::lockForUpdate()->firstOrCreate(['id' => 1]);

            $prevEmpty = (int) $inv->exchange_empty_available;
            $prevWashing = (int) $inv->exchange_washing_filling;
            $prevFull = (int) $inv->exchange_full_available;
            $prevReserved = (int) $inv->exchange_full_reserved;
            $finalWashingCount = $washingCount ?? $prevWashing;

            $prevPlantTotal = $prevEmpty + $prevWashing + $prevFull + $prevReserved;
            $activeBefore = $this->getActiveExchangeCount($inv);

            $updateData = [
                'exchange_empty_available' => $emptyCount,
                'exchange_washing_filling' => $finalWashingCount,
                'exchange_full_available' => $fullCount,
            ];

            if (is_null($inv->initial_count_completed_at)) {
                $updateData['initial_empty_count'] = $emptyCount;
                $updateData['initial_full_count'] = $fullCount;
                $updateData['initial_count_completed_at'] = now();
                $updateData['initial_count_user_id'] = $actor->id;
                $updateData['initial_count_notes'] = $notes ? trim($notes) : $trimmedReason;
            }

            $inv->update($updateData);
            $inv->refresh();

            $truckLog = '';
            if ($truckFullCount !== null || $truckEmptyCount !== null) {
                $soleDriver = User::role('Repartidor')
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->first()
                    ?? User::role('Repartidor')->orderBy('id')->first();

                if ($soleDriver) {
                    $truckInv = TruckInventory::lockForUpdate()->firstOrCreate(
                        ['driver_user_id' => $soleDriver->id],
                        [
                            'exchange_full_available' => 0,
                            'exchange_full_initial' => 0,
                            'exchange_full_delivered' => 0,
                            'exchange_empty_collected' => 0,
                        ]
                    );
                    $prevTruckFull = (int) $truckInv->exchange_full_available;
                    $prevTruckEmpty = (int) $truckInv->exchange_empty_collected;

                    $newTruckFull = $truckFullCount ?? $prevTruckFull;
                    $newTruckEmpty = $truckEmptyCount ?? $prevTruckEmpty;

                    $truckInv->update([
                        'exchange_full_available' => $newTruckFull,
                        'exchange_empty_collected' => $newTruckEmpty,
                    ]);

                    // Limpiar saldos residuales en registros inactivos si existen
                    TruckInventory::where('id', '!=', $truckInv->id)->update([
                        'exchange_full_available' => 0,
                        'exchange_empty_collected' => 0,
                    ]);

                    $truckLog = " · Camión: Llenos {$prevTruckFull}→{$newTruckFull}, Vacíos {$prevTruckEmpty}→{$newTruckEmpty}";
                }
            }

            $newPlantTotal = $emptyCount + $finalWashingCount + $fullCount + $prevReserved;
            $activeAfter = $this->getActiveExchangeCount($inv);
            $delta = $activeAfter - $activeBefore;

            $targetNote = '';
            $canModifyTarget = $actor->hasRole(['Administrador', 'Super Admin']);
            if ($canModifyTarget && $syncTarget && $activeAfter > 0) {
                $settingService = app(SettingService::class);
                $previousTarget = $settingService->getExchangeBottlesTarget();
                $settingService->setExchangeBottlesTarget($activeAfter, $actor->name);
                $targetNote = " Meta: {$previousTarget} → {$activeAfter} u.";
            }

            $deltaLabel = $delta > 0 ? "+{$delta}" : (string) $delta;
            $auditNote = "Ajuste ({$trimmedReason}): Planta Vacíos {$prevEmpty}→{$emptyCount}, Llenos {$prevFull}→{$fullCount}{$truckLog}. Total circuito: {$activeBefore}→{$activeAfter} u. ({$deltaLabel}).{$targetNote}";
            if ($notes && trim($notes) !== '') {
                $auditNote .= ' | ' . trim($notes);
            }

            BottleCustodyMovement::create([
                'user_id' => $actor->id,
                'movement_type' => BottleCustodyMovement::TYPE_PLANT_PHYSICAL_RECOUNT,
                'bottle_type' => OrderItem::TYPE_EXCHANGE,
                'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                'quantity' => abs($delta) > 0 ? abs($delta) : $activeAfter,
                'proposed_quantity' => $activeBefore,
                'origin' => 'physical_audit',
                'destination' => 'plant',
                'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                'confirmed_by_user_id' => $actor->id,
                'confirmed_at' => now(),
                'difference_reason' => "Ajuste ({$trimmedReason}): {$activeBefore} → {$activeAfter} u.",
                'notes' => $auditNote,
                'created_at' => now(),
            ]);

            return [
                'plant_before' => $prevPlantTotal,
                'plant_after' => $newPlantTotal,
                'delta' => $delta,
                'active_before' => $activeBefore,
                'active_after' => $activeAfter,
            ];
        });
    }

    /**
     * Acción del Administrador: Resolver una incidencia de botellón de cambio en revisión.
     */
    public function resolveExchangeIncident(
        User $admin,
        BottleIncident $incident,
        string $resolutionType,
        ?string $recoveryLocation = null,
        ?string $notes = null
    ): BottleIncident {
        if (!in_array($resolutionType, ['baja', 'recuperacion'], true)) {
            throw new OrderBusinessRuleException('Tipo de resolución inválido. Use baja o recuperacion.', 'resolution_type', 422);
        }

        return DB::transaction(function () use ($admin, $incident, $resolutionType, $recoveryLocation, $notes) {
            $lockedIncident = BottleIncident::lockForUpdate()->findOrFail($incident->id);

            if ($lockedIncident->bottle_type !== OrderItem::TYPE_EXCHANGE) {
                throw new OrderBusinessRuleException('Esta acción es exclusiva para incidencias de botellones de cambio.', 'bottle_type', 422);
            }

            if ($lockedIncident->status !== BottleIncident::STATUS_PENDING) {
                throw new OrderBusinessRuleException('Esta incidencia ya fue resuelta previamente y no puede procesarse dos veces.', 'incident', 422);
            }

            $inv = PlantInventory::lockForUpdate()->firstOrCreate(['id' => 1]);
            $activeBefore = $this->getActiveExchangeCount($inv);
            $qty = (int) $lockedIncident->quantity;
            $trimmedNotes = trim((string) $notes);

            if ($resolutionType === 'baja') {
                $lockedIncident->update([
                    'status' => BottleIncident::STATUS_RESOLVED,
                    'resolved_by_user_id' => $admin->id,
                    'resolved_at' => now(),
                    'resolution_notes' => 'Baja confirmada: ' . ($trimmedNotes !== '' ? $trimmedNotes : 'Retiro definitivo del envase dañado.'),
                ]);

                $auditNote = "Baja confirmada de {$qty} botellón(es) de cambio por incidencia #{$lockedIncident->id} ({$lockedIncident->damage_type}). Activos se mantienen en {$activeBefore}.";
                if ($trimmedNotes !== '') {
                    $auditNote .= " | {$trimmedNotes}";
                }

                BottleCustodyMovement::create([
                    'user_id' => $admin->id,
                    'movement_type' => BottleCustodyMovement::TYPE_EXCHANGE_WRITE_OFF,
                    'bottle_type' => OrderItem::TYPE_EXCHANGE,
                    'bottle_condition' => $lockedIncident->bottle_condition ?? BottleCustodyMovement::CONDITION_EMPTY,
                    'quantity' => $qty,
                    'proposed_quantity' => $qty,
                    'origin' => 'incident_quarantine',
                    'destination' => 'written_off',
                    'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                    'confirmed_by_user_id' => $admin->id,
                    'confirmed_at' => now(),
                    'difference_reason' => "Baja confirmada (Incidencia #{$lockedIncident->id})",
                    'notes' => $auditNote,
                    'created_at' => now(),
                ]);
            } else {
                $targetLoc = $recoveryLocation ?: (
                    ($lockedIncident->bottle_condition === BottleCustodyMovement::CONDITION_FULL)
                        ? 'plant_full'
                        : 'plant_empty'
                );

                [$cond, $dest, $locLabel] = $this->applyExchangeRecoveryToLocation($inv, $targetLoc, $qty);
                $activeAfter = $activeBefore + $qty;

                $lockedIncident->update([
                    'status' => BottleIncident::STATUS_RESOLVED,
                    'resolved_by_user_id' => $admin->id,
                    'resolved_at' => now(),
                    'resolution_notes' => "Recuperación hacia {$locLabel}: " . ($trimmedNotes !== '' ? $trimmedNotes : 'Verificado físicamente como apto.'),
                ]);

                $auditNote = "Recuperación de {$qty} botellón(es) de cambio (Incidencia #{$lockedIncident->id}) hacia {$locLabel}. Activos: {$activeBefore} → {$activeAfter}.";
                if ($trimmedNotes !== '') {
                    $auditNote .= " | {$trimmedNotes}";
                }

                BottleCustodyMovement::create([
                    'user_id' => $admin->id,
                    'movement_type' => BottleCustodyMovement::TYPE_EXCHANGE_RECOVERY,
                    'bottle_type' => OrderItem::TYPE_EXCHANGE,
                    'bottle_condition' => $cond,
                    'quantity' => $qty,
                    'proposed_quantity' => $qty,
                    'origin' => 'incident_quarantine',
                    'destination' => $dest,
                    'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                    'confirmed_by_user_id' => $admin->id,
                    'confirmed_at' => now(),
                    'difference_reason' => "Recuperación #{$lockedIncident->id}: {$activeBefore} → {$activeAfter} activos",
                    'notes' => $auditNote,
                    'created_at' => now(),
                ]);
            }

            return $lockedIncident->fresh(['reportedByUser', 'resolvedByUser']);
        });
    }

    /**
     * Acción del Administrador: Resolver una incidencia de botellón fijo de cliente.
     */
    public function resolveFixedIncident(
        User $admin,
        BottleIncident $incident,
        string $resolutionType,
        ?string $notes = null
    ): BottleIncident {
        if (!in_array($resolutionType, ['aclarado', 'cierre'], true)) {
            throw new OrderBusinessRuleException('Tipo de resolución inválido para botellón fijo. Use aclarado o cierre.', 'resolution_type', 422);
        }

        return DB::transaction(function () use ($admin, $incident, $resolutionType, $notes) {
            $lockedIncident = BottleIncident::lockForUpdate()->findOrFail($incident->id);

            if ($lockedIncident->bottle_type !== OrderItem::TYPE_FIXED) {
                throw new OrderBusinessRuleException('Esta acción aplica únicamente a incidencias de botellones fijos.', 'bottle_type', 422);
            }

            if ($lockedIncident->status !== BottleIncident::STATUS_PENDING) {
                throw new OrderBusinessRuleException('Esta incidencia ya fue resuelta previamente.', 'incident', 422);
            }

            $trimmedNotes = trim((string) $notes);
            $prefix = $resolutionType === 'aclarado'
                ? 'Aclarado / repuesto con cliente'
                : 'Cierre de daño confirmado';

            $resolutionText = $trimmedNotes !== ''
                ? "{$prefix}: {$trimmedNotes}"
                : $prefix;

            $lockedIncident->update([
                'status' => BottleIncident::STATUS_RESOLVED,
                'resolved_by_user_id' => $admin->id,
                'resolved_at' => now(),
                'resolution_notes' => $resolutionText,
            ]);

            BottleCustodyMovement::create([
                'order_id' => $lockedIncident->order_id,
                'order_item_id' => $lockedIncident->order_item_id,
                'customer_id' => $lockedIncident->customer_id,
                'user_id' => $admin->id,
                'movement_type' => BottleCustodyMovement::TYPE_BOTTLE_INCIDENT,
                'bottle_type' => OrderItem::TYPE_FIXED,
                'bottle_condition' => $lockedIncident->bottle_condition ?? BottleCustodyMovement::CONDITION_EMPTY,
                'quantity' => (int) $lockedIncident->quantity,
                'proposed_quantity' => (int) $lockedIncident->quantity,
                'origin' => 'incident_quarantine',
                'destination' => 'resolved',
                'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                'confirmed_by_user_id' => $admin->id,
                'confirmed_at' => now(),
                'difference_reason' => "Resolución de fijo (#{$lockedIncident->id}): {$prefix}",
                'notes' => "Incidencia fija #{$lockedIncident->id} resuelta ({$resolutionText}).",
                'created_at' => now(),
            ]);

            // Si tras resolver la incidencia ya no quedan unidades pendientes ni fijos bajo custodia, cerrar el pedido para no bloquear al cliente.
            if ($lockedIncident->order_id) {
                $lockedOrder = Order::with('items')->lockForUpdate()->find($lockedIncident->order_id);
                if ($lockedOrder && $lockedOrder->isActive() && !$lockedOrder->hasCollectedFixedCustody()) {
                    $allResolved = $lockedOrder->items->every(function (OrderItem $it) {
                        $resolved = (int) $it->delivered_quantity + (int) $it->cancelled_quantity + (int) $it->damaged_quantity;
                        return $resolved >= (int) $it->quantity;
                    });

                    if ($allResolved) {
                        $totalDelivered = (int) $lockedOrder->items->sum('delivered_quantity');
                        $newOrderStatus = $totalDelivered > 0 ? Order::STATUS_DELIVERED : Order::STATUS_CANCELLED;
                        $prevOrderStatus = $lockedOrder->status;
                        $lockedOrder->update(['status' => $newOrderStatus]);

                        OrderStatusHistory::create([
                            'order_id' => $lockedOrder->id,
                            'previous_status' => $prevOrderStatus,
                            'new_status' => $newOrderStatus,
                            'user_id' => $admin->id,
                            'reason' => "Pedido cerrado al resolver incidencia fija (#{$lockedIncident->id}): {$prefix}",
                            'created_at' => now(),
                        ]);

                        RouteStop::where('order_id', $lockedOrder->id)
                            ->where('status', RouteStop::STATUS_PENDING)
                            ->update([
                                'status' => RouteStop::STATUS_COMPLETED,
                                'completed_at' => now(),
                                'notes' => "Cerrado por resolución de incidencia #{$lockedIncident->id}",
                            ]);
                    }
                }
            }

            return $lockedIncident->fresh(['customer', 'order', 'reportedByUser', 'resolvedByUser']);
        });
    }

    /**
     * Acción del Administrador: Resolver unidades sin localizar (exchange_unlocated).
     */
    public function resolveUnlocatedExchange(
        User $admin,
        int $quantity,
        string $resolutionType,
        ?string $recoveryLocation = null,
        ?string $damageType = null,
        ?string $notes = null
    ): BottleCustodyMovement {
        if ($quantity <= 0) {
            throw new OrderBusinessRuleException('La cantidad a resolver debe ser mayor a cero.', 'quantity', 422);
        }

        if (!in_array($resolutionType, ['recuperacion', 'danado', 'baja'], true)) {
            throw new OrderBusinessRuleException('Tipo de resolución inválido para unidades sin localizar.', 'resolution_type', 422);
        }

        return DB::transaction(function () use ($admin, $quantity, $resolutionType, $recoveryLocation, $damageType, $notes) {
            $inv = PlantInventory::lockForUpdate()->firstOrCreate(['id' => 1]);
            $currentUnlocated = (int) ($inv->exchange_unlocated ?? 0);

            if ($currentUnlocated < $quantity) {
                throw new OrderBusinessRuleException(
                    "No se pueden resolver {$quantity} unidades sin localizar; actualmente solo hay {$currentUnlocated} pendientes de localizar.",
                    'quantity',
                    422
                );
            }

            $activeBefore = $this->getActiveExchangeCount($inv);
            $inv->decrement('exchange_unlocated', $quantity);
            $trimmedNotes = trim((string) $notes);

            if ($resolutionType === 'recuperacion') {
                $targetLoc = $recoveryLocation ?: 'plant_empty';
                [$cond, $dest, $locLabel] = $this->applyExchangeRecoveryToLocation($inv, $targetLoc, $quantity);
                $activeAfter = $activeBefore + $quantity;

                $auditNote = "Localización y recuperación de {$quantity} botellón(es) hacia {$locLabel}. Activos: {$activeBefore} → {$activeAfter}.";
                if ($trimmedNotes !== '') {
                    $auditNote .= " | {$trimmedNotes}";
                }

                return BottleCustodyMovement::create([
                    'user_id' => $admin->id,
                    'movement_type' => BottleCustodyMovement::TYPE_EXCHANGE_RECOVERY,
                    'bottle_type' => OrderItem::TYPE_EXCHANGE,
                    'bottle_condition' => $cond,
                    'quantity' => $quantity,
                    'proposed_quantity' => $quantity,
                    'origin' => 'unlocated_review',
                    'destination' => $dest,
                    'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                    'confirmed_by_user_id' => $admin->id,
                    'confirmed_at' => now(),
                    'difference_reason' => "Recuperación de sin localizar: {$activeBefore} → {$activeAfter} activos",
                    'notes' => $auditNote,
                    'created_at' => now(),
                ]);
            }

            if ($resolutionType === 'danado') {
                $validDamage = in_array($damageType, [
                    BottleIncident::DAMAGE_BROKEN,
                    BottleIncident::DAMAGE_CRACKED,
                    BottleIncident::DAMAGE_CONTAMINATED,
                    BottleIncident::DAMAGE_DEFORMED,
                    BottleIncident::DAMAGE_OTHER,
                ], true) ? $damageType : BottleIncident::DAMAGE_BROKEN;

                $incident = BottleIncident::create([
                    'reported_by_user_id' => $admin->id,
                    'bottle_type' => OrderItem::TYPE_EXCHANGE,
                    'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                    'quantity' => $quantity,
                    'stage' => BottleIncident::STAGE_STORAGE,
                    'damage_type' => $validDamage,
                    'status' => BottleIncident::STATUS_PENDING,
                    'notes' => 'Envase localizado con daño físico: ' . ($trimmedNotes !== '' ? $trimmedNotes : 'Separado en revisión por daño.'),
                ]);

                return BottleCustodyMovement::create([
                    'user_id' => $admin->id,
                    'movement_type' => BottleCustodyMovement::TYPE_BOTTLE_INCIDENT,
                    'bottle_type' => OrderItem::TYPE_EXCHANGE,
                    'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                    'quantity' => $quantity,
                    'proposed_quantity' => $quantity,
                    'origin' => 'unlocated_review',
                    'destination' => 'incident_quarantine',
                    'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                    'confirmed_by_user_id' => $admin->id,
                    'confirmed_at' => now(),
                    'difference_reason' => "Localizado con daño (Incidencia #{$incident->id})",
                    'notes' => "Envase sin localizar ubicado con daño ({$validDamage}) y separado en revisión (Incidencia #{$incident->id}).",
                    'created_at' => now(),
                ]);
            }

            // Baja definitiva de unidad sin localizar
            $auditNote = "Baja confirmada de {$quantity} botellón(es) de cambio sin localizar. Activos se mantienen en {$activeBefore}.";
            if ($trimmedNotes !== '') {
                $auditNote .= " | {$trimmedNotes}";
            }

            return BottleCustodyMovement::create([
                'user_id' => $admin->id,
                'movement_type' => BottleCustodyMovement::TYPE_EXCHANGE_WRITE_OFF,
                'bottle_type' => OrderItem::TYPE_EXCHANGE,
                'bottle_condition' => BottleCustodyMovement::CONDITION_EMPTY,
                'quantity' => $quantity,
                'proposed_quantity' => $quantity,
                'origin' => 'unlocated_review',
                'destination' => 'written_off',
                'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                'confirmed_by_user_id' => $admin->id,
                'confirmed_at' => now(),
                'difference_reason' => 'Baja confirmada por extravío / sin localizar',
                'notes' => $auditNote,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Reporta un inconveniente de botellones de cambio desde cualquier etapa (Planta o Camión).
     */
    public function reportExchangeInconvenience(User $reporter, array $data): array
    {
        $quantity = (int) ($data['quantity'] ?? 0);
        if ($quantity <= 0) {
            throw new OrderBusinessRuleException('La cantidad debe ser mayor a cero.', 'quantity', 422);
        }

        $originStage = trim((string) ($data['origin_stage'] ?? 'plant_empty'));
        $reason = trim((string) ($data['reason'] ?? 'rotura'));
        $locationStatus = trim((string) ($data['location_status'] ?? 'separado'));
        $notes = trim((string) ($data['notes'] ?? ''));

        if (strlen($notes) < 5) {
            $notes = "Inconveniente reportado ({$reason}) en {$originStage}";
        }

        if ($locationStatus !== 'sin_localizar' && $reason !== 'sin_localizar') {
            $stageMap = [
                'plant_empty' => BottleIncident::STAGE_RECEPTION,
                'plant_preparation' => BottleIncident::STAGE_WASHING,
                'plant_full' => BottleIncident::STAGE_STORAGE,
                'truck_full' => BottleIncident::STAGE_ON_TRUCK,
                'truck_empty' => BottleIncident::STAGE_ON_TRUCK,
            ];
            $mappedStage = $stageMap[$originStage] ?? BottleIncident::STAGE_RECEPTION;
            $condition = in_array($originStage, ['plant_full', 'truck_full'], true)
                ? BottleCustodyMovement::CONDITION_FULL
                : BottleCustodyMovement::CONDITION_EMPTY;

            $damageMap = [
                'rotura' => BottleIncident::DAMAGE_BROKEN,
                'fisura' => BottleIncident::DAMAGE_CRACKED,
                'cuello_roto' => BottleIncident::DAMAGE_BROKEN,
                'tapa_cuello' => BottleIncident::DAMAGE_BROKEN,
                'contaminacion' => BottleIncident::DAMAGE_CONTAMINATED,
                'deformacion' => BottleIncident::DAMAGE_DEFORMED,
                'otro' => BottleIncident::DAMAGE_OTHER,
            ];
            $mappedDamage = $damageMap[$reason] ?? BottleIncident::DAMAGE_BROKEN;

            $incident = app(PlantInventoryService::class)->recordBottleIncident($reporter, [
                'bottle_type' => OrderItem::TYPE_EXCHANGE,
                'bottle_condition' => $condition,
                'quantity' => $quantity,
                'stage' => $mappedStage,
                'damage_type' => $mappedDamage,
                'notes' => $notes,
                'photo_path' => $data['photo_path'] ?? null,
            ]);

            return [
                'type' => 'damaged_incident',
                'incident_id' => $incident->id,
                'quantity' => $quantity,
            ];
        }

        return DB::transaction(function () use ($reporter, $quantity, $originStage, $notes) {
            $inv = PlantInventory::lockForUpdate()->firstOrCreate(['id' => 1]);
            $activeBefore = $this->getActiveExchangeCount($inv);
            $condition = BottleCustodyMovement::CONDITION_EMPTY;
            $originLabel = 'Planta';

            if ($originStage === 'plant_empty') {
                if ($inv->exchange_empty_available < $quantity) {
                    throw new OrderBusinessRuleException("No hay suficientes vacíos aptos en Planta ({$inv->exchange_empty_available} disponibles).", 'quantity', 422);
                }
                $inv->decrement('exchange_empty_available', $quantity);
                $originLabel = 'Vacíos en Planta';
            } elseif ($originStage === 'plant_preparation') {
                if ($inv->exchange_washing_filling < $quantity) {
                    throw new OrderBusinessRuleException("No hay suficientes unidades en preparación en Planta ({$inv->exchange_washing_filling} disponibles).", 'quantity', 422);
                }
                $inv->decrement('exchange_washing_filling', $quantity);
                $originLabel = 'En preparación en Planta';
            } elseif ($originStage === 'plant_full') {
                if ($inv->exchange_full_available < $quantity) {
                    throw new OrderBusinessRuleException("No hay suficientes llenos libres en Planta ({$inv->exchange_full_available} disponibles).", 'quantity', 422);
                }
                $inv->decrement('exchange_full_available', $quantity);
                $condition = BottleCustodyMovement::CONDITION_FULL;
                $originLabel = 'Llenos libres en Planta';
            } elseif (in_array($originStage, ['truck_full', 'truck_empty'], true)) {
                $driver = $reporter->hasRole('Repartidor')
                    ? $reporter
                    : (User::role('Repartidor')->where('status', 'active')->orderBy('id')->first() ?? $reporter);
                $truckInv = TruckInventory::lockForUpdate()->firstOrCreate(
                    ['driver_user_id' => $driver->id],
                    [
                        'exchange_full_available' => 0,
                        'exchange_full_initial' => 0,
                        'exchange_full_delivered' => 0,
                        'exchange_empty_collected' => 0,
                    ]
                );

                if ($originStage === 'truck_full') {
                    if ($truckInv->exchange_full_available < $quantity) {
                        throw new OrderBusinessRuleException("No hay suficientes llenos disponibles en el camión ({$truckInv->exchange_full_available} disponibles).", 'quantity', 422);
                    }
                    $truckInv->decrement('exchange_full_available', $quantity);
                    $condition = BottleCustodyMovement::CONDITION_FULL;
                    $originLabel = 'Llenos en Camión';
                } else {
                    if ($truckInv->exchange_empty_collected < $quantity) {
                        throw new OrderBusinessRuleException("No hay suficientes vacíos recogidos en el camión ({$truckInv->exchange_empty_collected} disponibles).", 'quantity', 422);
                    }
                    $truckInv->decrement('exchange_empty_collected', $quantity);
                    $originLabel = 'Vacíos en Camión';
                }
            } else {
                throw new OrderBusinessRuleException('Etapa de origen inválida.', 'origin_stage', 422);
            }

            $inv->increment('exchange_unlocated', $quantity);
            $activeAfter = $activeBefore - $quantity;

            $movement = BottleCustodyMovement::create([
                'user_id' => $reporter->id,
                'movement_type' => BottleCustodyMovement::TYPE_EXCHANGE_INCONVENIENCE_REPORTED,
                'bottle_type' => OrderItem::TYPE_EXCHANGE,
                'bottle_condition' => $condition,
                'quantity' => $quantity,
                'proposed_quantity' => $quantity,
                'origin' => $originStage,
                'destination' => 'unlocated_review',
                'status' => BottleCustodyMovement::STATUS_ACCEPTED,
                'confirmed_by_user_id' => $reporter->id,
                'confirmed_at' => now(),
                'difference_reason' => "Sin localizar en {$originLabel}: {$notes}",
                'notes' => "Reportado sin localizar ({$quantity} u.) desde {$originLabel}. Activos: {$activeBefore} → {$activeAfter}. | {$notes}",
                'created_at' => now(),
            ]);

            return [
                'type' => 'unlocated',
                'movement_id' => $movement->id,
                'quantity' => $quantity,
            ];
        });
    }

    /**
     * Helper interno para aplicar la recuperación de unidades a la ubicación verificada.
     */
    protected function applyExchangeRecoveryToLocation(PlantInventory $inv, string $location, int $quantity): array
    {
        if ($location === 'plant_empty') {
            $inv->increment('exchange_empty_available', $quantity);
            return [BottleCustodyMovement::CONDITION_EMPTY, 'plant_empty_storage', 'Vacíos aptos en Planta'];
        }

        if ($location === 'plant_full') {
            $inv->increment('exchange_full_available', $quantity);
            return [BottleCustodyMovement::CONDITION_FULL, 'plant_full_storage', 'Llenos libres en Planta'];
        }

        if (in_array($location, ['truck_full', 'truck_empty'], true)) {
            $driver = User::role('Repartidor')->where('status', 'active')->orderBy('id')->first()
                ?? User::role('Repartidor')->orderBy('id')->first();

            if (!$driver) {
                $inv->increment('exchange_empty_available', $quantity);
                return [BottleCustodyMovement::CONDITION_EMPTY, 'plant_empty_storage', 'Vacíos aptos en Planta'];
            }

            $truckInv = TruckInventory::lockForUpdate()->firstOrCreate(
                ['driver_user_id' => $driver->id],
                [
                    'exchange_full_available' => 0,
                    'exchange_full_initial' => 0,
                    'exchange_full_delivered' => 0,
                    'exchange_empty_collected' => 0,
                ]
            );

            if ($location === 'truck_full') {
                $truckInv->increment('exchange_full_available', $quantity);
                return [BottleCustodyMovement::CONDITION_FULL, 'truck', 'Llenos disponibles en el camión'];
            }

            $truckInv->increment('exchange_empty_collected', $quantity);
            return [BottleCustodyMovement::CONDITION_EMPTY, 'truck', 'Vacíos recogidos en el camión'];
        }

        throw new OrderBusinessRuleException('Ubicación de recuperación inválida.', 'recovery_location', 422);
    }
}
