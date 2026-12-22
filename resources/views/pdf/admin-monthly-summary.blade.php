<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resumen Ejecutivo Mensual - {{ $monthName }} {{ $year }}</title>
    <style>
        @page { margin: 13mm 12mm 13mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0B1F3A; font-size: 9px; margin: 0; line-height: 1.35; }

        .hero { background: #0B1F3A; color: #FFFFFF; padding: 14px 18px; border-radius: 9px; border-bottom: 4px solid #4F46E5; margin-bottom: 12px; }
        .hero-table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 8.5px; font-weight: bold; letter-spacing: 1.4px; color: #7CC4F8; text-transform: uppercase; }
        .title { font-size: 16px; font-weight: bold; margin: 2px 0 2px 0; }
        .sub { font-size: 8.2px; color: #CBD5E1; }
        .period-pill { display: inline-block; background: #4F46E5; color: #FFFFFF; padding: 5px 13px; border-radius: 20px; font-size: 9.5px; font-weight: bold; letter-spacing: 0.4px; }
        .meta-small { font-size: 7.4px; color: #93C5FD; margin-top: 4px; }

        .section-title { font-size: 9.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; color: #0B1F3A; margin: 11px 0 6px 0; padding-bottom: 3px; border-bottom: 2px solid #E2EEF9; }
        .section-dot { display: inline-block; width: 7px; height: 7px; border-radius: 4px; background: #4F46E5; margin-right: 5px; vertical-align: middle; }

        .kpi-grid { width: 100%; border-collapse: separate; border-spacing: 7px 0; margin: 0 -7px 10px -7px; }
        .kpi-card { background: #F4F9FD; border: 1px solid #CBDCEB; border-radius: 7px; padding: 8px 10px; vertical-align: top; }
        .kpi-card.dark { background: #0B1F3A; border-color: #0B1F3A; color: #FFFFFF; }
        .kpi-label { font-size: 7px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #5A7490; display: block; margin-bottom: 3px; }
        .kpi-card.dark .kpi-label { color: #93C5FD; }
        .kpi-val { font-size: 15px; font-weight: bold; color: #0B1F3A; display: block; }
        .kpi-card.dark .kpi-val { color: #FFFFFF; }
        .kpi-foot { font-size: 7.4px; color: #475569; margin-top: 3px; display: block; }
        .kpi-card.dark .kpi-foot { color: #CBD5E1; }

        .delta-up { display: inline-block; background: #DCFCE7; color: #047857; font-weight: bold; font-size: 7.4px; padding: 1px 6px; border-radius: 8px; }
        .delta-down { display: inline-block; background: #FFE4E6; color: #BE123C; font-weight: bold; font-size: 7.4px; padding: 1px 6px; border-radius: 8px; }

        .table-wrap { border: 1px solid #CBDCEB; border-radius: 7px; overflow: hidden; margin-bottom: 10px; }
        .tbl { width: 100%; border-collapse: collapse; }
        .tbl th, .tbl td { border-bottom: 1px solid #E2EEF9; padding: 5.5px 8px; font-size: 8.5px; }
        .tbl thead th { background: #0B1F3A; color: #FFFFFF; font-size: 7.4px; font-weight: bold; text-transform: uppercase; text-align: left; }
        .tbl tbody tr:nth-child(even) td { background: #F8FBFE; }
        .tbl tfoot td { background: #EBF4FC; font-weight: bold; color: #0B1F3A; border-top: 2px solid #0B1F3A; border-bottom: none; }
        .num { text-align: right; }
        .center { text-align: center; }

        .bar-bg { width: 100%; height: 6px; background: #E2EEF9; border-radius: 4px; overflow: hidden; }
        .bar-fill { height: 6px; border-radius: 4px; }

        .two-col { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 8px -8px; }
        .col-box { width: 50%; vertical-align: top; border: 1px solid #CBDCEB; border-radius: 7px; background: #FFFFFF; padding: 9px 11px; }
        .box-head { font-size: 8.2px; font-weight: bold; text-transform: uppercase; color: #4F46E5; margin-bottom: 6px; letter-spacing: 0.4px; }

        .stat-row { width: 100%; border-collapse: collapse; }
        .stat-row td { padding: 3.5px 0; border-bottom: 1px solid #F1F5F9; font-size: 8.3px; }
        .stat-row tr:last-child td { border-bottom: none; }

        .zone-pill { display: inline-block; background: #F4F9FD; border: 1px solid #CBDCEB; border-radius: 6px; padding: 4px 8px; margin: 0 4px 4px 0; font-size: 8px; }

        .sig-table { width: 100%; border-collapse: separate; border-spacing: 16px 0; margin: 16px -16px 0 -16px; }
        .sig-box { border: 1px solid #CBDCEB; border-radius: 7px; background: #F8FBFE; padding: 8px 14px; text-align: center; width: 50%; }
        .sig-space { height: 24px; }
        .sig-line { border-top: 1px solid #475569; padding-top: 4px; font-size: 8.4px; font-weight: bold; color: #0B1F3A; }
        .sig-role { font-size: 7px; color: #64748B; text-transform: uppercase; }

        .footer { margin-top: 10px; padding-top: 5px; border-top: 1px solid #E2E8F0; font-size: 7.2px; color: #64748B; }
    </style>
</head>
<body>
    @php
        $totalBottlesSafe = max(1, (int) $bottles['total']);
        $pctCounter = round(($bottles['counter_qty'] / $totalBottlesSafe) * 100);
        $pctExchange = round(($bottles['exchange_qty'] / $totalBottlesSafe) * 100);
        $pctFixed = round(($bottles['fixed_qty'] / $totalBottlesSafe) * 100);
        $totalFull = (int) ($inventory['available_full_total'] ?? 0);
        $totalWashing = (int) ($inventory['plant_in_preparation'] ?? 0);
        $totalEmpty = (int) ($inventory['empty_total'] ?? 0);
    @endphp

    <div class="hero">
        <table class="hero-table">
            <tr>
                <td style="vertical-align: middle;">
                    <div class="brand">PURITRONIC · ADMINISTRACIÓN GENERAL</div>
                    <div class="title">REPORTE EJECUTIVO MENSUAL</div>
                    <div class="sub">Resumen consolidado de ingresos, producción 20L, pedidos, clientes y bitácoras de planta</div>
                </td>
                <td style="text-align: right; vertical-align: middle; width: 175px;">
                    <span class="period-pill">{{ $monthName }} {{ $year }}</span>
                    <div class="meta-small">Emitido: {{ $generatedAt }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- 1. KPIs PRINCIPALES --}}
    <table class="kpi-grid">
        <tr>
            <td class="kpi-card dark" style="width: 28%;">
                <span class="kpi-label">Ingresos del Mes</span>
                <span class="kpi-val">${{ number_format($finance['total_revenue'], 2) }}</span>
                <span class="kpi-foot">
                    Mes ant.: ${{ number_format($finance['prev_total_revenue'], 2) }}
                    @if ($finance['delta_pct'] !== null)
                        &nbsp;<span class="{{ $finance['delta_pct'] >= 0 ? 'delta-up' : 'delta-down' }}">{{ $finance['delta_pct'] >= 0 ? '+' : '' }}{{ $finance['delta_pct'] }}%</span>
                    @endif
                </span>
            </td>
            <td class="kpi-card" style="width: 24%;">
                <span class="kpi-label">Botellones 20L</span>
                <span class="kpi-val">{{ number_format($bottles['total']) }}</span>
                <span class="kpi-foot">Mostrador + Reparto</span>
            </td>
            <td class="kpi-card" style="width: 24%;">
                <span class="kpi-label">Pedidos del Mes</span>
                <span class="kpi-val">{{ number_format($orders['total']) }}</span>
                <span class="kpi-foot">{{ $orders['delivered'] }} entregados · {{ $orders['cancelled'] }} canc.</span>
            </td>
            <td class="kpi-card" style="width: 24%;">
                <span class="kpi-label">Cobranza / Cartera</span>
                <span class="kpi-val" style="color: #059669;">{{ $finance['collection_rate'] }}%</span>
                <span class="kpi-foot">Por cobrar: ${{ number_format($finance['pending_debt'], 2) }} ({{ $finance['debtors_count'] }})</span>
            </td>
        </tr>
    </table>

    {{-- 2. VOLUMEN E INGRESOS POR CANAL --}}
    <div class="section-title"><span class="section-dot"></span>Desempeño por Canal de Venta (20L)</div>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Canal Operativo</th>
                    <th class="num" style="width: 75px;">Botellones</th>
                    <th class="center" style="width: 110px;">Participación</th>
                    <th class="num" style="width: 95px;">Importe</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Mostrador en Planta</strong> <span style="color: #64748B;">({{ $bottles['counter_services'] }} servicios)</span></td>
                    <td class="num"><strong>{{ number_format($bottles['counter_qty']) }}</strong></td>
                    <td>
                        <div class="bar-bg"><div class="bar-fill" style="width: {{ $pctCounter }}%; background: #10B981;"></div></div>
                        <div style="font-size: 7px; color: #64748B; text-align: center; margin-top: 1px;">{{ $pctCounter }}%</div>
                    </td>
                    <td class="num"><strong>${{ number_format($bottles['counter_amount'], 2) }}</strong></td>
                </tr>
                <tr>
                    <td><strong>Reparto — Modalidad Cambios</strong></td>
                    <td class="num"><strong>{{ number_format($bottles['exchange_qty']) }}</strong></td>
                    <td>
                        <div class="bar-bg"><div class="bar-fill" style="width: {{ $pctExchange }}%; background: #2B95E0;"></div></div>
                        <div style="font-size: 7px; color: #64748B; text-align: center; margin-top: 1px;">{{ $pctExchange }}%</div>
                    </td>
                    <td class="num"><strong>${{ number_format($bottles['exchange_amount'], 2) }}</strong></td>
                </tr>
                <tr>
                    <td><strong>Reparto — Modalidad Fijos</strong></td>
                    <td class="num"><strong>{{ number_format($bottles['fixed_qty']) }}</strong></td>
                    <td>
                        <div class="bar-bg"><div class="bar-fill" style="width: {{ $pctFixed }}%; background: #4F46E5;"></div></div>
                        <div style="font-size: 7px; color: #64748B; text-align: center; margin-top: 1px;">{{ $pctFixed }}%</div>
                    </td>
                    <td class="num"><strong>${{ number_format($bottles['fixed_amount'], 2) }}</strong></td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td>TOTAL CONSOLIDADO DEL MES (Cobrado en Reparto: ${{ number_format($finance['route_revenue'], 2) }})</td>
                    <td class="num">{{ number_format($bottles['total']) }}</td>
                    <td class="center">100%</td>
                    <td class="num">${{ number_format($finance['total_revenue'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- 3. CLIENTES / ZONAS Y ESTADO DE PLANTA --}}
    <table class="two-col">
        <tr>
            <td class="col-box">
                <div class="box-head">Clientes, Cobertura y Satisfacción</div>
                <table class="stat-row">
                    <tr>
                        <td>Clientes registrados totales</td>
                        <td class="num"><strong>{{ number_format($customers['total']) }}</strong></td>
                    </tr>
                    <tr>
                        <td>Nuevos clientes en {{ $monthName }}</td>
                        <td class="num"><strong style="color: #10B981;">+{{ number_format($customers['new_month']) }}</strong></td>
                    </tr>
                    <tr>
                        <td>Reseñas recibidas en el mes</td>
                        <td class="num">
                            <strong>{{ $reviews['count'] }}</strong>
                            @if ($reviews['avg'] !== null)
                                <span style="color: #D97706; font-weight: bold;">({{ number_format($reviews['avg'], 1) }} / 5.0 ★)</span>
                            @endif
                        </td>
                    </tr>
                </table>
                <div style="margin-top: 7px;">
                    <span style="font-size: 7px; font-weight: bold; color: #5A7490; text-transform: uppercase; display: block; margin-bottom: 4px;">Distribución por Zona</span>
                    @foreach ($customers['zones'] as $z)
                        <span class="zone-pill"><strong>{{ $z['label'] }}:</strong> {{ $z['count'] }}</span>
                    @endforeach
                </div>
            </td>
            <td class="col-box">
                <div class="box-head">Circuito de Botellones 20L e Inventario</div>
                <table class="stat-row">
                    <tr>
                        <td>Botellones llenos (Planta + Camión)</td>
                        <td class="num"><strong style="color: #059669;">{{ $totalFull }} u.</strong></td>
                    </tr>
                    <tr>
                        <td>En proceso de lavado / llenado</td>
                        <td class="num"><strong style="color: #2B95E0;">{{ $totalWashing }} u.</strong></td>
                    </tr>
                    <tr>
                        <td>Vacíos disponibles / recolectados</td>
                        <td class="num"><strong>{{ $totalEmpty }} u.</strong></td>
                    </tr>
                    <tr>
                        <td>Meta activa del circuito</td>
                        <td class="num"><strong>{{ $inventory['active_total'] ?? 0 }} / {{ $inventory['target_quantity'] ?? 0 }} u.</strong></td>
                    </tr>
                    <tr>
                        <td>Incidencias pendientes por resolver</td>
                        <td class="num">
                            <strong style="color: {{ ($inventory['pending_incidents_count'] ?? 0) > 0 ? '#C91F47' : '#059669' }};">
                                {{ $inventory['pending_incidents_count'] ?? 0 }}
                            </strong>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- 4. RESUMEN DE BITÁCORAS SANITARIAS DEL MES --}}
    <div class="section-title"><span class="section-dot" style="background: #2B95E0;"></span>Resumen de Bitácoras Sanitarias de Planta ({{ $monthName }})</div>
    <table class="kpi-grid">
        <tr>
            <td class="kpi-card" style="width: 25%; text-align: center;">
                <span class="kpi-label">Mantenimiento</span>
                <span class="kpi-val" style="color: #0B1F3A;">{{ $logbooks['maintenance_checks'] }}</span>
                <span class="kpi-foot">actividades marcadas</span>
            </td>
            <td class="kpi-card" style="width: 25%; text-align: center;">
                <span class="kpi-label">Limpieza</span>
                <span class="kpi-val" style="color: #4F46E5;">{{ $logbooks['cleaning_checks'] }}</span>
                <span class="kpi-foot">actividades marcadas</span>
            </td>
            <td class="kpi-card" style="width: 25%; text-align: center;">
                <span class="kpi-label">Lecturas Cloración</span>
                <span class="kpi-val" style="color: #2B95E0;">{{ $logbooks['chlorination_stats']['count'] }}</span>
                <span class="kpi-foot">+{{ number_format($logbooks['chlorination_stats']['total_added_liters']) }} L tratados</span>
            </td>
            <td class="kpi-card" style="width: 25%; text-align: center;">
                <span class="kpi-label">Promedio Cloro</span>
                <span class="kpi-val" style="color: #059669;">
                    {{ $logbooks['chlorination_stats']['avg_ppm'] !== null ? number_format($logbooks['chlorination_stats']['avg_ppm'], 2) . ' ppm' : '—' }}
                </span>
                <span class="kpi-foot">{{ rtrim(rtrim(number_format($logbooks['chlorination_stats']['total_hypochlorite_ml'], 2), '0'), '.') }} ml hipoclorito</span>
            </td>
        </tr>
    </table>

    <table class="sig-table">
        <tr>
            <td class="sig-box">
                <div class="sig-space"></div>
                <div class="sig-line">{{ $generatedBy }}</div>
                <div class="sig-role">Elaboró · Administración</div>
            </td>
            <td class="sig-box">
                <div class="sig-space"></div>
                <div class="sig-line">Dirección General · Puritronic</div>
                <div class="sig-role">Vo. Bo. / Revisión Mensual</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td>Puritronic · Reporte Ejecutivo Mensual Consolidado</td>
                <td style="text-align: right;">Generado el {{ $generatedAt }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
