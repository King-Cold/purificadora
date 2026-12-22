<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderCharge;
use App\Models\OrderPayment;
use App\Models\OrderReview;
use App\Models\PlantCounterRefill;
use App\Services\PlantInventoryService;
use App\Services\PlantLogbookService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class MonthlySummaryPdfController extends Controller
{
    public function __construct(
        protected PlantInventoryService $plantInventoryService,
        protected PlantLogbookService $logbookService
    ) {}

    public function __invoke(Request $request): Response
    {
        $tz = 'America/Merida';
        $now = Carbon::now($tz);
        $year = max(2020, min(2100, (int) $request->query('year', $now->year)));
        $month = max(1, min(12, (int) $request->query('month', $now->month)));

        $monthStartLocal = Carbon::create($year, $month, 1, 0, 0, 0, $tz)->startOfMonth();
        $monthEndLocal = $monthStartLocal->copy()->endOfMonth();
        $monthStartUtc = $monthStartLocal->copy()->utc();
        $monthEndUtc = $monthEndLocal->copy()->utc();

        $prevStartUtc = $monthStartLocal->copy()->subMonthNoOverflow()->startOfMonth()->utc();
        $prevEndUtc = $monthStartLocal->copy()->subMonthNoOverflow()->endOfMonth()->utc();

        // 1. Ingresos del mes vs mes anterior
        $routeRevenue = (float) OrderPayment::whereBetween('created_at', [$monthStartUtc, $monthEndUtc])->sum('amount');
        $counterRevenue = (float) PlantCounterRefill::whereBetween('created_at', [$monthStartUtc, $monthEndUtc])->sum('total_amount');
        $totalRevenue = round($routeRevenue + $counterRevenue, 2);

        $prevRouteRev = (float) OrderPayment::whereBetween('created_at', [$prevStartUtc, $prevEndUtc])->sum('amount');
        $prevCounterRev = (float) PlantCounterRefill::whereBetween('created_at', [$prevStartUtc, $prevEndUtc])->sum('total_amount');
        $prevTotalRevenue = round($prevRouteRev + $prevCounterRev, 2);

        $revenueDeltaPct = null;
        if ($prevTotalRevenue > 0) {
            $revenueDeltaPct = round((($totalRevenue - $prevTotalRevenue) / $prevTotalRevenue) * 100, 1);
        }

        // Cartera pendiente actual
        $pendingDebtAmount = round((float) OrderCharge::whereIn('status', [
            OrderCharge::STATUS_PENDING,
            OrderCharge::STATUS_PARTIALLY_PAID,
        ])->selectRaw('COALESCE(SUM(CASE WHEN total_amount - paid_amount > 0 THEN total_amount - paid_amount ELSE 0 END), 0) as pending')->value('pending'), 2);

        $debtorsCount = (int) OrderCharge::whereIn('status', [
            OrderCharge::STATUS_PENDING,
            OrderCharge::STATUS_PARTIALLY_PAID,
        ])->distinct('customer_id')->count('customer_id');

        $collectionDenominator = $totalRevenue + $pendingDebtAmount;
        $collectionRate = $collectionDenominator > 0
            ? (int) round(($totalRevenue / $collectionDenominator) * 100)
            : 100;

        // 2. Volumen 20L por canal en el mes
        $counterBottles = (int) PlantCounterRefill::whereBetween('created_at', [$monthStartUtc, $monthEndUtc])->sum('quantity');
        $counterServices = (int) PlantCounterRefill::whereBetween('created_at', [$monthStartUtc, $monthEndUtc])->count();

        $exchangeCharges = OrderCharge::whereBetween('created_at', [$monthStartUtc, $monthEndUtc])
            ->where('bottle_type', 'exchange')
            ->selectRaw('COALESCE(SUM(quantity_delivered), 0) as qty, COALESCE(SUM(total_amount), 0) as amt')
            ->first();

        $fixedCharges = OrderCharge::whereBetween('created_at', [$monthStartUtc, $monthEndUtc])
            ->where('bottle_type', 'fixed')
            ->selectRaw('COALESCE(SUM(quantity_delivered), 0) as qty, COALESCE(SUM(total_amount), 0) as amt')
            ->first();

        $exchangeBottles = (int) ($exchangeCharges->qty ?? 0);
        $exchangeAmount = round((float) ($exchangeCharges->amt ?? 0), 2);
        $fixedBottles = (int) ($fixedCharges->qty ?? 0);
        $fixedAmount = round((float) ($fixedCharges->amt ?? 0), 2);
        $totalBottles = $counterBottles + $exchangeBottles + $fixedBottles;

        // 3. Pedidos del mes por estado
        $ordersTotal = (int) Order::whereBetween('created_at', [$monthStartUtc, $monthEndUtc])->count();
        $ordersDelivered = (int) Order::whereBetween('created_at', [$monthStartUtc, $monthEndUtc])
            ->where('status', Order::STATUS_DELIVERED)->count();
        $ordersCancelled = (int) Order::whereBetween('created_at', [$monthStartUtc, $monthEndUtc])
            ->where('status', Order::STATUS_CANCELLED)->count();
        $ordersActive = max(0, $ordersTotal - $ordersDelivered - $ordersCancelled);

        // 4. Clientes y cobertura por zona
        $totalCustomers = (int) Customer::count();
        $newCustomersMonth = (int) Customer::whereBetween('created_at', [$monthStartUtc, $monthEndUtc])->count();
        $zonesMap = CustomerAddress::zonesMap(false);
        $zoneCountsRaw = CustomerAddress::select('delivery_zone', DB::raw('COUNT(*) as total'))
            ->whereNotNull('delivery_zone')
            ->groupBy('delivery_zone')
            ->pluck('total', 'delivery_zone');

        $zones = [];
        foreach ($zonesMap as $key => $label) {
            $zones[] = [
                'label' => $label,
                'count' => (int) ($zoneCountsRaw[$key] ?? 0),
            ];
        }

        // 5. Reseñas del mes
        $reviewsMonth = OrderReview::whereBetween('created_at', [$monthStartUtc, $monthEndUtc]);
        $reviewsCount = (int) (clone $reviewsMonth)->count();
        $reviewsAvg = $reviewsCount > 0 ? round((float) (clone $reviewsMonth)->avg('rating'), 2) : null;

        // 6. Estado actual de inventario 20L
        $exchangeState = $this->plantInventoryService->getExchangeSupervisionState();
        $invSummary = $exchangeState['summary'] ?? [];
        $inventory = [
            'available_full_total' => (int) ($invSummary['available_full_total'] ?? 0),
            'plant_in_preparation' => (int) ($invSummary['plant_in_preparation'] ?? 0),
            'empty_total' => (int) ($invSummary['plant_empty_available'] ?? 0) + (int) ($invSummary['truck_empty_collected'] ?? 0),
            'active_total' => (int) ($invSummary['active_total'] ?? 0),
            'target_quantity' => (int) ($invSummary['target_quantity'] ?? 0),
            'pending_incidents_count' => count($exchangeState['pending_incidents'] ?? [])
                + count($exchangeState['pending_fixed_incidents'] ?? [])
                + ((int) ($invSummary['unlocated_in_review'] ?? 0) > 0 ? 1 : 0),
        ];

        // 7. Resumen de Bitácoras Sanitarias del mes
        $logbookData = $this->logbookService->getPdfData($year, $month);
        $maintenanceChecks = (int) collect($logbookData['maintenanceItems'])->sum('month_count');
        $cleaningChecks = (int) collect($logbookData['cleaningItems'])->sum('month_count');

        $monthName = mb_strtoupper($monthStartLocal->locale('es')->isoFormat('MMMM'), 'UTF-8');
        $monthPadded = str_pad((string) $month, 2, '0', STR_PAD_LEFT);

        $pdf = Pdf::loadView('pdf.admin-monthly-summary', [
            'monthName' => $monthName,
            'year' => $year,
            'generatedAt' => $now->format('d/m/Y H:i'),
            'generatedBy' => $request->user()?->name ?? 'Administrador',
            'finance' => [
                'total_revenue' => $totalRevenue,
                'prev_total_revenue' => $prevTotalRevenue,
                'delta_pct' => $revenueDeltaPct,
                'route_revenue' => round($routeRevenue, 2),
                'counter_revenue' => round($counterRevenue, 2),
                'pending_debt' => $pendingDebtAmount,
                'debtors_count' => $debtorsCount,
                'collection_rate' => $collectionRate,
            ],
            'bottles' => [
                'total' => $totalBottles,
                'counter_qty' => $counterBottles,
                'counter_amount' => round($counterRevenue, 2),
                'counter_services' => $counterServices,
                'exchange_qty' => $exchangeBottles,
                'exchange_amount' => $exchangeAmount,
                'fixed_qty' => $fixedBottles,
                'fixed_amount' => $fixedAmount,
            ],
            'orders' => [
                'total' => $ordersTotal,
                'delivered' => $ordersDelivered,
                'cancelled' => $ordersCancelled,
                'active' => $ordersActive,
            ],
            'customers' => [
                'total' => $totalCustomers,
                'new_month' => $newCustomersMonth,
                'zones' => $zones,
            ],
            'reviews' => [
                'count' => $reviewsCount,
                'avg' => $reviewsAvg,
            ],
            'inventory' => $inventory,
            'logbooks' => [
                'maintenance_checks' => $maintenanceChecks,
                'cleaning_checks' => $cleaningChecks,
                'chlorination_stats' => $logbookData['chlorinationStats'],
            ],
        ])->setPaper('letter', 'portrait');

        return $pdf->download("resumen-mensual-puritronic-{$year}-{$monthPadded}.pdf");
    }
}
