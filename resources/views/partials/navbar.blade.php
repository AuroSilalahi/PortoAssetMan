<header
    class="bg-white shadow-sm h-16 flex items-center justify-between px-6">

    <button
        @click="sidebarOpen = !sidebarOpen"
        class="text-2xl">

        ☰

    </button>

    <div class="flex items-center gap-4">

        <div class="text-right">

            <div>

                {{ auth()->user()->name }}

            </div>

            <div class="text-sm text-gray-500">

                {{ auth()->user()->email }}

            </div>

        </div>

        <div
            class="w-10 h-10 rounded-full bg-blue-600 flex items-center justify-center text-white">

            {{ strtoupper(substr(auth()->user()->name,0,1)) }}

        </div>

    </div>

</header>