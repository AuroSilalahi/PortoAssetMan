@props([
    'title',
    'description' => '',

])

<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">

    <div>

        <h1 class="text-2xl font-bold text-gray-800">
            {{ $title }}
        </h1>

        @if($description)

            <p class="text-gray-500 mt-1">
                {{ $description }}
            </p>

        @endif

    </div>

    @if(isset($slot) && trim($slot) !== '')
        <div>
            {{ $slot }}
        </div>
    @endif

</div>