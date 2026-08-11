<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">

    @isset($title)
        <p class="text-sm text-gray-500">
            {{ $title }}
        </p>
    @endisset

    <div class="mt-2">

        {{ $slot }}

    </div>

</div>