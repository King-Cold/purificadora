<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /**
     * Tratamiento técnico existente para Super Admin: acceso total antes de cualquier evaluación.
     */
    public function before(User $user, string $ability): ?bool
    {
        // Administración y Super Admin no confirman ni cancelan pedidos
        if (in_array($ability, ['confirm', 'cancel'], true)) {
            return null;
        }

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        return null;
    }

    /**
     * Determina si el usuario puede consultar el listado global de pedidos.
     * Administrador: consulta global.
     * Repartidor y Operador Planta: sin acceso en este bloque.
     */
    public function viewAny(User $user): bool
    {
        if ($user->hasRole('Repartidor') || $user->hasRole('Operador Planta')) {
            return false;
        }

        return $user->hasRole('Administrador') || $user->can('orders.view');
    }

    /**
     * Determina si el usuario puede consultar un pedido específico.
     * Administrador: cualquier pedido.
     * Cliente: únicamente pedidos propios vinculados a su Customer.
     * Repartidor y Operador Planta: sin acceso en este bloque.
     */
    public function view(User $user, Order $order): bool
    {
        if ($user->hasRole('Repartidor') || $user->hasRole('Operador Planta')) {
            return false;
        }

        if ($user->hasRole('Administrador') || $user->can('orders.view') && !$user->hasRole('Cliente')) {
            return true;
        }

        if ($user->hasRole('Cliente')) {
            $customer = $user->customer;
            return $customer && (int) $order->customer_id === (int) $customer->id;
        }

        return false;
    }

    /**
     * Determina si el usuario puede registrar un nuevo pedido.
     * Solo los clientes con perfil vinculado pueden generar pedidos en línea.
     * Administrador, Repartidor y Operador Planta: sin acceso para crear pedidos.
     */
    public function create(User $user): bool
    {
        if ($user->hasRole('Cliente')) {
            return $user->customer !== null;
        }

        return false;
    }

    /**
     * Determina si el usuario puede confirmar un pedido.
     * Deshabilitado: los pedidos se autorizan automáticamente y Administración solo supervisa.
     */
    public function confirm(User $user, Order $order): bool
    {
        return false;
    }

    /**
     * Determina si el usuario puede cancelar un pedido.
     * Cliente: permitido si el pedido es de su propiedad y no ha comenzado la atención física.
     * Administrador, Super Admin, Repartidor y Operador Planta: sin acceso mediante esta política.
     */
    public function cancel(User $user, Order $order): bool
    {
        if (!$user->hasRole('Cliente')) {
            return false;
        }

        // El estado cancelado o entregado es terminal
        if ($order->isCancelled() || $order->isDelivered()) {
            return false;
        }

        // Si ya comenzó la atención física o se recogieron botellones fijos, se bloquea la cancelación ordinaria
        if ($order->hasCollectedFixedCustody() || $order->hasStartedPhysicalAttention()) {
            return false;
        }

        $customer = $user->customer;
        $isOwner = $customer && (int) $order->customer_id === (int) $customer->id;

        return $isOwner && in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_IN_ROUTE], true);
    }
}
