@php
    $isUrl = preg_match('#^https://#', $ogImage) === 1;
    $shownTitle = \Illuminate\Support\Str::limit($title, 60, '…');
    $shownDescription = \Illuminate\Support\Str::limit($description, 160, '…');
@endphp

<div class="space-y-4" dir="rtl">
    <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
        <p class="mb-2 text-xs font-semibold text-gray-500">תוצאת גוגל</p>
        <p class="truncate text-xs text-gray-600 dark:text-gray-400" dir="ltr">{{ $host }}/{{ $slug }}</p>
        <p class="text-lg leading-snug text-blue-700 dark:text-blue-400">{{ $shownTitle !== '' ? $shownTitle : '—' }}</p>
        <p class="text-sm text-gray-600 dark:text-gray-300">{{ $shownDescription !== '' ? $shownDescription : 'אין תיאור' }}</p>
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
        <p class="p-3 pb-2 text-xs font-semibold text-gray-500">שיתוף ברשתות</p>
        @if ($isUrl)
            <img src="{{ $ogImage }}" alt="" class="aspect-[1.91/1] w-full object-cover">
        @else
            <div class="flex aspect-[1.91/1] w-full items-center justify-center bg-gray-100 text-xs text-gray-500 dark:bg-gray-800">
                {{ $ogImage === '' ? 'אין תמונה לשיתוף' : 'התמונה תוצג באתר החי' }}
            </div>
        @endif
        <div class="space-y-0.5 p-3">
            <p class="text-xs uppercase text-gray-500" dir="ltr">{{ $host }}</p>
            <p class="font-semibold">{{ \Illuminate\Support\Str::limit($ogTitle, 70, '…') }}</p>
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ \Illuminate\Support\Str::limit($ogDescription, 120, '…') }}</p>
        </div>
    </div>
</div>
