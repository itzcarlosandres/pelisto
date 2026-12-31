<x-filament-panels::page>
    <div wire:ignore x-data="mejortorrentScraper()" class="space-y-5 font-sans relative">

        <!-- 1. Stats and Quick Controls Bar -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <!-- Películas BD -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900/90 border border-gray-200/80 dark:border-white/[0.08] rounded-2xl p-3.5 shadow-sm hover:shadow transition-all group">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Películas en BD</span>
                        <div class="mt-0.5 text-xl font-extrabold text-gray-900 dark:text-white tabular-nums tracking-tight" x-text="stats.movies">{{ $totalMovies }}</div>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-indigo-500/10 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 flex items-center justify-center transition-transform group-hover:scale-105">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Series BD -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900/90 border border-gray-200/80 dark:border-white/[0.08] rounded-2xl p-3.5 shadow-sm hover:shadow transition-all group">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Series en BD</span>
                        <div class="mt-0.5 text-xl font-extrabold text-gray-900 dark:text-white tabular-nums tracking-tight" x-text="stats.series">{{ $totalSeries }}</div>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-sky-500/10 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center transition-transform group-hover:scale-105">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Torrents P2P -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900/90 border border-gray-200/80 dark:border-white/[0.08] rounded-2xl p-3.5 shadow-sm hover:shadow transition-all group">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Torrents P2P</span>
                        <div class="mt-0.5 text-xl font-extrabold text-gray-900 dark:text-white tabular-nums tracking-tight" x-text="stats.torrents">{{ $totalTorrents }}</div>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/10 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center transition-transform group-hover:scale-105">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Dominio Fuente & Configuración -->
            <div class="relative overflow-hidden bg-white dark:bg-gray-900/90 border border-gray-200/80 dark:border-white/[0.08] rounded-2xl p-3.5 shadow-sm hover:shadow transition-all flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Fuente Activa</span>
                    </div>
                    <div class="mt-1 text-xs font-mono font-bold text-gray-900 dark:text-gray-100 truncate max-w-[150px]" x-text="settings.baseUrl || '{{ $baseUrl }}'">{{ $baseUrl }}</div>
                </div>
                <button type="button" @click="showSettingsModal = true"
                        class="p-2 rounded-xl bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-300 transition-colors"
                        title="Configurar Origen y Bypass">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- 2. Importador Directo de Películas y Series por URL (Omnibox) -->
        <div class="bg-white dark:bg-gray-900/90 border border-gray-200/80 dark:border-white/[0.08] rounded-2xl p-4 sm:p-5 shadow-sm space-y-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                <div class="flex items-center gap-2">
                    <span class="inline-flex p-1.5 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                        </svg>
                    </span>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white">
                        Importación Rápida por Enlace Directo
                    </h3>
                </div>
                <div class="text-[11px] text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>Soporta importación simultánea con cola automática</span>
                </div>
            </div>

            <form @submit.prevent="enqueueUrl()" class="flex flex-col sm:flex-row items-center gap-2.5">
                <div class="relative flex-1 w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" x-model="singleUrl"
                           placeholder="Pega la URL de MejorTorrent o DonTorrent (película o serie)"
                           class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700/80 focus:border-indigo-500 dark:focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 rounded-xl pl-10 pr-4 py-2.5 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none transition-all">
                </div>
                <button type="submit" :disabled="!singleUrl.trim()"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white text-xs font-bold shadow-xs hover:shadow transition-all cursor-pointer disabled:opacity-50 whitespace-nowrap flex items-center justify-center gap-2">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Añadir a la Cola</span>
                </button>
            </form>

            <!-- Feedback Message -->
            <template x-if="singleFeedback.message">
                <div :class="singleFeedback.success ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-600 dark:text-emerald-400' : 'bg-red-500/10 border-red-500/30 text-red-600 dark:text-red-400'"
                     class="p-3 rounded-xl border text-xs flex items-center justify-between transition-all">
                    <div class="flex items-center gap-2">
                        <svg x-show="singleFeedback.success" class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <svg x-show="!singleFeedback.success" class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span x-text="singleFeedback.message" class="font-medium"></span>
                    </div>
                    <button type="button" @click="singleFeedback.message = null" class="text-xs hover:opacity-75">✕</button>
                </div>
            </template>
        </div>

        <!-- 2.5 Piloto Automático (Control de Publicación) -->
        <div class="bg-white dark:bg-gray-900/90 border border-gray-200/80 dark:border-white/[0.08] rounded-2xl p-4 sm:p-5 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex p-1.5 rounded-lg" :class="settings.cronEnabled ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-gray-100 dark:bg-gray-800 text-gray-500'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white flex items-center gap-2">
                            <span>Piloto Automático (Publicación Programada)</span>
                            <span x-show="settings.cronEnabled" class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">ACTIVO</span>
                            <span x-show="!settings.cronEnabled" class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500">PAUSADO</span>
                        </h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">Controla cuántas películas y series nuevas se publican automáticamente en cada ciclo.</p>
                    </div>
                </div>

                @if($cronLastRun)
                    <div class="text-[11px] px-2.5 py-1 rounded-lg border {{ ($cronLastRun['status'] ?? '') === 'ok' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-600 dark:text-red-400' }}">
                        Última ejecución ({{ $cronLastRun['ran_at'] ?? '' }}): <strong>{{ $cronLastRun['message'] ?? '' }}</strong>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end text-xs">
                <div>
                    <span class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Estado</span>
                    <label class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700/80 bg-gray-50 dark:bg-gray-800/80 cursor-pointer">
                        <input type="checkbox" x-model="settings.cronEnabled" class="rounded text-indigo-600 focus:ring-indigo-500">
                        <span class="font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap">Activar Cron</span>
                    </label>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Qué publicar</label>
                    <select x-model="settings.cronType" class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700/80 rounded-xl px-3 py-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                        <option value="all">Ambos (Películas y Series)</option>
                        <option value="movies">Solo Películas</option>
                        <option value="series">Solo Series</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Películas / ciclo</label>
                    <input type="number" min="0" max="50" x-model.number="settings.cronMoviesLimit" :disabled="settings.cronType === 'series'"
                           class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700/80 rounded-xl px-3 py-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500 disabled:opacity-40">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Series / ciclo</label>
                    <input type="number" min="0" max="50" x-model.number="settings.cronSeriesLimit" :disabled="settings.cronType === 'movies'"
                           class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700/80 rounded-xl px-3 py-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500 disabled:opacity-40">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Frecuencia</label>
                    <select x-model="settings.cronFrequency" class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700/80 rounded-xl px-3 py-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                        <option value="hourly">Cada 1 hora</option>
                        <option value="everyTwoHours">Cada 2 horas</option>
                        <option value="everyFourHours">Cada 4 horas</option>
                        <option value="everySixHours">Cada 6 horas</option>
                        <option value="everyTwelveHours">Cada 12 horas</option>
                        <option value="daily">1 vez al día (4:00 AM)</option>
                    </select>
                </div>

                <div>
                    <button type="button" @click="saveSettings()" :disabled="isSavingSettings"
                            class="w-full px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer disabled:opacity-50 flex items-center justify-center gap-1.5">
                        <span x-text="isSavingSettings ? 'Guardando...' : 'Guardar Piloto'"></span>
                    </button>
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-gray-200/80 dark:border-white/[0.08]">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-800 dark:text-gray-200 flex items-center gap-2">
                            <span>Auto-relleno de Capítulos (Series)</span>
                            <span x-show="settings.syncEpisodesEnabled" class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-300">ACTIVO</span>
                            <span x-show="!settings.syncEpisodesEnabled" class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500">PAUSADO</span>
                        </h4>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">Busca episodios faltantes en Mejortorrent y completa títulos, sinopsis y capturas vacías desde TMDB.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end text-xs">
                    <div>
                        <span class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Auto-relleno</span>
                        <label class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700/80 bg-gray-50 dark:bg-gray-800/80 cursor-pointer">
                            <input type="checkbox" x-model="settings.syncEpisodesEnabled" class="rounded text-indigo-600 focus:ring-indigo-500">
                            <span class="font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap">Activar</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Frecuencia capítulos</label>
                        <select x-model="settings.syncEpisodesFrequency" class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700/80 rounded-xl px-3 py-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                            <option value="hourly">Cada 1 hora</option>
                            <option value="everyTwoHours">Cada 2 horas</option>
                            <option value="everyFourHours">Cada 4 horas</option>
                            <option value="everySixHours">Cada 6 horas</option>
                            <option value="everyTwelveHours">Cada 12 horas</option>
                            <option value="daily">1 vez al día (4:00 AM)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Series / pasada (1–15)</label>
                        <input type="number" min="1" max="15" x-model.number="settings.syncEpisodesLimit"
                               class="w-full bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700/80 rounded-xl px-3 py-2.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                    </div>

                    <div>
                        <span class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Metadatos TMDB</span>
                        <label class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700/80 bg-gray-50 dark:bg-gray-800/80 cursor-pointer">
                            <input type="checkbox" x-model="settings.syncEpisodesTmdb" class="rounded text-indigo-600 focus:ring-indigo-500">
                            <span class="font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap">Rellenar TMDB</span>
                        </label>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="saveSettings()" :disabled="isSavingSettings"
                                class="flex-1 px-3 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer disabled:opacity-50 flex items-center justify-center gap-1.5"
                                title="Guardar configuración del auto-relleno de capítulos">
                            <span x-text="isSavingSettings ? 'Guardando...' : 'Guardar'"></span>
                        </button>
                        <button type="button" @click="scanIncompleteSeries(true)" :disabled="isScanningIncomplete"
                                class="flex-1 px-3 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 active:bg-amber-600 text-slate-950 text-xs font-bold shadow-xs transition-all cursor-pointer disabled:opacity-50 flex items-center justify-center gap-1.5"
                                title="Ejecuta el auto-relleno de capítulos manualmente ahora ignorando el cooldown de 6 horas">
                            <svg :class="isScanningIncomplete ? 'animate-spin' : ''" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span x-text="isScanningIncomplete ? 'Rellenando...' : 'Auto-rellenar'"></span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-2 border-t border-gray-100 dark:border-gray-800/80 text-xs">
                <div>
                    <label class="flex items-center gap-2.5 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700/80 bg-gray-50 dark:bg-gray-800/80 cursor-pointer">
                        <input type="checkbox" x-model="settings.cinecalidadAutoCross" class="rounded text-emerald-600 focus:ring-emerald-500">
                        <span class="font-semibold text-gray-800 dark:text-gray-200">Cruce automático Cinecalidad (LAT)</span>
                    </label>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <label class="text-[11px] font-semibold text-gray-600 dark:text-gray-400 whitespace-nowrap">Cinecalidad / ciclo:</label>
                        <input type="number" min="0" max="20" x-model.number="settings.cinecalidadCronLimit"
                               class="w-20 bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700/80 rounded-xl px-2.5 py-1.5 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-emerald-500">
                    </div>
                </div>
            </div>

            <template x-if="cronFeedback">
                <div class="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 text-xs flex items-center justify-between">
                    <span x-text="cronFeedback"></span>
                    <button type="button" @click="cronFeedback = null" class="text-xs hover:opacity-75">✕</button>
                </div>
            </template>
        </div>

        <!-- 3. Explorador de Catálogo en Vivo (9 Columnas Verticales) -->
        <div class="bg-white dark:bg-gray-900/90 border border-gray-200/80 dark:border-white/[0.08] rounded-2xl p-4 sm:p-5 shadow-sm space-y-4">
            
            <!-- Header & Filter Bar -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-800">

                <div class="flex flex-wrap items-center gap-2.5">
                    <!-- Source Switcher con Banderas SVG -->
                    <div class="inline-flex items-center gap-1 p-1 bg-gray-100 dark:bg-gray-800/90 border border-gray-200/70 dark:border-white/[0.07] rounded-xl">
                        <button type="button" @click="setSource('mejortorrent')"
                                :class="activeSource === 'mejortorrent' ? 'bg-white dark:bg-gray-700/90 text-gray-900 dark:text-white shadow-sm font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                                class="px-3 py-1.5 rounded-lg text-xs transition-all cursor-pointer inline-flex items-center gap-2">
                            <svg viewBox="0 0 18 12" class="w-4 h-2.5 rounded-[2px] shrink-0" aria-hidden="true">
                                <rect width="18" height="3" y="0" fill="#aa151b"/>
                                <rect width="18" height="6" y="3" fill="#f1bf00"/>
                                <rect width="18" height="3" y="9" fill="#aa151b"/>
                            </svg>
                            <span>MejorTorrent</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider bg-indigo-500/15 text-indigo-600 dark:text-indigo-300">CAS</span>
                        </button>
                        <button type="button" @click="setSource('cinecalidad')"
                                :class="activeSource === 'cinecalidad' ? 'bg-white dark:bg-gray-700/90 text-gray-900 dark:text-white shadow-sm font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                                class="px-3 py-1.5 rounded-lg text-xs transition-all cursor-pointer inline-flex items-center gap-2">
                            <svg viewBox="0 0 18 12" class="w-4 h-2.5 rounded-[2px] shrink-0" aria-hidden="true">
                                <rect width="6" height="12" x="0" fill="#006847"/>
                                <rect width="6" height="12" x="6" fill="#ffffff"/>
                                <rect width="6" height="12" x="12" fill="#ce1126"/>
                                <circle cx="9" cy="6" r="1.2" fill="#8b5a2b"/>
                            </svg>
                            <span>Cinecalidad</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider" style="background: rgba(16, 185, 129, 0.16); color: #34d399;">LAT</span>
                        </button>
                    </div>

                    <!-- Content Type Segmented Switcher (solo MejorTorrent) -->
                    <div x-show="activeSource === 'mejortorrent'" class="inline-flex items-center gap-1 p-1 bg-gray-100 dark:bg-gray-800/90 border border-gray-200/70 dark:border-white/[0.07] rounded-xl">
                        <button type="button" @click="setContentType('movies')"
                                :class="contentType === 'movies' ? 'bg-white dark:bg-gray-700/90 text-indigo-600 dark:text-indigo-400 shadow-sm font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                                class="px-3 py-1.5 rounded-lg text-xs transition-all cursor-pointer inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/></svg>
                            <span>Películas</span>
                        </button>
                        <button type="button" @click="setContentType('series')"
                                :class="contentType === 'series' ? 'bg-white dark:bg-gray-700/90 text-sky-600 dark:text-sky-400 shadow-sm font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                                class="px-3 py-1.5 rounded-lg text-xs transition-all cursor-pointer inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>Series TV</span>
                        </button>
                        <button type="button" @click="setContentType('documentales')"
                                :class="contentType === 'documentales' ? 'bg-white dark:bg-gray-700/90 text-emerald-600 dark:text-emerald-400 shadow-sm font-bold' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                                class="px-3 py-1.5 rounded-lg text-xs transition-all cursor-pointer inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Documentales</span>
                        </button>
                    </div>

                    <!-- Buscador moderno (Cinecalidad) -->
                    <form x-show="activeSource === 'cinecalidad'" @submit.prevent="loadCatalog(1)"
                          class="inline-flex items-center gap-1.5 p-1 bg-gray-100 dark:bg-gray-800/90 border border-gray-200/80 dark:border-white/[0.08] rounded-xl">
                        <div class="relative flex items-center">
                            <svg class="w-3.5 h-3.5 text-gray-400 ml-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.64 5.64a7.5 7.5 0 0011.01 11.01z"/>
                            </svg>
                            <input type="text" x-model="cinecalidadSearch" placeholder="Buscar en Cinecalidad (1080p / 4K)..."
                                   class="bg-transparent border-0 px-2.5 py-1 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-0 w-56 sm:w-64">
                            <button type="button" x-show="cinecalidadSearch.length > 0" @click="cinecalidadSearch = ''; loadCatalog(1)"
                                    class="p-1 mr-1 text-gray-400 hover:text-gray-200 cursor-pointer" title="Limpiar búsqueda">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <button type="submit"
                                class="px-3.5 py-1.5 rounded-lg text-xs font-bold cursor-pointer inline-flex items-center gap-1.5 shadow-sm transition-all"
                                style="background: #10b981; color: #042f2e;">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.64 5.64a7.5 7.5 0 0011.01 11.01z"/></svg>
                            <span>Buscar</span>
                        </button>
                    </form>
                </div>

                <!-- Quality Pills & Actions -->
                <div class="flex items-center gap-2 flex-wrap justify-between md:justify-end">
                    <!-- Quality Pills (MejorTorrent) -->
                    <div x-show="activeSource === 'mejortorrent'" class="flex items-center gap-1">
                        <button type="button" @click="setQuality('all')"
                                :class="activeQuality === 'all' ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900 font-bold' : 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-medium transition-all cursor-pointer">
                            Todas
                        </button>
                        <button type="button" @click="setQuality('hd')"
                                :class="activeQuality === 'hd' ? 'bg-indigo-600 text-white font-bold' : 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-medium transition-all cursor-pointer">
                            <span x-text="contentType === 'series' ? 'Series HD' : 'HD (1080p)'"></span>
                        </button>
                        <button type="button" @click="setQuality('4k')"
                                :class="activeQuality === '4k' ? 'bg-amber-500 text-black font-bold' : 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                                class="px-2.5 py-1 rounded-lg text-[11px] font-medium transition-all cursor-pointer">
                            4K UHD
                        </button>
                    </div>

                    <div class="h-4 w-px bg-gray-200 dark:bg-gray-800 hidden sm:block"></div>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="importCurrentPage()"
                                :disabled="isLoadingCatalog || getPendingPageItems().length === 0"
                                class="px-3 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-500/25 text-xs font-semibold flex items-center gap-1.5 transition-all cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                                title="Encolar todas las fichas pendientes de esta página">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span x-text="`Importar pág. ${currentPage} (${getPendingPageItems().length})`"></span>
                        </button>

                        <button x-show="activeSource === 'mejortorrent' && (contentType === 'series' || contentType === 'documentales')"
                                type="button" @click="scanIncompleteSeries()" :disabled="isScanningIncomplete || isLoadingCatalog"
                                class="px-3 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-500/10 hover:bg-amber-100 dark:hover:bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-200/70 dark:border-amber-500/25 text-xs font-semibold flex items-center gap-1.5 transition-all cursor-pointer disabled:opacity-50"
                                title="Detecta series con capítulos faltantes (sin torrent o huecos 1..N) y los encola en segundo plano">
                            <svg :class="isScanningIncomplete ? 'animate-spin' : ''" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                            <span x-text="isScanningIncomplete ? 'Escaneando...' : 'Escanear Faltantes'"></span>
                        </button>

                        <button x-show="activeSource === 'mejortorrent'" type="button" @click="syncLatestBatch()" :disabled="isSyncingBatch || isLoadingCatalog"
                                class="px-3 py-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 hover:bg-indigo-100 dark:hover:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 border border-indigo-200/60 dark:border-indigo-500/20 text-xs font-semibold flex items-center gap-1.5 transition-all cursor-pointer disabled:opacity-50">
                            <svg :class="isSyncingBatch ? 'animate-spin' : ''" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span x-text="isSyncingBatch ? 'Sincronizando...' : 'Auto-Sync (Lote)'"></span>
                        </button>

                        <button type="button" @click="loadCatalog(currentPage)" :disabled="isLoadingCatalog"
                                class="p-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-300 border border-gray-200/80 dark:border-gray-700 text-xs font-semibold transition-all cursor-pointer disabled:opacity-50"
                                title="Actualizar catálogo">
                            <svg :class="isLoadingCatalog ? 'animate-spin' : ''" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Loading Skeleton (18 cards en 9 columnas) -->
            <div x-show="isLoadingCatalog && items.length === 0"
                 class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-9 gap-2 py-2">
                <template x-for="i in 18" :key="i">
                    <div class="bg-gray-50/70 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800 rounded-xl p-2 animate-pulse space-y-2">
                        <div class="w-full aspect-[2/3] bg-gray-200 dark:bg-gray-700/60 rounded-lg"></div>
                        <div class="h-3 bg-gray-200 dark:bg-gray-700/60 rounded w-4/5 mx-auto"></div>
                        <div class="h-6 bg-gray-200 dark:bg-gray-700/60 rounded-lg w-full"></div>
                    </div>
                </template>
            </div>

            <!-- Empty State -->
            <div x-show="!isLoadingCatalog && items.length === 0" class="text-center py-12 space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-gray-800 text-gray-400 mx-auto flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">No se pudieron cargar elementos del catálogo en vivo.</p>
                <button type="button" @click="loadCatalog(1)" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-500 transition-colors cursor-pointer">
                    Reintentar conexión
                </button>
            </div>

            <!-- Cards Grid: 9 COLUMNAS VERTICALES COMPACTAS CON COLA ASÍNCRONA -->
            <div x-show="items.length > 0"
                 class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-9 gap-2"
                 :class="isLoadingCatalog ? 'opacity-40 pointer-events-none transition-opacity' : 'transition-opacity'">
                <template x-for="item in items" :key="item.url">
                    <div class="bg-white dark:bg-gray-900 border rounded-xl p-2 flex flex-col justify-between transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md group relative"
                         :class="item.is_imported ? 'border-emerald-500/40 dark:border-emerald-500/30 ring-1 ring-emerald-500/20' : (isItemProcessing(item.url) ? 'border-indigo-500 ring-1 ring-indigo-500/30' : (isItemInQueue(item.url) ? 'border-amber-500/40 ring-1 ring-amber-500/20' : 'border-gray-200/80 dark:border-white/[0.08] hover:border-indigo-400/50 dark:hover:border-indigo-500/40'))">

                        <div>
                            <!-- Poster Container (aspect-[2/3] ultra-compacto) -->
                            <div class="relative w-full aspect-[2/3] rounded-lg overflow-hidden bg-gray-100 dark:bg-gray-800 border border-gray-100 dark:border-gray-700/60 flex items-center justify-center">
                                <template x-if="item.image_url">
                                    <img :src="item.image_url" :alt="item.title"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                         loading="lazy">
                                </template>
                                <div x-show="!item.image_url" class="text-[10px] font-medium text-gray-400 text-center px-1">Sin carátula</div>

                                <!-- Quality Badge Top-Left -->
                                <div class="absolute top-1.5 left-1.5">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[8px] font-black uppercase tracking-wider backdrop-blur-md shadow-xs"
                                          :class="item.quality.includes('4K') ? 'bg-amber-400/95 text-black' : ((contentType === 'series' || contentType === 'documentales') ? 'bg-sky-600/90 text-white' : 'bg-indigo-600/90 text-white')"
                                          x-text="item.quality"></span>
                                </div>

                                <!-- Status Badge Top-Right (Importado o En Cola) -->
                                <div class="absolute top-1.5 right-1.5">
                                    <!-- Importado -->
                                    <template x-if="item.is_imported">
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[8px] font-bold bg-emerald-500/95 text-white shadow-xs">
                                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                            <span x-text="activeSource === 'cinecalidad' ? 'En BD (LAT)' : ((contentType === 'series' || contentType === 'documentales') ? (item.episodes_count + ' eps') : 'En BD')"></span>
                                        </span>
                                    </template>

                                    <!-- Solo CAS en BD (Cinecalidad) -->
                                    <template x-if="activeSource === 'cinecalidad' && !item.is_imported && item.has_cas && !isItemInQueue(item.url)">
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[8px] font-bold bg-sky-600/95 text-white shadow-xs">
                                            <span>CAS en BD</span>
                                        </span>
                                    </template>

                                    <!-- Procesando actualmente -->
                                    <template x-if="!item.is_imported && isItemProcessing(item.url)">
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[8px] font-bold bg-indigo-600 text-white shadow-xs animate-pulse">
                                            <svg class="w-2.5 h-2.5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span>Procesando</span>
                                        </span>
                                    </template>

                                    <!-- En Cola de espera -->
                                    <template x-if="!item.is_imported && !isItemProcessing(item.url) && isItemInQueue(item.url)">
                                        <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[8px] font-bold bg-amber-500 text-black shadow-xs">
                                            <span x-text="'Cola #' + getQueuePosition(item.url)"></span>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <!-- Title (Compacto 2 líneas máx) -->
                            <div class="mt-1.5 text-center px-0.5">
                                <h4 class="text-[11px] font-semibold text-gray-900 dark:text-gray-100 line-clamp-2 leading-tight"
                                    :title="item.title"
                                    x-text="item.title"></h4>
                            </div>
                        </div>

                        <!-- Action Button con Cola -->
                        <div class="mt-2 pt-1.5 border-t border-gray-100 dark:border-gray-800">
                            <!-- Ya importado: Ir a edición (+ Actualizar capítulos en series/documentales) -->
                            <template x-if="item.is_imported">
                                <div class="flex items-center gap-1">
                                    <a :href="contentType === 'series' || contentType === 'documentales' ? ('/admin/series/' + item.existing_id + '/edit') : ('/admin/movies/' + item.existing_id + '/edit')"
                                       target="_blank"
                                       class="flex-1 py-1 px-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 text-[10px] font-semibold text-center truncate transition-colors">
                                        Ver Admin
                                    </a>
                                    <template x-if="activeSource === 'mejortorrent' && (contentType === 'series' || contentType === 'documentales')">
                                        <button type="button" @click="updateSeriesChapters(item)"
                                                :disabled="isItemInQueue(item.url)"
                                                class="py-1 px-1.5 rounded-lg bg-sky-500/15 hover:bg-sky-500/25 text-sky-600 dark:text-sky-300 border border-sky-500/25 text-[10px] font-bold transition-colors cursor-pointer disabled:opacity-45"
                                                title="Buscar e importar capítulos faltantes">
                                            <span x-text="isItemInQueue(item.url) ? '...' : '+Cap'"></span>
                                        </button>
                                    </template>
                                </div>
                            </template>

                            <!-- En Proceso de Descarga/Importación -->
                            <template x-if="!item.is_imported && isItemProcessing(item.url)">
                                <button type="button" disabled
                                        class="w-full py-1 rounded-lg bg-indigo-500/20 text-indigo-500 dark:text-indigo-400 border border-indigo-500/30 text-[10px] font-bold flex items-center justify-center gap-1 cursor-wait animate-pulse">
                                    <svg class="animate-spin w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                    <span>Importando...</span>
                                </button>
                            </template>

                            <!-- En Cola de Espera (Hover permite cancelar) -->
                            <template x-if="!item.is_imported && !isItemProcessing(item.url) && isItemInQueue(item.url)">
                                <button type="button" @click="removeFromQueue(item.url)"
                                        class="w-full py-1 rounded-lg bg-amber-500/15 hover:bg-red-500/20 text-amber-600 hover:text-red-600 dark:text-amber-400 dark:hover:text-red-400 border border-amber-500/30 hover:border-red-500/30 text-[10px] font-bold flex items-center justify-center gap-1 transition-colors cursor-pointer group/queue"
                                        title="Clic para cancelar de la cola">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 group-hover/queue:bg-red-500"></span>
                                    <span class="group-hover/queue:hidden" x-text="'En cola #' + getQueuePosition(item.url)"></span>
                                    <span class="hidden group-hover/queue:inline">Cancelar</span>
                                </button>
                            </template>

                            <!-- Disponible para Encolar -->
                            <template x-if="!item.is_imported && !isItemInQueue(item.url)">
                                <button type="button" @click="enqueueCard(item)"
                                        class="w-full py-1 rounded-lg text-white text-[10px] font-bold flex items-center justify-center gap-1 transition-all cursor-pointer shadow-xs"
                                        :class="contentType === 'documentales' ? 'bg-emerald-600 hover:bg-emerald-500' : (contentType === 'series' ? 'bg-sky-600 hover:bg-sky-500' : 'bg-indigo-600 hover:bg-indigo-500')">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                    <span x-text="activeSource === 'cinecalidad' ? (item.has_cas ? '+ Añadir LAT' : 'Importar LAT') : 'Importar'"></span>
                                </button>
                            </template>
                        </div>

                    </div>
                </template>
            </div>

            <!-- Pagination Bar Interactiva y Completa -->
            <div x-show="items.length > 0" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                <div class="text-[11px] text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                    <span>Mostrando</span>
                    <span class="px-1.5 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 font-bold text-[10px]" x-text="items.length + ' títulos'"></span>
                    <span>(Página <strong class="text-gray-900 dark:text-white" x-text="currentPage"></strong>)</span>
                </div>

                <div class="flex items-center gap-1 flex-wrap justify-center">
                    <!-- Anterior -->
                    <button type="button" @click="loadCatalog(currentPage - 1)" :disabled="currentPage <= 1 || isLoadingCatalog"
                            class="px-2.5 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 text-xs font-medium disabled:opacity-30 cursor-pointer flex items-center gap-1 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        <span class="hidden sm:inline">Anterior</span>
                    </button>

                    <!-- Botones de Páginas Numéricas -->
                    <template x-for="p in getVisiblePages()" :key="p">
                        <button type="button" @click="loadCatalog(p)" :disabled="isLoadingCatalog"
                                class="min-w-8 h-8 px-2 rounded-lg text-xs font-semibold flex items-center justify-center transition-all cursor-pointer"
                                :class="p === currentPage ? 'bg-indigo-600 text-white shadow-xs font-bold' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'"
                                x-text="p">
                        </button>
                    </template>

                    <!-- Siguiente -->
                    <button type="button" @click="loadCatalog(currentPage + 1)" :disabled="!hasNextPage || isLoadingCatalog"
                            class="px-2.5 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 text-xs font-medium disabled:opacity-30 cursor-pointer flex items-center gap-1 transition-colors">
                        <span class="hidden sm:inline">Siguiente</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>

                <!-- Salto directo a número de página -->
                <form @submit.prevent="jumpToPage()" class="flex items-center gap-1 text-xs text-gray-500">
                    <span>Ir a:</span>
                    <input type="number" min="1" max="999" x-model.number="pageJumpInput" :placeholder="currentPage"
                           class="w-12 px-2 py-1 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg text-xs text-center text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                    <button type="submit" class="px-2 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-[11px] font-semibold text-gray-700 dark:text-gray-300 cursor-pointer">
                        Ir
                    </button>
                </form>
            </div>
        </div>

        <!-- 4. Floating Queue Bar (Bottom-Right Docked) -->
        <div x-show="importQueue.length > 0"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-4"
             class="fixed bottom-5 right-5 z-40 max-w-sm w-full bg-white dark:bg-gray-900 border border-gray-200/90 dark:border-gray-800 rounded-2xl shadow-2xl p-3.5 space-y-2 backdrop-blur-md"
             x-cloak>
            
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="relative flex h-2.5 w-2.5">
                        <span x-show="isProcessingQueue" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-indigo-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5" :class="isProcessingQueue ? 'bg-indigo-500' : 'bg-emerald-500'"></span>
                    </span>
                    <span class="text-xs font-bold text-gray-900 dark:text-white">
                        Cola de Importación
                    </span>
                    <span class="px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-[10px] font-bold text-gray-600 dark:text-gray-300">
                        <span x-text="importQueue.filter(q => q.status === 'processing').length"></span> activo, 
                        <span x-text="importQueue.filter(q => q.status === 'pending').length"></span> en espera
                    </span>
                </div>

                <div class="flex items-center gap-1.5">
                    <button type="button" @click="showQueueDetails = !showQueueDetails"
                            class="px-2 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 text-[10px] font-semibold text-gray-600 dark:text-gray-300 transition-colors">
                        <span x-text="showQueueDetails ? 'Ocultar' : 'Ver (' + importQueue.length + ')'"></span>
                    </button>
                    <button type="button" @click="clearCompleted()"
                            x-show="importQueue.some(q => q.status === 'completed' || q.status === 'error')"
                            class="p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-[10px]"
                            title="Limpiar completados">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </div>
            </div>

            <!-- Active item progress line -->
            <template x-if="activeQueueItem">
                <div class="text-[11px] text-gray-600 dark:text-gray-300 flex items-center justify-between bg-indigo-50 dark:bg-indigo-500/10 rounded-xl px-2.5 py-1.5 border border-indigo-200/50 dark:border-indigo-500/20">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="animate-spin w-3 h-3 text-indigo-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        <span class="truncate font-medium text-gray-900 dark:text-gray-100" x-text="activeQueueItem.title"></span>
                    </div>
                    <span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 ml-2 whitespace-nowrap">Importando</span>
                </div>
            </template>

            <!-- Expanded Queue List -->
            <div x-show="showQueueDetails" class="max-h-56 overflow-y-auto space-y-1.5 pt-1.5 pr-1 divide-y divide-gray-100 dark:divide-gray-800">
                <template x-for="q in importQueue" :key="q.id">
                    <div class="pt-1.5 flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            <template x-if="q.imageUrl">
                                <img :src="q.imageUrl" class="w-5 h-7 object-cover rounded flex-shrink-0">
                            </template>
                            <div class="min-w-0">
                                <div class="truncate text-[11px] text-gray-800 dark:text-gray-200" x-text="q.title"></div>
                                <template x-if="q.status === 'error' && q.error">
                                    <div class="truncate text-[10px] text-red-500 dark:text-red-400" x-text="q.error" :title="q.error"></div>
                                </template>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 flex-shrink-0">
                            <template x-if="q.status === 'processing'">
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-500/20 text-indigo-500 dark:text-indigo-400">Procesando</span>
                            </template>
                            <template x-if="q.status === 'pending'">
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-500/20 text-amber-600 dark:text-amber-400">En espera</span>
                            </template>
                            <template x-if="q.status === 'completed'">
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-500/20 text-emerald-600 dark:text-emerald-400">Completado</span>
                            </template>
                            <template x-if="q.status === 'error'">
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-red-500/20 text-red-600 dark:text-red-400" :title="q.error">Error</span>
                            </template>
                            <template x-if="q.status === 'pending'">
                                <button type="button" @click="removeFromQueue(q.url)" class="text-gray-400 hover:text-red-500 p-0.5 text-xs" title="Cancelar">✕</button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

        </div>

        <!-- 5. Settings Modal -->
        <div x-show="showSettingsModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-xs"
             x-cloak>
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl p-5 max-w-lg w-full space-y-4 shadow-xl"
                 @click.away="showSettingsModal = false">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800">
                    <h3 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Ajustes del Scraper y Conexión</span>
                    </h3>
                    <button type="button" @click="showSettingsModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-white p-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="font-semibold text-gray-700 dark:text-gray-300 block mb-1">URL Base de DonTorrent / MejorTorrent</label>
                        <input type="text" x-model="settings.baseUrl" placeholder="https://dontorrent.tips"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                        <span class="text-[10px] text-gray-400 mt-1 block">Dominio espejo actual si cambia el sitio fuente.</span>
                    </div>

                    <div>
                        <label class="font-semibold text-gray-700 dark:text-gray-300 block mb-1">URL de FlareSolverr (Opcional)</label>
                        <input type="text" x-model="settings.flareUrl" placeholder="http://localhost:8191"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                        <span class="text-[10px] text-gray-400 mt-1 block">Para eludir Cloudflare Turnstile en caso de bloqueo estricto.</span>
                    </div>

                    <div>
                        <label class="font-semibold text-gray-700 dark:text-gray-300 block mb-1">Cookie cf_clearance (Opcional)</label>
                        <input type="text" x-model="settings.cfClearance" placeholder="Valor de cf_clearance"
                               class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                        <span class="text-[10px] text-gray-400 mt-1 block">Si prefieres copiar la cookie de sesión de tu navegador personal.</span>
                    </div>

                    <div class="pt-2 border-t border-gray-100 dark:border-gray-800">
                        <h4 class="font-bold text-gray-900 dark:text-white text-[11px] uppercase tracking-wider mb-2">Resiliencia y proxy</h4>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="font-semibold text-gray-700 dark:text-gray-300 block mb-1">Modo de proxy</label>
                                <select x-model="settings.proxyMode" class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                                    <option value="off">Sin proxy (IP directa)</option>
                                    <option value="single">Proxy único</option>
                                    <option value="rotate">Rotar por petición</option>
                                    <option value="sticky">Sticky (misma IP por sesión)</option>
                                </select>
                            </div>
                            <div>
                                <label class="font-semibold text-gray-700 dark:text-gray-300 block mb-1">Pausa entre peticiones (ms)</label>
                                <input type="number" min="0" max="60000" step="250" x-model.number="settings.requestDelayMs"
                                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="font-semibold text-gray-700 dark:text-gray-300 block mb-1">Reintentos ante bloqueo</label>
                                <input type="number" min="1" max="10" x-model.number="settings.maxRetries"
                                       class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500">
                            </div>
                        </div>
                        <div class="mt-2">
                            <label class="font-semibold text-gray-700 dark:text-gray-300 block mb-1">Lista de proxies (uno por línea)</label>
                            <textarea x-model="settings.proxyList" rows="3" placeholder="http://usuario:clave@host:puerto"
                                      class="w-full bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-900 dark:text-white focus:outline-none focus:border-indigo-500"></textarea>
                            <span class="text-[10px] text-gray-400 mt-1 block">Se guardan cifrados. Formatos: http, https, socks5 y socks5h.</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 mt-2">
                            <button type="button" @click="testConnection()" :disabled="isTestingConnection"
                                    class="px-3 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 text-xs font-semibold cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-700 disabled:opacity-50">
                                <span x-text="isTestingConnection ? 'Probando conexión…' : 'Probar conexión'"></span>
                            </button>
                            <span x-show="connectionFeedback" x-cloak x-text="connectionFeedback"
                                  :class="connectionOk ? 'text-emerald-500' : 'text-red-500'" class="text-[10px] font-medium"></span>
                        </div>
                    </div>

                    <div class="pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="settings.cronEnabled" class="rounded text-indigo-600 focus:ring-indigo-500">
                            <span class="font-medium text-gray-700 dark:text-gray-300">Sincronización automática periódica en segundo plano (Cron)</span>
                        </label>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="showSettingsModal = false" class="px-3.5 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 text-xs font-medium cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-700">
                        Cancelar
                    </button>
                    <button type="button" @click="saveSettings()" :disabled="isSavingSettings"
                            class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold cursor-pointer disabled:opacity-50">
                        <span x-text="isSavingSettings ? 'Guardando...' : 'Guardar Ajustes'"></span>
                    </button>
                </div>
            </div>
        </div>

    </div>

    <!-- Script Alpine.js Controller -->
    <script>
        function mejortorrentScraper() {
            return {
                stats: {
                    movies: {{ $totalMovies }},
                    series: {{ $totalSeries }},
                    torrents: {{ $totalTorrents }}
                },
                settings: {
                    baseUrl: '{{ $baseUrl }}',
                    flareUrl: '{{ $flareUrl }}',
                    cfClearance: '{{ $cfClearance }}',
                    proxyMode: '{{ $proxyMode }}',
                    proxyList: @js($proxyList),
                    requestDelayMs: {{ (int) $requestDelayMs }},
                    maxRetries: {{ (int) $maxRetries }},
                    cronEnabled: {{ $cronEnabled ? 'true' : 'false' }},
                    cronFrequency: '{{ $cronFrequency }}',
                    cronType: '{{ $cronType }}',
                    cronMoviesLimit: {{ (int) $cronMoviesLimit }},
                    cronSeriesLimit: {{ (int) $cronSeriesLimit }},
                    cronQuality: '{{ $cronQuality }}',
                    cinecalidadAutoCross: {{ $cinecalidadAutoCross ? 'true' : 'false' }},
                    cinecalidadCronLimit: {{ (int) $cinecalidadCronLimit }},
                    syncEpisodesEnabled: {{ $syncEpisodesEnabled ? 'true' : 'false' }},
                    syncEpisodesFrequency: '{{ $syncEpisodesFrequency }}',
                    syncEpisodesLimit: {{ (int) $syncEpisodesLimit }},
                    syncEpisodesTmdb: {{ $syncEpisodesTmdb ? 'true' : 'false' }}
                },
                cronFeedback: null,
                showSettingsModal: false,
                isSavingSettings: false,
                isTestingConnection: false,
                connectionFeedback: null,
                connectionOk: false,

                // Catálogo
                apiBase: @js(url('/admin/api')),
                activeSource: localStorage.getItem('scraper_active_source') === 'cinecalidad' ? 'cinecalidad' : 'mejortorrent',
                cinecalidadSearch: '',
                contentType: 'movies',
                activeQuality: 'all',
                currentPage: 1,
                hasNextPage: true,
                isLoadingCatalog: false,
                catalogRequestId: 0,
                items: [],
                paginationData: { pages: [1] },
                pageJumpInput: '',

                // Importación directa por URL
                singleUrl: '',
                singleFeedback: { message: null, success: false },

                // Cola de Importación Asíncrona
                importQueue: [],
                isProcessingQueue: false,
                activeQueueItem: null,
                showQueueDetails: false,
                isPollingQueue: false,
                isDispatchingQueue: false,

                // Sincronizaciones por lotes
                isSyncingBatch: false,
                isScanningIncomplete: false,

                init() {
                    this.restoreQueue();
                    this.loadCatalog(1);
                },

                setSource(src) {
                    if (this.activeSource === src) return;
                    this.activeSource = src;
                    try {
                        localStorage.setItem('scraper_active_source', src);
                    } catch (e) {}
                    this.currentPage = 1;
                    this.items = [];
                    this.loadCatalog(1);
                },

                setContentType(type) {
                    if (this.contentType === type) return;
                    this.contentType = type;
                    this.currentPage = 1;
                    this.items = [];
                    this.loadCatalog(1);
                },

                setQuality(quality) {
                    if (this.activeQuality === quality) return;
                    this.activeQuality = quality;
                    this.currentPage = 1;
                    this.loadCatalog(1);
                },

                async loadCatalog(page = 1) {
                    const requestId = ++this.catalogRequestId;
                    const requestedSource = this.activeSource;

                    this.isLoadingCatalog = true;
                    this.currentPage = page;

                    const endpoint = requestedSource === 'cinecalidad'
                        ? `${this.apiBase}/cinecalidad/movies`
                        : (this.contentType === 'documentales'
                            ? `${this.apiBase}/mejortorrent/documentales`
                            : (this.contentType === 'series'
                                ? `${this.apiBase}/mejortorrent/series`
                                : `${this.apiBase}/mejortorrent/movies`));

                    const query = requestedSource === 'cinecalidad'
                        ? `page=${page}&search=${encodeURIComponent(this.cinecalidadSearch || '')}`
                        : `page=${page}&quality=${this.activeQuality}`;

                    try {
                        const res = await fetch(`${endpoint}?${query}`);
                        const data = await res.json();
                        if (requestId !== this.catalogRequestId || requestedSource !== this.activeSource) {
                            return;
                        }
                        if (data.success) {
                            this.items = data.items;
                            this.hasNextPage = data.pagination.has_next;
                            this.currentPage = data.pagination.current_page;
                            this.paginationData = data.pagination || { pages: [this.currentPage] };
                        }
                    } catch (e) {
                        if (requestId === this.catalogRequestId) {
                            console.error('Error al cargar catálogo:', e);
                        }
                    } finally {
                        if (requestId === this.catalogRequestId) {
                            this.isLoadingCatalog = false;
                        }
                    }
                },

                getVisiblePages() {
                    const current = this.currentPage;
                    const set = new Set();

                    if (this.paginationData?.pages?.length) {
                        this.paginationData.pages.forEach(p => set.add(p));
                    }

                    set.add(current);
                    if (current > 1) set.add(current - 1);
                    if (current > 2) set.add(current - 2);
                    set.add(current + 1);
                    set.add(current + 2);
                    if (this.hasNextPage) set.add(current + 3);

                    const sorted = Array.from(set).filter(p => p >= 1).sort((a, b) => a - b);
                    return sorted.slice(0, 7);
                },

                jumpToPage() {
                    if (this.pageJumpInput && this.pageJumpInput >= 1) {
                        const target = parseInt(this.pageJumpInput, 10);
                        this.pageJumpInput = '';
                        this.loadCatalog(target);
                    }
                },

                // Métodos de Cola de Importación
                enqueueCard(item) {
                    if (item.is_imported) {
                        const label = this.contentType === 'documentales' ? 'El documental' : (this.contentType === 'series' ? 'La serie' : 'La película');
                        this.singleFeedback = { message: `${label} «${item.title}» ya fue importada en tu catálogo.`, success: false };
                        return;
                    }
                    if (this.isItemInQueue(item.url)) return;

                    const isCinecalidad = this.activeSource === 'cinecalidad' || item.url.includes('cinecalidad.my');
                    const isSeries = !isCinecalidad && (this.contentType === 'series' || this.contentType === 'documentales' || item.url.includes('/serie/') || item.url.includes('/documental/'));
                    this.importQueue.push({
                        id: Date.now() + Math.random(),
                        url: item.url,
                        title: item.title,
                        imageUrl: item.image_url,
                        quality: item.quality,
                        type: isCinecalidad ? 'cinecalidad-movie' : (isSeries ? 'series' : 'movie'),
                        status: 'pending',
                        trackingId: null,
                        addedAt: Date.now(),
                        error: null,
                        resultUrl: null
                    });

                    this.saveQueue();
                    this.processQueue();
                },

                updateSeriesChapters(item) {
                    if (!item?.url || this.isItemInQueue(item.url)) return;

                    this.importQueue.push({
                        id: Date.now() + Math.random(),
                        url: item.url,
                        title: `${item.title} (+capítulos)`,
                        imageUrl: item.image_url,
                        quality: item.quality,
                        type: 'series',
                        force: true,
                        status: 'pending',
                        trackingId: null,
                        addedAt: Date.now(),
                        error: null,
                        resultUrl: null
                    });

                    this.saveQueue();
                    this.processQueue();
                },

                async scanIncompleteSeries(force = false) {
                    if (this.isScanningIncomplete) return;
                    this.isScanningIncomplete = true;

                    try {
                        const res = await fetch(`${this.apiBase}/mejortorrent/scan-incomplete-series`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                limit: this.settings.syncEpisodesLimit || 5,
                                force: Boolean(force)
                            })
                        });
                        const data = await res.json();

                        if (data.success && Array.isArray(data.items) && data.items.length > 0) {
                            for (const srv of data.items) {
                                if (this.importQueue.some(q => q.trackingId === srv.tracking_id)) continue;
                                this.importQueue.push({
                                    id: Date.now() + Math.random(),
                                    url: srv.url,
                                    title: `${srv.title} (${srv.reason})`,
                                    imageUrl: null,
                                    quality: null,
                                    type: 'series',
                                    force: true,
                                    status: 'processing',
                                    trackingId: srv.tracking_id,
                                    addedAt: Date.now(),
                                    error: null,
                                    resultUrl: null
                                });
                            }
                            this.saveQueue();
                            this.syncQueueUiState();
                            this.pollActiveImports();
                        }

                        this.singleFeedback = {
                            message: data.message || 'Escaneo completado.',
                            success: Boolean(data.success)
                        };
                    } catch (e) {
                        this.singleFeedback = {
                            message: 'Error al escanear series incompletas: ' + e.message,
                            success: false
                        };
                    } finally {
                        this.isScanningIncomplete = false;
                    }
                },

                enqueueUrl() {
                    const url = this.singleUrl.trim();
                    if (!url) return;

                    if (this.isItemInQueue(url)) {
                        this.singleFeedback = { message: 'Este enlace ya está en la cola de importación.', success: false };
                        return;
                    }

                    const isCinecalidad = url.includes('cinecalidad.my');
                    const isSeries = !isCinecalidad && (url.includes('/serie/') || url.includes('/series') || url.includes('/documental/'));
                    const cleanTitle = url.split('/').filter(Boolean).pop() || url;

                    this.importQueue.push({
                        id: Date.now() + Math.random(),
                        url: url,
                        title: decodeURIComponent(cleanTitle),
                        imageUrl: null,
                        quality: null,
                        type: isCinecalidad ? 'cinecalidad-movie' : (isSeries ? 'series' : 'movie'),
                        status: 'pending',
                        trackingId: null,
                        addedAt: Date.now(),
                        error: null,
                        resultUrl: null
                    });

                    this.singleFeedback = { message: 'Añadido a la cola de importación.', success: true };
                    this.singleUrl = '';
                    this.saveQueue();
                    this.processQueue();
                },

                updateSeriesChapters(item) {
                    if (!item?.url || this.isItemInQueue(item.url)) return;

                    this.importQueue.push({
                        id: Date.now() + Math.random(),
                        url: item.url,
                        title: `${item.title} (+capítulos)`,
                        imageUrl: item.image_url,
                        quality: item.quality,
                        type: 'series',
                        force: true,
                        status: 'pending',
                        trackingId: null,
                        addedAt: Date.now(),
                        error: null,
                        resultUrl: null
                    });

                    this.saveQueue();
                    this.processQueue();
                },

                async scanIncompleteSeries(force = false) {
                    if (this.isScanningIncomplete) return;
                    this.isScanningIncomplete = true;

                    try {
                        const res = await fetch(`${this.apiBase}/mejortorrent/scan-incomplete-series`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                limit: this.settings.syncEpisodesLimit || 5,
                                force: Boolean(force)
                            })
                        });
                        const data = await res.json();

                        if (data.success && Array.isArray(data.items) && data.items.length > 0) {
                            for (const srv of data.items) {
                                if (this.importQueue.some(q => q.trackingId === srv.tracking_id)) continue;
                                this.importQueue.push({
                                    id: Date.now() + Math.random(),
                                    url: srv.url,
                                    title: `${srv.title} (${srv.reason})`,
                                    imageUrl: null,
                                    quality: null,
                                    type: 'series',
                                    force: true,
                                    status: 'processing',
                                    trackingId: srv.tracking_id,
                                    addedAt: Date.now(),
                                    error: null,
                                    resultUrl: null
                                });
                            }
                            this.saveQueue();
                            this.syncQueueUiState();
                            this.pollActiveImports();
                        }

                        this.singleFeedback = {
                            message: data.message || 'Escaneo completado.',
                            success: Boolean(data.success)
                        };
                    } catch (e) {
                        this.singleFeedback = {
                            message: 'Error al escanear series incompletas: ' + e.message,
                            success: false
                        };
                    } finally {
                        this.isScanningIncomplete = false;
                    }
                },

                isItemInQueue(url) {
                    return this.importQueue.some(q => q.url === url && (q.status === 'pending' || q.status === 'processing'));
                },

                isItemProcessing(url) {
                    return this.activeQueueItem !== null && this.activeQueueItem.url === url;
                },

                getQueuePosition(url) {
                    const queuedList = this.importQueue.filter(q => (q.status === 'pending' || q.status === 'processing') && (!this.activeQueueItem || q.url !== this.activeQueueItem.url));
                    const idx = queuedList.findIndex(q => q.url === url);
                    return idx >= 0 ? (idx + 1) : 1;
                },

                getPendingPageItems() {
                    return (this.items || []).filter(item => !item.is_imported && !this.isItemInQueue(item.url));
                },

                importCurrentPage() {
                    const pending = this.getPendingPageItems();
                    if (!pending.length) return;
                    pending.forEach(item => this.enqueueCard(item));
                },

                saveQueue() {
                    try {
                        const cutoff = Date.now() - (3 * 60 * 60 * 1000);
                        const valid = this.importQueue.filter(q => (q.addedAt || Date.now()) >= cutoff);
                        localStorage.setItem('scraper_import_queue', JSON.stringify(valid));
                    } catch (e) {}
                },

                async restoreQueue() {
                    try {
                        const raw = localStorage.getItem('scraper_import_queue');
                        if (raw) {
                            const parsed = JSON.parse(raw);
                            if (Array.isArray(parsed)) {
                                const cutoff = Date.now() - (3 * 60 * 60 * 1000);
                                this.importQueue = parsed.filter(q => q && q.url && (q.addedAt || Date.now()) >= cutoff);
                            }
                        }
                    } catch (e) {}

                    try {
                        const res = await fetch(`${this.apiBase}/mejortorrent/imports`, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        if (data.success && Array.isArray(data.items)) {
                            for (const srv of data.items) {
                                if (!srv || !srv.id) continue;
                                const mappedStatus = srv.status === 'completed'
                                    ? 'completed'
                                    : (srv.status === 'failed' ? 'error' : 'processing');
                                const existing = this.importQueue.find(q => q.trackingId === srv.id || (srv.url && q.url === srv.url && q.status !== 'completed'));
                                if (existing) {
                                    existing.trackingId = srv.id;
                                    existing.status = mappedStatus;
                                    if (srv.title) existing.title = srv.title;
                                    if (srv.status === 'completed' && srv.result?.url) existing.resultUrl = srv.result.url;
                                    if (srv.status === 'failed' && srv.message) existing.error = srv.message;
                                } else if (srv.url) {
                                    const fallbackTitle = srv.title || decodeURIComponent(srv.url.split('/').filter(Boolean).pop() || srv.url);
                                    this.importQueue.push({
                                        id: Date.now() + Math.random(),
                                        url: srv.url,
                                        title: fallbackTitle,
                                        imageUrl: null,
                                        quality: null,
                                        type: srv.type || 'movie',
                                        status: mappedStatus,
                                        trackingId: srv.id,
                                        addedAt: srv.updated_at ? Date.parse(srv.updated_at) || Date.now() : Date.now(),
                                        error: srv.status === 'failed' ? (srv.message || 'Error al procesar') : null,
                                        resultUrl: srv.status === 'completed' ? (srv.result?.url || null) : null,
                                    });
                                }
                            }
                        }
                    } catch (e) {}

                    this.saveQueue();
                    this.syncQueueUiState();
                    if (this.importQueue.some(q => q.status === 'pending')) {
                        this.processQueue();
                    }
                    if (this.importQueue.some(q => q.status === 'processing' && q.trackingId)) {
                        this.pollActiveImports();
                    }
                },

                syncQueueUiState() {
                    const active = this.importQueue.find(q => q.status === 'processing') || null;
                    this.activeQueueItem = active;
                    this.isProcessingQueue = Boolean(active || this.importQueue.some(q => q.status === 'pending'));
                },

                removeFromQueue(url) {
                    const idx = this.importQueue.findIndex(q => q.url === url && q.status === 'pending');
                    if (idx >= 0) {
                        this.importQueue.splice(idx, 1);
                        this.saveQueue();
                        this.syncQueueUiState();
                    }
                },

                async clearCompleted() {
                    this.importQueue = this.importQueue.filter(q => q.status === 'pending' || q.status === 'processing');
                    this.saveQueue();
                    this.syncQueueUiState();
                    try {
                        await fetch(`${this.apiBase}/mejortorrent/imports/completed`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                            }
                        });
                    } catch (e) {}
                },

                async processQueue() {
                    if (this.isDispatchingQueue) return;
                    this.isDispatchingQueue = true;

                    try {
                        while (true) {
                            const nextItem = this.importQueue.find(q => q.status === 'pending' && !q.trackingId);
                            if (!nextItem) break;

                            nextItem.status = 'processing';
                            this.syncQueueUiState();
                            this.saveQueue();

                            const endpoint = nextItem.type === 'cinecalidad-movie'
                                ? `${this.apiBase}/cinecalidad/import-movie`
                                : (nextItem.type === 'series'
                                    ? `${this.apiBase}/mejortorrent/import-series`
                                    : `${this.apiBase}/mejortorrent/import-movie`);

                            try {
                                const res = await fetch(endpoint, {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                                    },
                                    body: JSON.stringify({ url: nextItem.url, quality: this.activeQuality || 'all', force: Boolean(nextItem.force) })
                                });
                                if (res.status === 429) {
                                    nextItem.status = 'pending';
                                    this.syncQueueUiState();
                                    this.saveQueue();
                                    await new Promise(resolve => setTimeout(resolve, 2500));
                                    continue;
                                }
                                const data = await res.json();

                                if (data.success && data.queued && data.tracking_id) {
                                    nextItem.trackingId = data.tracking_id;
                                } else if (data.success) {
                                    this.markQueueItemCompleted(nextItem, {
                                        id: nextItem.type === 'series' ? data.series?.id : data.movie?.id,
                                        title: nextItem.type === 'series' ? data.series?.title : data.movie?.title,
                                        url: nextItem.type === 'series' ? data.series?.url : data.movie?.url,
                                        torrents_count: data.torrents_count || 1,
                                        episodes_count: data.episodes_count || 0,
                                    });
                                } else {
                                    nextItem.status = 'error';
                                    nextItem.error = data.message || 'Error al procesar';
                                    if (data.already_imported) {
                                        this.singleFeedback = { message: nextItem.error, success: false };
                                        const visibleCard = this.items.find(i => i.url === nextItem.url);
                                        if (visibleCard) visibleCard.is_imported = true;
                                    }
                                }
                            } catch (e) {
                                nextItem.status = 'error';
                                nextItem.error = 'Error de conexión: ' + e.message;
                            }

                            this.syncQueueUiState();
                            this.saveQueue();
                        }
                    } finally {
                        this.isDispatchingQueue = false;
                        this.syncQueueUiState();
                        this.saveQueue();
                    }

                    this.pollActiveImports();
                },

                markQueueItemCompleted(queueItem, result = {}) {
                    queueItem.status = 'completed';
                    queueItem.resultUrl = result.url || null;
                    if (result.title) queueItem.title = result.title;

                    if (queueItem.type === 'series') this.stats.series++; else this.stats.movies++;
                    this.stats.torrents += (result.torrents_count || 1);

                    const visibleCard = this.items.find(i => i.url === queueItem.url);
                    if (visibleCard) {
                        visibleCard.is_imported = true;
                        visibleCard.existing_id = result.id;
                        if (queueItem.type === 'series' && result.episodes_count) {
                            visibleCard.episodes_count = result.episodes_count;
                        }
                    }
                },

                async pollActiveImports() {
                    if (this.isPollingQueue) return;
                    this.isPollingQueue = true;

                    try {
                        while (true) {
                            const activeItems = this.importQueue.filter(q => q.status === 'processing' && q.trackingId);
                            if (activeItems.length === 0) break;

                            try {
                                const res = await fetch(`${this.apiBase}/mejortorrent/imports`, { headers: { 'Accept': 'application/json' } });
                                if (res.ok) {
                                    const data = await res.json();
                                    if (data.success && Array.isArray(data.items)) {
                                        const byId = new Map(data.items.map(s => [s.id, s]));
                                        for (const q of activeItems) {
                                            const status = byId.get(q.trackingId);
                                            if (!status) {
                                                try {
                                                    const singleRes = await fetch(`${this.apiBase}/mejortorrent/import-status/${encodeURIComponent(q.trackingId)}`, { headers: { 'Accept': 'application/json' } });
                                                    if (singleRes.status === 404) {
                                                        q.status = 'error';
                                                        q.error = 'Importación expirada o finalizada previamente.';
                                                    }
                                                } catch (e) {}
                                                continue;
                                            }
                                            if (status.title) q.title = status.title;

                                            if (status.status === 'completed') {
                                                this.markQueueItemCompleted(q, status.result || {});
                                            } else if (status.status === 'failed') {
                                                q.status = 'error';
                                                q.error = status.message || 'Error al procesar';
                                            }
                                        }
                                    }
                                }
                            } catch (e) {
                                // Reintentar en el siguiente ciclo si hubo un microcorte de red
                            }

                            this.syncQueueUiState();
                            this.saveQueue();

                            if (!this.importQueue.some(q => q.status === 'processing' && q.trackingId)) {
                                break;
                            }

                            await new Promise(resolve => setTimeout(resolve, 3000));
                        }
                    } finally {
                        this.isPollingQueue = false;
                        this.syncQueueUiState();
                        this.saveQueue();
                    }
                },

                // Métodos legacy para retrocompatibilidad
                importCard(item) {
                    this.enqueueCard(item);
                },

                importSingleUrl() {
                    this.enqueueUrl();
                },

                async syncLatestBatch() {
                    if (this.isSyncingBatch) return;
                    this.isSyncingBatch = true;

                    const endpoint = this.contentType === 'series'
                        ? `${this.apiBase}/mejortorrent/sync-series`
                        : `${this.apiBase}/mejortorrent/sync-movies`;

                    try {
                        const res = await fetch(endpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ limit: 9, quality: this.activeQuality })
                        });
                        const data = await res.json();

                        if (data.success && data.queued && data.tracking_id) {
                            const isSeriesBatch = this.contentType === 'series' || this.contentType === 'documentales';
                            this.importQueue.push({
                                id: Date.now() + Math.random(),
                                url: endpoint + '#' + data.tracking_id,
                                title: isSeriesBatch ? 'Auto-Sync Series (Lote)' : 'Auto-Sync Películas (Lote)',
                                imageUrl: null,
                                quality: this.activeQuality,
                                type: isSeriesBatch ? 'series' : 'movie',
                                status: 'processing',
                                trackingId: data.tracking_id,
                                addedAt: Date.now(),
                                error: null,
                                resultUrl: null
                            });
                            this.saveQueue();
                            this.syncQueueUiState();
                            this.pollActiveImports();
                            this.singleFeedback = {
                                message: data.message || 'Sincronización por lote añadida a la cola.',
                                success: true
                            };
                        } else if (data.success) {
                            this.singleFeedback = { message: data.message || 'Sincronización completada.', success: true };
                            this.loadCatalog(this.currentPage);
                        } else {
                            this.singleFeedback = { message: data.message || 'Error en sincronización.', success: false };
                        }
                    } catch (e) {
                        this.singleFeedback = { message: 'Error al sincronizar: ' + e.message, success: false };
                    } finally {
                        this.isSyncingBatch = false;
                    }
                },

                async testConnection() {
                    this.isTestingConnection = true;
                    this.connectionFeedback = null;

                    try {
                        const res = await fetch(`${this.apiBase}/mejortorrent/test-connection`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                            }
                        });
                        const data = await res.json();
                        this.connectionOk = !!data.success;
                        this.connectionFeedback = data.message || (data.success ? 'Conexión correcta.' : 'No se pudo conectar.');
                    } catch (e) {
                        this.connectionOk = false;
                        this.connectionFeedback = 'Error de conexión: ' + e.message;
                    } finally {
                        this.isTestingConnection = false;
                    }
                },

                async saveSettings() {
                    this.isSavingSettings = true;
                    try {
                        const res = await fetch(`${this.apiBase}/mejortorrent/settings`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                mejortorrent_base_url: this.settings.baseUrl,
                                flaresolverr_url: this.settings.flareUrl,
                                mejortorrent_cf_clearance: this.settings.cfClearance,
                                scraper_proxy_mode: this.settings.proxyMode,
                                scraper_proxy_list: this.settings.proxyList,
                                scraper_request_delay_ms: this.settings.requestDelayMs,
                                scraper_max_retries: this.settings.maxRetries,
                                mejortorrent_cron_enabled: this.settings.cronEnabled,
                                mejortorrent_cron_frequency: this.settings.cronFrequency,
                                mejortorrent_cron_type: this.settings.cronType,
                                mejortorrent_cron_movies_limit: this.settings.cronMoviesLimit,
                                mejortorrent_cron_series_limit: this.settings.cronSeriesLimit,
                                mejortorrent_cron_quality: this.settings.cronQuality,
                                cinecalidad_auto_cross: this.settings.cinecalidadAutoCross,
                                cinecalidad_cron_limit: this.settings.cinecalidadCronLimit,
                                mejortorrent_sync_episodes_enabled: this.settings.syncEpisodesEnabled,
                                mejortorrent_sync_episodes_frequency: this.settings.syncEpisodesFrequency,
                                mejortorrent_sync_episodes_limit: this.settings.syncEpisodesLimit,
                                mejortorrent_sync_episodes_tmdb: this.settings.syncEpisodesTmdb
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.showSettingsModal = false;
                            this.cronFeedback = data.message;
                            this.loadCatalog(1);
                        }
                    } catch (e) {
                        alert('Error al guardar ajustes: ' + e.message);
                    } finally {
                        this.isSavingSettings = false;
                    }
                }
            };
        }
    </script>
</x-filament-panels::page>