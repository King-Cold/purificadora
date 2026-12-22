<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} - {{ $monthName }} {{ $year }}</title>
    <style>
        @page { margin: 11mm 10mm 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 8.5px; margin: 0; line-height: 1.3; }

        .top-bar { background: #0B1F3A; color: #FFFFFF; padding: 11px 16px; border-radius: 8px; border-bottom: 4px solid {{ $accentColor ?? '#0891B2' }}; margin-bottom: 10px; }
        .top-table { width: 100%; border-collapse: collapse; }
        .brand-row { font-size: 8.5px; font-weight: bold; letter-spacing: 1.4px; color: #7CC4F8; text-transform: uppercase; }
        .doc-title { font-size: 14.5px; font-weight: bold; letter-spacing: 0.2px; margin: 2px 0 1px 0; color: #FFFFFF; }
        .doc-sub { font-size: 8px; color: #CBD5E1; }
        .doc-code { display: inline-block; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.22); padding: 3px 8px; border-radius: 4px; font-size: 7.5px; font-weight: bold; color: #E2E8F0; margin-bottom: 4px; }
        .period-pill { display: inline-block; background: {{ $accentColor ?? '#0891B2' }}; color: #FFFFFF; padding: 5px 12px; border-radius: 20px; font-size: 9.5px; font-weight: bold; letter-spacing: 0.4px; }

        .meta-grid { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 9px -6px; }
        .meta-card { background: #F4F9FD; border: 1px solid #CBDCEB; border-radius: 6px; padding: 6px 10px; vertical-align: top; }
        .meta-label { font-size: 6.8px; font-weight: bold; color: #5A7490; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 2px; }
        .meta-val { font-size: 9.2px; font-weight: bold; color: #0B1F3A; }
        .kpi-num { font-size: 12px; font-weight: bold; color: {{ $accentColor ?? '#0891B2' }}; }

        .matrix-wrap { border: 1px solid #94A3B8; border-radius: 6px; overflow: hidden; margin-bottom: 10px; }
        .matrix { width: 100%; border-collapse: collapse; }
        .matrix th, .matrix td { border: 1px solid #CBD5E1; padding: 2.5px 1px; text-align: center; }
        .matrix thead tr.row-days th { background: #0B1F3A; color: #FFFFFF; font-size: 7.5px; font-weight: bold; padding: 4px 1px; border-color: #1E3A5F; }
        .matrix thead tr.row-letters th { background: #EBF4FC; color: #334155; font-size: 6.5px; font-weight: bold; padding: 2px 1px; }
        .matrix thead tr.row-letters th.is-sun { background: #E2E8F0; color: #64748B; }
        .matrix th.col-activity { text-align: left; padding-left: 8px; width: 168px; }
        .matrix th.col-freq { width: 52px; }
        .matrix th.col-total { width: 32px; background: {{ $accentColor ?? '#0891B2' }} !important; color: #FFFFFF !important; }
        .matrix td.col-activity { text-align: left; padding: 4.5px 8px; font-weight: bold; font-size: 8px; color: #0B1F3A; background: #FFFFFF; }
        .matrix td.col-freq { font-size: 6.8px; font-weight: bold; color: #0B1F3A; background: #F1F6FB; }
        .matrix td.col-total { font-size: 8px; font-weight: bold; color: #0B1F3A; background: #EBF4FC; }
        .matrix tbody tr:nth-child(even) td.col-activity { background: #F8FBFE; }
        .matrix tbody tr:nth-child(even) td.cell-empty { background: #F8FBFE; }
        .cell-sun { background: #F1F5F9 !important; }
        .cell-done { background: #DCFCE7 !important; color: #047857; font-weight: bold; font-size: 10px; }

        .notes-section { border: 1px solid #CBDCEB; border-radius: 6px; overflow: hidden; margin-bottom: 10px; }
        .notes-header { background: #EBF4FC; color: #0B1F3A; font-size: 7.8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; padding: 5px 10px; border-bottom: 1px solid #CBDCEB; }
        .notes-table { width: 100%; border-collapse: collapse; font-size: 7.8px; }
        .notes-table th { background: #F8FAFC; color: #475569; text-align: left; padding: 4px 8px; border-bottom: 1px solid #E2E8F0; font-size: 7px; text-transform: uppercase; }
        .notes-table td { padding: 4px 8px; border-bottom: 1px solid #F1F5F9; color: #334155; }

        .sig-table { width: 100%; border-collapse: separate; border-spacing: 14px 0; margin: 12px -14px 0 -14px; }
        .sig-box { border: 1px solid #CBDCEB; border-radius: 6px; background: #F8FBFE; padding: 8px 14px 7px 14px; text-align: center; width: 50%; }
        .sig-space { height: 26px; }
        .sig-line { border-top: 1px solid #475569; padding-top: 4px; font-size: 8.5px; font-weight: bold; color: #0B1F3A; }
        .sig-role { font-size: 7px; color: #64748B; text-transform: uppercase; letter-spacing: 0.4px; margin-top: 1px; }

        .footer-bar { margin-top: 8px; padding-top: 5px; border-top: 1px solid #E2E8F0; font-size: 7px; color: #64748B; }
        .footer-table { width: 100%; border-collapse: collapse; }
    </style>
</head>
<body>
    @php
        $totalChecks = collect($items)->sum('month_count');
        $activeItemsWithChecks = collect($items)->where('month_count', '>', 0)->count();
    @endphp

    <div class="top-bar">
        <table class="top-table">
            <tr>
                <td style="vertical-align: middle;">
                    <div class="brand-row">PURITRONIC · PLANTA PURIFICADORA DE AGUA</div>
                    <div class="doc-title">{{ $title }}</div>
                    <div class="doc-sub">{{ $subtitle }}</div>
                </td>
                <td style="text-align: right; vertical-align: middle; width: 200px;">
                    <div class="doc-code">CÓDIGO: {{ $formCode ?? 'FOR-PLA' }}</div><br>
                    <span class="period-pill">{{ $monthName }} {{ $year }}</span>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-grid">
        <tr>
            <td class="meta-card" style="width: 34%;">
                <span class="meta-label">Quien realiza la actividad</span>
                <span class="meta-val">{{ $meta['performer_name'] ?? '—' }}</span>
            </td>
            <td class="meta-card" style="width: 34%;">
                <span class="meta-label">Supervisor de la actividad</span>
                <span class="meta-val">{{ $meta['supervisor_name'] ?? '—' }}</span>
            </td>
            <td class="meta-card" style="width: 16%; text-align: center;">
                <span class="meta-label">Registros del mes</span>
                <span class="kpi-num">{{ $totalChecks }}</span>
            </td>
            <td class="meta-card" style="width: 16%; text-align: center;">
                <span class="meta-label">Rubros activos</span>
                <span class="kpi-num">{{ $activeItemsWithChecks }} / {{ count($items) }}</span>
            </td>
        </tr>
    </table>

    <div class="matrix-wrap">
        <table class="matrix">
            <thead>
                <tr class="row-days">
                    <th rowspan="2" class="col-activity">ÁREA O EQUIPO</th>
                    <th rowspan="2" class="col-freq">TIEMPO</th>
                    @for ($d = 1; $d <= $daysInMonth; $d++)
                        <th>{{ $d }}</th>
                    @endfor
                    <th rowspan="2" class="col-total">TOT.</th>
                </tr>
                <tr class="row-letters">
                    @for ($d = 1; $d <= $daysInMonth; $d++)
                        <th class="{{ !empty($dayMeta[$d]['is_sunday']) ? 'is-sun' : '' }}">
                            {{ $dayMeta[$d]['letter'] ?? '' }}
                        </th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td class="col-activity">{{ $item['name'] }}</td>
                        <td class="col-freq">{{ $item['frequency_label'] }}</td>
                        @for ($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $done = in_array($d, $item['month_days'], true);
                                $isSun = !empty($dayMeta[$d]['is_sunday']);
                            @endphp
                            <td class="{{ $done ? 'cell-done' : ($isSun ? 'cell-sun' : 'cell-empty') }}">
                                {!! $done ? '&#10003;' : '' !!}
                            </td>
                        @endfor
                        <td class="col-total">{{ $item['month_count'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if (!empty($notes) || !empty($meta['general_notes']))
        <div class="notes-section">
            <div class="notes-header">Observaciones y notas técnicas del mes</div>
            @if (!empty($meta['general_notes']))
                <div style="padding: 5px 10px; font-size: 8px; background: #FFFFFF; border-bottom: 1px solid #E2E8F0;">
                    <strong>Nota general:</strong> {{ $meta['general_notes'] }}
                </div>
            @endif
            @if (!empty($notes))
                <table class="notes-table">
                    <thead>
                        <tr>
                            <th style="width: 85px;">Fecha / Hora</th>
                            <th style="width: 170px;">Actividad</th>
                            <th>Observación</th>
                            <th style="width: 110px;">Registró</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($notes as $n)
                            <tr>
                                <td><strong>{{ $n['log_date'] }}</strong>@if($n['performed_at']) {{ $n['performed_at'] }}@endif</td>
                                <td><strong>{{ $n['item_name'] }}</strong></td>
                                <td>{{ $n['notes'] }}</td>
                                <td>{{ $n['recorded_by'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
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
        <table class="footer-table">
            <tr>
                <td>Puritronic · Control de Calidad y Sanidad en Planta · Símbolo <strong>&#10003;</strong> = actividad realizada y verificada (columnas sombreadas = domingo).</td>
                <td style="text-align: right;">Generado: {{ $generatedAt }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
