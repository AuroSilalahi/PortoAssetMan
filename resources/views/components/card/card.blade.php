@props([
    'title' => null,
    'value' => null,
    'color' => 'blue',
])

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">

    @isset($title)
        <p class="text-sm text-gray-500">
            {{ $title }}
        </p>
    @endisset

    <div class="mt-2">
        @isset($value)
            <p class="text-3xl font-semibold text-slate-900">
                {{ $value }}
            </p>
        @endisset

        {{ $slot }}
    </div>

</div>