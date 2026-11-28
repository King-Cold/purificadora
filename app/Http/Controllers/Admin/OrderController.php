<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidOrderTransitionException;
use App\Exceptions\OrderBusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelOrderRequest;
use App\Http\Requests\Admin\ConfirmOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    /**
     * Listado global de pedidos de clientes con y sin cuenta.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Order::class);

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = Order::with(['customer', 'items'])
            ->latest('id');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('folio', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('nickname', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $allowedStatuses = [
            Order::STATUS_PENDING,
            Order::STATUS_CONFIRMED,
            Order::STATUS_IN_ROUTE,
            Order::STATUS_IN_PROCESS,
            Order::STATUS_DELIVERED,
            Order::STATUS_INCIDENT,
            Order::STATUS_CANCELLED,
        ];
        if (in_array($status, $allowedStatuses, true)) {
            $query->where('status', $status);
        }

        [$fromUtc, $toUtc] = \App\Support\BusinessDate::dateRangeBoundsUtc($dateFrom, $dateTo);
        if ($fromUtc) {
            $query->where('created_at', '>=', $fromUtc);
        }

        if ($toUtc) {
            $query->where('created_at', '<=', $toUtc);
        }

        $orders = $query->paginate(15)->withQueryString();

        $orders->through(function (Order $order) {
            $customer = $order->customer;
            $addressSnapshot = $order->address_snapshot ?: [];

            return [
                'id' => $order->id,
                'folio' => $order->folio,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'is_pending' => $order->isPending(),
                'is_confirmed' => $order->isConfirmed(),
                'is_cancelled' => $order->isCancelled(),
                'created_at' => $order->created_at?->copy()->setTimezone('America/Merida')->format('d/m/Y h:i a'),
                'fixed_quantity' => $order->fixed_quantity,
                'exchange_quantity' => $order->exchange_quantity,
                'total_bottles' => $order->total_bottles,
                'delivery_zone_label' => $addressSnapshot['delivery_zone_label'] ?? $order->delivery_zone,
                'customer' => $customer ? [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'nickname' => $customer->nickname,
                    'code' => $customer->code,
                    'phone' => $customer->phone,
                    'has_account' => $customer->user_id !== null,
                ] : null,
            ];
        });

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    /**
     * Muestra el detalle administrativo de un pedido.
     */
    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);

        $order->load([
            'items',
            'customer.address',
            'creator.roles',
            'statusHistories.user.roles',
            'deliveryRoute.driver',
            'routeStops.deliveryRoute.driver',
            'charges.allocations.payment.receivedBy',
            'charges.allocations.payment.allocations.charge.order',
            'payments.receivedBy',
            'payments.allocations.charge.order',
            'custodyMovements.user.roles',
            'custodyMovements.confirmedByUser.roles',
        ]);

        $customer = $order->customer;
        $addressSnapshot = $order->address_snapshot ?: [];

        $historicalAddress = [
            'recipient_name' => $order->recipient_name,
            'recipient_phone' => $order->recipient_phone,
            'street' => $order->delivery_street,
            'exterior_number' => $order->delivery_exterior_number,
            'interior_number' => $order->delivery_interior_number,
            'neighborhood' => $order->delivery_neighborhood,
            'city' => $order->delivery_city ?: 'Hocabá',
            'state' => $order->delivery_state ?: 'Yucatán',
            'postal_code' => $order->delivery_postal_code,
            'between_streets' => $order->delivery_between_streets,
            'reference' => $order->delivery_reference,
            'zone' => $order->delivery_zone,
            'zone_label' => $addressSnapshot['delivery_zone_label'] ?? $order->delivery_zone,
            'full_address' => $order->full_delivery_address,
        ];

        $history = $order->statusHistories->map(function ($h) {
            return [
                'id' => $h->id,
                'previous_status' => $h->previous_status,
                'previous_status_label' => $h->previous_status ? (Order::STATUSES[$h->previous_status] ?? $h->previous_status) : null,
                'new_status' => $h->new_status,
                'new_status_label' => Order::STATUSES[$h->new_status] ?? $h->new_status,
                'user_name' => $h->user?->name ?? 'Sistema',
                'user_role' => $h->user?->roles->first()?->name ?? 'Usuario',
                'reason' => $h->reason,
                'created_at' => $h->created_at?->copy()->setTimezone('America/Merida')->format('d/m/Y h:i a'),
            ];
        });

        $creator = $order->creator ? [
            'name' => $order->creator->name,
            'role' => $order->creator->roles->first()?->name ?? 'Usuario',
        ] : null;

        $cancellationReason = null;
        if ($order->isCancelled()) {
            $cancelledHistory = $order->statusHistories->last(fn ($h) => $h->new_status === Order::STATUS_CANCELLED);
            $cancellationReason = $cancelledHistory?->reason ?? $order->notes;
        }

        // Paradas de ruta vinculadas
        $routeStops = $order->routeStops->map(fn ($s) => [
            'id' => $s->id,
            'route_folio' => $s->deliveryRoute?->folio,
            'driver_name' => $s->deliveryRoute?->driver?->name ?? 'Repartidor',
            'stop_number' => $s->stop_number,
            'status' => $s->status,
            'status_label' => match ($s->status) {
                \App\Models\RouteStop::STATUS_COMPLETED => 'Atendida',
                \App\Models\RouteStop::STATUS_FAILED => 'Fallida',
                default => 'Pendiente',
            },
            'failure_reason' => $s->failure_reason,
            'notes' => $s->notes,
            'completed_at' => $s->completed_at?->setTimezone('America/Merida')->format('d/m/Y h:i a'),
        ]);

        // Movimientos auditables de custodia de botellones
        $custodyMovements = $order->custodyMovements->map(fn ($m) => [
            'id' => $m->id,
            'movement_type' => $m->movement_type,
            'bottle_type' => $m->bottle_type,
            'bottle_condition' => $m->bottle_condition,
            'quantity' => (int) $m->quantity,
            'origin' => $m->origin,
            'destination' => $m->destination,
            'status' => $m->status,
            'notes' => $m->notes,
            'difference_reason' => $m->difference_reason,
            'user_name' => $m->user?->name ?? 'Sistema',
            'confirmed_by_name' => $m->confirmedByUser?->name,
            'created_at' => $m->created_at?->setTimezone('America/Merida')->format('d/m/Y h:i a'),
        ]);

        // Cargos con precios unitarios históricos
        $charges = $order->charges->map(fn ($c) => [
            'id' => $c->id,
            'bottle_type' => $c->bottle_type,
            'quantity_delivered' => (int) $c->quantity_delivered,
            'unit_price' => (float) $c->unit_price,
            'total_amount' => (float) $c->total_amount,
            'paid_amount' => (float) $c->paid_amount,
            'is_waived_promotion' => $c->status === \App\Models\OrderCharge::STATUS_WAIVED_PROMOTION,
            'status' => $c->status,
            'status_label' => match ($c->status) {
                \App\Models\OrderCharge::STATUS_PAID => 'Liquidado',
                \App\Models\OrderCharge::STATUS_WAIVED_PROMOTION => 'Bonificado (10º gratis)',
                \App\Models\OrderCharge::STATUS_PARTIALLY_PAID => 'Parcialmente liquidado',
                default => 'Pendiente de cobro',
            },
        ]);

        // Pagos aplicados a este pedido (distinguiendo abonos a adeudos previos por regla FIFO)
        $orderChargeIds = $order->charges->pluck('id');
        $allOrderPayments = $order->payments
            ->concat(
                $order->charges
                    ->flatMap(fn ($c) => $c->allocations->map(fn ($a) => $a->payment))
                    ->filter()
            )
            ->unique('id')
            ->sortBy('id')
            ->values();

        $payments = $allOrderPayments->map(function ($p) use ($orderChargeIds) {
            $hasAllocations = $p->allocations->isNotEmpty();
            $allocationsForOrder = $p->allocations->whereIn('order_charge_id', $orderChargeIds);
            $otherAllocations = $p->allocations->whereNotIn('order_charge_id', $orderChargeIds);

            $amountForOrder = $hasAllocations
                ? round((float) $allocationsForOrder->sum('amount_applied'), 2)
                : (float) $p->amount;
            $bottlesForOrder = $hasAllocations
                ? (int) $allocationsForOrder->sum('bottles_count')
                : (int) $p->bottles_covered_count;

            $otherAmount = $hasAllocations
                ? round(max(0, (float) $p->amount - $amountForOrder), 2)
                : 0.0;
            $otherFolios = $otherAllocations
                ->map(fn ($a) => $a->charge?->order?->folio)
                ->filter()
                ->unique()
                ->values()
                ->all();

            return [
                'id' => $p->id,
                'amount' => $amountForOrder,
                'total_payment_amount' => (float) $p->amount,
                'other_orders_amount' => $otherAmount,
                'other_folios' => $otherFolios,
                'cash_tendered' => (float) $p->cash_tendered,
                'change_returned' => (float) $p->change_returned,
                'bottles_count' => $bottlesForOrder,
                'total_bottles_count' => (int) $p->bottles_covered_count,
                'payment_method' => $p->payment_method,
                'received_by' => $p->receivedBy?->name ?? 'Repartidor',
                'notes' => $p->notes,
                'date' => $p->created_at?->setTimezone('America/Merida')->format('d/m/Y H:i'),
            ];
        });

        $hasCollectedFixedCustody = $order->hasCollectedFixedCustody();

        return Inertia::render('Admin/Orders/Show', [
            'order' => [
                'id' => $order->id,
                'folio' => $order->folio,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'is_pending' => $order->isPending(),
                'is_confirmed' => $order->isConfirmed(),
                'is_cancelled' => $order->isCancelled(),
                'has_collected_fixed_custody' => $hasCollectedFixedCustody,
                'can_confirm' => Gate::forUser($request->user())->allows('confirm', $order),
                'can_cancel' => Gate::forUser($request->user())->allows('cancel', $order),
                'fixed_quantity' => $order->fixed_quantity,
                'exchange_quantity' => $order->exchange_quantity,
                'total_bottles' => $order->total_bottles,
                'notes' => $order->notes,
                'created_at' => $order->created_at?->copy()->setTimezone('America/Merida')->format('d/m/Y h:i a'),
                'cancellation_reason' => $cancellationReason,
                'address' => $historicalAddress,
                'history' => $history,
                'creator' => $creator,
                'customer' => $customer ? [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'nickname' => $customer->nickname,
                    'code' => $customer->code,
                    'phone' => $customer->phone,
                    'has_account' => $customer->user_id !== null,
                ] : null,
                'operational_progress' => $order->getOperationalProgress(),
                'route_stops' => $routeStops,
                'custody_movements' => $custodyMovements,
                'charges' => $charges,
                'payments' => $payments,
            ],
            'last_updated_at' => now('America/Merida')->format('d/m/Y H:i:s'),
        ]);
    }

    /**
     * Confirma un pedido en estado Pendiente.
     */
    public function confirm(ConfirmOrderRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('confirm', $order);

        try {
            $this->orderService->confirmOrder($order, $request->user(), $request->input('comment'));

            return redirect()->route('admin.orders.show', $order->id)
                ->with('success', "El pedido {$order->folio} ha sido confirmado exitosamente.");
        } catch (OrderBusinessRuleException|InvalidOrderTransitionException $e) {
            return redirect()->route('admin.orders.show', $order->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Cancela un pedido en estado Pendiente o Confirmado registrando motivo obligatorio.
     */
    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        $reason = (string) $request->input('reason');

        try {
            $this->orderService->cancelOrder($order, $request->user(), $reason);

            return redirect()->route('admin.orders.show', $order->id)
                ->with('success', "El pedido {$order->folio} ha sido cancelado exitosamente.");
        } catch (OrderBusinessRuleException|InvalidOrderTransitionException $e) {
            return redirect()->route('admin.orders.show', $order->id)
                ->with('error', $e->getMessage());
        }
    }
}
