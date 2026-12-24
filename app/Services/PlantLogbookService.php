<?php

namespace App\Services;

use App\Models\PlantChlorinationLog;
use App\Models\PlantLogbookEntry;
use App\Models\PlantLogbookItem;
use App\Models\PlantLogbookMonthMeta;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PlantLogbookService
{
    public const TZ = 'America/Merida';

    public const FREQUENCIES = [
        'daily' => ['days' => 1, 'label' => 'DIARIO'],
        'every_2_days' => ['days' => 2, 'label' => '2 DÍAS'],
        'every_3_days' => ['days' => 3, 'label' => '3 DÍAS'],
        'weekly' => ['days' => 7, 'label' => 'SEMANAL'],
        'biweekly' => ['days' => 15, 'label' => 'QUINCENAL'],
        'monthly' => ['days' => 30, 'label' => 'MENSUAL'],
        'every_3_months' => ['days' => 90, 'label' => '3 MESES'],
        'yearly' => ['days' => 365, 'label' => 'ANUAL'],
    ];

    public const DEFAULT_ITEMS = [
        // 10 actividades de Mantenimiento (según formato físico de planta)
        ['logbook_type' => 'maintenance', 'name' => 'Revisión de llaves', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 1],
        ['logbook_type' => 'maintenance', 'name' => 'Retrolavado de filtro arena', 'frequency_type' => 'every_3_days', 'frequency_days' => 3, 'frequency_label' => '3 DÍAS', 'sort_order' => 2],
        ['logbook_type' => 'maintenance', 'name' => 'Retrolavado de filtro carbón', 'frequency_type' => 'every_3_days', 'frequency_days' => 3, 'frequency_label' => '3 DÍAS', 'sort_order' => 3],
        ['logbook_type' => 'maintenance', 'name' => 'Retrolavado suavizador', 'frequency_type' => 'every_2_days', 'frequency_days' => 2, 'frequency_label' => '2 DÍAS', 'sort_order' => 4],
        ['logbook_type' => 'maintenance', 'name' => 'Encendido de lámpara UV', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 5],
        ['logbook_type' => 'maintenance', 'name' => 'Encendido de ósmosis', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 6],
        ['logbook_type' => 'maintenance', 'name' => 'Cambio de elemento filtrante', 'frequency_type' => 'yearly', 'frequency_days' => 365, 'frequency_label' => 'ANUAL', 'sort_order' => 7],
        ['logbook_type' => 'maintenance', 'name' => 'Cambio filtro pulidor 1', 'frequency_type' => 'every_3_months', 'frequency_days' => 90, 'frequency_label' => '3 MESES', 'sort_order' => 8],
        ['logbook_type' => 'maintenance', 'name' => 'Cambio filtro pulidor 2', 'frequency_type' => 'every_3_months', 'frequency_days' => 90, 'frequency_label' => '3 MESES', 'sort_order' => 9],
        ['logbook_type' => 'maintenance', 'name' => 'Cambio lámpara UV', 'frequency_type' => 'yearly', 'frequency_days' => 365, 'frequency_label' => 'ANUAL', 'sort_order' => 10],

        // 10 actividades de Limpieza (según formato físico de planta)
        ['logbook_type' => 'cleaning', 'name' => 'Sanitización de boquillas', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 1],
        ['logbook_type' => 'cleaning', 'name' => 'Limpieza exterior', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 2],
        ['logbook_type' => 'cleaning', 'name' => 'Limpieza de interior', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 3],
        ['logbook_type' => 'cleaning', 'name' => 'Limpieza de área de filtros', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 4],
        ['logbook_type' => 'cleaning', 'name' => 'Limpieza de baños', 'frequency_type' => 'weekly', 'frequency_days' => 7, 'frequency_label' => 'SEMANAL', 'sort_order' => 5],
        ['logbook_type' => 'cleaning', 'name' => 'Limpieza área de tapas', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 6],
        ['logbook_type' => 'cleaning', 'name' => 'Limpieza racks de botellones', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 7],
        ['logbook_type' => 'cleaning', 'name' => 'Limpieza de cisternas', 'frequency_type' => 'monthly', 'frequency_days' => 30, 'frequency_label' => 'MENSUAL', 'sort_order' => 8],
        ['logbook_type' => 'cleaning', 'name' => 'Limpieza mesa de llenado', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 9],
        ['logbook_type' => 'cleaning', 'name' => 'Limpieza depósitos de tapas', 'frequency_type' => 'daily', 'frequency_days' => 1, 'frequency_label' => 'DIARIO', 'sort_order' => 10],
    ];

    public function ensureDefaultItems(): void
    {
        if (PlantLogbookItem::query()->exists()) {
            return;
        }

        $now = now();
        $rows = array_map(fn (array $item) => array_merge($item, [
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]), self::DEFAULT_ITEMS);

        PlantLogbookItem::query()->insert($rows);
    }

    public function todayDate(): Carbon
    {
        return Carbon::now(self::TZ)->startOfDay();
    }

    public function getPagePayload(Carbon $selectedDate, int $year, int $month): array
    {
        $this->ensureDefaultItems();

        $dateStr = $selectedDate->toDateString();
        $monthStart = Carbon::create($year, $month, 1, 0, 0, 0, self::TZ)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $daysInMonth = $monthStart->daysInMonth;

        $items = PlantLogbookItem::query()
            ->where('is_active', true)
            ->orderBy('logbook_type')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // Entradas del día seleccionado
        $dayEntries = PlantLogbookEntry::query()
            ->with(['recordedBy:id,name', 'updatedBy:id,name'])
            ->whereDate('log_date', $dateStr)
            ->get()
            ->keyBy('item_id');

        // Última fecha completada (en o antes del día seleccionado) para calcular alertas de frecuencia
        $lastCompletedByItem = PlantLogbookEntry::query()
            ->selectRaw('item_id, MAX(log_date) as last_date')
            ->where('is_completed', true)
            ->whereDate('log_date', '<=', $dateStr)
            ->groupBy('item_id')
            ->pluck('last_date', 'item_id');

        // Matriz del mes seleccionado
        $monthEntries = PlantLogbookEntry::query()
            ->with(['item:id,logbook_type,name', 'recordedBy:id,name'])
            ->where('is_completed', true)
            ->whereBetween('log_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('log_date')
            ->get();

        $matrixByItem = [];
        $monthNotesByType = [
            'maintenance' => [],
            'cleaning' => [],
        ];

        foreach ($monthEntries as $entry) {
            $dayNum = (int) Carbon::parse($entry->log_date)->day;
            $matrixByItem[$entry->item_id][$dayNum] = [
                'id' => $entry->id,
                'performed_at' => $entry->performed_at ? substr((string) $entry->performed_at, 0, 5) : null,
                'notes' => $entry->notes,
                'recorded_by' => $entry->recordedBy?->name,
            ];

            if (!empty($entry->notes) && $entry->item) {
                $type = $entry->item->logbook_type;
                if (isset($monthNotesByType[$type])) {
                    $monthNotesByType[$type][] = [
                        'id' => $entry->id,
                        'log_date' => Carbon::parse($entry->log_date)->format('d/m/Y'),
                        'performed_at' => $entry->performed_at ? substr((string) $entry->performed_at, 0, 5) : null,
                        'item_name' => $entry->item->name,
                        'notes' => $entry->notes,
                        'recorded_by' => $entry->recordedBy?->name ?? 'Operador',
                    ];
                }
            }
        }

        $formatItems = function (Collection $subset) use ($dayEntries, $lastCompletedByItem, $selectedDate, $matrixByItem): array {
            return $subset->values()->map(function (PlantLogbookItem $item) use ($dayEntries, $lastCompletedByItem, $selectedDate, $matrixByItem) {
                $todayEntry = $dayEntries->get($item->id);
                $isDoneToday = (bool) ($todayEntry && $todayEntry->is_completed);
                $lastDateRaw = $lastCompletedByItem->get($item->id);
                $lastDate = $lastDateRaw ? Carbon::parse($lastDateRaw, self::TZ)->startOfDay() : null;

                $dueStatus = 'due_today';
                $dueLabel = 'Toca hoy';
                $nextDueDate = null;

                if ($isDoneToday) {
                    $dueStatus = 'done_today';
                    $dueLabel = 'Realizado';
                    $nextDueDate = $selectedDate->copy()->addDays($item->frequency_days)->format('d/m/Y');
                } elseif ($item->frequency_days <= 1) {
                    $dueStatus = 'due_today';
                    $dueLabel = 'Pendiente hoy';
                } elseif ($lastDate) {
                    $nextDue = $lastDate->copy()->addDays($item->frequency_days);
                    $nextDueDate = $nextDue->format('d/m/Y');
                    $diff = (int) $selectedDate->diffInDays($nextDue, false);
                    if ($diff < 0) {
                        $dueStatus = 'overdue';
                        $overdueDays = abs($diff);
                        $dueLabel = "Atrasado {$overdueDays} d.";
                    } elseif ($diff === 0) {
                        $dueStatus = 'due_today';
                        $dueLabel = 'Toca hoy';
                    } else {
                        $dueStatus = 'upcoming';
                        $dueLabel = "En {$diff} d. ({$nextDue->format('d/m')})";
                    }
                } else {
                    $dueStatus = 'due_today';
                    $dueLabel = 'Sin registro previo';
                }

                $monthDaysMap = $matrixByItem[$item->id] ?? [];

                return [
                    'id' => $item->id,
                    'logbook_type' => $item->logbook_type,
                    'name' => $item->name,
                    'frequency_type' => $item->frequency_type,
                    'frequency_days' => $item->frequency_days,
                    'frequency_label' => $item->frequency_label,
                    'is_completed_today' => $isDoneToday,
                    'performed_at' => $todayEntry?->performed_at ? substr((string) $todayEntry->performed_at, 0, 5) : null,
                    'notes' => $todayEntry?->notes ?? '',
                    'recorded_by' => $todayEntry?->recordedBy?->name,
                    'last_completed_date' => $lastDate ? $lastDate->format('d/m/Y') : null,
                    'next_due_date' => $nextDueDate,
                    'due_status' => $dueStatus,
                    'due_label' => $dueLabel,
                    'month_days' => array_map('intval', array_keys($monthDaysMap)),
                    'month_count' => count($monthDaysMap),
                ];
            })->all();
        };

        $maintenanceItems = $formatItems($items->where('logbook_type', PlantLogbookItem::TYPE_MAINTENANCE));
        $cleaningItems = $formatItems($items->where('logbook_type', PlantLogbookItem::TYPE_CLEANING));

        $catalogItems = PlantLogbookItem::query()
            ->withCount('entries')
            ->orderBy('logbook_type')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (PlantLogbookItem $i) => [
                'id' => $i->id,
                'logbook_type' => $i->logbook_type,
                'name' => $i->name,
                'frequency_type' => $i->frequency_type,
                'frequency_days' => $i->frequency_days,
                'frequency_label' => $i->frequency_label,
                'sort_order' => $i->sort_order,
                'is_active' => (bool) $i->is_active,
                'entries_count' => (int) $i->entries_count,
            ])
            ->values()
            ->all();

        // Cloración del mes y del día
        $chlorinationMonth = PlantChlorinationLog::query()
            ->with(['recordedBy:id,name', 'updatedBy:id,name'])
            ->whereBetween('log_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('log_date', 'desc')
            ->orderBy('log_time', 'desc')
            ->get()
            ->map(fn (PlantChlorinationLog $log) => [
                'id' => $log->id,
                'log_date' => Carbon::parse($log->log_date)->toDateString(),
                'log_date_display' => Carbon::parse($log->log_date)->format('d/m/Y'),
                'log_time' => substr((string) $log->log_time, 0, 5),
                'initial_liters' => (int) $log->initial_liters,
                'final_liters' => (int) $log->final_liters,
                'added_liters' => max(0, (int) $log->final_liters - (int) $log->initial_liters),
                'hypochlorite_ml' => (float) $log->hypochlorite_ml,
                'chlorine_ppm' => (float) $log->chlorine_ppm,
                'notes' => $log->notes ?? '',
                'recorded_by' => $log->recordedBy?->name ?? 'Operador',
                'updated_by' => $log->updatedBy?->name,
            ])
            ->values();

        $chlorinationDay = $chlorinationMonth
            ->where('log_date', $dateStr)
            ->sortBy('log_time')
            ->values()
            ->all();

        // Metadatos del mes (quién realiza y supervisor para PDF)
        $metaRows = PlantLogbookMonthMeta::query()
            ->where('year', $year)
            ->where('month', $month)
            ->get()
            ->keyBy('logbook_type');

        $defaultPerformer = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Operador Planta', 'Operador de Planta']))->value('name') ?: 'Operador de Planta';
        $defaultSupervisor = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Administrador', 'Super Admin']))->value('name') ?: 'Administrador';

        $monthMeta = [];
        foreach (['maintenance', 'cleaning', 'chlorination'] as $t) {
            $m = $metaRows->get($t);
            $monthMeta[$t] = [
                'performer_name' => $m?->performer_name ?? $defaultPerformer,
                'supervisor_name' => $m?->supervisor_name ?? $defaultSupervisor,
                'general_notes' => $m?->general_notes ?? '',
            ];
        }

        $countDone = fn (array $arr) => count(array_filter($arr, fn ($i) => $i['is_completed_today']));
        $countDue = fn (array $arr) => count(array_filter($arr, fn ($i) => in_array($i['due_status'], ['due_today', 'overdue'], true)));

        return [
            'selectedDate' => $dateStr,
            'todayDate' => $this->todayDate()->toDateString(),
            'selectedYear' => $year,
            'selectedMonth' => $month,
            'daysInMonth' => $daysInMonth,
            'monthLabel' => ucfirst($monthStart->locale('es')->isoFormat('MMMM YYYY')),
            'maintenanceItems' => $maintenanceItems,
            'cleaningItems' => $cleaningItems,
            'catalogItems' => $catalogItems,
            'frequencyOptions' => collect(self::FREQUENCIES)->map(fn ($cfg, $key) => [
                'value' => $key,
                'label' => $cfg['label'],
                'days' => $cfg['days'],
            ])->values()->all(),
            'chlorinationDayLogs' => $chlorinationDay,
            'chlorinationMonthLogs' => $chlorinationMonth->all(),
            'monthNotes' => $monthNotesByType,
            'monthMeta' => $monthMeta,
            'summary' => [
                'maintenance_done_today' => $countDone($maintenanceItems),
                'maintenance_due_today' => $countDue($maintenanceItems),
                'maintenance_total' => count($maintenanceItems),
                'cleaning_done_today' => $countDone($cleaningItems),
                'cleaning_due_today' => $countDue($cleaningItems),
                'cleaning_total' => count($cleaningItems),
                'chlorination_today_count' => count($chlorinationDay),
                'chlorination_month_count' => $chlorinationMonth->count(),
            ],
        ];
    }

    public function toggleEntry(
        PlantLogbookItem $item,
        string $logDate,
        bool $isCompleted,
        ?string $performedAt,
        ?string $notes,
        User $actor
    ): PlantLogbookEntry {
        $entry = PlantLogbookEntry::query()->firstOrNew([
            'item_id' => $item->id,
            'log_date' => $logDate,
        ]);

        if (!$entry->exists) {
            $entry->recorded_by_user_id = $actor->id;
        }

        $entry->is_completed = $isCompleted;
        $entry->performed_at = $isCompleted
            ? ($performedAt ?: Carbon::now(self::TZ)->format('H:i'))
            : null;
        $entry->notes = $notes !== null ? (trim($notes) ?: null) : $entry->notes;
        $entry->updated_by_user_id = $actor->id;
        $entry->save();

        return $entry;
    }

    public function saveChlorinationLog(array $data, User $actor, ?PlantChlorinationLog $existing = null): PlantChlorinationLog
    {
        $log = $existing ?? new PlantChlorinationLog();
        if (!$log->exists) {
            $log->recorded_by_user_id = $actor->id;
        }

        $log->log_date = $data['log_date'];
        $log->log_time = $data['log_time'];
        $log->initial_liters = (int) $data['initial_liters'];
        $log->final_liters = (int) $data['final_liters'];
        $log->hypochlorite_ml = round((float) $data['hypochlorite_ml'], 2);
        $log->chlorine_ppm = round((float) $data['chlorine_ppm'], 2);
        $log->notes = !empty($data['notes']) ? trim((string) $data['notes']) : null;
        $log->updated_by_user_id = $actor->id;
        $log->save();

        return $log;
    }

    public function saveMonthMeta(int $year, int $month, string $type, array $data, User $actor): PlantLogbookMonthMeta
    {
        return PlantLogbookMonthMeta::query()->updateOrCreate(
            [
                'year' => $year,
                'month' => $month,
                'logbook_type' => $type,
            ],
            [
                'performer_name' => !empty($data['performer_name']) ? trim((string) $data['performer_name']) : null,
                'supervisor_name' => !empty($data['supervisor_name']) ? trim((string) $data['supervisor_name']) : null,
                'general_notes' => !empty($data['general_notes']) ? trim((string) $data['general_notes']) : null,
                'updated_by_user_id' => $actor->id,
            ]
        );
    }

    public function getPdfData(int $year, int $month): array
    {
        $monthStart = Carbon::create($year, $month, 1, 0, 0, 0, self::TZ)->startOfDay();
        $payload = $this->getPagePayload($monthStart, $year, $month);

        $chlorinationAsc = collect($payload['chlorinationMonthLogs'])
            ->sortBy([
                ['log_date', 'asc'],
                ['log_time', 'asc'],
            ])
            ->values()
            ->all();

        $dayMeta = [];
        $dayLetters = ['D', 'L', 'M', 'X', 'J', 'V', 'S'];
        for ($d = 1; $d <= $payload['daysInMonth']; $d++) {
            $dow = Carbon::create($year, $month, $d, 12, 0, 0, self::TZ)->dayOfWeek;
            $dayMeta[$d] = [
                'letter' => $dayLetters[$dow],
                'is_sunday' => $dow === 0,
            ];
        }

        $ppmValues = collect($chlorinationAsc)->pluck('chlorine_ppm')->filter(fn ($v) => $v !== null);
        $chlorinationStats = [
            'count' => count($chlorinationAsc),
            'total_added_liters' => (int) collect($chlorinationAsc)->sum('added_liters'),
            'total_hypochlorite_ml' => round((float) collect($chlorinationAsc)->sum('hypochlorite_ml'), 2),
            'avg_ppm' => $ppmValues->count() > 0 ? round((float) $ppmValues->avg(), 2) : null,
            'min_ppm' => $ppmValues->count() > 0 ? round((float) $ppmValues->min(), 2) : null,
            'max_ppm' => $ppmValues->count() > 0 ? round((float) $ppmValues->max(), 2) : null,
        ];

        $payload['chlorinationAsc'] = $chlorinationAsc;
        $payload['chlorinationStats'] = $chlorinationStats;
        $payload['dayMeta'] = $dayMeta;
        $payload['monthName'] = mb_strtoupper($monthStart->locale('es')->isoFormat('MMMM'), 'UTF-8');
        $payload['generatedAt'] = Carbon::now(self::TZ)->format('d/m/Y H:i');

        return $payload;
    }
}
