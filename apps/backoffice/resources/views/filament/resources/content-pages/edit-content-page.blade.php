<x-filament-panels::page>
    @php($revisions = collect($this->revisionRows()))

    <div class="grid items-start gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
        <aside class="space-y-3 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto">
            {{ $this->form }}

            <x-filament::button wire:click="save" class="w-full">
                {{ __('admin.resources.content_page.save_settings') }}
            </x-filament::button>
        </aside>

        <div class="min-w-0 space-y-6">
            <div
                id="content-page-editor-root"
                wire:ignore
                data-livewire-id="{{ $this->getId() }}"
                data-payload='@json($this->editorPayload())'
                class="min-h-[780px] overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700"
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
    </div>

    @vite(['resources/js/content-page-editor.tsx'])
</x-filament-panels::page>
