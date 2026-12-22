<?php

namespace App\Http\Controllers\Planta;

use App\Http\Controllers\Controller;
use App\Models\PlantChlorinationLog;
use App\Models\PlantLogbookItem;
use App\Services\PlantLogbookService;
use Barryvdh\DomPDF\Facade\Pdf;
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

        $payload = $this->logbookService->getPagePayload($selectedDate, $year, $month);

        return Inertia::render('Planta/Logbooks/Index', array_merge($payload, [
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

        $user = $request->user();
        $isAdmin = $user->hasAnyRole(['Administrador', 'Super Admin']);
        $todayStr = $this->logbookService->todayDate()->toDateString();

        if (!$isAdmin && $validated['log_date'] !== $todayStr) {
            return back()->withErrors([
                'logbook' => 'Como operador solo puedes registrar o modificar actividades del día de hoy. Para fechas anteriores solicita apoyo al Administrador.',
            ]);
        }

        $item = PlantLogbookItem::findOrFail($validated['item_id']);

        $this->logbookService->toggleEntry(
            $item,
            $validated['log_date'],
            (bool) $validated['is_completed'],
            $validated['performed_at'] ?? null,
            $validated['notes'] ?? null,
            $user
        );

        return back()->with('success', $validated['is_completed']
            ? "Actividad «{$item->name}» registrada."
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

        $user = $request->user();
        $isAdmin = $user->hasAnyRole(['Administrador', 'Super Admin']);
        $todayStr = $this->logbookService->todayDate()->toDateString();

        if (!$isAdmin && $validated['log_date'] !== $todayStr) {
            return back()->withErrors([
                'chlorination' => 'Solo puedes registrar lecturas de cloración para el día de hoy.',
            ]);
        }

        $this->logbookService->saveChlorinationLog($validated, $user);

        return back()->with('success', 'Registro de cloración guardado correctamente.');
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

        $user = $request->user();
        $isAdmin = $user->hasAnyRole(['Administrador', 'Super Admin']);
        $todayStr = $this->logbookService->todayDate()->toDateString();

        if (!$isAdmin && Carbon::parse($log->log_date)->toDateString() !== $todayStr) {
            return back()->withErrors([
                'chlorination' => 'Solo el Administrador puede editar lecturas de días anteriores.',
            ]);
        }

        $this->logbookService->saveChlorinationLog($validated, $user, $log);

        return back()->with('success', 'Registro de cloración actualizado.');
    }

    public function destroyChlorination(Request $request, PlantChlorinationLog $log): RedirectResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasAnyRole(['Administrador', 'Super Admin']);
        $todayStr = $this->logbookService->todayDate()->toDateString();

        if (!$isAdmin && Carbon::parse($log->log_date)->toDateString() !== $todayStr) {
            return back()->withErrors([
                'chlorination' => 'Solo el Administrador puede eliminar lecturas de días anteriores.',
            ]);
        }

        $log->delete();

        return back()->with('success', 'Registro de cloración eliminado.');
    }

    public function downloadPdf(Request $request, string $type): HttpResponse
    {
        return self::renderPdfResponse($this->logbookService, $request, $type);
    }

    public static function renderPdfResponse(
        PlantLogbookService $service,
        Request $request,
        string $type
    ): HttpResponse {
        if (!in_array($type, ['maintenance', 'cleaning', 'chlorination', 'complete'], true)) {
            abort(404);
        }

        $today = $service->todayDate();
        $year = max(2020, min(2100, (int) $request->query('year', $today->year)));
        $month = max(1, min(12, (int) $request->query('month', $today->month)));
        $monthPadded = str_pad((string) $month, 2, '0', STR_PAD_LEFT);

        $data = $service->getPdfData($year, $month);

        if ($type === 'maintenance' || $type === 'cleaning') {
            $isMaintenance = $type === 'maintenance';
            $pdf = Pdf::loadView('pdf.plant-logbook-matrix', [
                'title' => $isMaintenance
                    ? 'BITÁCORA DE REGISTRO DE MANTENIMIENTO'
                    : 'BITÁCORA DE REGISTRO DE LIMPIEZA',
                'subtitle' => $isMaintenance
                    ? 'Control de operación, retrolavados y mantenimiento preventivo de equipos de purificación'
                    : 'Control sanitario de limpieza, desinfección de áreas y sanitización de equipos',
                'formCode' => $isMaintenance ? 'FOR-PLA-01' : 'FOR-PLA-02',
                'items' => $isMaintenance ? $data['maintenanceItems'] : $data['cleaningItems'],
                'notes' => $data['monthNotes'][$type] ?? [],
                'meta' => $data['monthMeta'][$type],
                'daysInMonth' => $data['daysInMonth'],
                'dayMeta' => $data['dayMeta'],
                'monthName' => $data['monthName'],
                'year' => $year,
                'generatedAt' => $data['generatedAt'],
                'accentColor' => $isMaintenance ? '#0C2D48' : '#0891B2',
            ])->setPaper('letter', 'landscape');

            $filename = $isMaintenance
                ? "bitacora-mantenimiento-{$year}-{$monthPadded}.pdf"
                : "bitacora-limpieza-{$year}-{$monthPadded}.pdf";

            return $pdf->download($filename);
        }

        if ($type === 'chlorination') {
            $pdf = Pdf::loadView('pdf.plant-logbook-chlorination', [
                'logs' => $data['chlorinationAsc'],
                'stats' => $data['chlorinationStats'],
                'meta' => $data['monthMeta']['chlorination'],
                'monthName' => $data['monthName'],
                'year' => $year,
                'generatedAt' => $data['generatedAt'],
            ])->setPaper('letter', 'portrait');

            return $pdf->download("bitacora-cloracion-{$year}-{$monthPadded}.pdf");
        }

        $pdf = Pdf::loadView('pdf.plant-logbook-complete', [
            'data' => $data,
            'year' => $year,
        ])->setPaper('letter', 'landscape');

        return $pdf->download("bitacoras-planta-{$year}-{$monthPadded}.pdf");
    }
}
