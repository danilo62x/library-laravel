@props([
    'holds' => 'holds',
    'readers' => '$store.library.readers',
    'now' => '$store.clock.now',
    'showClosed' => false,
    'emptyLabel' => "\$t('holds.empty')",
])
{{-- A fila de reserva da obra — porte de components/lb/HoldQueue.tsx.

     A posição não é gravada: é o índice na ordem de `createdAt` entre as
     reservas em `fila`. A reserva já separada no balcão aparece no topo, fora
     da numeração, com o prazo de retirada e o aviso de vencimento. --}}
<div x-data="{
        buildLines(list, readers, at) {
            list = list || [];
            const byDate = (a, b) => String(a.createdAt).localeCompare(String(b.createdAt));
            const ready = list.filter((h) => h.status === 'disponivel').sort(byDate);
            const queued = list.filter((h) => h.status === 'fila').sort(byDate);
            const closed = {{ $showClosed ? 'true' : 'false' }}
                ? list
                      .filter((h) => h.status !== 'disponivel' && h.status !== 'fila')
                      .sort((a, b) => byDate(b, a))
                : [];

            const line = (hold, position) => {
                const reader = $q.readerById(readers, hold.readerId);
                const left = $q.holdDaysLeft(hold, at);
                const expired = $q.holdExpired(hold, at);
                return {
                    hold,
                    position,
                    name: reader ? reader.name : '—',
                    avatar: reader ? reader.avatar : null,
                    expired,
                    badge: position !== null
                        ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400'
                        : hold.status === 'disponivel'
                            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                            : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400',
                    icon: hold.status === 'disponivel' ? 'check' : 'minus',
                    caption: hold.status === 'disponivel' && hold.expiresAt
                        ? expired
                            ? $t('holds.expiredToday')
                            : $t('holds.expiresAt') + ' ' + $date(hold.expiresAt) + ' · ' + $t('holds.expiresIn', { count: left })
                        : $t('holds.createdAt') + ' ' + $date(hold.createdAt),
                };
            };

            return [
                ...ready.map((h) => line(h, null)),
                ...queued.map((h, i) => line(h, i + 1)),
                ...closed.map((h) => line(h, null)),
            ];
        },
        get lines() { return this.buildLines({{ $holds }}, {{ $readers }}, {{ $now }}) },
    }">
    <template x-if="lines.length === 0">
        <p class="py-6 text-center text-sm text-muted" x-text="{{ $emptyLabel }}"></p>
    </template>

    <ul class="divide-y divide-[color:var(--tx-border)]" x-show="lines.length > 0" x-cloak>
        <template x-for="line in lines" :key="line.hold.id">
            <li class="flex items-center gap-3 py-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                    :class="line.badge">
                    <span x-show="line.position !== null" x-text="line.position"></span>
                    <span x-show="line.position === null" x-cloak>
                        <x-ui.icon-dyn expr="line.icon" :names="['check', 'minus']" :size="15" :strokeWidth="2.6" />
                    </span>
                </span>

                <x-ui.avatar src="line.avatar" name="line.name" size="sm" />

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-heading" x-text="line.name"></p>
                    <p class="truncate text-xs" :class="line.expired ? 'text-error-500' : 'text-muted'"
                        x-text="line.caption"></p>
                </div>

                <x-lb.status-pill kind="hold" value="line.hold.status" size="sm" />
                @isset($actions)
                    <div class="shrink-0" x-data="{ get hold() { return line.hold } }">{{ $actions }}</div>
                @endisset
            </li>
        </template>
    </ul>
</div>
