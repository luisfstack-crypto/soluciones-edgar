@php
    $announcements = \App\Models\Banner::where('is_active', true)->orderBy('sort_order', 'asc')->get();
    $latestAnnouncementHash = hash('sha256', $announcements->toJson());
@endphp

@if($announcements->isNotEmpty())
    <div
        x-data="{
            latestAnnouncementHash: @js($latestAnnouncementHash),
            openModal: !sessionStorage.getItem('announcements_seen_' + @js($latestAnnouncementHash)),
            activeIndex: 0,
            isPaused: false,
            rotationTimer: null,
            announcementCount: {{ $announcements->count() }},
            init() {
                if (this.announcementCount > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    this.rotationTimer = setInterval(() => {
                        if (!this.isPaused) {
                            this.nextAnnouncement();
                        }
                    }, 5000);
                }
            },
            destroy() {
                clearInterval(this.rotationTimer);
            },
            nextAnnouncement() {
                this.activeIndex = (this.activeIndex + 1) % this.announcementCount;
            },
            previousAnnouncement() {
                this.activeIndex = (this.activeIndex - 1 + this.announcementCount) % this.announcementCount;
            },
            closeModal() {
                this.openModal = false;
                sessionStorage.setItem('announcements_seen_' + this.latestAnnouncementHash, 'true');
            }
        }"
        x-on:keydown.escape.window="if (openModal) closeModal()"
    >
        <div
            class="se-announcement-bar mb-2 flex h-11 max-h-11 items-center gap-1 overflow-hidden rounded-lg border border-gray-200 bg-white px-2 text-gray-700 shadow-sm dark:border-white/10 dark:bg-gray-900 dark:text-gray-200 sm:gap-3 sm:px-3"
            x-on:mouseenter="isPaused = true"
            x-on:mouseleave="isPaused = false"
            x-on:focusin="isPaused = true"
            x-on:focusout="isPaused = false"
            aria-label="Anuncios"
        >
            <div class="relative h-full min-w-0 flex-1">
                @foreach($announcements as $index => $announcement)
                    @php
                        $summary = \Illuminate\Support\Str::limit(
                            trim(html_entity_decode(strip_tags($announcement->content), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
                            140
                        );
                        $iconColor = match($announcement->type) {
                            'warning' => 'text-amber-500',
                            'danger' => 'text-red-500',
                            'success' => 'text-green-500',
                            default => 'text-blue-500',
                        };
                    @endphp
                    <div
                        x-show="activeIndex === {{ $index }}"
                        x-transition:enter="[transition-property:opacity,transform] duration-200 ease-out motion-reduce:transition-none"
                        x-transition:enter-start="translate-y-1 opacity-0 motion-reduce:transform-none"
                        x-transition:enter-end="translate-y-0 opacity-100 motion-reduce:transform-none"
                        x-transition:leave="[transition-property:opacity,transform] duration-200 ease-in motion-reduce:transition-none"
                        x-transition:leave-start="translate-y-0 opacity-100 motion-reduce:transform-none"
                        x-transition:leave-end="-translate-y-1 opacity-0 motion-reduce:transform-none"
                        class="absolute inset-0 flex min-w-0 items-center gap-2 sm:gap-3"
                    >
                        <svg class="h-5 w-5 shrink-0 {{ $iconColor }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            @if($announcement->type === 'warning' || $announcement->type === 'danger')
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            @else
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            @endif
                        </svg>
                        <p class="min-w-0 truncate text-sm">
                            <span class="font-semibold">{{ $announcement->title }}</span>
                            <span class="hidden lg:inline"> — {{ $summary }}</span>
                        </p>
                    </div>
                @endforeach
            </div>

            @if($announcements->count() > 1)
                <div class="flex shrink-0 items-center gap-1">
                    <button
                        type="button"
                        x-on:click="previousAnnouncement()"
                        class="inline-flex min-h-10 min-w-10 items-center justify-center rounded text-gray-500 transition-colors duration-150 motion-reduce:transition-none [@media(hover:hover)]:hover:bg-gray-100 [@media(hover:hover)]:hover:text-gray-900 dark:[@media(hover:hover)]:hover:bg-white/10 dark:[@media(hover:hover)]:hover:text-white"
                        aria-label="Anuncio anterior"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 19-7-7 7-7" />
                        </svg>
                    </button>
                    <span class="text-xs font-mono font-semibold tabular-nums text-gray-700 dark:text-gray-200" x-text="`${activeIndex + 1}/{{ $announcements->count() }}`"></span>
                    <button
                        type="button"
                        x-on:click="nextAnnouncement()"
                        class="inline-flex min-h-10 min-w-10 items-center justify-center rounded text-gray-500 transition-colors duration-150 motion-reduce:transition-none [@media(hover:hover)]:hover:bg-gray-100 [@media(hover:hover)]:hover:text-gray-900 dark:[@media(hover:hover)]:hover:bg-white/10 dark:[@media(hover:hover)]:hover:text-white"
                        aria-label="Siguiente anuncio"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
                        </svg>
                    </button>
                </div>
            @endif

            <button
                type="button"
                x-on:click="openModal = true"
                aria-label="Ver todos los anuncios ({{ $announcements->count() }})"
                class="inline-flex min-h-10 min-w-10 shrink-0 items-center justify-center rounded-md px-2 text-[13px] font-semibold text-primary-700 transition-colors duration-150 motion-reduce:transition-none [@media(hover:hover)]:hover:bg-primary-50 dark:text-primary-400 dark:[@media(hover:hover)]:hover:bg-primary-400/10 sm:text-sm"
            >
                <span class="sm:hidden">Ver</span>
                <span class="hidden sm:inline">Ver todos ({{ $announcements->count() }})</span>
            </button>
        </div>

        <div
            x-cloak
            x-show="openModal"
            x-transition:enter="transition-opacity duration-200 ease-out motion-reduce:transition-none"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity duration-150 ease-in motion-reduce:transition-none"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/60 p-4 backdrop-blur-sm sm:p-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="announcements-modal-title"
            x-on:click.self="closeModal()"
        >
            <section
                x-show="openModal"
                x-transition:enter="[transition-property:opacity,transform] duration-200 ease-out motion-reduce:transition-none"
                x-transition:enter-start="translate-y-3 scale-95 opacity-0 motion-reduce:transform-none"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100 motion-reduce:transform-none"
                x-transition:leave="[transition-property:opacity,transform] duration-150 ease-in motion-reduce:transition-none"
                x-transition:leave-start="translate-y-0 scale-100 opacity-100 motion-reduce:transform-none"
                x-transition:leave-end="translate-y-3 scale-95 opacity-0 motion-reduce:transform-none"
                class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-2xl ring-1 ring-gray-950/10 dark:bg-gray-900 dark:ring-white/10"
            >
                <header class="flex items-start justify-between gap-4 border-b border-gray-200 p-5 dark:border-white/10 sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-400">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 1 1-3.52 0V5.882a1.76 1.76 0 1 1 3.52 0ZM15 12a3 3 0 0 1 0-6m0 12a3 3 0 0 0 0-6m3 3a6 6 0 0 1 0-12m0 18a6 6 0 0 0 0-12" />
                            </svg>
                        </span>
                        <div>
                            <h2 id="announcements-modal-title" class="text-lg font-semibold text-gray-950 dark:text-white">Anuncios</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $announcements->count() }} comunicados activos</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        x-on:click="closeModal()"
                        class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg text-gray-500 transition-colors duration-150 motion-reduce:transition-none [@media(hover:hover)]:hover:bg-gray-100 [@media(hover:hover)]:hover:text-gray-900 dark:[@media(hover:hover)]:hover:bg-white/10 dark:[@media(hover:hover)]:hover:text-white"
                        aria-label="Cerrar anuncios"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </header>

                <div class="max-h-[60vh] space-y-3 overflow-y-auto p-5 sm:p-6">
                    @foreach($announcements as $announcement)
                        @php
                            [$badgeLabel, $badgeClass] = match($announcement->type) {
                                'warning' => ['Advertencia', 'bg-amber-100 text-amber-800 dark:bg-amber-400/10 dark:text-amber-300'],
                                'danger' => ['Crítico', 'bg-red-100 text-red-800 dark:bg-red-400/10 dark:text-red-300'],
                                'success' => ['Positivo', 'bg-green-100 text-green-800 dark:bg-green-400/10 dark:text-green-300'],
                                default => ['Informativo', 'bg-blue-100 text-blue-800 dark:bg-blue-400/10 dark:text-blue-300'],
                            };
                        @endphp
                        <article class="rounded-lg border border-gray-200 bg-gray-50/70 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h3 class="font-semibold text-gray-950 dark:text-white">{{ $announcement->title }}</h3>
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $badgeClass }}">{{ $badgeLabel }}</span>
                            </div>
                            <time class="mt-1 block text-xs text-gray-500 dark:text-gray-400" datetime="{{ $announcement->created_at->toIso8601String() }}">
                                {{ $announcement->created_at->format('d/m/Y, H:i') }}
                            </time>
                            <div class="prose prose-sm mt-3 max-w-none break-words text-gray-700 dark:prose-invert dark:text-gray-300">
                                {!! $announcement->content !!}
                            </div>
                        </article>
                    @endforeach
                </div>

                <footer class="border-t border-gray-200 p-5 dark:border-white/10 sm:p-6">
                    <button
                        type="button"
                        x-on:click="closeModal()"
                        class="w-full min-h-12 rounded-lg bg-primary-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors duration-150 motion-reduce:transition-none [@media(hover:hover)]:hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-600 focus:ring-offset-2 dark:focus:ring-offset-gray-900"
                    >
                        Entendido
                    </button>
                </footer>
            </section>
        </div>
    </div>
@endif
