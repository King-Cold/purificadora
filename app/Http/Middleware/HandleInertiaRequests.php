<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->roles->first()?->name,
                    'roles' => $user->getRoleNames(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
            ],
            'plant' => [
                'pending_fixed_count' => fn () => $user && ($user->hasRole(['Operador Planta', 'Administrador', 'Super Admin']))
                    ? \App\Models\OrderItem::select(['id', 'collected_quantity', 'received_at_plant_quantity', 'cancelled_quantity', 'quantity'])
                        ->where('type', \App\Models\OrderItem::TYPE_FIXED)
                        ->where('collected_quantity', '>', 0)
                        ->whereColumn('collected_quantity', '>', 'received_at_plant_quantity')
                        ->get()
                        ->filter(fn (\App\Models\OrderItem $item) => $item->getPendingToReceiveQuantity() > 0)
                        ->count()
                    : 0,
            ],
            'repartidor' => [
                'pending_transfers_count' => fn () => $user && ($user->hasRole(['Repartidor', 'Administrador', 'Super Admin']))
                    ? \App\Models\BottleCustodyMovement::where('destination', 'truck')
                        ->where('status', \App\Models\BottleCustodyMovement::STATUS_PROPOSED)
                        ->count()
                    : 0,
            ],
            'deliveryZones' => fn () => $user
                ? app(\App\Services\SettingService::class)->getDeliveryZones(true)
                : [],
        ];
    }
}
