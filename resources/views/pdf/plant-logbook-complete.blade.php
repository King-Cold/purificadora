<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Expediente Mensual de Bitácoras - {{ $data['monthName'] }} {{ $year }}</title>
    <style>
        @page { margin: 11mm 10mm 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 8.5px; margin: 0; line-height: 1.3; }
        .page-break { page-break-after: always; }

        .top-bar { background: #0B1F3A; color: #FFFFFF; padding: 10px 15px; border-radius: 8px; border-bottom: 4px solid #0C2D48; margin-bottom: 9px; }
        .top-bar.cleaning { border-bottom-color: #0891B2; }
        .top-bar.chlorination { border-bottom-color: #2B95E0; }
        .top-table { width: 100%; border-collapse: collapse; }
        .brand-row { font-size: 8px; font-weight: bold; letter-spacing: 1.3px; color: #7CC4F8; text-transform: uppercase; }
        .doc-title { font-size: 14px; font-weight: bold; margin: 2px 0 0 0; }
        .period-pill { display: inline-block; background: #2B95E0; color: #FFFFFF; padding: 4px 12px; border-radius: 20px; font-size: 9px; font-weight: bold; }

        .meta-grid { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 8px -6px; }
        .meta-card { background: #F4F9FD; border: 1px solid #CBDCEB; border-radius: 6px; padding: 5px 9px; }
        .meta-label { font-size: 6.5px; font-weight: bold; color: #5A7490; text-transform: uppercase; display: block; }
        .meta-val { font-size: 8.8px; font-weight: bold; color: #0B1F3A; }

        .matrix-wrap { border: 1px solid #94A3B8; border-radius: 6px; overflow: hidden; margin-bottom: 8px; }
        .matrix { width: 100%; border-collapse: collapse; }
        .matrix th, .matrix td { border: 1px solid #CBD5E1; padding: 2.5px 1px; text-align: center; }
        .matrix thead tr.row-days th { background: #0B1F3A; color: #FFFFFF; font-size: 7.4px; font-weight: bold; padding: 4px 1px; border-color: #1E3A5F; }
        .matrix thead tr.row-letters th { background: #EBF4FC; color: #334155; font-size: 6.4px; font-weight: bold; padding: 2px 1px; }
        .matrix thead tr.row-letters th.is-sun { background: #E2E8F0; color: #64748B; }
        .matrix th.col-activity { text-align: left; padding-left: 8px; width: 168px; }
        .matrix th.col-freq { width: 52px; }
        .matrix th.col-total { width: 32px; background: #2B95E0 !important; color: #FFFFFF !important; }
        .matrix td.col-activity { text-align: left; padding: 4px 8px; font-weight: bold; font-size: 8px; color: #0B1F3A; }
        .matrix td.col-freq { font-size: 6.8px; font-weight: bold; color: #0B1F3A; background: #F1F6FB; }
        .matrix td.col-total { font-size: 8px; font-weight: bold; color: #0B1F3A; background: #EBF4FC; }
        .cell-sun { background: #F1F5F9 !important; }
        .cell-done { background: #DCFCE7 !important; color: #047857; font-weight: bold; font-size: 10px; }

        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { border: 1px solid #CBD5E1; padding: 4.5px 6px; font-size: 8.2px; }
        .data-table thead th { background: #0B1F3A; color: #FFFFFF; font-size: 7.4px; text-transform: uppercase; border-color: #1E3A5F; }
        .data-table tbody tr:nth-child(even) td { background: #F8FBFE; }
        .data-table tfoot td { background: #EBF4FC; font-weight: bold; color: #0B1F3A; border-top: 2px solid #0B1F3A; }
        .num { text-align: right; }
        .center { text-align: center; }

        .sig-table { width: 100%; border-collapse: separate; border-spacing: 14px 0; margin: 12px -14px 0 -14px; }
        .sig-box { border: 1px solid #CBDCEB; border-radius: 6px; background: #F8FBFE; padding: 7px 14px; text-align: center; width: 50%; }
        .sig-space { height: 22px; }
        .sig-line { border-top: 1px solid #475569; padding-top: 3px; font-size: 8.2px; font-weight: bold; color: #0B1F3A; }
        .sig-role { font-size: 6.8px; color: #64748B; text-transform: uppercase; }
        .footer { margin-top: 6px; font-size: 7px; color: #64748B; text-align: right; }
    </style>
</head>
<body>
    @foreach ([
        ['key' => 'maintenance', 'code' => 'FOR-PLA-01 (1/3)', 'title' => 'BITÁCORA DE REGISTRO DE MANTENIMIENTO', 'items' => $data['maintenanceItems'], 'cls' => ''],
        ['key' => 'cleaning', 'code' => 'FOR-PLA-02 (2/3)', 'title' => 'BITÁCORA DE REGISTRO DE LIMPIEZA', 'items' => $data['cleaningItems'], 'cls' => 'cleaning'],
    ] as $section)
        <div class="page-break">
            <div class="top-bar {{ $section['cls'] }}">
                <table class="top-table">
                    <tr>
                        <td>
                            <div class="brand-row">PURITRONIC · EXPEDIENTE MENSUAL DE PLANTA · {{ $section['code'] }}</div>
                            <div class="doc-title">{{ $section['title'] }}</div>
                        </td>
                        <td style="text-align: right; vertical-align: middle;">
                            <span class="period-pill">{{ $data['monthName'] }} {{ $year }}</span>
                        </td>
                    </tr>
                </table>
            </div>
            <table class="meta-grid">
                <tr>
                    <td class="meta-card" style="width: 40%;"><span class="meta-label">Quien realiza la actividad</span><span class="meta-val">{{ $data['monthMeta'][$section['key']]['performer_name'] ?? '—' }}</span></td>
                    <td class="meta-card" style="width: 40%;"><span class="meta-label">Supervisor de la actividad</span><span class="meta-val">{{ $data['monthMeta'][$section['key']]['supervisor_name'] ?? '—' }}</span></td>
                    <td class="meta-card" style="width: 20%; text-align: center;"><span class="meta-label">Registros del mes</span><span class="meta-val">{{ collect($section['items'])->sum('month_count') }}</span></td>
                </tr>
            </table>
            <div class="matrix-wrap">
                <table class="matrix">
                    <thead>
                        <tr class="row-days">
                            <th rowspan="2" class="col-activity">ÁREA O EQUIPO</th>
                            <th rowspan="2" class="col-freq">TIEMPO</th>
                            @for ($d = 1; $d <= $data['daysInMonth']; $d++)
                                <th>{{ $d }}</th>
                            @endfor
                            <th rowspan="2" class="col-total">TOT.</th>
                        </tr>
                        <tr class="row-letters">
                            @for ($d = 1; $d <= $data['daysInMonth']; $d++)
                                <th class="{{ !empty($data['dayMeta'][$d]['is_sunday']) ? 'is-sun' : '' }}">{{ $data['dayMeta'][$d]['letter'] ?? '' }}</th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($section['items'] as $item)
                            <tr>
                                <td class="col-activity">{{ $item['name'] }}</td>
                                <td class="col-freq">{{ $item['frequency_label'] }}</td>
                                @for ($d = 1; $d <= $data['daysInMonth']; $d++)
                                    @php
                                        $done = in_array($d, $item['month_days'], true);
                                        $isSun = !empty($data['dayMeta'][$d]['is_sunday']);
                                    @endphp
                                    <td class="{{ $done ? 'cell-done' : ($isSun ? 'cell-sun' : '') }}">{!! $done ? '&#10003;' : '' !!}</td>
                                @endfor
                                <td class="col-total">{{ $item['month_count'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <table class="sig-table">
                <tr>
                    <td class="sig-box"><div class="sig-space"></div><div class="sig-line">{{ $data['monthMeta'][$section['key']]['performer_name'] ?? 'Operador de Planta' }}</div><div class="sig-role">Firma de quien realiza</div></td>
                    <td class="sig-box"><div class="sig-space"></div><div class="sig-line">{{ $data['monthMeta'][$section['key']]['supervisor_name'] ?? 'Supervisor' }}</div><div class="sig-role">Firma del supervisor</div></td>
                </tr>
            </table>
            <div class="footer">Puritronic · Generado el {{ $data['generatedAt'] }}</div>
        </div>
    @endforeach

    {{-- 3. CLORACIÓN --}}
    @php $st = $data['chlorinationStats']; @endphp
    <div>
        <div class="top-bar chlorination">
            <table class="top-table">
                <tr>
                    <td>
                        <div class="brand-row">PURITRONIC · EXPEDIENTE MENSUAL DE PLANTA · FOR-PLA-03 (3/3)</div>
                        <div class="doc-title">BITÁCORA DE REGISTRO DE CLORACIÓN DIARIA</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle;">
                        <span class="period-pill">{{ $data['monthName'] }} {{ $year }}</span>
                    </td>
                </tr>
            </table>
        </div>
        <table class="meta-grid">
            <tr>
                <td class="meta-card" style="width: 34%;"><span class="meta-label">Responsable</span><span class="meta-val">{{ $data['monthMeta']['chlorination']['performer_name'] ?? '—' }}</span></td>
                <td class="meta-card" style="width: 34%;"><span class="meta-label">Supervisor</span><span class="meta-val">{{ $data['monthMeta']['chlorination']['supervisor_name'] ?? '—' }}</span></td>
                <td class="meta-card" style="width: 16%; text-align: center;"><span class="meta-label">Lecturas</span><span class="meta-val">{{ $st['count'] }}</span></td>
                <td class="meta-card" style="width: 16%; text-align: center;"><span class="meta-label">Prom. Cloro</span><span class="meta-val">{{ $st['avg_ppm'] !== null ? number_format($st['avg_ppm'], 2) . ' ppm' : '—' }}</span></td>
            </tr>
        </table>
        <div class="matrix-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 68px;">Fecha</th>
                        <th style="width: 48px;">Hora</th>
                        <th style="width: 78px;">Inicio (L)</th>
                        <th style="width: 78px;">Final (L)</th>
                        <th style="width: 76px;">Agregado</th>
                        <th style="width: 76px;">Hipoclorito</th>
                        <th style="width: 68px;">Cloro (ppm)</th>
                        <th style="width: 105px;">Registró</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data['chlorinationAsc'] as $row)
                        <tr>
                            <td class="center"><strong>{{ $row['log_date_display'] }}</strong></td>
                            <td class="center">{{ $row['log_time'] }}</td>
                            <td class="num">{{ number_format($row['initial_liters']) }} L</td>
                            <td class="num"><strong>{{ number_format($row['final_liters']) }} L</strong></td>
                            <td class="num" style="color: #0891B2; font-weight: bold;">+{{ number_format($row['added_liters']) }} L</td>
                            <td class="num">{{ rtrim(rtrim(number_format($row['hypochlorite_ml'], 2), '0'), '.') }} ml</td>
                            <td class="center"><strong>{{ number_format($row['chlorine_ppm'], 2) }}</strong></td>
                            <td>{{ $row['recorded_by'] }}</td>
                            <td>{{ $row['notes'] ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="center" style="padding: 16px; color: #64748B;">Sin lecturas de cloración registradas en este mes.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($st['count'] > 0)
                    <tfoot>
                        <tr>
                            <td colspan="4" class="num">TOTALES / PROMEDIO DEL MES:</td>
                            <td class="num">+{{ number_format($st['total_added_liters']) }} L</td>
                            <td class="num">{{ rtrim(rtrim(number_format($st['total_hypochlorite_ml'], 2), '0'), '.') }} ml</td>
                            <td class="center">{{ $st['avg_ppm'] !== null ? number_format($st['avg_ppm'], 2) : '—' }}</td>
                            <td colspan="2">{{ $st['count'] }} lectura(s)</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <table class="sig-table">
            <tr>
                <td class="sig-box"><div class="sig-space"></div><div class="sig-line">{{ $data['monthMeta']['chlorination']['performer_name'] ?? 'Operador de Planta' }}</div><div class="sig-role">Firma de quien realiza</div></td>
                <td class="sig-box"><div class="sig-space"></div><div class="sig-line">{{ $data['monthMeta']['chlorination']['supervisor_name'] ?? 'Supervisor' }}</div><div class="sig-role">Firma del supervisor</div></td>
            </tr>
        </table>
        <div class="footer">Puritronic · Expediente mensual generado el {{ $data['generatedAt'] }}</div>
    </div>
</body>
</html>
