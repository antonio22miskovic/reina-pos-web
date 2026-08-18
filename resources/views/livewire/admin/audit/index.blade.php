<div>
    <div class="mb-5 card p-5 flex flex-col sm:flex-row gap-3">
        <input wire:model.live.debounce.300ms="action" placeholder="Action (ej. license.issued)" class="input flex-1" />
        <input wire:model.live.debounce.300ms="actor_email" placeholder="Email del actor" class="input flex-1" />
    </div>

    <div class="card overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-reina-dark-50 text-reina-dark-700">
                <tr>
                    <th class="text-left px-5 py-3 font-semibold">Cuándo</th>
                    <th class="text-left px-5 py-3 font-semibold">Actor</th>
                    <th class="text-left px-5 py-3 font-semibold">Action</th>
                    <th class="text-left px-5 py-3 font-semibold">Target</th>
                    <th class="text-left px-5 py-3 font-semibold">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-reina-dark-100">
                @forelse ($this->logs as $log)
                    <tr class="hover:bg-reina-dark-50">
                        <td class="px-5 py-3 text-xs text-reina-dark-600 whitespace-nowrap">
                            {{ $log->created_at->format('d/m/Y H:i:s') }}
                        </td>
                        <td class="px-5 py-3">
                            <div class="font-semibold text-reina-primary-900">{{ $log->actor?->name ?? 'sistema' }}</div>
                            <div class="text-xs text-reina-dark-500">{{ $log->actor?->email ?? '—' }}</div>
                        </td>
                        <td class="px-5 py-3 font-mono text-xs">{{ $log->action }}</td>
                        <td class="px-5 py-3 font-mono text-xs">
                            {{ class_basename($log->target_type ?? '') }} #{{ $log->target_id ?? '—' }}
                        </td>
                        <td class="px-5 py-3 font-mono text-xs text-reina-dark-500">{{ $log->ip ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-reina-dark-500">Sin logs.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-5 py-4 border-t border-reina-dark-100">{{ $this->logs->links() }}</div>
    </div>
</div>