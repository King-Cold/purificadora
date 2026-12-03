<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerAddress extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'customer_addresses';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'customer_id',
        'label',
        'street',
        'exterior_number',
        'interior_number',
        'neighborhood',
        'postal_code',
        'city',
        'state',
        'between_streets',
        'reference',
        'latitude',
        'longitude',
        'google_maps_url',
        'delivery_zone',
        'preferred_time_window',
        'is_default',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    public const ZONE_NORTH = 'north';
    public const ZONE_SOUTH = 'south';
    public const ZONE_EAST = 'east';
    public const ZONE_WEST = 'west';

    public const ZONES = [
        self::ZONE_NORTH => 'Norte',
        self::ZONE_SOUTH => 'Sur',
        self::ZONE_EAST => 'Este',
        self::ZONE_WEST => 'Oeste',
    ];

    /**
     * Cliente al que pertenece la dirección.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Mapa dinámico de zonas configuradas (con respaldo en las 4 base).
     *
     * @return array<string, string>
     */
    public static function zonesMap(bool $onlyActive = false): array
    {
        return app(\App\Services\SettingService::class)->getDeliveryZonesMap($onlyActive);
    }

    /**
     * Accesor para el nombre legible de la zona de reparto.
     */
    protected function zoneLabel(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->delivery_zone) {
                    $zones = self::zonesMap();
                    $name = $zones[$this->delivery_zone] ?? (self::ZONES[$this->delivery_zone] ?? $this->delivery_zone);
                    return str_starts_with(strtolower($name), 'zona') ? $name : "Zona {$name}";
                }

                $isHocaba = empty($this->city) || in_array(strtolower(trim($this->city)), ['hocaba', 'hocabá', 'hocabá, yucatán', 'hocaba, yucatan']);
                if (!$isHocaba) {
                    return 'Otro municipio';
                }

                return 'Sin zona asignada';
            }
        );
    }

    /**
     * Alias para municipio (almacenado en la columna city).
     */
    protected function municipality(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->city,
            set: fn ($value) => ['city' => $value],
        );
    }

    /**
     * Enlace de navegación en Google Maps generado desde coordenadas o URL guardada.
     */
    protected function mapsUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => self::buildMapsUrl($this->latitude, $this->longitude, $this->google_maps_url)
        );
    }

    /**
     * Genera la URL canónica de Google Maps cuando existen coordenadas o un enlace guardado.
     */
    public static function buildMapsUrl(mixed $latitude, mixed $longitude, ?string $rawUrl = null): ?string
    {
        if ($latitude !== null && $latitude !== '' && $longitude !== null && $longitude !== '') {
            $lat = round((float) $latitude, 7);
            $lng = round((float) $longitude, 7);
            return "https://www.google.com/maps?q={$lat},{$lng}";
        }

        $cleanUrl = trim((string) ($rawUrl ?? ''));
        return $cleanUrl !== '' ? $cleanUrl : null;
    }

    /**
     * Extrae coordenadas latitud/longitud desde enlaces de Google Maps o texto "lat, lng".
     *
     * @return array{latitude: ?float, longitude: ?float}
     */
    public static function extractCoordinatesFromInput(?string $raw): array
    {
        $text = trim((string) ($raw ?? ''));
        if ($text === '') {
            return ['latitude' => null, 'longitude' => null];
        }

        $patterns = [
            '/[?&](?:q|query|ll)=(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/i',
            '/@(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/i',
            '/!3d(-?\d{1,2}(?:\.\d+)?)!4d(-?\d{1,3}(?:\.\d+)?)/i',
            '/^geo:(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/i',
            '/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $lat = (float) $matches[1];
                $lng = (float) $matches[2];
                if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
                    return [
                        'latitude' => round($lat, 7),
                        'longitude' => round($lng, 7),
                    ];
                }
            }
        }

        return ['latitude' => null, 'longitude' => null];
    }

    /**
     * Normaliza coordenadas y URL de Google Maps entrantes desde formularios o peticiones HTTP.
     *
     * @return array{latitude: ?float, longitude: ?float, google_maps_url: ?string}
     */
    public static function normalizeGeoInput(array $input): array
    {
        $rawLat = $input['latitude'] ?? null;
        $rawLng = $input['longitude'] ?? null;
        $rawUrl = trim((string) ($input['google_maps_url'] ?? ''));

        $lat = ($rawLat !== null && $rawLat !== '' && is_numeric($rawLat)) ? round((float) $rawLat, 7) : null;
        $lng = ($rawLng !== null && $rawLng !== '' && is_numeric($rawLng)) ? round((float) $rawLng, 7) : null;

        if (($lat === null || $lng === null) && $rawUrl !== '') {
            $extracted = self::extractCoordinatesFromInput($rawUrl);
            if ($extracted['latitude'] !== null && $extracted['longitude'] !== null) {
                $lat = $extracted['latitude'];
                $lng = $extracted['longitude'];
                if (!str_starts_with(strtolower($rawUrl), 'http')) {
                    $rawUrl = "https://www.google.com/maps?q={$lat},{$lng}";
                }
            }
        }

        if ($lat !== null && $lng !== null && $rawUrl === '') {
            $rawUrl = "https://www.google.com/maps?q={$lat},{$lng}";
        }

        return [
            'latitude' => $lat,
            'longitude' => $lng,
            'google_maps_url' => $rawUrl !== '' ? $rawUrl : null,
        ];
    }

    /**
     * Indica si la calle almacenada corresponde únicamente a un texto de relleno legacy/rápido.
     */
    public static function isPlaceholderStreet(?string $street): bool
    {
        $clean = mb_strtolower(trim((string) ($street ?? '')));
        return in_array($clean, ['', 'domicilio conocido', 'sin calle registrada', 'sin domicilio registrado'], true);
    }

    /**
     * Formatea el domicilio para vistas de reparto omitiendo rellenos ("Domicilio conocido", "#S/N").
     */
    public static function formatDisplayAddress(
        ?string $street,
        ?string $exteriorNumber = null,
        ?string $neighborhood = null,
        ?string $city = null,
        ?string $postalCode = null,
        bool $compact = false,
        bool $hasExactMapsPin = false,
        string $emptyFallback = 'Sin ubicación registrada'
    ): string {
        $cleanStreet = trim((string) ($street ?? ''));
        if (self::isPlaceholderStreet($cleanStreet)) {
            return $hasExactMapsPin ? 'Ubicación guardada en Google Maps' : $emptyFallback;
        }

        $ext = trim((string) ($exteriorNumber ?? ''));
        $col = trim((string) ($neighborhood ?? ''));
        $cp = trim((string) ($postalCode ?? ''));
        $town = trim((string) ($city ?? ''));

        $result = $cleanStreet;
        if ($ext !== '' && strtoupper($ext) !== 'S/N' && !str_contains($cleanStreet, $ext)) {
            $result .= ' #' . $ext;
        }

        if (!$compact) {
            if ($col !== '' && mb_strtolower($col) !== mb_strtolower($town)) {
                $result .= ', Col. ' . $col;
            }
            if ($cp !== '') {
                $result .= ', C.P. ' . $cp;
            }
        }

        return $result;
    }

    /**
     * Resuelve el enlace de Google Maps aplicable a un pedido (priorizando snapshot histórico).
     */
    public static function resolveOrderMapsUrl(Order $order): ?string
    {
        return self::resolveOrderMapsData($order)['maps_url'];
    }

    /**
     * Resuelve enlace de Google Maps (exacto por GPS o búsqueda por dirección/localidad) e indicadores.
     *
     * @return array{maps_url: ?string, maps_is_exact: bool, has_real_street: bool}
     */
    public static function resolveOrderMapsData(Order $order): array
    {
        $snapshot = is_array($order->address_snapshot) ? $order->address_snapshot : [];
        $exactUrl = self::buildMapsUrl(
            $snapshot['delivery_latitude'] ?? null,
            $snapshot['delivery_longitude'] ?? null,
            $snapshot['google_maps_url'] ?? null
        );

        $address = $order->customer?->address ?? $order->address;
        if ($exactUrl === null && $address) {
            $exactUrl = $address->maps_url;
        }

        $street = trim((string) ($order->delivery_street ?: ($address?->street ?? '')));
        $ext = trim((string) ($order->delivery_exterior_number ?: ($address?->exterior_number ?? '')));
        $col = trim((string) ($order->delivery_neighborhood ?: ($address?->neighborhood ?? '')));
        $city = trim((string) ($order->delivery_city ?: ($address?->city ?? 'Hocabá')));
        $state = trim((string) ($order->delivery_state ?: ($address?->state ?? 'Yucatán')));

        $hasRealStreet = !self::isPlaceholderStreet($street);

        if ($exactUrl !== null) {
            return [
                'maps_url' => $exactUrl,
                'maps_is_exact' => true,
                'has_real_street' => $hasRealStreet,
            ];
        }

        return [
            'maps_url' => self::buildMapsSearchUrl($hasRealStreet ? $street : null, $ext, $col, $city, $state),
            'maps_is_exact' => false,
            'has_real_street' => $hasRealStreet,
        ];
    }

    /**
     * Resuelve enlace de Google Maps para un domicilio de cliente (pin exacto o búsqueda en localidad).
     *
     * @return array{maps_url: ?string, maps_is_exact: bool, has_real_street: bool}
     */
    public function resolveMapsData(): array
    {
        $exactUrl = $this->maps_url;
        $street = trim((string) ($this->street ?? ''));
        $ext = trim((string) ($this->exterior_number ?? ''));
        $col = trim((string) ($this->neighborhood ?? ''));
        $city = trim((string) ($this->city ?: 'Hocabá'));
        $state = trim((string) ($this->state ?: 'Yucatán'));
        $hasRealStreet = !self::isPlaceholderStreet($street);

        if ($exactUrl !== null) {
            return [
                'maps_url' => $exactUrl,
                'maps_is_exact' => true,
                'has_real_street' => $hasRealStreet,
            ];
        }

        return [
            'maps_url' => self::buildMapsSearchUrl($hasRealStreet ? $street : null, $ext, $col, $city, $state),
            'maps_is_exact' => false,
            'has_real_street' => $hasRealStreet,
        ];
    }

    private static function buildMapsSearchUrl(?string $street, ?string $ext, ?string $col, ?string $city, ?string $state): ?string
    {
        $parts = [];
        if ($street !== null && $street !== '') {
            $line = $street;
            if ($ext !== null && $ext !== '' && strtoupper($ext) !== 'S/N' && !str_contains($street, $ext)) {
                $line .= ' #' . $ext;
            }
            $parts[] = $line;
            if ($col !== null && $col !== '' && mb_strtolower($col) !== mb_strtolower((string) $city)) {
                $parts[] = $col;
            }
        }
        if ($city !== null && $city !== '') {
            $parts[] = $city;
        }
        if ($state !== null && $state !== '') {
            $parts[] = $state;
        }

        $query = implode(', ', array_filter($parts));
        return $query !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query) : null;
    }

    /**
     * Accesor para obtener la dirección completa formateada.
     */
    protected function fullAddress(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $parts = [];

                if (!empty($this->street)) {
                    $streetPart = $this->street;
                    if (!empty($this->exterior_number) && $this->exterior_number !== 'S/N' && !str_contains($this->street, (string)$this->exterior_number)) {
                        $streetPart .= ' #' . $this->exterior_number;
                    }
                    $parts[] = $streetPart;
                }

                if (!empty($this->city)) {
                    $parts[] = $this->city;
                }

                return implode(', ', $parts);
            }
        );
    }
}
