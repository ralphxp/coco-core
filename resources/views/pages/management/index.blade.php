@extends('layouts.app')

@section('title', 'Management | '.config('app.name'))

@section('content')
    <div class="management-interface">
        <!-- Header with navigation and user info -->
        <header class="management-header bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <!-- Logo and Organization Info -->
                    <div class="flex items-center space-x-4">
                        <div class="flex-shrink-0">
                            <h1 class="text-xl font-semibold text-gray-900 dark:text-white">
                                {{ config('app.name', 'Core') }}
                            </h1>
                        </div>
                        <div class="hidden md:block">
                            <nav class="flex space-x-8" aria-label="Main Navigation">
                                <a href="#dashboard" 
                                   data-section="dashboard"
                                   class="management-nav-link text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white border-b-2 border-transparent hover:border-indigo-500 py-2 px-1 text-sm font-medium transition-colors">
                                    Dashboard
                                </a>
                                <a href="#settings" 
                                   data-section="settings"
                                   class="management-nav-link text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white border-b-2 border-transparent hover:border-indigo-500 py-2 px-1 text-sm font-medium transition-colors">
                                    Settings
                                </a>
                                <a href="#artifacts" 
                                   data-section="artifacts"
                                   class="management-nav-link text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white border-b-2 border-transparent hover:border-indigo-500 py-2 px-1 text-sm font-medium transition-colors">
                                    Artifacts
                                </a>
                                <a href="#features" 
                                   data-section="features"
                                   class="management-nav-link text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white border-b-2 border-transparent hover:border-indigo-500 py-2 px-1 text-sm font-medium transition-colors">
                                    Features
                                </a>
                                <a href="#admin" 
                                   data-section="admin"
                                   class="management-nav-link text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white border-b-2 border-transparent hover:border-indigo-500 py-2 px-1 text-sm font-medium transition-colors">
                                    Admin
                                </a>
                                <a href="#analytics" 
                                   data-section="analytics"
                                   class="management-nav-link text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white border-b-2 border-transparent hover:border-indigo-500 py-2 px-1 text-sm font-medium transition-colors">
                                    Analytics
                                </a>
                            </nav>
                        </div>
                    </div>

                    <!-- Right side controls -->
                    <div class="flex items-center space-x-4">
                        <!-- Search -->
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                            <input type="text" 
                                   id="global-search"
                                   class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                   placeholder="Search management...">
                        </div>

                        <!-- Notifications -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" 
                                    class="p-2 rounded-full text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                <span class="sr-only">View notifications</span>
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                          d="M15 17h5l-5-5V9.17a3 3 0 00-.879-2.121L12 5.586 8.879 7.05A3 3 0 008 9.17V12l5 5h2z"></path>
                                </svg>
                                <span class="absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-400 ring-2 ring-white"></span>
                            </button>
                            <div x-show="open" 
                                 @click.away="open = false"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="origin-top-right absolute right-0 mt-2 w-80 rounded-md shadow-lg py-1 bg-white dark:bg-gray-700 ring-1 ring-black ring-opacity-5 focus:outline-none z-50">
                                <div class="px-4 py-2 border-b border-gray-200 dark:border-gray-600">
                                    <h3 class="text-sm font-medium text-gray-900 dark:text-white">Notifications</h3>
                                </div>
                                <div class="max-h-96 overflow-y-auto">
                                    <!-- Notifications will be loaded dynamically -->
                                    <div id="notifications-list">
                                        <div class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                            Loading notifications...
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Theme Toggle -->
                        <button id="theme-toggle" 
                                class="p-2 rounded-full text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            <span class="sr-only">Toggle theme</span>
                            <svg id="theme-icon-light" class="h-6 w-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                            <svg id="theme-icon-dark" class="h-6 w-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
                            </svg>
                        </button>

                        <!-- User menu -->
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" 
                                    class="flex text-sm rounded-full focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                <span class="sr-only">Open user menu</span>
                                <img class="h-8 w-8 rounded-full" 
                                     src="{{ auth()->user()->avatar ?? '/images/default-avatar.png' }}" 
                                     alt="User avatar">
                            </button>
                            <div x-show="open" 
                                 @click.away="open = false"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-lg py-1 bg-white dark:bg-gray-700 ring-1 ring-black ring-opacity-5 focus:outline-none z-50">
                                <div class="px-4 py-2 border-b border-gray-200 dark:border-gray-600">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</p>
                                </div>
                                {{-- <a href="{{ route('profile.show') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600">Your Profile</a> --}}
                                <a href="#" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600">Settings</a>
                                <a href="#" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600">Sign out</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Mobile navigation -->
        <div class="md:hidden bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
            <div class="px-4 py-3 space-y-1">
                <a href="#dashboard" data-section="dashboard" 
                   class="mobile-nav-link block px-3 py-2 text-base font-medium text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white">
                    Dashboard
                </a>
                <a href="#settings" data-section="settings" 
                   class="mobile-nav-link block px-3 py-2 text-base font-medium text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white">
                    Settings
                </a>
                <a href="#artifacts" data-section="artifacts" 
                   class="mobile-nav-link block px-3 py-2 text-base font-medium text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white">
                    Artifacts
                </a>
                <a href="#features" data-section="features" 
                   class="mobile-nav-link block px-3 py-2 text-base font-medium text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white">
                    Features
                </a>
                <a href="#admin" data-section="admin" 
                   class="mobile-nav-link block px-3 py-2 text-base font-medium text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white">
                    Admin
                </a>
                <a href="#analytics" data-section="analytics" 
                   class="mobile-nav-link block px-3 py-2 text-base font-medium text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white">
                    Analytics
                </a>
            </div>
        </div>

        <!-- Main content area -->
        <main class="management-main bg-gray-50 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <!-- Dashboard Section -->
                <div id="dashboard-section" class="management-section">
                    @include('codizium-core::pages.management.partials.dashboard-content')
                </div>

                <!-- Settings Section -->
                <div id="settings-section" class="management-section hidden">
                    @include('codizium-core::pages.settings.partials.settings-content')
                </div>

                <!-- Artifacts Section -->
                <div id="artifacts-section" class="management-section hidden">
                    @include('codizium-core::pages.management.partials.artifacts-content')
                </div>

                <!-- Features Section -->
                <div id="features-section" class="management-section hidden">
                    @include('codizium-core::pages.settings.partials.features-content')
                </div>

                <!-- Admin Section -->
                <div id="admin-section" class="management-section hidden">
                    <div class="p-6 bg-white dark:bg-gray-800 rounded-lg shadow">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Admin Panel</h3>
                        <p class="text-gray-600 dark:text-gray-300">Admin functionality coming soon...</p>
                    </div>
                </div>

                <!-- Analytics Section -->
                <div id="analytics-section" class="management-section hidden">
                    <div class="p-6 bg-white dark:bg-gray-800 rounded-lg shadow">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Analytics Dashboard</h3>
                        <p class="text-gray-600 dark:text-gray-300">Analytics functionality coming soon...</p>
                    </div>
                </div>
            </div>
        </main>

        <!-- Keyboard Shortcuts Help Modal -->
        <div id="keyboard-shortcuts-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 hidden">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white dark:bg-gray-800">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Keyboard Shortcuts</h3>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-300">Global search</span>
                            <kbd class="px-2 py-1 bg-gray-200 dark:bg-gray-700 rounded text-xs">Ctrl+K</kbd>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-300">Dashboard</span>
                            <kbd class="px-2 py-1 bg-gray-200 dark:bg-gray-700 rounded text-xs">G then D</kbd>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-300">Settings</span>
                            <kbd class="px-2 py-1 bg-gray-200 dark:bg-gray-700 rounded text-xs">G then S</kbd>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-300">Artifacts</span>
                            <kbd class="px-2 py-1 bg-gray-200 dark:bg-gray-700 rounded text-xs">G then A</kbd>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-300">Features</span>
                            <kbd class="px-2 py-1 bg-gray-200 dark:bg-gray-700 rounded text-xs">G then F</kbd>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-300">Toggle theme</span>
                            <kbd class="px-2 py-1 bg-gray-200 dark:bg-gray-700 rounded text-xs">T</kbd>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-300">Help</span>
                            <kbd class="px-2 py-1 bg-gray-200 dark:bg-gray-700 rounded text-xs">?</kbd>
                        </div>
                    </div>
                    <div class="mt-6">
                        <button onclick="closeKeyboardShortcutsModal()" 
                                class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    @push('scripts')
        <script src="{{ asset('js/management-interface.js') }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    @endpush

    <!-- Styles -->
    @push('styles')
        <link href="{{ asset('css/management-interface.css') }}" rel="stylesheet">
    @endpush
@endsection
