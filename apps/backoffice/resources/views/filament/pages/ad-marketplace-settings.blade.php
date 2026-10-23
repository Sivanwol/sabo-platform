<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        @if ($this->canWrite())
            <x-filament::button type="submit">
                {{ __('admin.actions.save') }}
            </x-filament::button>
        @endif
    </form>

    @if ($simulation)
        <x-filament::section :heading="__('admin.pages.pricing_formula.simulation_result_title')">
            <dl class="grid grid-cols-2 gap-2 text-sm">
                @foreach ($simulation['components'] as $component => $credits)
                    <dt>{{ \App\Filament\Pages\AdPricing\AdMarketplaceSettings::COMPONENTS[$component] ?? $component }}</dt>
                    <dd>{{ $credits }}</dd>
                @endforeach
                <dt class="font-semibold">{{ __('admin.fields.total') }}</dt>
                <dd class="font-semibold">{{ $simulation['total'] }} ({{ number_format($simulation['total_ils'], 2) }} ₪)</dd>
            </dl>
        </x-filament::section>
    @endif
</x-filament-panels::page>
