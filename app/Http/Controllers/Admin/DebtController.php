<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\OrderBusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\OrderCharge;
use App\Services\DebtAndCreditService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DebtController extends Controller
{
    public function __construct(
        protected DebtAndCreditService $debtService,
        protected SettingService $settingService
    ) {}

    /**
     * Administración → Supervisión → Adeudos (Cartera por cobrar y cobro en oficina).
     */
    public function index(Request $request): Response
    {
        $searchTerm = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', 'all'));
        $limit = $this->settingService->getMaxPendingPaymentBottles();

        $allPendingQuery = OrderCharge::whereIn('status', [
            OrderCharge::STATUS_PENDING,
            OrderCharge::STATUS_PARTIALLY_PAID,
        ]);

        $totalReceivable = round((float) (clone $allPendingQuery)->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as pending')->value('pending'), 2);
        $totalDebtorsCount = (int) (clone $allPendingQuery)->distinct('customer_id')->count('customer_id');

        // Conteo de clientes en límite rojo en toda la cartera
        $redLimitCount = 0;
        if ($totalDebtorsCount > 0) {
            Customer::whereHas('charges', function ($q) {
                $q->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID]);
            })->with(['charges' => function ($q) {
                $q->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID]);
            }])->chunkById(100, function ($chunk) use (&$redLimitCount, $limit) {
                foreach ($chunk as $c) {
                    $pending = $this->debtService->getPendingDebtBottles($c);
                    if ($pending > 0 && ($limit === 0 || $pending >= $limit)) {
                        $redLimitCount++;
                    }
                }
            });
        }

        $customersQuery = Customer::query()
            ->whereHas('charges', function ($q) {
                $q->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID]);
            })
            ->with(['charges' => function ($q) {
                $q->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
                    ->with('order:id,folio')
                    ->orderBy('created_at', 'asc');
            }, 'address']);

        if ($searchTerm !== '') {
            $customersQuery->where(function ($q) use ($searchTerm) {
                $q->where('code', 'like', "%{$searchTerm}%")
                    ->orWhere('name', 'like', "%{$searchTerm}%")
                    ->orWhere('nickname', 'like', "%{$searchTerm}%")
                    ->orWhere('phone', 'like', "%{$searchTerm}%");
            });
        }

        // Si se filtra por color de semáforo (red | yellow), filtrar IDs consistentes con la regla exacta
        if (in_array($statusFilter, ['red', 'yellow'], true)) {
            $matchingIds = [];
            (clone $customersQuery)->with(['charges' => function ($q) {
                $q->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID]);
            }])->chunkById(100, function ($chunk) use (&$matchingIds, $statusFilter) {
                foreach ($chunk as $c) {
                    $tl = $this->debtService->getTrafficLight($c);
                    if (($tl['color'] ?? '') === $statusFilter) {
                        $matchingIds[] = $c->id;
                    }
                }
            });
            $customersQuery->whereIn('id', empty($matchingIds) ? [-1] : $matchingIds);
        }

        $debtors = $customersQuery
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Customer $cust) => $this->debtService->formatCustomerDebtRecord($cust));

        $selectedCustomer = null;
        $selectedCustomerId = $request->query('customer_id');
        if ($selectedCustomerId) {
            $single = Customer::with(['charges' => function ($q) {
                $q->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
                    ->with('order:id,folio')
                    ->orderBy('created_at', 'asc');
            }])->find($selectedCustomerId);

            if ($single) {
                $selectedCustomer = $this->debtService->formatCustomerDebtRecord($single);
            }
        }

        return Inertia::render('Admin/Debt/Index', [
            'debtors' => $debtors,
            'selectedCustomer' => $selectedCustomer,
            'summary' => [
                'total_receivable' => $totalReceivable,
                'debtors_count' => $totalDebtorsCount,
                'red_limit_count' => $redLimitCount,
                'debt_limit_bottles' => $limit,
            ],
            'filters' => [
                'q' => $searchTerm,
                'status' => in_array($statusFilter, ['all', 'red', 'yellow'], true) ? $statusFilter : 'all',
            ],
        ]);
    }

    /**
     * Liquidar adeudo pendiente de un cliente directamente desde Administración (oficina/planta).
     */
    public function settle(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'bottles_count' => ['required', 'integer', 'min:1'],
            'cash_tendered' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'bottles_count.required' => 'Indica cuántos botellones completos deseas liquidar.',
            'bottles_count.min' => 'Debes liquidar al menos 1 botellón completo.',
            'cash_tendered.required' => 'Indica el importe recibido del cliente.',
            'cash_tendered.min' => 'El efectivo recibido debe ser mayor a cero.',
        ]);

        try {
            $payment = $this->debtService->recordPayment(
                $customer,
                (float) $validated['cash_tendered'],
                $request->user(),
                null,
                $validated['notes'] ?? 'Cobro de adeudo registrado en Administración',
                (int) $validated['bottles_count']
            );

            $cambio = $payment->change_returned > 0
                ? ' · Cambio: $' . number_format((float) $payment->change_returned, 2)
                : '';

            return back()->with(
                'success',
                "Cobro registrado por \${$payment->amount} ({$payment->bottles_covered_count} botellón(es)){$cambio}."
            );
        } catch (OrderBusinessRuleException $e) {
            return back()->withErrors(['debt' => $e->getMessage()]);
        }
    }
}
