<?php

namespace App\Http\Controllers\Repartidor;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DeliveryRoute;
use App\Models\OrderCharge;
use App\Services\DebtAndCreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RouteCustomerController extends Controller
{
    public function __construct(
        protected DebtAndCreditService $debtService
    ) {}

    /**
     * Directorio de clientes accesible para el Repartidor con búsqueda y semáforo.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $zone = trim((string) $request->query('zone', 'all'));
        $debtOnly = filter_var($request->query('debt_only', false), FILTER_VALIDATE_BOOLEAN);

        $query = Customer::with([
            'address',
            'charges' => fn ($q) => $q->whereIn('status', [
                OrderCharge::STATUS_PENDING,
                OrderCharge::STATUS_PARTIALLY_PAID,
            ]),
        ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nickname', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($zone === 'none') {
            $query->where(function ($zq) {
                $zq->whereDoesntHave('address')
                   ->orWhereHas('address', fn ($aq) => $aq->whereNull('delivery_zone')->orWhere('delivery_zone', ''));
            });
        } elseif ($zone !== '' && $zone !== 'all') {
            $query->whereHas('address', fn ($aq) => $aq->where('delivery_zone', $zone));
        }

        if ($debtOnly) {
            $query->whereHas('charges', function ($q) {
                $q->whereIn('status', [OrderCharge::STATUS_PENDING, OrderCharge::STATUS_PARTIALLY_PAID]);
            });
        }

        $customers = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        $formattedCustomers = $customers->through(function ($cust) {
            $debtSummary = $this->debtService->summarizeCustomerDebt($cust);

            return [
                'id' => $cust->id,
                'code' => $cust->code,
                'nickname' => $cust->nickname,
                'name' => $cust->name,
                'phone' => $cust->phone,
                'zone' => $cust->address?->zone_label ?? 'Sin zona',
                'address_summary' => $cust->address ? ($cust->address->street . ($cust->address->exterior_number ? ' #' . $cust->address->exterior_number : '') . ($cust->address->neighborhood ? ', ' . $cust->address->neighborhood : '')) : 'Sin dirección registrada',
                'traffic_light' => $debtSummary['traffic_light'],
                'pending_debt_amount' => $debtSummary['pending_amount'],
                'pending_debt_bottles' => $debtSummary['pending_bottles'],
            ];
        });

        return Inertia::render('Repartidor/Customers/Index', [
            'customers' => $formattedCustomers,
            'filters' => [
                'search' => $search,
                'zone' => $zone ?: 'all',
                'debt_only' => $debtOnly,
            ],
        ]);
    }

    /**
     * Pantalla para agregar un cliente nuevo directamente desde la sesión de Repartidor.
     * Accesible en cualquier momento, con o sin ruta iniciada y sin requerir pedido.
     */
    public function create(Request $request): Response
    {
        $user = $request->user();

        // Verificar si el chofer cuenta con ruta en curso para ofrecer opciones de contexto
        $hasActiveRoute = DeliveryRoute::where('driver_user_id', $user->id)
            ->where('status', DeliveryRoute::STATUS_IN_PROGRESS)
            ->exists();

        return Inertia::render('Repartidor/Customers/Create', [
            'hasActiveRoute' => $hasActiveRoute,
            'createdCustomer' => session('createdCustomer'),
        ]);
    }

    /**
     * Guarda el nuevo cliente rápido en ruta:
     * - Apodo obligatorio y nombre opcional.
     * - No solicita teléfono, correo, contraseña ni domicilio.
     * - Crea Customer sin User y genera CLI-XXXX de forma atómica.
     * - Permite guardar sin pedido ni ruta iniciada.
     * - Admite apodos repetidos sin mezclar registros.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nickname' => ['required', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:150'],
            'delivery_zone' => ['nullable', 'string', \Illuminate\Validation\Rule::in(app(\App\Services\SettingService::class)->getDeliveryZoneKeys(true))],
        ], [
            'nickname.required' => 'El apodo del cliente es obligatorio.',
            'nickname.max' => 'El apodo no debe superar los 100 caracteres.',
            'name.max' => 'El nombre no debe superar los 150 caracteres.',
            'delivery_zone.in' => 'La zona de reparto seleccionada no es válida o está pausada.',
        ]);

        $nickname = trim($validated['nickname']);
        $name = !empty($validated['name']) ? trim($validated['name']) : null;
        $deliveryZone = !empty($validated['delivery_zone']) ? $validated['delivery_zone'] : null;

        [$customer, $zoneLabel] = \Illuminate\Support\Facades\DB::transaction(function () use ($nickname, $name, $deliveryZone) {
            // Clientes sin cuenta: no registran inventario fijo ni de cambio en su ficha
            $created = Customer::create([
                'user_id' => null,
                'nickname' => $nickname,
                'name' => $name,
                'fixed_bottles_count' => 0,
                'exchange_bottles_count' => 0,
            ]);

            $resolvedZoneLabel = null;
            if ($deliveryZone) {
                $addr = \App\Models\CustomerAddress::create([
                    'customer_id' => $created->id,
                    'street' => 'Sin calle registrada',
                    'exterior_number' => 'S/N',
                    'neighborhood' => 'Hocabá',
                    'city' => 'Hocabá',
                    'state' => 'Yucatán',
                    'delivery_zone' => $deliveryZone,
                    'is_default' => true,
                ]);
                $resolvedZoneLabel = $addr->zone_label;
            }

            return [$created, $resolvedZoneLabel];
        });

        return redirect()->route('repartidor.customers.create')
            ->with('createdCustomer', [
                'id' => $customer->id,
                'code' => $customer->code,
                'nickname' => $customer->nickname,
                'name' => $customer->name,
                'zone' => $zoneLabel,
            ])
            ->with('success', "Cliente {$customer->code} (\"{$customer->nickname}\") guardado exitosamente.");
    }
}

