<?php

namespace Codizium\Core;

use App\Models\User;
use Codizium\Core\Models\Organization;
use Codizium\Core\Managers\CoreModuleManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illimi\Academics\Facades\IllimiAcademics as Academics;
use Illimi\Attendance\Facades\IllimiAttendance as Attendance;
use Illimi\Communication\Facades\IllimiCommunication as Communication;
use Illimi\Fees\Facades\IllimiFees as Fees;
use Illimi\Gradebook\Facades\IllimiGradebook as Gradebook;
use Illimi\Health\Facades\IllimiHealth as Health;
use Illimi\IllimiPlatformManager\Facades\IllimiPlatformManager as PlatformManager;
use Illimi\Operations\Facades\IllimiOperations as Operations;
use Illimi\Staff\Facades\IllimiStaff as Staff;
use Illimi\Students\Facade\IllimiStudents as Students;
use Spatie\Permission\Models\Role;

class Core
{
    /**
     * In-memory side menu storage used when cache is unavailable.
     *
     * @var array
     */
    protected $sideMenu = [];

    public function moduleManager(): CoreModuleManager
    {
        return new CoreModuleManager();
    }

    public function menu(): array
    {
        return $this->moduleManager()->sideMenu();
    }

    public function ping()
    {
        return "codizium-core installed";
    }

    public function migrationPath(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';
    }

    public function registerSideMenu(array $menu)
    {
        // Start with in-memory menus
        $existing_menu = $this->sideMenu ?: [];

        // Try to read cached menu if cache is available; ignore failures
        try {
            $cached = Cache::get('coco_core_side_menu', []);
            if (is_array($cached) && count($cached)) {
                $existing_menu = array_merge($existing_menu, $cached);
            }
        } catch (\Throwable $e) {
            // cache not available yet; continue with in-memory menu
        }

        // Merge menus while preventing duplicates (by route or label)
        $indexed = [];

        $indexItem = function ($item) {
            if (!empty($item['route'])) {
                return (string) $item['route'];
            }
            return (string) ($item['label'] ?? json_encode($item));
        };

        foreach (array_merge($existing_menu, $menu) as $item) {
            $key = $indexItem($item);
            if (!isset($indexed[$key])) {
                // ensure children array exists
                if (!isset($item['children']) || !is_array($item['children'])) {
                    $item['children'] = [];
                }
                $indexed[$key] = $item;
            } else {
                // merge children if duplicate parent exists
                $existingChildren = $indexed[$key]['children'] ?? [];
                $newChildren = $item['children'] ?? [];
                // merge children by route/label
                $childIndex = [];
                $indexChild = function ($c) {
                    if (!empty($c['route'])) return (string) $c['route'];
                    return (string) ($c['label'] ?? json_encode($c));
                };
                foreach (array_merge($existingChildren, $newChildren) as $c) {
                    $ck = $indexChild($c);
                    if (!isset($childIndex[$ck])) {
                        $childIndex[$ck] = $c;
                    }
                }
                $indexed[$key]['children'] = array_values($childIndex);
            }
        }

        $merged_menu = array_values($indexed);

        // Persist into in-memory store so it's available even without cache
        $this->sideMenu = $merged_menu;

        // Try to persist to cache; ignore failures
        try {
            Cache::forever('coco_core_side_menu', $merged_menu);
        } catch (\Throwable $e) {
            // cache not available; skip
        }

        return $merged_menu;
    }

    public function registerSideMenuManager(object|string $manager)
    {
        try {
            $instance = is_string($manager) ? app($manager) : $manager;
        } catch (\Throwable $e) {
            $instance = is_string($manager) && class_exists($manager)
                ? new $manager()
                : null;
        }

        if (!is_object($instance) || !method_exists($instance, 'sideMenu')) {
            return $this->sideMenu;
        }

        $menu = $instance->sideMenu();

        return is_array($menu)
            ? $this->registerSideMenu($menu)
            : $this->sideMenu;
    }

    public function getSideMenu()
    {
        $sideMenu = $this->menu();

        $modules = [
            Academics::class,
            Attendance::class,
            Communication::class,
            Fees::class,
            Gradebook::class,
            Health::class,
            Operations::class,
            PlatformManager::class,
            Staff::class,
            Students::class,
        ];

        foreach ($modules as $module) {
            try {
                if (!class_exists($module)) {
                    continue;
                }

                $menu = $module::menu();
                if (is_array($menu)) {
                    $sideMenu = array_merge($sideMenu, $menu);
                }
            } catch (\Throwable $e) {
                \Log::error("Error loading side menu from module {$module}: " . $e->getMessage());
            }
        }

        return $this->registerSideMenu($sideMenu);
    }

    public function routes()
    {
        Route::name('core-public.')
            ->prefix('core')
            ->group(function () {});
    }

    public function seed_roles( $org = null)
    {
        $roles = [
            'super-admin',
            'organization-admin',
            'admin',
            'cashier',
            'member',
            'auditor',
            'stakeholder',
            'supervisor',
            'head',
            'hrm',
            'accountant'
        ];

        try {
            // Check if roles table exists before seeding
            if (!Schema::hasTable('roles')) {
                \Log::warning('Roles table does not exist, skipping role seeding');
                return;
            }
            
            foreach ($roles as $role) {
                // Update existing roles with empty guard_name to use 'web' guard
                Role::where('name', $role)->where('guard_name', '')->update(['guard_name' => 'web']);
                
                Role::updateOrCreate([
                    'name' => $role,
                    'guard_name' => 'web',
                    
                ]);
            }
            \Log::info('Roles seeded successfully', ['roles_count' => count($roles)]);
        } catch (\Exception $e) {
            \Log::error('Failed to seed roles', ['error' => $e->getMessage()]);
        }
    }

    public function org_settings()
    {
        return [
            'cr_org_allow_inapp_member_sinup'=> false,
            'cr_org_allow_devidence_balance'=> true,
            'cr_org_allow_loans_application'=> false,
            'cr_org_allow_multiple_loan_applications'=> false,
            'cr_org_allow_mfa_inapp' => false,

        ];
    }
}
