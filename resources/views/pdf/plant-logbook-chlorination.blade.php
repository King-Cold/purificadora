<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Bitácora de Cloración Diaria - {{ $monthName }} {{ $year }}</title>
    <style>
        @page { margin: 13mm 12mm 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 9px; margin: 0; line-height: 1.35; }

        .top-bar { background: #0B1F3A; color: #FFFFFF; padding: 12px 16px; border-radius: 8px; border-bottom: 4px solid #2B95E0; margin-bottom: 10px; }
        .top-table { width: 100%; border-collapse: collapse; }
        .brand-row { font-size: 8.5px; font-weight: bold; letter-spacing: 1.4px; color: #7CC4F8; text-transform: uppercase; }
        .doc-title { font-size: 14px; font-weight: bold; margin: 2px 0 1px 0; }
        .doc-sub { font-size: 8px; color: #CBD5E1; }
        .doc-code { display: inline-block; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.22); padding: 3px 8px; border-radius: 4px; font-size: 7.5px; font-weight: bold; color: #E2E8F0; margin-bottom: 4px; }
        .period-pill { display: inline-block; background: #2B95E0; color: #FFFFFF; padding: 4px 12px; border-radius: 20px; font-size: 9px; font-weight: bold; }

        .kpi-grid { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 10px -6px; }
        .kpi-card { background: #F4F9FD; border: 1px solid #CBDCEB; border-radius: 6px; padding: 7px 10px; text-align: center; }
        .kpi-label { font-size: 6.8px; font-weight: bold; color: #5A7490; text-transform: uppercase; letter-spacing: 0.4px; display: block; margin-bottom: 2px; }
        .kpi-val { font-size: 12px; font-weight: bold; color: #0B1F3A; }
        .kpi-sub { font-size: 7px; color: #2B95E0; font-weight: bold; }

        .meta-bar { width: 100%; border-collapse: collapse; margin-bottom: 10px; border: 1px solid #CBDCEB; border-radius: 6px; }
        .meta-bar td { padding: 6px 10px; background: #FFFFFF; border-right: 1px solid #E2E8F0; }
        .meta-bar td:last-child { border-right: none; }
        .meta-label { font-size: 6.8px; font-weight: bold; color: #5A7490; text-transform: uppercase; display: block; }
        .meta-val { font-size: 9px; font-weight: bold; color: #0B1F3A; }

        .data-wrap { border: 1px solid #94A3B8; border-radius: 6px; overflow: hidden; margin-bottom: 10px; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { border: 1px solid #CBD5E1; padding: 5px 6px; font-size: 8.3px; }
        .data-table thead th { background: #0B1F3A; color: #FFFFFF; font-size: 7.4px; font-weight: bold; text-align: center; text-transform: uppercase; border-color: #1E3A5F; }
        .data-table tbody tr:nth-child(even) td { background: #F8FBFE; }
        .data-table tfoot td { background: #EBF4FC; font-weight: bold; color: #0B1F3A; border-top: 2px solid #0B1F3A; }
        .num { text-align: right; }
        .center { text-align: center; }

        .ppm-ok { display: inline-block; padding: 2px 7px; border-radius: 10px; background: #DCFCE7; color: #047857; font-weight: bold; font-size: 8.2px; }
        .ppm-warn { display: inline-block; padding: 2px 7px; border-radius: 10px; background: #FEF3C7; color: #B45309; font-weight: bold; font-size: 8.2px; }

        .sig-table { width: 100%; border-collapse: separate; border-spacing: 14px 0; margin: 16px -14px 0 -14px; }
        .sig-box { border: 1px solid #CBDCEB; border-radius: 6px; background: #F8FBFE; padding: 8px 14px; text-align: center; width: 50%; }
        .sig-space { height: 28px; }
        .sig-line { border-top: 1px solid #475569; padding-top: 4px; font-size: 8.5px; font-weight: bold; color: #0B1F3A; }
        .sig-role { font-size: 7px; color: #64748B; text-transform: uppercase; }

        .footer-bar { margin-top: 10px; padding-top: 5px; border-top: 1px solid #E2E8F0; font-size: 7.2px; color: #64748B; }
    </style>
</head>
<body>
    @php
        $st = $stats ?? [
            'count' => count($logs),
            'total_added_liters' => (int) collect($logs)->sum('added_liters'),
            'total_hypochlorite_ml' => round((float) collect($logs)->sum('hypochlorite_ml'), 2),
            'avg_ppm' => count($logs) ? round((float) collect($logs)->avg('chlorine_ppm'), 2) : null,
        ];
    @endphp

    <div class="top-bar">
        <table class="top-table">
            <tr>
                <td style="vertical-align: middle;">
                    <div class="brand-row">PURITRONIC · PLANTA PURIFICADORA DE AGUA</div>
                    <div class="doc-title">BITÁCORA DE REGISTRO DE CLORACIÓN DIARIA</div>
                    <div class="doc-sub">Control de llenado de cisterna, dosificación de hipoclorito de sodio y prueba de cloro residual</div>
                </td>
                <td style="text-align: right; vertical-align: middle; width: 150px;">
                    <div class="doc-code">CÓDIGO: FOR-PLA-03</div><br>
                    <span class="period-pill">{{ $monthName }} {{ $year }}</span>
                </td>
            </tr>
        </table>
    </div>

    <table class="kpi-grid">
        <tr>
            <td class="kpi-card" style="width: 25%;">
                <span class="kpi-label">Total Lecturas</span>
                <span class="kpi-val">{{ $st['count'] }}</span>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <span class="kpi-label">Agua Clorada (+L)</span>
                <span class="kpi-val">{{ number_format($st['total_added_liters']) }} L</span>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <span class="kpi-label">Hipoclorito Total</span>
                <span class="kpi-val">{{ rtrim(rtrim(number_format($st['total_hypochlorite_ml'], 2), '0'), '.') }} ml</span>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <span class="kpi-label">Promedio Cloro</span>
                <span class="kpi-val">{{ $st['avg_ppm'] !== null ? number_format($st['avg_ppm'], 2) . ' ppm' : '—' }}</span>
            </td>
        </tr>
    </table>

    <table class="meta-bar">
        <tr>
            <td style="width: 50%;">
                <span class="meta-label">Responsable de registro</span>
                <span class="meta-val">{{ $meta['performer_name'] ?? '—' }}</span>
            </td>
            <td style="width: 50%;">
                <span class="meta-label">Supervisor de calidad</span>
                <span class="meta-val">{{ $meta['supervisor_name'] ?? '—' }}</span>
            </td>
        </tr>
    </table>

    <div class="data-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 60px;">Fecha</th>
                    <th style="width: 40px;">Hora</th>
                    <th style="width: 60px;">Inicio (L)</th>
                    <th style="width: 60px;">Final (L)</th>
                    <th style="width: 56px;">Agregado</th>
                    <th style="width: 60px;">Hipoclorito</th>
                    <th style="width: 56px;">Cloro ppm</th>
                    <th>Observaciones / Registró</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $row)
                    @php
                        $ppm = (float) $row['chlorine_ppm'];
                        $ppmOk = $ppm >= 0.5 && $ppm <= 3.0;
                    @endphp
                    <tr>
                        <td class="center"><strong>{{ $row['log_date_display'] }}</strong></td>
                        <td class="center">{{ $row['log_time'] }}</td>
                        <td class="num">{{ number_format($row['initial_liters']) }}</td>
                        <td class="num"><strong>{{ number_format($row['final_liters']) }}</strong></td>
                        <td class="num" style="color: #0891B2; font-weight: bold;">+{{ number_format($row['added_liters']) }} L</td>
                        <td class="num">{{ rtrim(rtrim(number_format($row['hypochlorite_ml'], 2), '0'), '.') }} ml</td>
                        <td class="center">
                            <span class="{{ $ppmOk ? 'ppm-ok' : 'ppm-warn' }}">{{ number_format($ppm, 2) }}</span>
                        </td>
                        <td>
                            @if (!empty($row['notes']))
                                {{ $row['notes'] }} <span style="color: #64748B;">({{ $row['recorded_by'] }})</span>
                            @else
                                <span style="color: #64748B;">{{ $row['recorded_by'] }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="center" style="padding: 18px; color: #64748B; font-style: italic;">
                            No se registraron lecturas de cloración en {{ $monthName }} {{ $year }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (count($logs) > 0)
                <tfoot>
                    <tr>
                        <td colspan="4" class="num">TOTALES / PROMEDIO DEL MES:</td>
                        <td class="num">+{{ number_format($st['total_added_liters']) }} L</td>
                        <td class="num">{{ rtrim(rtrim(number_format($st['total_hypochlorite_ml'], 2), '0'), '.') }} ml</td>
                        <td class="center">{{ $st['avg_ppm'] !== null ? number_format($st['avg_ppm'], 2) : '—' }}</td>
                        <td>{{ $st['count'] }} lectura(s) registradas</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    @if (!empty($meta['general_notes']))
        <div style="border: 1px solid #CBDCEB; border-radius: 6px; padding: 7px 10px; background: #F4F9FD; font-size: 8.2px; margin-bottom: 10px;">
            <strong>Notas generales del mes:</strong> {{ $meta['general_notes'] }}
        </div>
    @endif

    <table class="sig-table">
        <tr>
            <td class="sig-box">
                <div class="sig-space"></div>
                <div class="sig-line">{{ $meta['performer_name'] ?? 'Operador de Planta' }}</div>
                <div class="sig-role">Nombre y firma de quien realiza la actividad</div>
            </td>
            <td class="sig-box">
                <div class="sig-space"></div>
                <div class="sig-line">{{ $meta['supervisor_name'] ?? 'Supervisor / Administrador' }}</div>
                <div class="sig-role">Nombre y firma de supervisión</div>
            </td>
        </tr>
    </table>

    <div class="footer-bar">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td>Puritronic · Control Sanitario de Cloración en Cisterna</td>
                <td style="text-align: right;">Generado: {{ $generatedAt }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
