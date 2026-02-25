<div class="p-6 bg-white dark:bg-gray-800 rounded-lg shadow">
    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-6">Platform Settings</h3>
    
    <!-- Settings Navigation -->
    <div class="border-b border-gray-200 dark:border-gray-700 mb-6">
        <nav class="-mb-px flex space-x-8" aria-label="Settings">
            <a href="#" class="settings-tab border-indigo-500 text-indigo-600 dark:text-indigo-400 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm" data-tab="general">
                General Settings
            </a>
            <a href="#" class="settings-tab border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm" data-tab="web">
                Web Settings
            </a>
            <a href="#" class="settings-tab border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm" data-tab="security">
                Security
            </a>
            <a href="#" class="settings-tab border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm" data-tab="notifications">
                Notifications
            </a>
        </nav>
    </div>

    <!-- Settings Content -->
    <div class="settings-content">
        <!-- General Settings -->
        <div id="general-settings" class="settings-panel">
            @include('codizium-core::pages.settings.partials.nav.general-settings')
        </div>

        <!-- Web Settings -->
        <div id="web-settings" class="settings-panel hidden">
            @include('codizium-core::pages.settings.partials.nav.web-settings')
        </div>

        <!-- Security Settings -->
        <div id="security-settings" class="settings-panel hidden">
            <div class="space-y-6">
                <div>
                    <h4 class="text-base font-medium text-gray-900 dark:text-white">Security Configuration</h4>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Configure security settings and policies.</p>
                </div>
                
                <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-md p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-200">Security settings will be available in the next update</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notification Settings -->
        <div id="notifications-settings" class="settings-panel hidden">
            <div class="space-y-6">
                <div>
                    <h4 class="text-base font-medium text-gray-900 dark:text-white">Notification Preferences</h4>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Manage how you receive notifications.</p>
                </div>
                
                <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-md p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-200">Notification settings will be available in the next update</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.settings-tab');
    const panels = document.querySelectorAll('.settings-panel');

    tabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all tabs
            tabs.forEach(t => {
                t.classList.remove('border-indigo-500', 'text-indigo-600', 'dark:text-indigo-400');
                t.classList.add('border-transparent', 'text-gray-500', 'dark:text-gray-300');
            });
            
            // Hide all panels
            panels.forEach(panel => panel.classList.add('hidden'));
            
            // Add active class to clicked tab
            this.classList.remove('border-transparent', 'text-gray-500', 'dark:text-gray-300');
            this.classList.add('border-indigo-500', 'text-indigo-600', 'dark:text-indigo-400');
            
            // Show corresponding panel
            const targetPanel = document.getElementById(this.dataset.tab + '-settings');
            if (targetPanel) {
                targetPanel.classList.remove('hidden');
            }
        });
    });
});
</script>
@endpush