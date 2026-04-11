<?php

namespace Codizium\Core\Managers;

class CoreModuleManager
{
    public function sideMenu(): array
    {
        return [
            [
                'label' => 'Dashboard',
                'icon' => 'ri-home-4-line',
                'route' => 'home',
            ],
            [
                'label' => 'Files',
                'icon' => 'ri-folder-line',
                'route' => 'javascript:void(0)',
                'children' => [
                    [
                        'label' => 'File explorer',
                        'route' => 'file-explorer.web.folders',
                    ],
                    [
                        'label' => 'Categories',
                        'route' => 'file-explorer.web.categories',
                    ],
                    [
                        'label' => 'Groups',
                        'route' => 'file-explorer.web.groups',
                    ],
                ],
            ],
            [
                'label' => 'Settings',
                'icon' => 'ri-settings-line',
                'route' => 'javascript:void(0)',
                'children' => [
                    [
                        'label' => 'General',
                        'route' => 'javascript:void(0)',
                    ],
                    [
                        'label' => 'Notifications',
                        'route' => 'javascript:void(0)',
                    ],
                    [
                        'label' => 'Academic Session',
                        'route' => 'academics.academic_years.index',
                        'roles' => ['admin'],
                    ],
                    [
                        'label' => 'Academic Terms',
                        'route' => 'academics.terms.index',
                        'roles' => ['admin'],
                    ],
                    [
                        'label' => 'Grade Scales',
                        'route' => 'academics.grade_scales.index',
                        'roles' => ['admin'],
                    ],
                    [
                        'label' => 'Grading Templates',
                        'route' => 'gradebook.templates.index',
                        'roles' => ['admin'],
                    ],
                ],
            ],
        ];
    }
}
