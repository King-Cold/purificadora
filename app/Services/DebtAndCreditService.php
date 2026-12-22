<?php

namespace App\Services;

use App\Exceptions\OrderBusinessRuleException;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderCharge;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\PaymentChargeAllocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DebtAndCreditService
{
    public function __construct(
        protected SettingService $settingService
    ) {}

    /**
     * Convierte un monto monetario decimal a centavos enteros para evitar imprecisiones de punto flotante.
     */
    protected function toCents(float|int|string|null $amount): int
    {
        return (int) round(((float) ($amount ?? 0)) * 100);
    }

    /**
     * Calcula unidades cubiertas por pago acumulado sin redondear unidades parciales.
     */
    protected function coveredUnitsForCharge(OrderCharge $charge): int
    {
        $unitCents = $this->toCents($charge->unit_price);
        if ($unitCents <= 0) {
            return 0;
        }

        return intdiv($this->toCents($charge->paid_amount), $unitCents);
    }

    /**
     * Obtiene los cargos pendientes/parcialmente pagados reutilizando la relación si ya fue precargada.
     */
    protected function resolvePendingCharges(Customer $customer)
    {
        if ($customer->relationLoaded('charges')) {
            return $customer->charges
                ->filter(fn (OrderCharge $c) => in_array($c->status, [
                    OrderCharge::STATUS_PENDING,
                    OrderCharge::STATUS_PARTIALLY_PAID,
                ], true))
                ->values();
        }

        return OrderCharge::where('customer_id', $customer->id)
            ->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
            ->get();
    }

    /**
     * Calcula en un solo pase los botellones pendientes, saldo monetario y semáforo del cliente.
     */
    public function summarizeCustomerDebt(Customer $customer): array
    {
        $charges = $this->resolvePendingCharges($customer);

        $pendingBottles = 0;
        $pendingAmount = 0.0;

        foreach ($charges as $charge) {
            if ($this->toCents($charge->unit_price) > 0) {
                $coveredUnits = $this->coveredUnitsForCharge($charge);
                $pendingBottles += max(0, (int) $charge->quantity_delivered - $coveredUnits);
            }
            $pendingAmount += (float) $charge->remainingAmount();
        }

        return [
            'pending_bottles' => $pendingBottles,
            'pending_amount' => round($pendingAmount, 2),
            'traffic_light' => $this->buildTrafficLight($pendingBottles),
        ];
    }

    /**
     * Obtiene el número total de botellones pendientes de pago acumulados del cliente.
     * No redondea importes parciales: solo unidades enteras cubiertas reducen la cuenta.
     */
    public function getPendingDebtBottles(Customer $customer): int
    {
        $pendingBottles = 0;
        foreach ($this->resolvePendingCharges($customer) as $charge) {
            if ($this->toCents($charge->unit_price) <= 0) {
                continue;
            }
            $coveredUnits = $this->coveredUnitsForCharge($charge);
            $pendingBottles += max(0, (int) $charge->quantity_delivered - $coveredUnits);
        }

        return $pendingBottles;
    }

    /**
     * Obtiene el saldo monetario total pendiente de pago del cliente.
     */
    public function getPendingDebtAmount(Customer $customer): float
    {
        return (float) $this->resolvePendingCharges($customer)->sum(fn ($c) => $c->remainingAmount());
    }

    /**
     * Calcula la información visual y operativa del Semáforo del Repartidor.
     */
    public function getTrafficLight(Customer $customer): array
    {
        return $this->buildTrafficLight($this->getPendingDebtBottles($customer));
    }

    /**
     * Construye el payload del semáforo a partir de un conteo ya calculado de botellones pendientes.
     */
    protected function buildTrafficLight(int $pending): array
    {
        $limit = $this->settingService->getMaxPendingPaymentBottles();

        if ($limit === 0) {
            return [
                'color' => $pending === 0 ? 'green' : 'red',
                'status' => 'credit_disabled',
                'pending_bottles' => $pending,
                'limit' => 0,
                'label' => $pending === 0 
                    ? 'Fiado deshabilitado'
                    : "Fiado deshabilitado · {$pending} botellones pendientes",
                'can_receive_more_debt' => false,
            ];
        }

        if ($pending === 0) {
            return [
                'color' => 'green',
                'status' => 'no_debt',
                'pending_bottles' => 0,
                'limit' => $limit,
                'label' => 'Al día · Sin pendientes',
                'can_receive_more_debt' => true,
            ];
        }

        if ($pending < $limit) {
            return [
                'color' => 'yellow',
                'status' => 'with_debt',
                'pending_bottles' => $pending,
                'limit' => $limit,
                'label' => "Con deuda · {$pending} de {$limit} botellones pendientes de pago",
                'can_receive_more_debt' => true,
            ];
        }

        return [
            'color' => 'red',
            'status' => 'limit_reached',
            'pending_bottles' => $pending,
            'limit' => $limit,
            'label' => "Límite alcanzado · {$pending} de {$limit} botellones pendientes de pago",
            'can_receive_more_debt' => false,
        ];
    }

    /**
     * Valida si el cliente puede contraer una cantidad adicional de botellones fiados.
     */
    public function canChargeDebt(Customer $customer, int $bottlesToDefer): bool
    {
        if ($bottlesToDefer <= 0) {
            return true;
        }

        $limit = $this->settingService->getMaxPendingPaymentBottles();
        if ($limit <= 0) {
            return false;
        }

        $currentPending = $this->getPendingDebtBottles($customer);
        return ($currentPending + $bottlesToDefer) <= $limit;
    }

    /**
     * Registra un cargo por unidades efectivamente entregadas al cliente.
     */
    public function recordCharge(
        Order $order,
        OrderItem $item,
        int $quantityDelivered,
        float $unitPrice,
        bool $isWaivedPromotion = false
    ): OrderCharge {
        if ($quantityDelivered <= 0) {
            throw new OrderBusinessRuleException('Solo las unidades efectivamente entregadas generan cargo.', 'quantity', 422);
        }

        $totalAmount = $isWaivedPromotion ? 0.00 : (float) round($quantityDelivered * $unitPrice, 2);
        $status = $isWaivedPromotion ? OrderCharge::STATUS_WAIVED_PROMOTION : OrderCharge::STATUS_PENDING;

        return OrderCharge::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'customer_id' => $order->customer_id,
            'bottle_type' => $item->type,
            'quantity_delivered' => $quantityDelivered,
            'unit_price' => $unitPrice,
            'total_amount' => $totalAmount,
            'paid_amount' => 0.00,
            'status' => $status,
        ]);
    }

    /**
     * Calcula el importe exacto requerido para liquidar una cantidad entera de botellones
     * utilizando los precios históricos de los cargos pendientes más antiguos.
     */
    public function calculateExactAmountForBottles(Customer $customer, int $bottlesCount, $preloadedCharges = null): array
    {
        if ($bottlesCount <= 0) {
            throw new OrderBusinessRuleException('La cantidad de botellones a liquidar debe ser al menos 1.', 'bottles', 422);
        }

        $pendingCharges = $preloadedCharges ?? OrderCharge::where('customer_id', $customer->id)
            ->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
            ->orderBy('created_at', 'asc')
            ->get();

        $plan = [];
        $neededBottles = $bottlesCount;
        $totalExactCents = 0;

        foreach ($pendingCharges as $charge) {
            if ($neededBottles <= 0) {
                break;
            }

            $unitPrice = (float) $charge->unit_price;
            $unitCents = $this->toCents($unitPrice);
            if ($unitCents <= 0) {
                continue;
            }

            $alreadyPaidUnits = $this->coveredUnitsForCharge($charge);
            $unpaidUnitsInCharge = max(0, (int) $charge->quantity_delivered - $alreadyPaidUnits);

            if ($unpaidUnitsInCharge <= 0) {
                continue;
            }

            $unitsFromThisCharge = min($neededBottles, $unpaidUnitsInCharge);
            $amountCentsFromThisCharge = $unitsFromThisCharge * $unitCents;
            $amountFromThisCharge = round($amountCentsFromThisCharge / 100, 2);

            $plan[] = [
                'charge' => $charge,
                'bottles' => $unitsFromThisCharge,
                'amount' => $amountFromThisCharge,
            ];

            $totalExactCents += $amountCentsFromThisCharge;
            $neededBottles -= $unitsFromThisCharge;
        }

        if ($neededBottles > 0) {
            $totalPending = $this->getPendingDebtBottles($customer);
            throw new OrderBusinessRuleException(
                "No se pueden liquidar {$bottlesCount} botellón(es). El cliente solo tiene {$totalPending} botellón(es) pendiente(s) de pago.",
                'bottles',
                422
            );
        }

        return [
            'exact_amount' => round($totalExactCents / 100, 2),
            'bottles_count' => $bottlesCount,
            'plan' => $plan,
        ];
    }

    /**
     * Registra un pago en efectivo liquidando exclusivamente botellones completos.
     * Rechaza pagos que dejen una unidad parcialmente pagada.
     * Si el efectivo recibido supera el importe a cobrar, registra cambio devuelto y abona solo el importe exacto.
     */
    public function recordPayment(
        Customer $customer,
        float $cashTendered,
        User $receivedBy,
        ?Order $order = null,
        ?string $notes = null,
        ?int $bottlesToSettle = null
    ): OrderPayment {
        if ($cashTendered <= 0) {
            throw new OrderBusinessRuleException('El efectivo recibido debe ser mayor a cero.', 'cash_tendered', 422);
        }

        return DB::transaction(function () use ($customer, $cashTendered, $receivedBy, $order, $notes, $bottlesToSettle) {
            $pendingCharges = OrderCharge::where('customer_id', $customer->id)
                ->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            if ($order !== null && $pendingCharges->isNotEmpty()) {
                // Al cobrar un pedido específico en ruta/entrega, priorizar primero sus propios cargos
                // para evitar que un adeudo antiguo deje "Parcialmente pagado" un pedido recién liquidado.
                $pendingCharges = $pendingCharges
                    ->sortBy(fn (OrderCharge $c) => [
                        (int) $c->order_id === (int) $order->id ? 0 : 1,
                        $c->created_at?->timestamp ?? 0,
                        $c->id,
                    ])
                    ->values();
            }

            // CASO A: No hay cargos pendientes en BD (pago directo sin deuda previa)
            if ($pendingCharges->isEmpty()) {
                $defaultUnitPrice = $this->settingService->getCurrentRefillPrice();
                $unitCents = $this->toCents($defaultUnitPrice);
                $cashCents = $this->toCents($cashTendered);

                if ($bottlesToSettle !== null) {
                    $exactCents = $bottlesToSettle * $unitCents;
                    $exactAmount = round($exactCents / 100, 2);
                    if ($cashCents < $exactCents) {
                        throw new OrderBusinessRuleException(
                            "El efectivo recibido (\${$cashTendered}) es insuficiente para liquidar {$bottlesToSettle} botellón(es) (\${$exactAmount}).",
                            'cash_tendered',
                            422
                        );
                    }
                    $changeReturned = round(($cashCents - $exactCents) / 100, 2);
                    $settledBottles = $bottlesToSettle;
                } else {
                    if ($unitCents <= 0 || ($cashCents % $unitCents) !== 0) {
                        throw new OrderBusinessRuleException(
                            'No se permiten abonos parciales de un botellón. El pago debe liquidar unidades completas.',
                            'amount',
                            422
                        );
                    }
                    $settledBottles = intdiv($cashCents, $unitCents);
                    $exactAmount = round($cashCents / 100, 2);
                    $changeReturned = 0.00;
                }

                return OrderPayment::create([
                    'order_id' => $order?->id,
                    'customer_id' => $customer->id,
                    'received_by_user_id' => $receivedBy->id,
                    'amount' => $exactAmount, // Solo el importe exacto liquidado
                    'cash_tendered' => $cashTendered,
                    'change_returned' => $changeReturned,
                    'payment_method' => 'cash',
                    'bottles_covered_count' => $settledBottles,
                    'notes' => $notes,
                ]);
            }

            // CASO B: Hay cargos pendientes con precios históricos
            if ($bottlesToSettle !== null) {
                $calc = $this->calculateExactAmountForBottles($customer, $bottlesToSettle, $pendingCharges);
                $exactAmount = $calc['exact_amount'];
                $plan = $calc['plan'];

                if ($this->toCents($cashTendered) < $this->toCents($exactAmount)) {
                    throw new OrderBusinessRuleException(
                        "El efectivo recibido (\${$cashTendered}) es insuficiente para liquidar {$bottlesToSettle} botellón(es) (\${$exactAmount}).",
                        'cash_tendered',
                        422
                    );
                }

                $changeReturned = round(($this->toCents($cashTendered) - $this->toCents($exactAmount)) / 100, 2);
                $settledBottles = $bottlesToSettle;
            } else {
                // Si no se especificó botellones, determinar si cashTendered corresponde exactamente a unidades completas acumuladas
                $cashCents = $this->toCents($cashTendered);
                $accumulatedCents = 0;
                $accumulatedBottles = 0;
                $foundExactMatch = false;

                foreach ($pendingCharges as $charge) {
                    $unitCents = $this->toCents($charge->unit_price);
                    if ($unitCents <= 0) {
                        continue;
                    }
                    $alreadyPaidUnits = $this->coveredUnitsForCharge($charge);
                    $unpaidUnitsInCharge = max(0, (int) $charge->quantity_delivered - $alreadyPaidUnits);

                    for ($i = 1; $i <= $unpaidUnitsInCharge; $i++) {
                        $accumulatedCents += $unitCents;
                        $accumulatedBottles++;

                        if ($accumulatedCents === $cashCents) {
                            $foundExactMatch = true;
                            break 2;
                        }
                    }
                }

                if (!$foundExactMatch) {
                    throw new OrderBusinessRuleException(
                        'No se permiten abonos parciales de un botellón. El importe recibido no coincide con la liquidación exacta de unidades completas según los precios históricos.',
                        'amount',
                        422
                    );
                }

                $exactAmount = round($cashCents / 100, 2);
                $changeReturned = 0.00;
                $settledBottles = $accumulatedBottles;
                $calc = $this->calculateExactAmountForBottles($customer, $settledBottles, $pendingCharges);
                $plan = $calc['plan'];
            }

            $payment = OrderPayment::create([
                'order_id' => $order?->id,
                'customer_id' => $customer->id,
                'received_by_user_id' => $receivedBy->id,
                'amount' => $exactAmount, // Registra como pago únicamente el importe exacto liquidado
                'cash_tendered' => $cashTendered,
                'change_returned' => $changeReturned,
                'payment_method' => 'cash',
                'bottles_covered_count' => $settledBottles,
                'notes' => $notes,
            ]);

            foreach ($plan as $item) {
                /** @var OrderCharge $charge */
                $charge = $item['charge'];
                $amountToApply = $item['amount'];
                $bottlesInThisCharge = $item['bottles'];

                $newPaidAmount = round((float) $charge->paid_amount + $amountToApply, 2);
                $isFullyPaid = ($newPaidAmount >= (float) $charge->total_amount);

                $charge->update([
                    'paid_amount' => $newPaidAmount,
                    'status' => $isFullyPaid ? OrderCharge::STATUS_PAID : OrderCharge::STATUS_PARTIALLY_PAID,
                ]);

                PaymentChargeAllocation::create([
                    'order_payment_id' => $payment->id,
                    'order_charge_id' => $charge->id,
                    'amount_applied' => $amountToApply,
                    'bottles_count' => $bottlesInThisCharge,
                    'created_at' => now(),
                ]);
            }

            return $payment;
        });
    }

    /**
     * Formatea la ficha operativa de adeudo de un cliente para listados de cobranza
     * (Repartidor, Administración y detalle de cliente).
     */
    public function formatCustomerDebtRecord(
        Customer $customer,
        ?WeeklyPromotionService $promotionService = null
    ): array {
        $customer->loadMissing([
            'charges' => fn ($q) => $q
                ->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
                ->with('order:id,folio')
                ->orderBy('created_at', 'asc'),
        ]);

        $summary = $this->summarizeCustomerDebt($customer);
        $pendingBottles = $summary['pending_bottles'];
        $pendingAmount = $summary['pending_amount'];
        $trafficLight = $summary['traffic_light'];
        $promo = $promotionService ? $promotionService->getWeeklyProgress($customer) : null;

        $chargesDetail = $customer->charges
            ->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID])
            ->map(function (OrderCharge $charge) {
                $unitPrice = (float) $charge->unit_price;
                $alreadyPaidUnits = $this->coveredUnitsForCharge($charge);
                $unpaidUnits = max(0, (int) $charge->quantity_delivered - $alreadyPaidUnits);

                return [
                    'id' => $charge->id,
                    'order_id' => $charge->order_id,
                    'order_folio' => $charge->order?->folio ?? "PED-{$charge->order_id}",
                    'unit_price' => $unitPrice,
                    'quantity_delivered' => (int) $charge->quantity_delivered,
                    'paid_amount' => round((float) $charge->paid_amount, 2),
                    'unpaid_units' => $unpaidUnits,
                    'remaining_amount' => round((float) $charge->remainingAmount(), 2),
                    'date' => $charge->created_at?->copy()->setTimezone('America/Merida')->format('d/m/Y H:i'),
                ];
            })
            ->filter(fn (array $row) => $row['unpaid_units'] > 0 || $row['remaining_amount'] > 0)
            ->values();

        $mapsData = $customer->address
            ? $customer->address->resolveMapsData()
            : ['maps_url' => null, 'maps_is_exact' => false];

        return [
            'id' => $customer->id,
            'code' => $customer->code ?? "CLI-{$customer->id}",
            'name' => $customer->name,
            'nickname' => $customer->nickname,
            'phone' => $customer->phone,
            'maps_url' => $mapsData['maps_url'] ?? null,
            'maps_is_exact' => (bool) ($mapsData['maps_is_exact'] ?? false),
            'has_account' => !is_null($customer->user_id),
            'pending_bottles' => $pendingBottles,
            'pending_amount' => round($pendingAmount, 2),
            'traffic_light' => $trafficLight,
            'weekly_promo' => $promo,
            'charges' => $chargesDetail,
        ];
    }

    /**
     * Obtiene el estado de cuenta resumido de un cliente (cargos pendientes + historial reciente de pagos).
     */
    public function getCustomerStatement(Customer $customer, int $paymentsLimit = 10): array
    {
        $debtRecord = $this->formatCustomerDebtRecord($customer);

        $recentPayments = OrderPayment::where('customer_id', $customer->id)
            ->with(['order:id,folio', 'receivedBy:id,name', 'allocations.charge.order:id,folio'])
            ->orderBy('id', 'desc')
            ->limit($paymentsLimit)
            ->get()
            ->map(fn (OrderPayment $p) => $this->formatPaymentRow($p))
            ->values();

        return array_merge($debtRecord, [
            'recent_payments' => $recentPayments,
        ]);
    }

    /**
     * Formatea una fila de pago/abono con los folios que cubrió.
     */
    public function formatPaymentRow(OrderPayment $payment): array
    {
        $payment->loadMissing(['order:id,folio', 'receivedBy:id,name', 'allocations.charge.order:id,folio']);

        $folios = $payment->allocations
            ->map(fn (PaymentChargeAllocation $alloc) => $alloc->charge?->order?->folio)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($folios) && $payment->order?->folio) {
            $folios = [$payment->order->folio];
        }

        return [
            'id' => $payment->id,
            'amount' => round((float) $payment->amount, 2),
            'cash_tendered' => round((float) $payment->cash_tendered, 2),
            'change_returned' => round((float) $payment->change_returned, 2),
            'bottles_count' => (int) $payment->bottles_covered_count,
            'order_folio' => $payment->order?->folio,
            'covered_folios' => $folios,
            'received_by' => $payment->receivedBy?->name ?? 'Sistema',
            'notes' => $payment->notes,
            'date' => $payment->created_at?->copy()->setTimezone('America/Merida')->format('d/m/Y H:i'),
        ];
    }

    /**
     * Obtiene los pagos vinculados a un pedido distinguiendo el monto aplicado al pedido actual
     * frente a montos aplicados a otros pedidos previos (regla de asignación/FIFO).
     */
    public function getOrderPaymentsBreakdown(Order $order): array
    {
        $order->loadMissing([
            'charges.allocations.payment.receivedBy',
            'charges.allocations.payment.allocations.charge.order',
            'payments.receivedBy',
            'payments.allocations.charge.order',
        ]);

        $orderChargeIds = $order->charges->pluck('id');
        $allOrderPayments = $order->payments
            ->concat(
                $order->charges
                    ->flatMap(fn (OrderCharge $c) => $c->allocations->map(fn (PaymentChargeAllocation $a) => $a->payment))
                    ->filter()
            )
            ->unique('id')
            ->sortBy('id')
            ->values();

        return $allOrderPayments->map(function (OrderPayment $p) use ($orderChargeIds) {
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
                ->map(fn (PaymentChargeAllocation $a) => $a->charge?->order?->folio)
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
        })->all();
    }
}
