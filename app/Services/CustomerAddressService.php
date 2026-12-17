<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerAddressService
{
    /**
     * Registra el único domicilio de entrega del cliente (su casa).
     * Impide registrar un segundo domicilio si ya existe uno activo.
     */
    public function createAddress(Customer $customer, array $data): CustomerAddress
    {
        return DB::transaction(function () use ($customer, $data) {
            // Bloqueo pesimista del registro del cliente para evitar registros concurrentes simultáneos
            Customer::where('id', $customer->id)->lockForUpdate()->first();

            // REGLA DEFINITIVA: CADA CLIENTE TENDRÁ ÚNICAMENTE UN DOMICILIO REGISTRADO (SU CASA).
            $existingActive = CustomerAddress::where('customer_id', $customer->id)
                ->whereNull('deleted_at')
                ->first();

            if ($existingActive) {
                throw ValidationException::withMessages([
                    'address' => 'El cliente ya cuenta con un domicilio registrado. Cada cliente tiene únicamente una dirección (su casa).',
                ]);
            }

            // Resolución de municipio y zona de reparto
            $municipalityType = $data['municipality_type'] ?? 'hocaba';
            if ($municipalityType === 'other') {
                $municipality = !empty($data['other_municipality']) ? trim($data['other_municipality']) : 'Otro municipio';
                $deliveryZone = null;
            } else {
                $municipality = 'Hocabá';
                $deliveryZone = !empty($data['delivery_zone']) ? $data['delivery_zone'] : null;
            }

            $streetAndNumber = trim($data['street_and_number'] ?? ($data['street'] ?? ''));

            // No se exige número de casa ni se asigna 'S/N' automáticamente
            $exteriorNumber = null;
            if (!empty($data['exterior_number']) && $data['exterior_number'] !== 'S/N') {
                $exteriorNumber = trim($data['exterior_number']);
            } elseif (preg_match('/(?:#|No\.|Num\.|número)\s*([0-9]+[A-Za-z\-0-9]*)\s*$/i', $streetAndNumber, $matches)) {
                $exteriorNumber = $matches[1];
            }

            $address = new CustomerAddress();
            $address->customer_id = $customer->id;
            $address->label = 'Casa';
            $address->street = $streetAndNumber;
            $address->exterior_number = $exteriorNumber;
            $address->interior_number = null;
            $address->neighborhood = ($municipality === 'Hocabá') ? 'Centro' : $municipality;
            $address->city = $municipality;
            $address->state = 'Yucatán';
            $address->postal_code = null;
            $address->between_streets = null;
            $address->reference = !empty($data['reference']) ? trim($data['reference']) : null;
            $address->delivery_zone = $deliveryZone;
            $address->preferred_time_window = null;
            $address->is_default = true;
            $this->applyLocationData($address, $data);
            $address->save();

            $this->syncActiveOrdersAddress($customer, $address);

            return $address;
        });
    }

    /**
     * Actualiza la información del único domicilio del cliente.
     */
    public function updateAddress(Customer $customer, CustomerAddress $address, array $data): CustomerAddress
    {
        return DB::transaction(function () use ($customer, $address, $data) {
            Customer::where('id', $customer->id)->lockForUpdate()->first();

            if ($address->customer_id !== $customer->id) {
                abort(404, 'El domicilio no pertenece al cliente especificado.');
            }

            $municipalityType = $data['municipality_type'] ?? 'hocaba';
            if ($municipalityType === 'other') {
                $municipality = !empty($data['other_municipality']) ? trim($data['other_municipality']) : 'Otro municipio';
                $deliveryZone = null;
            } else {
                $municipality = 'Hocabá';
                $deliveryZone = !empty($data['delivery_zone']) ? $data['delivery_zone'] : null;
            }

            $streetAndNumber = trim($data['street_and_number'] ?? ($data['street'] ?? ''));

            $exteriorNumber = null;
            if (!empty($data['exterior_number']) && $data['exterior_number'] !== 'S/N') {
                $exteriorNumber = trim($data['exterior_number']);
            } elseif (preg_match('/(?:#|No\.|Num\.|número)\s*([0-9]+[A-Za-z\-0-9]*)\s*$/i', $streetAndNumber, $matches)) {
                $exteriorNumber = $matches[1];
            }

            $address->label = 'Casa';
            $address->street = $streetAndNumber;
            $address->exterior_number = $exteriorNumber;
            $address->neighborhood = ($municipality === 'Hocabá') ? 'Centro' : $municipality;
            $address->city = $municipality;
            $address->delivery_zone = $deliveryZone;
            $address->reference = !empty($data['reference']) ? trim($data['reference']) : null;
            $address->is_default = true;
            $this->applyLocationData($address, $data);
            $address->save();

            $this->syncActiveOrdersAddress($customer, $address);

            return $address;
        });
    }

    /**
     * Sincroniza la dirección actualizada únicamente en los pedidos activos
     * (sin modificar pedidos ya entregados ni cancelados).
     */
    private function syncActiveOrdersAddress(Customer $customer, CustomerAddress $address): void
    {
        $activeOrders = Order::where('customer_id', $customer->id)
            ->whereIn('status', [
                Order::STATUS_PENDING,
                Order::STATUS_CONFIRMED,
                Order::STATUS_IN_ROUTE,
                Order::STATUS_IN_PROCESS,
                Order::STATUS_INCIDENT,
            ])
            ->get();

        foreach ($activeOrders as $order) {
            $snapshot = is_array($order->address_snapshot) ? $order->address_snapshot : [];

            $snapshot['delivery_street'] = $address->street;
            $snapshot['delivery_exterior_number'] = $address->exterior_number;
            $snapshot['delivery_interior_number'] = $address->interior_number;
            $snapshot['delivery_neighborhood'] = $address->neighborhood;
            $snapshot['delivery_city'] = $address->city ?: 'Hocabá';
            $snapshot['delivery_state'] = $address->state ?: 'Yucatán';
            $snapshot['delivery_postal_code'] = $address->postal_code;
            $snapshot['delivery_between_streets'] = $address->between_streets;
            $snapshot['delivery_reference'] = $address->reference;
            $snapshot['delivery_zone'] = $address->delivery_zone;
            $snapshot['delivery_zone_label'] = $address->zone_label;
            $snapshot['delivery_latitude'] = $address->latitude !== null ? (float) $address->latitude : null;
            $snapshot['delivery_longitude'] = $address->longitude !== null ? (float) $address->longitude : null;
            $snapshot['google_maps_url'] = $address->maps_url;
            $snapshot['snapshot_updated_at'] = now()->toIso8601String();

            $order->update([
                'customer_address_id' => $address->id,
                'delivery_street' => $address->street,
                'delivery_exterior_number' => $address->exterior_number,
                'delivery_interior_number' => $address->interior_number,
                'delivery_neighborhood' => $address->neighborhood,
                'delivery_city' => $address->city ?: 'Hocabá',
                'delivery_state' => $address->state ?: 'Yucatán',
                'delivery_postal_code' => $address->postal_code,
                'delivery_between_streets' => $address->between_streets,
                'delivery_reference' => $address->reference,
                'delivery_zone' => $address->delivery_zone,
                'address_snapshot' => $snapshot,
            ]);
        }
    }

    /**
     * Aplica coordenadas GPS y URL de Google Maps si fueron enviadas o las limpia si se retiraron.
     */
    private function applyLocationData(CustomerAddress $address, array $data): void
    {
        if (array_key_exists('latitude', $data) || array_key_exists('longitude', $data) || array_key_exists('google_maps_url', $data)) {
            $geo = CustomerAddress::normalizeGeoInput($data);
            $address->latitude = $geo['latitude'];
            $address->longitude = $geo['longitude'];
            $address->google_maps_url = $geo['google_maps_url'];
        }
    }

    /**
     * Elimina el domicilio mediante eliminación lógica (SoftDeletes).
     */
    public function deleteAddress(Customer $customer, CustomerAddress $address): void
    {
        DB::transaction(function () use ($customer, $address) {
            Customer::where('id', $customer->id)->lockForUpdate()->first();

            if ($address->customer_id !== $customer->id) {
                abort(404, 'El domicilio no pertenece al cliente especificado.');
            }

            $address->delete();
        });
    }
}
