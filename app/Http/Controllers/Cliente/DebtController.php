<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Models\OrderCharge;
use App\Models\OrderPayment;
use App\Services\DebtAndCreditService;
use App\Services\WeeklyPromotionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DebtController extends Controller
{
    /**
     * Estado de cuenta completo del cliente: saldo pendiente, cargos por pedido e historial paginado de abonos.
     */
    public function index(
        Request $request,
        DebtAndCreditService $debtService,
        WeeklyPromotionService $promoService
    ): Response {
        $customer = $request->user()?->customer;

        if (!$customer) {
            return Inertia::render('Cliente/Debt/Index', [
                'statement' => [
                    'pending_bottles' => 0,
                    'pending_amount' => 0,
                    'traffic_light' => null,
                    'charges' => [],
                ],
                'payments' => [
                    'data' => [],
                    'total' => 0,
                    'from' => 0,
                    'to' => 0,
                    'links' => [],
                ],
                'freeDeliveries' => [],
                'weeklyPromo' => null,
                'clarificationNote' => 'Son botellones pendientes de pago, no envases por devolver.',
            ]);
        }

        $statement = $debtService->formatCustomerDebtRecord($customer, $promoService);

        $payments = OrderPayment::where('customer_id', $customer->id)
            ->with(['order:id,folio', 'receivedBy:id,name', 'allocations.charge.order:id,folio'])
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (OrderPayment $p) => $debtService->formatPaymentRow($p));

        $freeDeliveries = OrderCharge::where('customer_id', $customer->id)
            ->where('status', OrderCharge::STATUS_WAIVED_PROMOTION)
            ->with('order:id,folio')
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get()
            ->map(fn (OrderCharge $c) => [
                'id' => $c->id,
                'order_folio' => $c->order?->folio ?? "PED-{$c->order_id}",
                'bottles_count' => (int) $c->quantity_delivered,
                'date' => $c->created_at?->copy()->setTimezone('America/Merida')->format('d/m/Y H:i'),
            ])
            ->values();

        return Inertia::render('Cliente/Debt/Index', [
            'statement' => $statement,
            'payments' => $payments,
            'freeDeliveries' => $freeDeliveries,
            'weeklyPromo' => $statement['weekly_promo'] ?? null,
            'clarificationNote' => 'Son botellones pendientes de pago, no envases por devolver.',
        ]);
    }
}
