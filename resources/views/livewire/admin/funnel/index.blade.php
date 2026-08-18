<div>
    @php
        $funnel = [
            ['label' => 'Visitantes', 'value' => $stats['visitors']],
            ['label' => 'Registros', 'value' => $stats['registers']],
            ['label' => 'Licencias emitidas', 'value' => $stats['trials']],
            ['label' => 'Pagos completados', 'value' => $stats['paid']],
        ];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        @foreach ($funnel as $i => $step)
            <div class="card p-6">
                <p class="text-xs uppercase tracking-wider text-reina-dark-500 mb-2">{{ $step['label'] }} (7d)</p>
                <p class="font-display text-4xl font-bold text-reina-primary-900">{{ $step['value'] }}</p>
                @if ($i < count($funnel) - 1)
                    @php
                        $next = $funnel[$i + 1]['value'];
                        $pct = $step['value'] > 0 ? round(($next / $step['value']) * 100, 1) : 0;
                    @endphp
                    <p class="text-xs text-reina-dark-500 mt-1">→ {{ $pct }}% pasa al siguiente paso</p>
                @endif
            </div>
        @endforeach
    </div>

    <div class="card p-6">
        <h3 class="font-display text-xl font-bold text-reina-primary-900 mb-4">Pagos por gateway (7d)</h3>
        @if (empty($paymentsByGateway))
            <p class="text-sm text-reina-dark-500">Sin pagos en los últimos 7 días.</p>
        @else
            <table class="w-full text-sm">
                <thead class="text-reina-dark-500">
                    <tr>
                        <th class="text-left py-2 font-semibold">Gateway</th>
                        <th class="text-right py-2 font-semibold">Cantidad</th>
                        <th class="text-right py-2 font-semibold">Total facturado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($paymentsByGateway as $gw => $data)
                        <tr class="border-t border-reina-dark-100">
                            <td class="py-2 capitalize">{{ $gw }}</td>
                            <td class="py-2 text-right font-mono">{{ $data['count'] }}</td>
                            <td class="py-2 text-right font-mono font-semibold">${{ number_format($data['total_cents'] / 100, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>