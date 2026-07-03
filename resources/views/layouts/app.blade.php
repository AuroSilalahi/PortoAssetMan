<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Porto Asset Management')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body x-data="{ sidebarOpen: true }" class="bg-slate-100">
    @stack('scripts')
    <div class="flex h-screen">

        @include('partials.sidebar')

        <div class="flex flex-col flex-1 overflow-hidden">

            @include('partials.navbar')

            <main class="flex-1 overflow-y-auto p-6">

                @include('partials.flash')

                @yield('content')

            </main>

        </div>

    </div>

</body>

</html>