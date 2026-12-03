<?php

namespace App\Http\Requests;

use App\Models\CustomerAddress;
use App\Rules\ValidGoogleMapsUrl;
use App\Services\SettingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerAddressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Preparar los datos para la validación normalizando entradas comunes.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('municipality') && !$this->has('municipality_type')) {
            $mun = trim((string)$this->input('municipality'));
            if (in_array(strtolower($mun), ['hocaba', 'hocabá', 'hocabá, yucatán', 'hocaba, yucatan'])) {
                $this->merge(['municipality_type' => 'hocaba']);
            } else {
                $this->merge([
                    'municipality_type' => 'other',
                    'other_municipality' => $mun,
                ]);
            }
        }

        if (!$this->has('street_and_number') && $this->has('street')) {
            $ext = $this->input('exterior_number');
            $num = (!empty($ext) && $ext !== 'S/N') ? ' #' . $ext : '';
            $this->merge([
                'street_and_number' => trim($this->input('street') . $num),
            ]);
        }

        if ($this->hasAny(['latitude', 'longitude', 'google_maps_url'])) {
            $this->merge(CustomerAddress::normalizeGeoInput($this->only(['latitude', 'longitude', 'google_maps_url'])));
        }
    }

    /**
     * Reglas de validación para el formulario simplificado de domicilio único.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedZones = app(SettingService::class)->getDeliveryZoneKeys(true);
        $currentAddress = $this->route('address');
        if ($currentAddress && !empty($currentAddress->delivery_zone) && !in_array($currentAddress->delivery_zone, $allowedZones, true)) {
            $allowedZones[] = $currentAddress->delivery_zone;
        }

        return [
            'municipality_type' => ['required', 'in:hocaba,other'],
            'other_municipality' => [
                'required_if:municipality_type,other',
                'nullable',
                'string',
                'min:3',
                'max:100',
                'regex:/(?=(?:.*\p{L}){2})/u',
            ],
            'delivery_zone' => [
                'required_if:municipality_type,hocaba',
                'nullable',
                'string',
                Rule::in($allowedZones),
            ],
            'street_and_number' => ['required', 'string', 'min:4', 'max:200', 'regex:/(?=(?:.*\p{L}){2})/u'],
            'reference' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'google_maps_url' => ['nullable', 'string', 'max:500', 'url', new ValidGoogleMapsUrl()],
        ];
    }

    /**
     * Mensajes claros y personalizados en español.
     */
    public function messages(): array
    {
        return [
            'municipality_type.required' => 'Debe seleccionar el municipio.',
            'municipality_type.in' => 'El tipo de municipio seleccionado no es válido.',
            'other_municipality.required_if' => 'Debe ingresar el nombre del municipio cuando selecciona "Otro municipio".',
            'other_municipality.min' => 'El municipio debe tener al menos 3 caracteres.',
            'other_municipality.max' => 'El municipio no debe exceder los 100 caracteres.',
            'other_municipality.regex' => 'Ingresa un nombre válido para el municipio o localidad.',
            'delivery_zone.required_if' => 'Para Hocabá es obligatorio seleccionar una zona de reparto disponible.',
            'delivery_zone.in' => 'La zona de reparto seleccionada no es válida.',
            'street_and_number.required' => 'La calle y número de la casa son obligatorios.',
            'street_and_number.min' => 'Ingresa una calle y número más descriptivos (mínimo 4 caracteres).',
            'street_and_number.max' => 'La calle y número no deben exceder los 200 caracteres.',
            'street_and_number.regex' => 'La dirección debe incluir el nombre de la calle o referencia con letras.',
            'reference.max' => 'Las referencias para el repartidor no deben exceder los 500 caracteres.',
            'latitude.between' => 'La latitud GPS no es válida.',
            'longitude.between' => 'La longitud GPS no es válida.',
            'latitude.required_with' => 'La latitud y longitud GPS deben completarse juntas.',
            'longitude.required_with' => 'La latitud y longitud GPS deben completarse juntas.',
            'google_maps_url.url' => 'Ingresa un enlace válido de Google Maps.',
            'google_maps_url.max' => 'El enlace de Google Maps no debe exceder los 500 caracteres.',
        ];
    }
}
