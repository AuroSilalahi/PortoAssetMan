@php
    $menu = [
        [
            'title' => 'Dashboard',
            'route' => 'dashboard',
            'icon' => '🏠',
        ],
        [
            'title' => 'Assets',
            'route' => 'asset.index',
            'icon' => '📦',
        ],
        [
            'title' => 'Tenants',
            'route' => 'tenant.index',
            'icon' => '👤',
        ],
    ];
@endphp

<div :class="sidebarOpen ? 'w-64' : 'w-20'" class="bg-slate-900 text-white duration-300 flex flex-col">

    <div class="p-5 flex justify-between items-center">

        <div x-show="sidebarOpen">

            <h1 class="font-bold text-xl">

                PORTO

            </h1>

            <p class="text-xs text-gray-400">

                Asset Management

            </p>

        </div>

        <!-- <button @click="sidebarOpen = !sidebarOpen">
            ☰

        </button> -->

    </div>

    <!-- <nav class="mt-6 flex-1">

        <a href="#" class="block px-5 py-3 hover:bg-slate-800">

            🏠

            <span x-show="sidebarOpen">

                Dashboard

            </span>

        </a>

    </nav> -->
    <nav class="mt-6 flex-1">

        @foreach($menu as $item)

            <a href="{{ route($item['route']) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-slate-800
                    {{ request()->routeIs($item['route']) ? 'bg-slate-800 border-r-4 border-blue-500' : '' }}">

                <span class="text-lg">
                    {{ $item['icon'] }}
                </span>

                <span x-show="sidebarOpen">
                    {{ $item['title'] }}
                </span>

            </a>

        @endforeach

    </nav>

    <div class="border-t border-slate-700 p-5">

        <div x-show="sidebarOpen">

            <div class="font-semibold">

                {{ auth()->user()->name }}

            </div>

            <div class="text-sm text-gray-400">

                {{ auth()->user()->isAdmin() ? 'Admin' : 'Staff' }}

            </div>

        </div>

    </div>

</div>