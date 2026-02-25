@extends('layouts.app')

@section('title', 'Access Control')

@section('content')
    @php
        $activeTab = in_array($activeTab ?? 'roles', ['roles', 'permissions', 'users'], true) ? $activeTab : 'roles';
    @endphp

    <div class="ac-clean">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
            <div>
                <h6 class="mb-1">Access Control</h6>
                <p class="mb-0 text-muted">Manage roles, permissions, and user access assignments.</p>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="fw-semibold mb-1">Action failed</div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <ul class="nav nav-tabs mb-3" id="access-control-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'roles' ? 'active' : '' }}" id="roles-tab" data-bs-toggle="tab"
                    data-bs-target="#roles-pane" type="button" role="tab" aria-controls="roles-pane"
                    aria-selected="{{ $activeTab === 'roles' ? 'true' : 'false' }}" data-tab-key="roles">
                    Roles
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'permissions' ? 'active' : '' }}" id="permissions-tab"
                    data-bs-toggle="tab" data-bs-target="#permissions-pane" type="button" role="tab"
                    aria-controls="permissions-pane" aria-selected="{{ $activeTab === 'permissions' ? 'true' : 'false' }}"
                    data-tab-key="permissions">
                    Permissions
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'users' ? 'active' : '' }}" id="users-tab" data-bs-toggle="tab"
                    data-bs-target="#users-pane" type="button" role="tab" aria-controls="users-pane"
                    aria-selected="{{ $activeTab === 'users' ? 'true' : 'false' }}" data-tab-key="users">
                    User Assignments
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade {{ $activeTab === 'roles' ? 'show active' : '' }}" id="roles-pane" role="tabpanel"
                aria-labelledby="roles-tab">
                <div class="card quick-actions mb-3">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-lg-4">
                                <form method="POST" action="{{ route('core.access-control.roles.store') }}">
                                    @csrf
                                    <input type="hidden" name="tab" value="roles">
                                    <label class="form-label">New Role</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="name" placeholder="academic-manager"
                                            required>
                                        <button type="submit" class="btn btn-primary">Create</button>
                                    </div>
                                </form>
                            </div>
                            <div class="col-lg-8">
                                <form method="POST" action="{{ route('core.access-control.roles.permissions.sync') }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="tab" value="roles">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-4">
                                            <label class="form-label">Role</label>
                                            <select class="form-select js-select2-single" id="sync-role-select" name="role"
                                                required>
                                                @foreach ($manageableRoles as $role)
                                                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Permissions</label>
                                            <select class="form-select js-select2-multiple" id="sync-role-permissions"
                                                name="permissions[]" multiple>
                                                @foreach ($permissionOptions as $permission)
                                                    <option value="{{ $permission->name }}">{{ $permission->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2 d-grid">
                                            <button type="submit" class="btn btn-primary">Sync</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Roles</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="roles-table" class="table table-hover align-middle mb-0 js-ac-datatable">
                                <thead>
                                    <tr>
                                        <th>Role</th>
                                        <th>Permissions</th>
                                        <th>Users</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($roles as $role)
                                        <tr>
                                            <td>{{ $role->name }}</td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    @php
                                                        $visiblePermissions = $role->permissions->take(6);
                                                        $remainingPermissions = max(0, $role->permissions->count() - $visiblePermissions->count());
                                                    @endphp
                                                    @forelse ($visiblePermissions as $permission)
                                                        <span class="badge bg-light text-dark border">{{ $permission->name }}</span>
                                                    @empty
                                                        <span class="text-muted">No permissions</span>
                                                    @endforelse
                                                    @if ($remainingPermissions > 0)
                                                        <span class="badge bg-light text-muted border">+{{ $remainingPermissions }}
                                                            more</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>{{ $role->users_count }}</td>
                                            <td class="text-end">
                                                @if ($role->name !== 'super-admin' && ($canManageAll || $role->organization_id === $organizationId))
                                                    <form method="POST"
                                                        action="{{ route('core.access-control.roles.destroy', $role) }}"
                                                        class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="tab" value="roles">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            Delete
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-muted">Protected</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">No roles found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade {{ $activeTab === 'permissions' ? 'show active' : '' }}" id="permissions-pane"
                role="tabpanel" aria-labelledby="permissions-tab">
                <div class="card quick-actions mb-3">
                    <div class="card-body">
                        <form method="POST" action="{{ route('core.access-control.permissions.store') }}">
                            @csrf
                            <input type="hidden" name="tab" value="permissions">
                            <label class="form-label">New Permission</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="name"
                                    placeholder="academic.departments.create" required>
                                <button type="submit" class="btn btn-primary">Create</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Permissions</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="permissions-table" class="table table-hover align-middle mb-0 js-ac-datatable">
                                <thead>
                                    <tr>
                                        <th>Permission</th>
                                        <th>Roles</th>
                                        <th>Users</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($permissions as $permission)
                                        <tr>
                                            <td>{{ $permission->name }}</td>
                                            <td>{{ $permission->roles_count }}</td>
                                            <td>{{ $permission->users_count }}</td>
                                            <td class="text-end">
                                                @if ($canManageAll || $permission->organization_id === $organizationId)
                                                    <form method="POST"
                                                        action="{{ route('core.access-control.permissions.destroy', $permission) }}"
                                                        class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="tab" value="permissions">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            Delete
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-muted">Protected</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">No permissions found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade {{ $activeTab === 'users' ? 'show active' : '' }}" id="users-pane" role="tabpanel"
                aria-labelledby="users-tab">
                <div class="card quick-actions mb-3">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-lg-6">
                                <form method="POST" action="{{ route('core.access-control.users.roles.sync') }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="tab" value="users">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-5">
                                            <label class="form-label">User</label>
                                            <select class="form-select js-select2-single" id="user-role-select"
                                                name="user_id" required>
                                                @foreach ($users as $user)
                                                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Roles</label>
                                            <select class="form-select js-select2-multiple" id="user-roles-input"
                                                name="roles[]" multiple>
                                                @foreach ($manageableRoles as $role)
                                                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2 d-grid">
                                            <button type="submit" class="btn btn-primary">Sync</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <div class="col-lg-6">
                                <form method="POST" action="{{ route('core.access-control.users.permissions.sync') }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="tab" value="users">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-5">
                                            <label class="form-label">User</label>
                                            <select class="form-select js-select2-single" id="user-permission-select"
                                                name="user_id" required>
                                                @foreach ($users as $user)
                                                    <option value="{{ $user->id }}">{{ $user->name }}
                                                        ({{ $user->email }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Permissions</label>
                                            <select class="form-select js-select2-multiple" id="user-permissions-input"
                                                name="permissions[]" multiple>
                                                @foreach ($permissionOptions as $permission)
                                                    <option value="{{ $permission->name }}">{{ $permission->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2 d-grid">
                                            <button type="submit" class="btn btn-primary">Sync</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Current User Access</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Roles</th>
                                        <th>Direct Permissions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($users as $user)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $user->name }}</div>
                                                <div class="text-muted">{{ $user->email }}</div>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    @php
                                                        $visibleUserRoles = $user->roles->take(4);
                                                        $remainingUserRoles = max(0, $user->roles->count() - $visibleUserRoles->count());
                                                    @endphp
                                                    @forelse ($visibleUserRoles as $role)
                                                        <span class="badge bg-primary-subtle text-primary border">
                                                            {{ $role->name }}
                                                        </span>
                                                    @empty
                                                        <span class="text-muted">No roles</span>
                                                    @endforelse
                                                    @if ($remainingUserRoles > 0)
                                                        <span class="badge bg-light text-muted border">+{{ $remainingUserRoles }}
                                                            more</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    @php
                                                        $visibleUserPermissions = $user->permissions->take(4);
                                                        $remainingUserPermissions = max(0, $user->permissions->count() - $visibleUserPermissions->count());
                                                    @endphp
                                                    @forelse ($visibleUserPermissions as $permission)
                                                        <span class="badge bg-light text-dark border">
                                                            {{ $permission->name }}
                                                        </span>
                                                    @empty
                                                        <span class="text-muted">No direct permissions</span>
                                                    @endforelse
                                                    @if ($remainingUserPermissions > 0)
                                                        <span class="badge bg-light text-muted border">+{{ $remainingUserPermissions }}
                                                            more</span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">No users found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        .ac-clean .card {
            border-color: #eceff3;
            box-shadow: none;
        }

        .ac-clean .card-header {
            background: #fff;
            border-bottom: 1px solid #f1f3f7;
            padding: 0.8rem 1rem;
        }

        .ac-clean .card-body {
            padding: 1rem;
        }

        .ac-clean .quick-actions .form-label {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #667085;
            margin-bottom: 0.35rem;
        }

        .ac-clean .quick-actions .btn {
            white-space: nowrap;
        }

        .ac-clean .table thead th {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #667085;
            border-bottom: 1px solid #eceff3;
        }

        .ac-clean .table td {
            padding-top: 0.65rem;
            padding-bottom: 0.65rem;
            border-color: #f2f4f7;
        }

        .ac-clean .nav-tabs {
            border-bottom: 1px solid #eceff3;
        }

        .ac-clean .nav-tabs .nav-link {
            border: none;
            color: #667085;
            padding: 0.6rem 0.8rem;
        }

        .ac-clean .nav-tabs .nav-link.active {
            color: #0d6efd;
            border-bottom: 2px solid #0d6efd;
            background: transparent;
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-container .select2-selection--single {
            min-height: 38px;
            display: flex;
            align-items: center;
        }

        .select2-container .select2-selection--multiple {
            min-height: 38px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            font-size: 0.75rem;
            margin-top: 5px;
        }

        .ac-clean .dt-container .dt-layout-row:first-child {
            margin-bottom: 0.5rem;
        }

        .ac-clean .dt-container .dt-search input,
        .ac-clean .dt-container .dt-length select {
            border: 1px solid #d0d5dd;
            border-radius: 0.375rem;
            padding: 0.375rem 0.625rem;
            background: #fff;
        }

        .ac-clean .dt-container .dt-paging-button {
            border-radius: 0.375rem;
            border: 1px solid #d0d5dd;
            background: #fff;
            color: #344054 !important;
        }

        .ac-clean .dt-container .dt-paging-button.current,
        .ac-clean .dt-container .dt-paging-button:hover {
            background: #eef4ff !important;
            border-color: #bfd0ff !important;
            color: #155eef !important;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        (function() {
            const rolePermissionMap = @json($rolePermissionMap);
            const userRoleMap = @json($userRoleMap);
            const userPermissionMap = @json($userPermissionMap);
            const allowedTabs = ['roles', 'permissions', 'users'];
            const accessTables = [];

            function initSelect2() {
                if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.select2) {
                    return;
                }

                const $ = window.jQuery;
                $('.js-select2-single').select2({
                    width: '100%',
                });

                $('.js-select2-multiple').select2({
                    width: '100%',
                    closeOnSelect: false,
                });
            }

            function setSelected(selectEl, values) {
                if (!selectEl) {
                    return;
                }

                const selected = new Set(Array.isArray(values) ? values : []);
                Array.from(selectEl.options).forEach((option) => {
                    option.selected = selected.has(option.value);
                });

                if (window.jQuery) {
                    const $select = window.jQuery(selectEl);
                    if ($select.data('select2')) {
                        $select.trigger('change.select2');
                    }
                }
            }

            function syncRolePermissionInput() {
                const roleSelect = document.getElementById('sync-role-select');
                const permissionSelect = document.getElementById('sync-role-permissions');
                if (!roleSelect || !permissionSelect) {
                    return;
                }

                setSelected(permissionSelect, rolePermissionMap[roleSelect.value] || []);
            }

            function syncUserRoleInput() {
                const userSelect = document.getElementById('user-role-select');
                const roleInput = document.getElementById('user-roles-input');
                if (!userSelect || !roleInput) {
                    return;
                }

                setSelected(roleInput, userRoleMap[userSelect.value] || []);
            }

            function syncUserPermissionInput() {
                const userSelect = document.getElementById('user-permission-select');
                const permissionInput = document.getElementById('user-permissions-input');
                if (!userSelect || !permissionInput) {
                    return;
                }

                setSelected(permissionInput, userPermissionMap[userSelect.value] || []);
            }

            function initDataTables() {
                if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.DataTable) {
                    return;
                }

                const $ = window.jQuery;
                const commonConfig = {
                    pageLength: 10,
                    lengthMenu: [10, 25, 50, 100],
                    order: [[0, 'asc']],
                    autoWidth: false,
                    language: {
                        search: '',
                        searchPlaceholder: 'Search...'
                    }
                };

                const roleTable = document.getElementById('roles-table');
                if (roleTable) {
                    accessTables.push($(roleTable).DataTable({
                        ...commonConfig,
                        columnDefs: [{
                            targets: 3,
                            orderable: false,
                            searchable: false
                        }]
                    }));
                }

                const permissionTable = document.getElementById('permissions-table');
                if (permissionTable) {
                    accessTables.push($(permissionTable).DataTable({
                        ...commonConfig,
                        columnDefs: [{
                            targets: 3,
                            orderable: false,
                            searchable: false
                        }]
                    }));
                }
            }

            const roleSelect = document.getElementById('sync-role-select');
            if (roleSelect) {
                roleSelect.addEventListener('change', syncRolePermissionInput);
                syncRolePermissionInput();
            }

            const userRoleSelect = document.getElementById('user-role-select');
            if (userRoleSelect) {
                userRoleSelect.addEventListener('change', syncUserRoleInput);
                syncUserRoleInput();
            }

            const userPermissionSelect = document.getElementById('user-permission-select');
            if (userPermissionSelect) {
                userPermissionSelect.addEventListener('change', syncUserPermissionInput);
                syncUserPermissionInput();
            }

            const tabButtons = document.querySelectorAll('#access-control-tabs button[data-tab-key]');
            tabButtons.forEach((button) => {
                button.addEventListener('shown.bs.tab', function(event) {
                    const target = event.target?.getAttribute('data-tab-key');
                    if (!target || !allowedTabs.includes(target)) {
                        return;
                    }

                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', target);
                    window.history.replaceState({}, '', url.toString());

                    accessTables.forEach((table) => {
                        if (typeof table.columns?.adjust === 'function') {
                            table.columns.adjust().draw(false);
                        }
                    });
                });
            });

            initSelect2();
            initDataTables();
        })();
    </script>
@endpush
