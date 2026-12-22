<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    /**
     * Muestra el listado de clientes particulares con búsqueda, filtros y paginación.
     */
    public function index(Request $request): Response
    {
        $authUser = $request->user() ?: Auth::user();
        if (!$authUser || !$authUser->can('customers.view')) {
            abort(403, 'No tiene autorización para visualizar el catálogo de clientes.');
        }

        $settingService = app(SettingService::class);
        $validZoneKeys = $settingService->getDeliveryZoneKeys();
        $zonesMap = $settingService->getDeliveryZonesMap();

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'access' => ['nullable', 'string', 'in:all,with_account,without_account'],
            'zone' => ['nullable', 'string', Rule::in(array_merge(['all', 'no_zone', 'other_municipality'], $validZoneKeys))],
        ]);

        $search = $validated['search'] ?? null;
        $accessFilter = $validated['access'] ?? null;
        $zoneFilter = $validated['zone'] ?? null;

        $query = Customer::query()
            ->with([
                'user:id,name,email,status',
                'address',
            ])
            ->select([
                'id',
                'user_id',
                'code',
                'name',
                'nickname',
                'phone',
                'secondary_phone',
                'email',
                'fixed_bottles_count',
                'exchange_bottles_count',
                'created_at',
            ]);

        // 1. Búsqueda por código, nombre, apodo, teléfono o correo
        if (!empty($search)) {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('nickname', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('secondary_phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('email', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        // 2. Filtro por tipo de acceso al sistema (Con cuenta / Sin cuenta)
        if (!empty($accessFilter) && $accessFilter !== 'all') {
            if ($accessFilter === 'with_account') {
                $query->whereNotNull('user_id');
            } elseif ($accessFilter === 'without_account') {
                $query->whereNull('user_id');
            }
        }

        // 3. Filtro por zonas de reparto del domicilio único
        if (!empty($zoneFilter) && $zoneFilter !== 'all') {
            if (in_array($zoneFilter, $validZoneKeys, true)) {
                $query->whereHas('address', function ($q) use ($zoneFilter) {
                    $q->where('delivery_zone', $zoneFilter)
                        ->where(function ($sub) {
                            $sub->where('city', 'like', '%Hocab%')
                                ->orWhereNull('city');
                        });
                });
            } elseif ($zoneFilter === 'other_municipality') {
                $query->whereHas('address', function ($q) {
                    $q->whereNotNull('city')
                        ->where('city', 'not like', '%Hocab%');
                });
            } elseif ($zoneFilter === 'no_zone') {
                $query->where(function ($q) {
                    $q->whereDoesntHave('address')
                        ->orWhereHas('address', function ($addrQ) {
                            $addrQ->where(function ($sub) {
                                $sub->where('city', 'like', '%Hocab%')
                                    ->orWhereNull('city');
                            })->whereNull('delivery_zone');
                        });
                });
            }
        }

        // 4. Paginación eficiente con query string preservation
        $customers = $query->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Customer $customer) use ($zonesMap) {
                $address = $customer->address;
                $zoneLabel = 'Sin zona asignada';
                $addressText = 'Sin domicilio registrado';

                if ($address) {
                    $addressText = $address->street;
                    $isHocaba = empty($address->city) || in_array(strtolower(trim($address->city)), ['hocaba', 'hocabá', 'hocabá, yucatán', 'hocaba, yucatan']);
                    if (!$isHocaba) {
                        $zoneLabel = 'Otro municipio';
                    } elseif ($address->delivery_zone) {
                        $zoneName = $zonesMap[$address->delivery_zone] ?? $address->delivery_zone;
                        $zoneLabel = str_starts_with(strtolower($zoneName), 'zona') ? $zoneName : "Zona {$zoneName}";
                    } else {
                        $zoneLabel = 'Sin zona asignada';
                    }
                }

                $fixedCount = (int) ($customer->fixed_bottles_count ?? 0);
                $exchangeCount = (int) ($customer->exchange_bottles_count ?? 0);

                return [
                    'id' => $customer->id,
                    'code' => $customer->code,
                    'name' => $customer->name,
                    'nickname' => $customer->nickname,
                    'phone' => $customer->phone ?: 'No registrado',
                    'secondary_phone' => $customer->secondary_phone ?: null,
                    'email' => $customer->email ?: 'Sin correo registrado',
                    'bottle_type' => $customer->bottle_type,
                    'bottle_type_label' => $customer->bottle_type_label,
                    'assigned_bottles_count' => $customer->assigned_bottles_count,
                    'fixed_bottles_count' => $fixedCount,
                    'exchange_bottles_count' => $exchangeCount,
                    'total_bottles' => $fixedCount + $exchangeCount,
                    'main_address' => $addressText,
                    'zone_label' => $zoneLabel,
                    'has_address' => !is_null($address),
                    'addresses_count' => $address ? 1 : 0,
                    'has_account' => !is_null($customer->user_id),
                    'account_type' => !is_null($customer->user_id) ? 'Con cuenta' : 'Sin cuenta',
                    'user' => $customer->user ? [
                        'id' => $customer->user->id,
                        'email' => $customer->user->email,
                        'status' => $customer->user->status ?? 'active',
                        'is_active' => $customer->user->isActive(),
                    ] : null,
                    'created_at' => $customer->created_at ? $customer->created_at->format('d/m/Y') : 'N/D',
                ];
            });

        return Inertia::render('Admin/Customers/Index', [
            'customers' => $customers,
            'filters' => [
                'search' => $search ?? '',
                'access' => $accessFilter ?? 'all',
                'zone' => $zoneFilter ?? 'all',
            ],
            'zones' => $zonesMap,
            'totalCustomersCount' => Customer::count(),
        ]);
    }

    /**
     * Muestra el formulario administrativo para registrar un nuevo cliente particular sin cuenta.
     */
    public function create(Request $request): Response
    {
        $authUser = $request->user() ?: Auth::user();
        if (!$authUser || !$authUser->can('customers.create')) {
            abort(403, 'No tiene autorización para registrar nuevos clientes.');
        }

        return Inertia::render('Admin/Customers/Create');
    }

    /**
     * Almacena un nuevo cliente particular sin cuenta dentro de una transacción segura.
     */
    public function store(Request $request): RedirectResponse
    {
        $authUser = $request->user() ?: Auth::user();
        if (!$authUser || !$authUser->can('customers.create')) {
            abort(403, 'No tiene autorización para registrar nuevos clientes.');
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'nickname' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'secondary_phone' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:120'],
            'bottle_type' => ['nullable', 'string', 'in:fixed,exchange,none'],
            'bottles_count' => ['nullable', 'integer', 'min:0'],
            'fixed_bottles_count' => ['nullable', 'integer', 'min:0'],
            'exchange_bottles_count' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Clientes sin cuenta (user_id = null): no requieren inventario de botellones en ficha
        $fixedCount = 0;
        $exchangeCount = 0;

        // Regla: Debe proporcionarse al menos el nombre o el apodo para identificar al cliente particular
        if (empty(trim((string)($validated['name'] ?? ''))) && empty(trim((string)($validated['nickname'] ?? '')))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'name' => 'Debe ingresar al menos el nombre o el apodo para identificar al cliente.',
                'nickname' => 'Debe ingresar al menos el apodo o el nombre para identificar al cliente.',
            ]);
        }

        // Detección preventiva de posibles duplicados (por teléfono o nombre/apodo idéntico)
        $potentialDuplicates = collect();
        if (!empty($validated['phone']) || !empty($validated['name']) || !empty($validated['nickname'])) {
            $potentialDuplicates = Customer::query()
                ->where(function ($q) use ($validated) {
                    if (!empty($validated['phone'])) {
                        $q->where('phone', $validated['phone']);
                    }
                    if (!empty($validated['name'])) {
                        $q->orWhere('name', $validated['name']);
                    }
                    if (!empty($validated['nickname'])) {
                        $q->orWhere('nickname', $validated['nickname']);
                    }
                })
                ->select(['id', 'code', 'name', 'nickname', 'phone'])
                ->get();
        }

        $customer = DB::transaction(function () use ($validated, $fixedCount, $exchangeCount) {
            // El modelo Customer se encarga automáticamente de generar el código CLI-XXXX en el hook creating.
            // Se fuerza user_id = null ya que este es el registro administrativo para clientes sin cuenta de acceso.
            return Customer::create([
                'user_id' => null,
                'name' => !empty($validated['name']) ? trim($validated['name']) : null,
                'nickname' => !empty($validated['nickname']) ? trim($validated['nickname']) : null,
                'phone' => !empty($validated['phone']) ? trim($validated['phone']) : null,
                'secondary_phone' => !empty($validated['secondary_phone']) ? trim($validated['secondary_phone']) : null,
                'email' => !empty($validated['email']) ? trim($validated['email']) : null,
                'fixed_bottles_count' => $fixedCount,
                'exchange_bottles_count' => $exchangeCount,
                'notes' => !empty($validated['notes']) ? trim($validated['notes']) : null,
            ]);
        });

        $displayName = $customer->name ?: ($customer->nickname ? "Cliente conocido como '{$customer->nickname}'" : 'Cliente');
        $redirect = redirect()
            ->route('admin.customers.show', $customer->id)
            ->with('success', "{$displayName} registrado exitosamente con el código {$customer->code}.");

        // Si se encontraron posibles duplicados, adjuntar advertencia preventiva
        if ($potentialDuplicates->isNotEmpty()) {
            $duplicateDetails = $potentialDuplicates->map(function ($dup) {
                $alias = $dup->nickname ? " ({$dup->nickname})" : '';
                return "{$dup->name}{$alias} - {$dup->code} [Tel: {$dup->phone}]";
            })->implode(', ');

            $redirect->with('warning', "Aviso preventivo de duplicado: Existen registros previos con datos similares: {$duplicateDetails}. Verifique que no se trate de una persona duplicada.");
        }

        return $redirect;
    }

    /**
     * Muestra la vista de consulta detallada de un cliente particular.
     */
    public function show(Request $request, Customer $customer): Response
    {
        $authUser = $request->user() ?: Auth::user();
        if (!$authUser || !$authUser->can('customers.view')) {
            abort(403, 'No tiene autorización para consultar el perfil del cliente.');
        }

        $customer->load([
            'user:id,name,email,status,email_verified_at,created_at',
            'address',
        ]);

        $address = $customer->address;
        $addressData = null;
        $zonesMap = CustomerAddress::zonesMap(false);
        if ($address) {
            $isHocaba = empty($address->city) || in_array(strtolower(trim($address->city)), ['hocaba', 'hocabá', 'hocabá, yucatán', 'hocaba, yucatan']);
            $mapsData = $address->resolveMapsData();
            $addressData = [
                'id' => $address->id,
                'street_and_number' => $address->street,
                'municipality' => $address->city ?: 'Hocabá',
                'is_hocaba' => $isHocaba,
                'delivery_zone' => $address->delivery_zone,
                'zone_label' => $isHocaba
                    ? ($address->delivery_zone ? 'Zona ' . ($zonesMap[$address->delivery_zone] ?? $address->delivery_zone) : 'Sin zona asignada')
                    : 'Otro municipio (' . $address->city . ')',
                'reference' => $address->reference,
                'full_address' => $address->full_address,
                'maps_url' => $mapsData['maps_url'] ?? null,
                'maps_is_exact' => (bool) ($mapsData['maps_is_exact'] ?? false),
            ];
        }

        $userData = null;
        if ($customer->user) {
            $userData = [
                'id' => $customer->user->id,
                'name' => $customer->user->name,
                'email' => $customer->user->email,
                'status' => $customer->user->status ?? 'active',
                'is_active' => $customer->user->isActive(),
                'email_verified_at' => $customer->user->email_verified_at
                    ? $customer->user->email_verified_at->format('d/m/Y H:i')
                    : null,
                'is_verified' => !is_null($customer->user->email_verified_at),
                'created_at' => $customer->user->created_at
                    ? $customer->user->created_at->format('d/m/Y H:i')
                    : 'N/D',
            ];
        }

        $fixedCount = (int) ($customer->fixed_bottles_count ?? 0);
        $exchangeCount = (int) ($customer->exchange_bottles_count ?? 0);

        return Inertia::render('Admin/Customers/Show', [
            'customer' => [
                'id' => $customer->id,
                'code' => $customer->code,
                'name' => $customer->name,
                'nickname' => $customer->nickname,
                'phone' => $customer->phone ?: 'No registrado',
                'secondary_phone' => $customer->secondary_phone ?: 'No registrado',
                'email' => $customer->email ?: 'No registrado',
                'created_at' => $customer->created_at ? $customer->created_at->format('d/m/Y H:i') : 'N/D',
                'updated_at' => $customer->updated_at ? $customer->updated_at->format('d/m/Y H:i') : 'N/D',

                // Acceso al sistema
                'has_account' => !is_null($customer->user_id),
                'can_manage_address' => is_null($customer->user_id),
                'user' => $userData,

                // Domicilio único (casa del cliente)
                'address' => $addressData,
                'has_address' => !is_null($addressData),
                'addresses' => $addressData ? [$addressData] : [],
                'addresses_count' => $addressData ? 1 : 0,

                // Botellones del cliente (Fijos o de Cambio)
                'bottle_type' => $customer->bottle_type,
                'bottle_type_label' => $customer->bottle_type_label,
                'assigned_bottles_count' => $customer->assigned_bottles_count,
                'fixed_bottles_count' => $fixedCount,
                'exchange_bottles_count' => $exchangeCount,
                'total_bottles' => $fixedCount + $exchangeCount,
                'notes' => $customer->notes,
            ],
            'canEdit' => $authUser->can('customers.update'),
            'debtSummary' => app(\App\Services\DebtAndCreditService::class)->getCustomerStatement($customer, 8),
        ]);
    }

    /**
     * Muestra el formulario para editar un cliente particular.
     */
    public function edit(Request $request, Customer $customer): Response
    {
        $authUser = $request->user() ?: Auth::user();
        if (!$authUser || !$authUser->can('customers.update')) {
            abort(403, 'No tiene autorización para editar la información del cliente.');
        }

        $customer->load('user:id,email,email_verified_at,status');

        return Inertia::render('Admin/Customers/Edit', [
            'customer' => [
                'id' => $customer->id,
                'code' => $customer->code,
                'name' => $customer->name ?? '',
                'nickname' => $customer->nickname ?? '',
                'phone' => $customer->phone ?? '',
                'secondary_phone' => $customer->secondary_phone ?? '',
                'email' => $customer->email ?: ($customer->user?->email ?? ''),
                'notes' => $customer->notes ?? '',
                'bottle_type' => $customer->bottle_type,
                'bottle_type_label' => $customer->bottle_type_label,
                'assigned_bottles_count' => $customer->assigned_bottles_count,
                'fixed_bottles_count' => (int) ($customer->fixed_bottles_count ?? 0),
                'exchange_bottles_count' => (int) ($customer->exchange_bottles_count ?? 0),
                'has_account' => !is_null($customer->user_id),
                'user' => $customer->user ? [
                    'id' => $customer->user->id,
                    'email' => $customer->user->email,
                    'is_verified' => !is_null($customer->user->email_verified_at),
                    'email_verified_at' => $customer->user->email_verified_at?->format('d/m/Y H:i'),
                ] : null,
            ],
        ]);
    }

    /**
     * Actualiza la información personal y las cantidades de botellones del cliente.
     */
    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $authUser = $request->user() ?: Auth::user();
        if (!$authUser || !$authUser->can('customers.update')) {
            abort(403, 'No tiene autorización para editar la información del cliente.');
        }

        $emailRules = ['nullable', 'email', 'max:120'];
        if ($customer->user_id) {
            $emailRules[] = Rule::unique('users', 'email')->ignore($customer->user_id);
        }

        $rules = [
            'name' => ['nullable', 'string', 'max:150'],
            'nickname' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'secondary_phone' => ['nullable', 'string', 'max:25'],
            'email' => $emailRules,
            'bottle_type' => ['nullable', 'string', 'in:fixed,exchange,none'],
            'bottles_count' => ['nullable', 'integer', 'min:0'],
            'fixed_bottles_count' => ['nullable', 'integer', 'min:0'],
            'exchange_bottles_count' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($customer->user_id) {
            $rules['password'] = ['nullable', 'confirmed', Rules\Password::defaults()];
        }

        $validated = $request->validate($rules);

        // Solo clientes con cuenta manejan modalidad y tope registrado en ficha;
        // clientes sin cuenta mantienen libre su operación sin inventario fijo asignado.
        if (is_null($customer->user_id)) {
            $fixedCount = 0;
            $exchangeCount = 0;
        } else {
            // Determinar cantidades según selector exclusivo
            if (isset($validated['bottle_type'])) {
                if ($validated['bottle_type'] === Customer::BOTTLE_TYPE_FIXED) {
                    $fixedCount = max(0, (int) ($validated['bottles_count'] ?? $validated['fixed_bottles_count'] ?? 0));
                    $exchangeCount = 0;
                } elseif ($validated['bottle_type'] === Customer::BOTTLE_TYPE_EXCHANGE) {
                    $fixedCount = 0;
                    $exchangeCount = max(0, (int) ($validated['bottles_count'] ?? $validated['exchange_bottles_count'] ?? 0));
                } else {
                    $fixedCount = 0;
                    $exchangeCount = 0;
                }
            } else {
                $fixedCount = max(0, (int) ($validated['fixed_bottles_count'] ?? 0));
                $exchangeCount = max(0, (int) ($validated['exchange_bottles_count'] ?? 0));
            }

            // Regla única en el servidor: impedir cantidades positivas simultáneas
            if ($fixedCount > 0 && $exchangeCount > 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'bottle_type' => 'Un cliente maneja exclusivamente botellones fijos o botellones de cambio, no ambos simultáneamente.',
                ]);
            }
        }

        // Regla: Debe proporcionarse al menos el nombre o el apodo para identificar al cliente
        if (empty(trim((string)($validated['name'] ?? ''))) && empty(trim((string)($validated['nickname'] ?? '')))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'name' => 'Debe ingresar al menos el nombre o el apodo para identificar al cliente.',
                'nickname' => 'Debe ingresar al menos el apodo o el nombre para identificar al cliente.',
            ]);
        }

        // Verificación de cambio de modalidad del cliente (ej. de fijos a cambios o viceversa)
        $previousType = $customer->bottle_type;
        $newType = ($fixedCount > 0) ? Customer::BOTTLE_TYPE_FIXED : (($exchangeCount > 0) ? Customer::BOTTLE_TYPE_EXCHANGE : Customer::BOTTLE_TYPE_UNASSIGNED);

        if ($previousType !== Customer::BOTTLE_TYPE_UNASSIGNED && $newType !== Customer::BOTTLE_TYPE_UNASSIGNED && $previousType !== $newType) {
            // 1. Revisar envases bajo custodia pendientes de devolución física
            $unreturnedFixed = \App\Models\OrderItem::whereHas('order', function ($q) use ($customer) {
                    $q->where('customer_id', $customer->id);
                })
                ->where('type', \App\Models\OrderItem::TYPE_FIXED)
                ->where('collected_quantity', '>', 0)
                ->whereRaw('(returned_empty_quantity + delivered_quantity + damaged_quantity) < collected_quantity')
                ->with('order')
                ->get();

            if ($unreturnedFixed->isNotEmpty()) {
                $folios = $unreturnedFixed->map(fn($i) => $i->order?->folio)->filter()->unique()->implode(', ');
                $pendingQty = $unreturnedFixed->sum(fn($i) => max(0, $i->collected_quantity - ($i->returned_empty_quantity + $i->delivered_quantity + $i->damaged_quantity)));
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'bottle_type' => "No se puede cambiar el tipo de botellón del cliente porque tiene {$pendingQty} botellón(es) fijo(s) bajo custodia en Planta o camión pendientes de entrega o devolución (pedidos: {$folios}). Concluya o devuelva dichos envases antes de modificar la modalidad.",
                ]);
            }

            // 2. Revisar pedidos activos en curso
            $activeOrders = $customer->orders()
                ->whereIn('status', [
                    \App\Models\Order::STATUS_PENDING,
                    \App\Models\Order::STATUS_CONFIRMED,
                    \App\Models\Order::STATUS_IN_ROUTE,
                    \App\Models\Order::STATUS_IN_PROCESS,
                ])
                ->get();

            if ($activeOrders->isNotEmpty()) {
                $folios = $activeOrders->pluck('folio')->implode(', ');
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'bottle_type' => "El cliente cuenta con pedido(s) activo(s) en curso ({$folios}). Concluya o cancele los pedidos pendientes antes de cambiar la modalidad de botellón.",
                ]);
            }
        }

        $resolvedName = !empty($validated['name']) ? trim($validated['name']) : null;
        $resolvedEmail = array_key_exists('email', $validated)
            ? (!empty($validated['email']) ? trim($validated['email']) : null)
            : $customer->email;

        DB::transaction(function () use ($customer, $validated, $fixedCount, $exchangeCount, $resolvedName, $resolvedEmail) {
            $customer->update([
                'name' => $resolvedName,
                'nickname' => !empty($validated['nickname']) ? trim($validated['nickname']) : null,
                'phone' => !empty($validated['phone']) ? trim($validated['phone']) : null,
                'secondary_phone' => !empty($validated['secondary_phone']) ? trim($validated['secondary_phone']) : null,
                'email' => $resolvedEmail,
                'fixed_bottles_count' => $fixedCount,
                'exchange_bottles_count' => $exchangeCount,
                'notes' => !empty($validated['notes']) ? trim($validated['notes']) : null,
            ]);

            if ($customer->user) {
                $userUpdates = [];
                if (!empty($resolvedName)) {
                    $userUpdates['name'] = $resolvedName;
                }
                if (!empty($resolvedEmail)) {
                    $userUpdates['email'] = $resolvedEmail;
                }
                if (!empty($validated['password'])) {
                    $userUpdates['password'] = Hash::make($validated['password']);
                }
                if (!empty($userUpdates)) {
                    $customer->user->update($userUpdates);
                }
            }
        });

        $displayName = $customer->name ?: ($customer->nickname ? "Cliente conocido como '{$customer->nickname}'" : 'Cliente');

        return redirect()
            ->route('admin.customers.show', $customer->id)
            ->with('success', "Datos del cliente '{$displayName}' actualizados correctamente.");
    }

    /**
     * Da de baja / elimina al cliente del sistema.
     */
    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $authUser = $request->user() ?: Auth::user();
        if (!$authUser || (!$authUser->can('customers.delete') && !$authUser->hasRole(['Administrador', 'Super Admin']))) {
            abort(403, 'No tiene autorización para eliminar clientes.');
        }

        $hasActiveOrders = $customer->orders()->whereIn('status', [
            \App\Models\Order::STATUS_PENDING,
            \App\Models\Order::STATUS_CONFIRMED,
            \App\Models\Order::STATUS_IN_ROUTE,
            \App\Models\Order::STATUS_IN_PROCESS,
            \App\Models\Order::STATUS_INCIDENT,
        ])->exists();
        if ($hasActiveOrders) {
            return back()->with('error', 'No se puede eliminar al cliente porque tiene pedidos activos en curso.');
        }

        $hasUnreturnedFixed = \App\Models\OrderItem::whereHas('order', fn ($q) => $q->where('customer_id', $customer->id))
            ->where('type', \App\Models\OrderItem::TYPE_FIXED)
            ->where('collected_quantity', '>', 0)
            ->whereRaw('(returned_empty_quantity + delivered_quantity + damaged_quantity) < collected_quantity')
            ->exists();
        if ($hasUnreturnedFixed) {
            return back()->with('error', 'No se puede eliminar al cliente porque tiene botellones fijos bajo custodia en Planta o camión.');
        }

        $hasPendingDebt = $customer->charges()
            ->whereIn('status', [\App\Models\OrderCharge::STATUS_PENDING, \App\Models\OrderCharge::STATUS_PARTIALLY_PAID])
            ->exists();
        if ($hasPendingDebt) {
            return back()->with('error', 'No se puede eliminar al cliente porque mantiene un saldo o adeudo pendiente.');
        }

        $displayName = $customer->name ?: ($customer->nickname ? "Cliente conocido como '{$customer->nickname}'" : "Cliente {$customer->code}");

        DB::transaction(function () use ($customer) {
            // Desactivar cuenta de usuario vinculada si existe
            if ($customer->user) {
                $customer->user->update(['status' => 'inactive']);
            }

            // Eliminar domicilios asociados
            $customer->addresses()->delete();

            // Eliminar (soft delete) al cliente
            $customer->delete();
        });

        return redirect()
            ->route('admin.customers.index')
            ->with('success', "El cliente '{$displayName}' ha sido eliminado exitosamente del catálogo.");
    }
}

