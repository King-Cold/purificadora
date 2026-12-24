<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Planta\LogbookController as PlantaLogbookController;
use App\Models\PlantChlorinationLog;
use App\Models\PlantLogbookItem;
use App\Services\PlantLogbookService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class LogbookController extends Controller
{
    public function __construct(
        protected PlantLogbookService $logbookService
    ) {}

    public function index(Request $request): Response
    {
        $today = $this->logbookService->todayDate();
        $dateParam = $request->query('date');
        $selectedDate = $dateParam ? Carbon::parse($dateParam, PlantLogbookService::TZ)->startOfDay() : $today->copy();

        $year = (int) $request->query('year', $selectedDate->year);
        $month = (int) $request->query('month', $selectedDate->month);
        $month = max(1, min(12, $month));

        // Si el usuario cambió de mes/año pero la fecha seleccionada pertenece a otro mes, ajustar al día 1 del mes (o hoy si es el mes actual)
        if ($selectedDate->year !== $year || $selectedDate->month !== $month) {
            $selectedDate = ($today->year === $year && $today->month === $month)
                ? $today->copy()
                : Carbon::create($year, $month, 1, 0, 0, 0, PlantLogbookService::TZ)->startOfDay();
        }

        $payload = $this->logbookService->getPagePayload($selectedDate, $year, $month);

        return Inertia::render('Admin/Logbooks/Index', array_merge($payload, [
            'activeTab' => in_array($request->query('tab'), ['maintenance', 'cleaning', 'chlorination'], true)
                ? $request->query('tab')
                : 'maintenance',
        ]));
    }

    public function toggleEntry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'integer', 'exists:plant_logbook_items,id'],
            'log_date' => ['required', 'date'],
            'is_completed' => ['required', 'boolean'],
            'performed_at' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $item = PlantLogbookItem::findOrFail($validated['item_id']);

        $this->logbookService->toggleEntry(
            $item,
            $validated['log_date'],
            (bool) $validated['is_completed'],
            $validated['performed_at'] ?? null,
            $validated['notes'] ?? null,
            $request->user()
        );

        return back()->with('success', $validated['is_completed']
            ? "Registro actualizado para «{$item->name}»."
            : "Actividad «{$item->name}» desmarcada.");
    }

    public function storeChlorination(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'log_date' => ['required', 'date'],
            'log_time' => ['required', 'date_format:H:i'],
            'initial_liters' => ['required', 'integer', 'min:0', 'max:100000'],
            'final_liters' => ['required', 'integer', 'min:0', 'max:100000', 'gte:initial_liters'],
            'hypochlorite_ml' => ['required', 'numeric', 'min:0', 'max:50000'],
            'chlorine_ppm' => ['required', 'numeric', 'min:0', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'final_liters.gte' => 'El nivel final de la cisterna debe ser mayor o igual al nivel inicial.',
        ]);

        $this->logbookService->saveChlorinationLog($validated, $request->user());

        return back()->with('success', 'Lectura de cloración registrada.');
    }

    public function updateChlorination(Request $request, PlantChlorinationLog $log): RedirectResponse
    {
        $validated = $request->validate([
            'log_date' => ['required', 'date'],
            'log_time' => ['required', 'date_format:H:i'],
            'initial_liters' => ['required', 'integer', 'min:0', 'max:100000'],
            'final_liters' => ['required', 'integer', 'min:0', 'max:100000', 'gte:initial_liters'],
            'hypochlorite_ml' => ['required', 'numeric', 'min:0', 'max:50000'],
            'chlorine_ppm' => ['required', 'numeric', 'min:0', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'final_liters.gte' => 'El nivel final de la cisterna debe ser mayor o igual al nivel inicial.',
        ]);

        $this->logbookService->saveChlorinationLog($validated, $request->user(), $log);

        return back()->with('success', 'Lectura de cloración actualizada.');
    }

    public function destroyChlorination(PlantChlorinationLog $log): RedirectResponse
    {
        $log->delete();

        return back()->with('success', 'Lectura de cloración eliminada.');
    }

    public function updateMonthMeta(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'logbook_type' => ['required', 'in:maintenance,cleaning,chlorination'],
            'performer_name' => ['nullable', 'string', 'max:150'],
            'supervisor_name' => ['nullable', 'string', 'max:150'],
            'general_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->logbookService->saveMonthMeta(
            (int) $validated['year'],
            (int) $validated['month'],
            $validated['logbook_type'],
            $validated,
            $request->user()
        );

        return back()->with('success', 'Datos de responsables y encabezados guardados para el PDF.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $freqKeys = array_keys(PlantLogbookService::FREQUENCIES);
        $validated = $request->validate([
            'logbook_type' => ['required', 'in:maintenance,cleaning'],
            'name' => ['required', 'string', 'max:160'],
            'frequency_type' => ['required', 'in:' . implode(',', $freqKeys)],
        ], [
            'name.required' => 'Escribe el nombre de la actividad o equipo.',
        ]);

        $freq = PlantLogbookService::FREQUENCIES[$validated['frequency_type']];
        $nextOrder = (int) PlantLogbookItem::where('logbook_type', $validated['logbook_type'])->max('sort_order') + 1;

        PlantLogbookItem::create([
            'logbook_type' => $validated['logbook_type'],
            'name' => trim($validated['name']),
            'frequency_type' => $validated['frequency_type'],
            'frequency_days' => $freq['days'],
            'frequency_label' => $freq['label'],
            'sort_order' => $nextOrder,
            'is_active' => true,
        ]);

        return back()->with('success', 'Actividad agregada correctamente a la bitácora.');
    }

    public function updateItem(Request $request, PlantLogbookItem $item): RedirectResponse
    {
        $freqKeys = array_keys(PlantLogbookService::FREQUENCIES);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'frequency_type' => ['required', 'in:' . implode(',', $freqKeys)],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Escribe el nombre de la actividad o equipo.',
        ]);

        $freq = PlantLogbookService::FREQUENCIES[$validated['frequency_type']];

        $item->update([
            'name' => trim($validated['name']),
            'frequency_type' => $validated['frequency_type'],
            'frequency_days' => $freq['days'],
            'frequency_label' => $freq['label'],
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $item->is_active,
        ]);

        return back()->with('success', "Actividad «{$item->name}» actualizada.");
    }

    public function destroyItem(PlantLogbookItem $item): RedirectResponse
    {
        if ($item->entries()->exists()) {
            $item->update(['is_active' => false]);
            return back()->with('success', "Actividad «{$item->name}» desactivada (conserva su historial en meses anteriores).");
        }

        $name = $item->name;
        $item->delete();

        return back()->with('success', "Actividad «{$name}» eliminada.");
    }

    public function downloadPdf(Request $request, string $type): HttpResponse
    {
        return PlantaLogbookController::renderPdfResponse($this->logbookService, $request, $type);
    }
}
