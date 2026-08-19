<div>
    <div class="space-y-6">
        <!-- Embudo en vivo -->
        <div class="card p-6">
            <h3 class="font-display text-xl font-bold text-reina-primary-900 mb-5">Embudo en vivo (30 días)</h3>
            <div class="space-y-3">
                @foreach ($steps as $i => $step)
                    @php
                        $count = $funnel[$step['key']];
                        $conv = $conversionRates[$step['key']] ?? null;
                    @endphp
                    <div class="flex items-center gap-4">
                        <span class="text-sm font-semibold text-reina-dark-700 w-44">{{ $step['label'] }}</span>
                        <div class="flex-1 bg-reina-dark-50 rounded-full h-8 relative overflow-hidden">
                            @php
                                $max = max(array_values($funnel)) ?: 1;
                                $width = ($count / $max) * 100;
                            @endphp
                            <div class="h-full bg-reina-gradient flex items-center px-3" style="width: {{ max($width, 8) }}%">
                                <span class="font-mono font-bold text-white text-sm">{{ $count }}</span>
                            </div>
                        </div>
                        @if ($conv !== null)
                            <span class="text-xs text-reina-dark-500 w-16 text-right font-mono">{{ $conv }}%</span>
                        @else
                            <span class="w-16"></span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Cohortes -->
        <div class="card p-6">
            <h3 class="font-display text-xl font-bold text-reina-primary-900 mb-4">Cohortes trial → paid</h3>
            @if ($cohorts->isEmpty())
                <p class="text-sm text-reina-dark-500">Sin cohortes materializadas todavía. Corré <code class="text-xs">php artisan reina:materialize-funnel-cohorts</code>.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-reina-dark-500">
                                <th class="py-2 font-semibold">Semana</th>
                                <th class="py-2 text-right font-semibold">Registros</th>
                                <th class="py-2 text-right font-semibold">Trials</th>
                                <th class="py-2 text-right font-semibold">Pagos</th>
                                <th class="py-2 text-right font-semibold">Trial→Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cohorts as $c)
                                @php
                                    $ratio = $c->trialed_count > 0 ? round(($c->paid_count / $c->trialed_count) * 100, 1) : 0;
                                @endphp
                                <tr class="border-t border-reina-dark-100">
                                    <td class="py-2 font-mono text-xs">{{ $c->cohort_week }}</td>
                                    <td class="py-2 text-right font-mono">{{ $c->registered_count }}</td>
                                    <td class="py-2 text-right font-mono">{{ $c->trialed_count }}</td>
                                    <td class="py-2 text-right font-mono text-green-700 font-semibold">{{ $c->paid_count }}</td>
                                    <td class="py-2 text-right font-mono">{{ $ratio }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Pagos por gateway/día (SVG line chart) -->
        <div class="card p-6">
            <h3 class="font-display text-xl font-bold text-reina-primary-900 mb-4">Pagos por gateway (30 días)</h3>
            @if ($byDay->isEmpty())
                <p class="text-sm text-reina-dark-500">Sin pagos en los últimos 30 días.</p>
            @else
                @php
                    $allDays = collect();
                    foreach ($byDay as $rows) {
                        foreach ($rows as $r) { $allDays->push($r->day); }
                    }
                    $allDays = $allDays->unique()->sort()->values();
                    $gateways = $byDay->keys();
                    $maxTotal = $gateways->flatMap(fn ($g) => $byDay[$g]->pluck('total_cents'))->max() ?: 1;
                    $palette = ['#0E1B3A', '#C59B3C', '#1A2B5C', '#8B6D26'];
                @endphp
                <svg viewBox="0 0 {{ max($allDays->count() * 40, 400) }} 200" class="w-full h-48" preserveAspectRatio="xMinYMid meet">
                    @foreach ($gateways as $idx => $gw)
                        @php
                            $color = $palette[$idx % 4];
                            $points = [];
                            foreach ($allDays as $i => $day) {
                                $row = $byDay[$gw]->firstWhere('day', $day);
                                $val = $row ? (int) $row->total_cents : 0;
                                $x = 20 + ($i * 40);
                                $y = 180 - ($val / $maxTotal) * 160;
                                $points[] = "{$x},{$y}";
                            }
                            $pointsStr = implode(' ', $points);
                        @endphp
                        <polyline fill="none" stroke="{{ $color }}" stroke-width="2" points="{{ $pointsStr }}" />
                    @endforeach
                </svg>
                <div class="flex flex-wrap gap-3 mt-3 text-xs">
                    @foreach ($gateways as $idx => $gw)
                        @php $color = $palette[$idx % 4]; @endphp
                        <span class="inline-flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full" style="background-color: {{ $color }}"></span>
                            <span class="capitalize">{{ $gw }}</span>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>