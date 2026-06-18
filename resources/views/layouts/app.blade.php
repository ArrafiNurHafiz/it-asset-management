<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    </head>
    <body class="font-sans antialiased">
        <div x-data="{ sidebarOpen: localStorage.getItem('sidebarOpen') !== 'false' }" class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            @auth
                <div class="flex pt-16">
                    {{-- Desktop sidebar --}}
                    <aside x-show="sidebarOpen"
                           class="w-64 bg-white border-r border-gray-200 overflow-y-auto shrink-0 hidden md:block"
                           style="height: calc(100vh - 4rem); position: sticky; top: 4rem;">
                        @include('layouts.sidebar')
                    </aside>

                    {{-- Mobile sidebar overlay --}}
                    <div x-show="sidebarOpen"
                         class="fixed inset-0 z-50 md:hidden"
                         style="display: none;">
                        <div @click="sidebarOpen = false" class="absolute inset-0 bg-black/50"></div>
                        <aside class="absolute left-0 top-0 bottom-0 w-64 bg-white border-r border-gray-200 overflow-y-auto pt-16"
                               x-transition:enter="transform transition ease-out duration-300"
                               x-transition:enter-start="-translate-x-full"
                               x-transition:enter-end="translate-x-0"
                               x-transition:leave="transform transition ease-in duration-300"
                               x-transition:leave-start="translate-x-0"
                               x-transition:leave-end="-translate-x-full">
                            @include('layouts.sidebar')
                        </aside>
                    </div>

                    {{-- Content area --}}
                    <div class="flex-1 min-w-0">
                        @isset($header)
                            <header class="bg-white shadow">
                                <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                                    {{ $header }}
                                </div>
                            </header>
                        @endisset

                        <main>
                            {{ $slot }}
                        </main>
                    </div>
                </div>
            @else
                <div class="pt-16">
                    @isset($header)
                        <header class="bg-white shadow">
                            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                                {{ $header }}
                            </div>
                        </header>
                    @endisset

                    <main>
                        {{ $slot }}
                    </main>
                </div>
            @endauth
        </div>
        @stack('scripts')
    </body>
</html>
