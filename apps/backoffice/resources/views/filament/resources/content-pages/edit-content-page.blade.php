<x-filament-panels::page>
    @php($revisions = collect($this->revisionRows()))

    <div
        x-data="{ mode: 'split' }"
        class="space-y-4"
    >
        <div
            class="flex flex-wrap items-center gap-2"
            role="group"
            aria-label="{{ __('admin.resources.content_page.layout_mode') }}"
        >
            <button
                type="button"
                @click="mode = 'split'"
                :aria-pressed="mode === 'split'"
                class="rounded-full border px-3 py-1.5 text-sm font-medium transition"
                :class="mode === 'split'
                    ? 'border-primary-600 bg-primary-600 text-white'
                    : 'border-gray-300 bg-white text-gray-800 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100'"
            >
                {{ __('admin.resources.content_page.layout_split') }}
            </button>
            <button
                type="button"
                @click="mode = 'editor'"
                :aria-pressed="mode === 'editor'"
                class="rounded-full border px-3 py-1.5 text-sm font-medium transition"
                :class="mode === 'editor'
                    ? 'border-primary-600 bg-primary-600 text-white'
                    : 'border-gray-300 bg-white text-gray-800 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100'"
            >
                {{ __('admin.resources.content_page.layout_editor') }}
            </button>
            <button
                type="button"
                @click="mode = 'settings'"
                :aria-pressed="mode === 'settings'"
                class="rounded-full border px-3 py-1.5 text-sm font-medium transition"
                :class="mode === 'settings'
                    ? 'border-primary-600 bg-primary-600 text-white'
                    : 'border-gray-300 bg-white text-gray-800 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100'"
            >
                {{ __('admin.resources.content_page.layout_settings') }}
            </button>
            <button
                type="button"
                x-show="mode !== 'split'"
                x-cloak
                @click="mode = 'split'"
                class="rounded-full border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-800 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
            >
                {{ __('admin.resources.content_page.layout_exit') }}
            </button>
        </div>

        <div
            class="grid items-start gap-6"
            :class="{
                'lg:grid-cols-[22rem_minmax(0,1fr)]': mode === 'split',
                'grid-cols-1': mode !== 'split',
            }"
        >
            <aside
                x-show="mode === 'split' || mode === 'settings'"
                x-cloak
                class="space-y-3"
                :class="mode === 'settings'
                    ? 'w-full max-w-4xl'
                    : 'lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto'"
            >
                {{ $this->form }}

                <x-filament::button wire:click="save" class="w-full">
                    {{ __('admin.resources.content_page.save_settings') }}
                </x-filament::button>
            </aside>

            <div
                x-show="mode === 'split' || mode === 'editor'"
                x-cloak
                class="min-w-0 space-y-6"
                :class="mode === 'editor' ? 'fixed inset-0 z-40 flex flex-col bg-white p-4 dark:bg-gray-950' : ''"
            >
                <div
                    x-show="mode === 'editor'"
                    x-cloak
                    class="flex shrink-0 items-center justify-between gap-3 border-b border-gray-200 pb-3 dark:border-gray-700"
                >
                    <button
                        type="button"
                        @click="mode = 'split'"
                        class="rounded-full border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-800 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                    >
                        {{ __('admin.resources.content_page.layout_exit') }}
                    </button>
                </div>

                <div
                    id="content-page-editor-root"
                    wire:ignore
                    data-livewire-id="{{ $this->getId() }}"
                    data-payload='@json($this->editorPayload())'
                    class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700"
                    :class="mode === 'editor'
                        ? 'min-h-0 flex-1'
                        : 'min-h-[min(780px,calc(100vh-12rem))] h-[calc(100vh-12rem)]'"
                ></div>

                <section
                    x-show="mode === 'split'"
                    x-cloak
                    class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900"
                >
                    <h3 class="mb-3 text-lg font-semibold">{{ __('admin.resources.content_page.history') }}</h3>
                    <ul class="space-y-2">
                        @foreach ($revisions->where('older', false) as $revision)
                            @include('filament.resources.content-pages.revision-row')
                        @endforeach
                    </ul>

                    @if (($older = $revisions->where('older', true))->isNotEmpty())
                        <details class="mt-3">
                            <summary class="cursor-pointer text-sm text-gray-600 dark:text-gray-300">
                                {{ __('admin.resources.content_page.older_autosaves', ['count' => $older->count()]) }}
                            </summary>
                            <ul class="mt-2 space-y-2">
                                @foreach ($older as $revision)
                                    @include('filament.resources.content-pages.revision-row')
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </section>
            </div>
        </div>
    </div>

    @vite(['resources/js/content-page-editor.tsx'])
</x-filament-panels::page>
