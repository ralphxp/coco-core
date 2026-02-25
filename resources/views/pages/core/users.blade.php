@extends('layouts.app')

@section('title', 'Core Users | '.config('app.name'))

@section('content')
<div class="card border-0 radius-12 shadow-1 mb-24">
    <div class="card-body p-24">
        @include('codizium-core::pages.core.partials.page-header', [
            'title' => 'Users',
            'description' => 'Manage users, assignments, and account states.',
            'actions' => '<button type="button" class="btn btn-primary-600" id="openCoreUserCreateModal">Add User</button>'
        ])
        @include('codizium-core::pages.core.partials.flash')

        <div class="row g-3">
            <div class="col-lg-5">
                <div class="border radius-8 p-12 h-100">
                    <h6 class="mb-8">Users by Status</h6>
                    <div id="coreUsersStatusChart" style="min-height: 220px;"></div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="border radius-8 p-12 h-100">
                    <h6 class="mb-8">Role Distribution</h6>
                    <div id="coreUsersRolesChart" style="min-height: 220px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 radius-12 shadow-1">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table id="coreUsersTable" class="table mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Roles</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end pe-24">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php
                            $nameParts = explode(' ', (string) ($item->name ?? ''), 2);
                            $firstName = $nameParts[0] ?? '';
                            $lastName = $nameParts[1] ?? '';
                            $roles = $item->roles->pluck('name')->values();
                        @endphp
                        <tr data-row-id="{{ $item->id }}">
                            <td>
                                <div class="fw-semibold">{{ $item->name ?: '-' }}</div>
                                <small class="text-secondary-light">{{ $item->username ?: '-' }}</small>
                            </td>
                            <td>{{ $item->email ?: '-' }}</td>
                            <td>{{ $item->phone ?: '-' }}</td>
                            <td>
                                @if ($roles->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach ($roles->take(3) as $role)
                                            <span class="badge bg-light text-dark border">{{ $role }}</span>
                                        @endforeach
                                        @if ($roles->count() > 3)
                                            <span class="badge bg-light text-muted border">+{{ $roles->count() - 3 }} more</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-secondary-light">No roles</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $item->isActive() ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $item->isActive() ? 'Active' : 'Deactivated' }}
                                </span>
                            </td>
                            <td>{{ optional($item->created_at)->format('Y-m-d') ?: '-' }}</td>
                            <td class="text-end pe-24">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-light js-core-user-edit"
                                    data-id="{{ $item->id }}"
                                    data-name="{{ $item->name }}"
                                    data-first-name="{{ $firstName }}"
                                    data-last-name="{{ $lastName }}"
                                    data-username="{{ $item->username }}"
                                    data-email="{{ $item->email }}"
                                    data-phone="{{ $item->phone }}"
                                    data-roles='@json($roles->all())'
                                >Edit</button>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-danger js-core-user-delete"
                                    data-id="{{ $item->id }}"
                                >Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr class="core-empty-row">
                            <td colspan="7" class="text-center py-4">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade right-drawer-modal drawer-sm" id="coreUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="coreUserModalTitle">Add User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="coreUserForm">
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="coreUserModalError"></div>
                    <input type="hidden" id="coreUserId">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" id="coreUserFirstName" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="coreUserLastName" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" id="coreUserUsername">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="coreUserEmail" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" id="coreUserPhone" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Roles</label>
                            <select class="form-select choice" id="coreUserRoles" multiple>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Avatar</label>
                            <input type="file" class="form-control" id="coreUserAvatar" accept="image/*">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Password <small class="text-secondary-light">(leave blank to keep unchanged)</small></label>
                            <input type="password" class="form-control" id="coreUserPassword">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Password Confirmation</label>
                            <input type="password" class="form-control" id="coreUserPasswordConfirmation">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-600" id="coreUserSubmitBtn">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const tableEl = document.querySelector('#coreUsersTable');
        if (tableEl) {
            new DataTable('#coreUsersTable', { pageLength: 10, order: [[5, 'desc']] });
        }

        const apiBase = "{{ url('/api/'.config('coco.api_prefix','v1').'/core') }}";
        const modal = new bootstrap.Modal(document.getElementById('coreUserModal'));

        const $id = $('#coreUserId');
        const $title = $('#coreUserModalTitle');
        const $error = $('#coreUserModalError');
        const $submit = $('#coreUserSubmitBtn');

        const $firstName = $('#coreUserFirstName');
        const $lastName = $('#coreUserLastName');
        const $username = $('#coreUserUsername');
        const $email = $('#coreUserEmail');
        const $phone = $('#coreUserPhone');
        const $password = $('#coreUserPassword');
        const $passwordConfirmation = $('#coreUserPasswordConfirmation');
        const $avatar = $('#coreUserAvatar');
        const rolesSelect = document.getElementById('coreUserRoles');

        let rolesChoice = null;
        if (rolesSelect && window.Choices) {
            rolesChoice = new window.Choices(rolesSelect, {
                removeItemButton: true,
                shouldSort: false,
                placeholder: true,
                placeholderValue: 'Select roles',
            });
        }

        const analytics = @json($analytics);
        window.Cocoty = window.Cocoty || {};

        const charts = {};
        charts.status = new ApexCharts(document.querySelector('#coreUsersStatusChart'), {
            chart: { type: 'donut', height: 220 },
            series: analytics.statusDistribution.length
                ? analytics.statusDistribution.map((item) => Number(item.value || 0))
                : [1],
            labels: analytics.statusDistribution.length
                ? analytics.statusDistribution.map((item) => item.label)
                : ['No Data'],
            legend: { position: 'bottom' },
            colors: ['#15803d', '#6b7280'],
        });
        charts.status.render();

        charts.roles = new ApexCharts(document.querySelector('#coreUsersRolesChart'), {
            chart: { type: 'bar', height: 220, toolbar: { show: false } },
            series: [{
                name: 'Users',
                data: analytics.rolesDistribution.map((item) => Number(item.value || 0)),
            }],
            xaxis: {
                categories: analytics.rolesDistribution.map((item) => item.label),
            },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '48%' } },
            dataLabels: { enabled: false },
            colors: ['#155eef'],
        });
        charts.roles.render();

        window.Cocoty.coreUsersPage = {
            analytics: {
                statusDistribution: analytics.statusDistribution.map((item) => ({ ...item })),
                rolesDistribution: analytics.rolesDistribution.map((item) => ({ ...item })),
            },
            charts,
        };

        function setError(message) {
            if (!message) {
                $error.addClass('d-none').html('');
                return;
            }
            $error.removeClass('d-none').html(message);
        }

        function setRoles(values) {
            const selected = Array.isArray(values) ? values : [];
            if (rolesChoice) {
                rolesChoice.removeActiveItems();
                rolesChoice.setChoiceByValue(selected);
                return;
            }

            $(rolesSelect).val(selected).trigger('change');
        }

        function selectedRoles() {
            if (rolesChoice) {
                const values = rolesChoice.getValue(true);
                return Array.isArray(values) ? values : [];
            }
            return $(rolesSelect).val() || [];
        }

        function resetForm() {
            $id.val('');
            $firstName.val('');
            $lastName.val('');
            $username.val('');
            $email.val('');
            $phone.val('');
            $password.val('');
            $passwordConfirmation.val('');
            $avatar.val('');
            setRoles([]);
        }

        $('#openCoreUserCreateModal').on('click', function () {
            $title.text('Add User');
            resetForm();
            $password.prop('required', true);
            $passwordConfirmation.prop('required', true);
            setError('');
            modal.show();
        });

        $(document).on('click', '.js-core-user-edit', function () {
            const $btn = $(this);
            const rolesData = $btn.attr('data-roles');
            let roles = [];
            if (rolesData) {
                try {
                    roles = JSON.parse(rolesData);
                } catch (_error) {
                    roles = [];
                }
            }

            $title.text('Edit User');
            $id.val($btn.data('id'));
            $firstName.val($btn.data('first-name') || '');
            $lastName.val($btn.data('last-name') || '');
            $username.val($btn.data('username') || '');
            $email.val($btn.data('email') || '');
            $phone.val($btn.data('phone') || '');
            $password.val('');
            $passwordConfirmation.val('');
            $password.prop('required', false);
            $passwordConfirmation.prop('required', false);
            $avatar.val('');
            setRoles(roles);
            setError('');
            modal.show();
        });

        $(document).on('click', '.js-core-user-delete', function () {
            const id = $(this).data('id');
            window.cocoSwal.confirm({
                title: 'Delete User?',
                text: 'This action cannot be undone.',
                confirmButtonText: 'Yes, delete',
            }).then(function (confirmed) {
                if (!confirmed) return;

                $.ajax({
                    url: `${apiBase}/users/${id}`,
                    method: 'POST',
                    data: { _method: 'DELETE' },
                    headers: { Accept: 'application/json' },
                }).done(function () {
                    setError('');
                    window.cocoSwal.success('User deleted.');
                }).fail(function (xhr) {
                    const message = xhr.responseJSON?.message || 'Failed to delete user.';
                    setError(message);
                    window.cocoSwal.error(message);
                });
            });
        });

        $('#coreUserForm').on('submit', function (e) {
            e.preventDefault();
            setError('');
            $submit.prop('disabled', true).text('Saving...');

            const id = String($id.val() || '').trim();
            const formData = new FormData();

            formData.append('first_name', String($firstName.val() || '').trim());
            formData.append('last_name', String($lastName.val() || '').trim());
            formData.append('email', String($email.val() || '').trim());
            formData.append('phone', String($phone.val() || '').trim());

            const username = String($username.val() || '').trim();
            if (username) {
                formData.append('username', username);
            }

            const password = String($password.val() || '');
            const passwordConfirmation = String($passwordConfirmation.val() || '');
            if (password) {
                formData.append('password', password);
                formData.append('password_confirmation', passwordConfirmation);
            }

            const roles = selectedRoles();
            roles.forEach((role) => formData.append('roles[]', role));

            if ($avatar[0]?.files?.length) {
                formData.append('avatar', $avatar[0].files[0]);
            }

            if (id) {
                formData.append('_method', 'PUT');
            }

            $.ajax({
                url: id ? `${apiBase}/users/${id}` : `${apiBase}/users`,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { Accept: 'application/json' },
            }).done(function () {
                modal.hide();
                setError('');
                window.cocoSwal.success(id ? 'User updated.' : 'User created.');
            }).fail(function (xhr) {
                const details = xhr.responseJSON?.error?.details || xhr.responseJSON?.errors || {};
                const message = xhr.responseJSON?.message || 'Failed to save user.';
                const list = Object.values(details).flat().map((item) => `<li>${item}</li>`).join('');
                setError(list ? `${message}<ul class="mb-0 ps-3">${list}</ul>` : message);
                window.cocoSwal.error(message);
            }).always(function () {
                $submit.prop('disabled', false).text('Save');
            });
        });
    })();
</script>
@endpush
