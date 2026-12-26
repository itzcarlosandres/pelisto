<x-filament-widgets::widget>
    <div class="space-y-4">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/90 px-4 py-3">
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Visitas hoy</div>
                <div class="mt-1 text-xl font-bold text-gray-900 dark:text-white tabular-nums">{{ number_format($visitsToday) }}</div>
            </div>
            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/90 px-4 py-3">
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Visitantes únicos hoy</div>
                <div class="mt-1 text-xl font-bold text-gray-900 dark:text-white tabular-nums">{{ number_format($uniqueToday) }}</div>
            </div>
            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/90 px-4 py-3">
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Últimos 30 días</div>
                <div class="mt-1 text-xl font-bold text-gray-900 dark:text-white tabular-nums">{{ number_format($visits30d) }}</div>
            </div>
            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/90 px-4 py-3">
                <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Total histórico</div>
                <div class="mt-1 text-xl font-bold text-gray-900 dark:text-white tabular-nums">{{ number_format($totalAllTime) }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <section class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/90 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Países</h3>
                @if(empty($countries))
                    <p class="text-xs text-gray-500 dark:text-gray-400">Aún no hay visitas registradas.</p>
                @else
                    <div class="space-y-3">
                        @foreach($countries as $row)
                            <div>
                                <div class="flex items-center justify-between text-xs font-medium mb-1">
                                    <span class="text-gray-700 dark:text-gray-200 truncate">{{ $row['label'] }}</span>
                                    <span class="text-gray-600 dark:text-gray-300 tabular-nums font-semibold">{{ $row['percent'] }} %</span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-white/5 overflow-hidden">
                                    <div class="h-full rounded-full bg-orange-500" style="width: {{ min(100, $row['percent']) }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/90 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Dispositivos</h3>
                @if(empty($devices))
                    <p class="text-xs text-gray-500 dark:text-gray-400">Aún no hay visitas registradas.</p>
                @else
                    <div class="space-y-3">
                        @foreach($devices as $row)
                            <div>
                                <div class="flex items-center justify-between text-xs font-medium mb-1">
                                    <span class="text-gray-700 dark:text-gray-200 truncate">{{ $row['label'] }}</span>
                                    <span class="text-gray-600 dark:text-gray-300 tabular-nums font-semibold">{{ $row['percent'] }} %</span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-white/5 overflow-hidden">
                                    <div class="h-full rounded-full bg-orange-500" style="width: {{ min(100, $row['percent']) }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900/90 p-5">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Origen del tráfico</h3>
                @if(empty($sources))
                    <p class="text-xs text-gray-500 dark:text-gray-400">Aún no hay visitas registradas.</p>
                @else
                    <div class="space-y-3">
                        @foreach($sources as $row)
                            <div>
                                <div class="flex items-center justify-between text-xs font-medium mb-1">
                                    <span class="text-gray-700 dark:text-gray-200 truncate">{{ $row['label'] }}</span>
                                    <span class="text-gray-600 dark:text-gray-300 tabular-nums font-semibold">{{ $row['percent'] }} %</span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-white/5 overflow-hidden">
                                    <div class="h-full rounded-full bg-orange-500" style="width: {{ min(100, $row['percent']) }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-filament-widgets::widget>
