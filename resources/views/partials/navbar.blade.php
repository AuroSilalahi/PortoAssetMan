<header
    class="bg-white shadow-sm h-16 flex items-center justify-between px-6">

    <button
        @click="sidebarOpen = !sidebarOpen"
        class="text-2xl">

        ☰

    </button>

    <div class="flex items-center gap-4">

        <div class="text-right hidden md:block">

            <div>

                {{ auth()->user()->name }}

            </div>

            <div class="text-sm text-gray-500">

                {{ auth()->user()->email }}

            </div>

        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200">
                Logout
            </button>
        </form>

        <div class="w-10 h-10 rounded-full bg-blue-600 flex items-center justify-center text-white">

            {{ strtoupper(substr(auth()->user()->name,0,1)) }}

        </div>

    </div>

</header>