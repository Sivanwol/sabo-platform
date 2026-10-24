<li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-gray-50 px-3 py-2 text-sm dark:bg-gray-800">
    <div class="flex flex-wrap items-center gap-2">
        <span class="font-medium">#{{ $revision['number'] }}</span>
        <x-filament::badge :color="match ($revision['kind']) { 'publish' => 'success', 'manual' => 'primary', 'restore' => 'warning', default => 'gray' }">
            {{ $revision['label'] }}
        </x-filament::badge>
        @if ($revision['current'])
            <x-filament::badge color="info">{{ __('admin.resources.content_page.current') }}</x-filament::badge>
        @endif
        @if ($revision['created_at'] !== '')
            <span class="text-gray-500">{{ \Illuminate\Support\Carbon::parse($revision['created_at'])->format('d/m/Y H:i') }}</span>
        @endif
        @if ($revision['note'] !== '')
            <span class="text-gray-500">· {{ $revision['note'] }}</span>
        @endif
    </div>
    <div class="flex gap-2">
        @unless ($revision['current'])
            <x-filament::button
                size="sm"
                color="warning"
                wire:click="restoreRevision('{{ $revision['id'] }}')"
                wire:confirm="{{ __('admin.resources.content_page.restore_confirm', ['number' => $revision['number']]) }}"
            >
                {{ __('admin.resources.content_page.restore') }}
            </x-filament::button>
        @endunless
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
