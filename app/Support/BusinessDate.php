<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

/**
 * Helper centralizado de fechas y zonas horarias para la operación en Yucatán (America/Merida).
 * Todas las consultas de rangos diarios contra timestamps en UTC y formatos mostrados al usuario
 * deben pasar por esta clase para evitar desfases entre las 18:00 y 23:59 hora local.
 */
class BusinessDate
{
    public const TIMEZONE = 'America/Merida';

    public static function now(): Carbon
    {
        return Carbon::now(self::TIMEZONE);
    }

    public static function today(): Carbon
    {
        return Carbon::today(self::TIMEZONE);
    }

    public static function todayString(): string
    {
        return self::now()->toDateString();
    }

    public static function todayCompact(): string
    {
        return self::now()->format('Ymd');
    }

    public static function parseInBusinessTz(Carbon|DateTimeInterface|string|null $date = null): Carbon
    {
        if ($date instanceof Carbon) {
            return $date->copy()->setTimezone(self::TIMEZONE);
        }

        if ($date instanceof DateTimeInterface) {
            return Carbon::instance($date)->setTimezone(self::TIMEZONE);
        }

        if (is_string($date) && trim($date) !== '') {
            return Carbon::parse(trim($date), self::TIMEZONE)->setTimezone(self::TIMEZONE);
        }

        return self::now();
    }

    /**
     * Devuelve el inicio y fin del día en America/Merida convertidos a UTC para consultas SQL.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function dayBoundsUtc(Carbon|DateTimeInterface|string|null $date = null): array
    {
        $local = self::parseInBusinessTz($date);

        return [
            $local->copy()->startOfDay()->utc(),
            $local->copy()->endOfDay()->utc(),
        ];
    }

    /**
     * Convierte un rango opcional YYYY-MM-DD (America/Merida) a límites UTC inclusivos.
     *
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    public static function dateRangeBoundsUtc(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $fromUtc = !empty($dateFrom)
            ? Carbon::parse(trim($dateFrom), self::TIMEZONE)->startOfDay()->utc()
            : null;

        $toUtc = !empty($dateTo)
            ? Carbon::parse(trim($dateTo), self::TIMEZONE)->endOfDay()->utc()
            : null;

        return [$fromUtc, $toUtc];
    }

    /**
     * Formatea una fecha/timestamp convirtiéndola primero a America/Merida.
     */
    public static function format(mixed $value, string $format = 'd/m/Y H:i'): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->copy()->setTimezone(self::TIMEZONE)->format($format);
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->setTimezone(self::TIMEZONE)->format($format);
        }

        $appTz = (string) config('app.timezone', 'UTC');

        return Carbon::parse((string) $value, $appTz)
            ->setTimezone(self::TIMEZONE)
            ->format($format);
    }
}
