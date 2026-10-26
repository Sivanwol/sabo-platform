<x-filament-panels::page>
    @php($revisions = collect($this->revisionRows()))

    <div class="space-y-6">
        <aside class="space-y-3">
            {{ $this->form }}

            <x-filament::button wire:click="save" class="w-full sm:w-auto">
                {{ __('admin.resources.content_page.save_settings') }}
            </x-filament::button>
        </aside>

        <div
            id="content-page-editor-root"
            wire:ignore
            data-livewire-id="{{ $this->getId() }}"
            data-payload='@json($this->editorPayload())'
            class="min-h-[min(780px,calc(100vh-12rem))] h-[calc(100vh-12rem)] overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700"
        ></div>

        <section class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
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

    @vite(['resources/js/content-page-editor.tsx'])
</x-filament-panels::page>
