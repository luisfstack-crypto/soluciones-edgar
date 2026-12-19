<div wire:poll.30s="refreshAnnouncements">
    @if($announcements->isNotEmpty())
        @php
            $categoryStyles = [
                'outage' => ['bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200', 'heroicon-o-exclamation-triangle'],
                'delay' => ['bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200', 'heroicon-o-clock'],
                'maintenance' => ['bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-gray-200', 'heroicon-o-wrench-screwdriver'],
                'info' => ['bg-blue-100 text-blue-900 dark:bg-blue-950 dark:text-blue-200', 'heroicon-o-information-circle'],
            ];
            $highestCategory = $announcements->first()->category;
            $shortLabels = ['outage' => 'Problema', 'delay' => 'Demora', 'maintenance' => 'Mant.', 'info' => 'Info'];
        @endphp
        <div
            x-data="{
                activeIndex: 0,
                get count() { return Number(this.$root.dataset.announcementCount) },
                paused: false,
                timer: null,
                checked: $wire.entangle('confirmed'),
                get mandatory() { return $wire.pendingHashes.length > 0 },
                init() {
                    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        this.timer = setInterval(() => {
                            if (this.activeIndex >= this.count) this.activeIndex = 0;
                            if (this.count > 1 && !this.paused && !this.$refs.dialog.open) this.next();
                        }, 5000);
                    }
                },
                destroy() { clearInterval(this.timer) },
                next() { this.activeIndex = (this.activeIndex + 1) % this.count },
                previous() { this.activeIndex = (this.activeIndex - 1 + this.count) % this.count },
                openModal() {
                    if (!this.$refs.dialog.open) this.$refs.dialog.showModal();
                },
                closeModal() {
                    if (!this.mandatory && this.$refs.dialog.open) this.$refs.dialog.close();
                }
            }"
            x-on:announcements-acknowledged.window="closeModal()"
            x-effect="if (mandatory) $nextTick(() => openModal())"
            data-announcement-count="{{ $announcements->count() }}"
        >
            <div
                class="se-announcement-bar mb-2 flex h-11 items-center gap-1 rounded-lg border border-gray-200 bg-white px-2 text-gray-900 shadow-sm dark:border-white/10 dark:bg-gray-900 dark:text-gray-100 sm:gap-2"
                x-on:mouseenter="paused = true"
                x-on:mouseleave="paused = false"
                x-on:focusin="paused = true"
                x-on:focusout="paused = false"
                aria-label="Anuncios"
            >
                <span class="flex shrink-0 items-center gap-1 rounded-md px-2 py-1 text-[13px] font-semibold {{ $categoryStyles[$highestCategory][0] }}" title="{{ \App\Models\Banner::CATEGORIES[$highestCategory] }}">
                    <x-dynamic-component :component="$categoryStyles[$highestCategory][1]" class="h-5 w-5 shrink-0" aria-hidden="true" />
                    <span class="hidden sm:inline">{{ \App\Models\Banner::CATEGORIES[$highestCategory] }}</span>
                    <span class="sm:hidden">{{ $shortLabels[$highestCategory] }}</span>
                </span>
                <div class="relative h-full min-w-0 flex-1">
                    @foreach($announcements as $index => $announcement)
                        <div
                            wire:key="announcement-bar-{{ $announcement->id }}"
                            x-show="activeIndex === {{ $index }}"
                            @if($index !== 0) style="display: none" @endif
                            x-transition:enter="transition-opacity duration-200 motion-reduce:transition-none"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            class="absolute inset-0 flex min-w-0 items-center gap-2"
                        >
                            <span class="min-w-0 truncate text-sm font-semibold">{{ $announcement->title }}</span>
                        </div>
                    @endforeach
                </div>

                @if($announcements->count() > 1)
                    <button type="button" x-on:click="previous()" aria-label="Anuncio anterior" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md text-gray-700 transition-colors duration-150 motion-reduce:transition-none hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/10">
                        <x-heroicon-o-chevron-left class="h-5 w-5" />
                    </button>
                    <span class="shrink-0 text-[13px] tabular-nums" x-text="(activeIndex + 1) + '/' + count"></span>
                    <button type="button" x-on:click="next()" aria-label="Siguiente anuncio" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md text-gray-700 transition-colors duration-150 motion-reduce:transition-none hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/10">
                        <x-heroicon-o-chevron-right class="h-5 w-5" />
                    </button>
                @endif
                <button type="button" x-on:click="openModal()" class="min-h-10 shrink-0 rounded-md px-2 text-[13px] font-semibold text-primary-800 transition-colors duration-150 motion-reduce:transition-none hover:bg-gray-100 dark:text-primary-300 dark:hover:bg-white/10">
                    Anuncios
                </button>
            </div>

            <dialog
                wire:ignore.self
                x-ref="dialog"
                x-on:cancel.prevent="closeModal()"
                x-on:click.self="closeModal()"
                aria-labelledby="announcements-modal-title"
                aria-describedby="announcements-modal-description"
                class="se-announcement-dialog m-auto max-w-2xl overflow-hidden rounded-xl border border-gray-200 bg-white p-0 text-gray-950 shadow-2xl dark:border-white/10 dark:bg-gray-900 dark:text-white"
                style="width: min(42rem, calc(100% - 2rem)); max-height: min(90dvh, 48rem);"
            >
                <div class="flex min-h-0 flex-col" style="max-height: min(90dvh, 48rem);">
                    <header class="sticky top-0 flex shrink-0 items-start justify-between gap-2 border-b border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900 sm:p-5">
                        <div class="min-w-0">
                            <h2 id="announcements-modal-title" class="text-lg font-semibold">Anuncios vigentes</h2>
                            <p id="announcements-modal-description" class="mt-1 text-sm leading-relaxed text-gray-700 dark:text-gray-200">
                                Lee estos avisos antes de continuar. Aquí publicamos problemas, demoras y mantenimientos en los servicios para que evites retrasos o cargos inesperados en tus trámites.
                            </p>
                            <p class="mt-2 text-[13px] font-medium text-gray-700 dark:text-gray-200">{{ $announcements->count() }} avisos vigentes</p>
                        </div>
                        <button
                            type="button"
                            x-show="!mandatory"
                            x-cloak
                            x-on:click="closeModal()"
                            aria-label="Cerrar anuncios"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md text-gray-700 transition-colors duration-150 motion-reduce:transition-none hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/10"
                        >
                            <x-heroicon-o-x-mark class="h-5 w-5" />
                        </button>
                    </header>

                    <div class="min-h-0 flex-1 space-y-5 overflow-y-auto overflow-x-hidden overscroll-contain p-4 sm:p-5" tabindex="0" autofocus aria-label="Lista de avisos">
                        @foreach($announcements->groupBy('category') as $category => $notices)
                            <section wire:key="announcement-category-{{ $category }}" class="min-w-0 space-y-2">
                                <h3 class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold {{ $categoryStyles[$category][0] }}">
                                    <x-dynamic-component :component="$categoryStyles[$category][1]" class="h-5 w-5 shrink-0" aria-hidden="true" />
                                    <span>{{ \App\Models\Banner::CATEGORIES[$category] }}</span>
                                    <span class="ml-auto tabular-nums">{{ $notices->count() }}</span>
                                </h3>
                                @foreach($notices as $announcement)
                                    <article wire:key="announcement-{{ $announcement->id }}" class="min-w-0 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-white/10 dark:bg-gray-800 sm:p-4">
                                        <h4 class="break-words text-base font-semibold">{{ $announcement->title }}</h4>
                                        @if($announcement->updated_at)
                                            <time class="mt-1 block text-[13px] text-gray-700 dark:text-gray-200" datetime="{{ $announcement->updated_at->toIso8601String() }}">
                                                {{ $announcement->updated_at->format('d/m/Y, H:i') }}
                                            </time>
                                        @endif
                                        <div class="prose prose-sm mt-2 max-w-none break-words text-gray-800 dark:prose-invert dark:text-gray-100" style="overflow-wrap: anywhere;">
                                            {!! str($announcement->content)->sanitizeHtml() !!}
                                        </div>
                                    </article>
                                @endforeach
                            </section>
                        @endforeach
                    </div>

                    <footer class="sticky bottom-0 shrink-0 border-t border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900 sm:p-5">
                        <form wire:submit="acknowledge" x-show="mandatory" x-cloak class="space-y-3">
                            <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-lg border border-gray-300 p-3 text-sm font-medium dark:border-gray-600">
                                <input type="checkbox" x-model="checked" required wire:loading.attr="disabled" wire:target="acknowledge" class="h-5 w-5 shrink-0 rounded border-gray-500 text-primary-700 focus:ring-primary-600 dark:border-gray-500">
                                <span>Confirmo que leí y entendí los avisos vigentes sobre los servicios</span>
                            </label>
                            @error('confirmed')
                                <p role="alert" class="text-sm font-medium text-red-800 dark:text-red-200">{{ $message }}</p>
                            @enderror
                            <button type="submit" disabled x-bind:disabled="!checked" wire:loading.attr="disabled" wire:target="acknowledge" class="flex min-h-12 w-full items-center justify-center rounded-lg bg-primary-800 px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-700 dark:disabled:bg-gray-700 dark:disabled:text-gray-200">
                                <span wire:loading.remove wire:target="acknowledge">Continuar</span>
                                <span wire:loading wire:target="acknowledge">Guardando confirmación...</span>
                            </button>
                        </form>
                        <button type="button" x-show="!mandatory" x-cloak x-on:click="closeModal()" class="min-h-12 w-full rounded-lg bg-primary-800 px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none">
                            Cerrar
                        </button>
                    </footer>
                </div>
            </dialog>
        </div>
        <style>
            .se-announcement-dialog::backdrop { background: rgb(0 0 0 / 65%); }
            .se-announcement-dialog img { max-width: 100%; height: auto; }
            .se-announcement-dialog pre { white-space: pre-wrap; overflow-wrap: anywhere; }
            .se-announcement-dialog table { width: 100%; table-layout: fixed; overflow-wrap: anywhere; }
            .se-announcement-dialog iframe { max-width: 100%; }
            html:has(.se-announcement-dialog[open]) { overflow: hidden; }
        </style>
    @endif
</div>
