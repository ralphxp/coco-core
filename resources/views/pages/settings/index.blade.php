@extends('layouts.app')

@section('title', 'Settings | '.config('app.name'))

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-12">
            <div class=" row settings-wrapper d-flex">
                <div class="col-xl-3 col-lg-4">
                    <div class="card settings-card">
                        <div class="card-header">
                            <h6 class="mb-0">Settings</h6>
                        </div>
                        <div class="card-body">
                            <div class="sidebars settings-sidebar">
                                <div class="sidebar-inner">
                                    <div class="sidebar-menu p-0">
                                        <ul>
                                            <li class="submenu-open">
                                                <ul>
                                                    @include(
                                                        'codizium-core::pages.settings.partials.nav.general-settings',
                                                        ['tab' => '']
                                                    )
                                                    @include(
                                                        'codizium-core::pages.settings.partials.nav.web-settings',
                                                        ['tab' => '']
                                                    )
                                                    @include('finance::settings.partials.nav-menu', [
                                                        'tab' => '',
                                                    ])
                                                </ul>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-9 col-lg-8 tab-content" id="TabContent">
                    @include('finance::settings.partials.navTabs', ['tab' => ''])
                </div>
            </div>

        </div>
    </div>
@endsection
