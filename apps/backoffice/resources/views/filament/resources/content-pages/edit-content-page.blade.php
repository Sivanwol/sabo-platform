<x-filament-panels::page>
    <div class="space-y-6">
        {{ $this->form }}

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
                @foreach ($this->revisionRows() as $revision)
                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-gray-50 px-3 py-2 text-sm dark:bg-gray-800">
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-1">
                                <input type="radio" name="compare-left" wire:model.live="compareLeftId" value="{{ $revision['id'] }}">
                                <span>א</span>
                            </label>
                            <label class="inline-flex items-center gap-1">
                                <input type="radio" name="compare-right" wire:model.live="compareRightId" value="{{ $revision['id'] }}">
                                <span>ב</span>
                            </label>
                            <div>
                                <span class="font-medium">{{ $revision['label'] }}</span>
                                @if ($revision['created_at'] !== '')
                                    <span class="text-gray-500"> · {{ \Illuminate\Support\Carbon::parse($revision['created_at'])->format('d/m/Y H:i') }}</span>
                                @endif
                                @if ($revision['note'] !== '')
                                    <span class="text-gray-500"> · {{ $revision['note'] }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <x-filament::button
                                size="sm"
                                color="warning"
                                wire:click="restoreRevision('{{ $revision['id'] }}')"
                                wire:confirm="{{ __('admin.resources.content_page.restore') }}?"
                            >
                                {{ __('admin.resources.content_page.restore') }}
                            </x-filament::button>
                            @if ($revision['kind'] === 'publish')
                                <x-filament::button
                                    size="sm"
                                    color="success"
                                    wire:click="republishRevision('{{ $revision['id'] }}')"
                                    wire:confirm="{{ __('admin.resources.content_page.republish') }}?"
                                >
                                    {{ __('admin.resources.content_page.republish') }}
                                </x-filament::button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            @php($compare = $this->compareSelected())
            @if ($compare['left'] && $compare['right'])
                <div class="mt-6 space-y-4 rounded-xl border border-dashed border-gray-300 p-4 dark:border-gray-600">
                    <h4 class="font-semibold">{{ __('admin.fields.compare_revisions') }} · #{{ $compare['left']['number'] }} ↔ #{{ $compare['right']['number'] }}</h4>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <p class="mb-1 text-sm font-medium">א · {{ $compare['left']['title'] }}</p>
                            <p class="text-xs text-gray-500">/{{ $compare['left']['slug'] }}</p>
                        </div>
                        <div>
                            <p class="mb-1 text-sm font-medium">ב · {{ $compare['right']['title'] }}</p>
                            <p class="text-xs text-gray-500">/{{ $compare['right']['slug'] }}</p>
                        </div>
                    </div>

                    @if ($compare['seo'] !== [])
                        <div>
                            <p class="mb-2 text-sm font-semibold">קידום אתר</p>
                            <ul class="space-y-1 text-sm">
                                @foreach ($compare['seo'] as $row)
                                    <li class="rounded bg-amber-50 px-2 py-1 dark:bg-amber-950/40">
                                        <span class="font-medium">{{ $row['field'] }}</span>:
                                        <span class="text-red-600">{{ is_scalar($row['left']) || $row['left'] === null ? (string) $row['left'] : json_encode($row['left']) }}</span>
                                        →
                                        <span class="text-emerald-700">{{ is_scalar($row['right']) || $row['right'] === null ? (string) $row['right'] : json_encode($row['right']) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div>
                        <p class="mb-2 text-sm font-semibold">בלוקים</p>
                        <ul class="space-y-1 text-sm">
                            @foreach ($compare['blocks'] as $block)
                                <li @class([
                                    'rounded px-2 py-1',
                                    'bg-emerald-50 dark:bg-emerald-950/30' => $block['status'] === 'added',
                                    'bg-red-50 dark:bg-red-950/30' => $block['status'] === 'removed',
                                    'bg-amber-50 dark:bg-amber-950/30' => $block['status'] === 'changed',
                                    'bg-gray-50 dark:bg-gray-800' => $block['status'] === 'same',
                                ])>
                                    #{{ $block['index'] }} · {{ ['added' => 'נוסף', 'removed' => 'הוסר', 'changed' => 'שונה', 'same' => 'ללא שינוי'][$block['status']] }} ·
                                    {{ $block['left'] ?? '—' }} → {{ $block['right'] ?? '—' }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </section>
    </div>

    @vite(['resources/js/content-page-editor.tsx'])
</x-filament-panels::page>
