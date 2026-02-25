@extends('layouts.app')

@section('title', 'Core Members | '.config('app.name'))

@section('content')
<div class="card border-0 radius-12 shadow-1 mb-24">
    <div class="card-body p-24">
        @include('codizium-core::pages.core.partials.page-header', [
            'title' => 'Members',
            'description' => 'Manage active members and review membership requests in one workspace.',
            'actions' => '<a href="'.route('core.members').'" class="btn btn-outline-primary">Members</a><a href="'.route('core.members.requests').'" class="btn btn-primary-600">Member Requests</a>'
        ])

        @include('codizium-core::pages.core.partials.flash')

        <div class="row g-3 mb-24">
            <div class="col-lg col-md-4 col-6">
                <div class="p-16 border radius-8">
                    <div class="text-secondary-light text-sm">Members</div>
                    <div class="fw-bold" id="core-members-stat-total">{{ $stats['members'] }}</div>
                    <small class="text-success">Active: <span id="core-members-stat-active">{{ $stats['activeMembers'] }}</span></small>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="p-16 border radius-8">
                    <div class="text-secondary-light text-sm">Deactivated</div>
                    <div class="fw-bold" id="core-members-stat-deactivated">{{ $stats['deactivatedMembers'] }}</div>
                    <small class="text-secondary-light">Members paused from active operations</small>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="p-16 border radius-8">
                    <div class="text-secondary-light text-sm">Member Requests</div>
                    <div class="fw-bold" id="core-members-requests-stat-total">{{ $stats['memberRequests'] }}</div>
                    <small class="text-warning">Pending: <span id="core-members-requests-stat-pending">{{ $stats['pendingMemberRequests'] }}</span></small>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="p-16 border radius-8">
                    <div class="text-secondary-light text-sm">Approved Requests</div>
                    <div class="fw-bold text-success" id="core-members-requests-stat-approved">{{ $stats['approvedMemberRequests'] }}</div>
                    <small class="text-secondary-light">Converted to members</small>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="p-16 border radius-8">
                    <div class="text-secondary-light text-sm">Rejected Requests</div>
                    <div class="fw-bold text-danger" id="core-members-requests-stat-rejected">{{ $stats['rejectedMemberRequests'] }}</div>
                    <small class="text-secondary-light">Declined submissions</small>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="border radius-8 p-12 h-100">
                    <h6 class="mb-8">Members by Status</h6>
                    <div id="coreMembersStatusChart" style="min-height: 240px;"></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="border radius-8 p-12 h-100">
                    <h6 class="mb-8">Request Status</h6>
                    <div id="coreMemberRequestsStatusChart" style="min-height: 240px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 radius-12 shadow-1">
    <div class="card-body p-24">
        <ul class="nav nav-tabs mb-3" id="coreMembersTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link {{ $activeTab === 'members' ? 'active' : '' }}"
                    id="core-members-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#core-members-pane"
                    type="button"
                    role="tab"
                    aria-controls="core-members-pane"
                    aria-selected="{{ $activeTab === 'members' ? 'true' : 'false' }}"
                >Members</button>
            </li>
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link {{ $activeTab === 'requests' ? 'active' : '' }}"
                    id="core-member-requests-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#core-member-requests-pane"
                    type="button"
                    role="tab"
                    aria-controls="core-member-requests-pane"
                    aria-selected="{{ $activeTab === 'requests' ? 'true' : 'false' }}"
                >Member Requests</button>
            </li>
        </ul>

        <div class="tab-content">
            <div
                class="tab-pane fade {{ $activeTab === 'members' ? 'show active' : '' }}"
                id="core-members-pane"
                role="tabpanel"
                aria-labelledby="core-members-tab"
            >
                <div class="table-responsive">
                    <table id="coreMembersTable" class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>KYC</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th class="text-end pe-24">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                @php
                                    $memberStatus = strtolower((string) ($item['status'] ?? 'active'));
                                    $memberKycStatus = strtolower((string) ($item['kyc_status'] ?? 'pending'));
                                @endphp
                                <tr data-row-id="{{ $item['id'] }}" data-status="{{ $memberStatus }}" data-kyc-status="{{ $memberKycStatus }}">
                                    <td>
                                        <div class="fw-semibold">{{ $item['name'] ?: '-' }}</div>
                                    </td>
                                    <td>{{ $item['email'] ?: '-' }}</td>
                                    <td>{{ $item['phone'] ?: '-' }}</td>
                                    <td>
                                        <span class="badge {{ $memberKycStatus === 'verified' ? 'bg-success' : ($memberKycStatus === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                            {{ ucfirst(str_replace('_', ' ', $memberKycStatus)) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $memberStatus === 'active' ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $memberStatus === 'active' ? 'Active' : 'Deactivated' }}
                                        </span>
                                    </td>
                                    <td>{{ isset($item['created_at']) ? \Illuminate\Support\Carbon::parse($item['created_at'])->format('Y-m-d') : '-' }}</td>
                                    <td class="text-end pe-24">
                                        <a
                                            href="{{ route('core.members.show', ['id' => $item['id']]) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="View member profile"
                                            aria-label="View member profile"
                                        ><i class="ri-eye-line"></i></a>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-light js-core-member-edit"
                                            data-id="{{ $item['id'] }}"
                                            data-first-name="{{ $item['first_name'] ?? '' }}"
                                            data-last-name="{{ $item['last_name'] ?? '' }}"
                                            data-email="{{ $item['email'] ?? '' }}"
                                            data-phone="{{ $item['phone'] ?? '' }}"
                                            data-status="{{ $memberStatus }}"
                                            title="Edit member"
                                            aria-label="Edit member"
                                        ><i class="ri-edit-line"></i></button>
                                        <button
                                            type="button"
                                            class="btn btn-sm {{ $memberStatus === 'active' ? 'btn-danger' : 'btn-success' }} js-core-member-toggle"
                                            data-id="{{ $item['id'] }}"
                                            data-first-name="{{ $item['first_name'] ?? '' }}"
                                            data-last-name="{{ $item['last_name'] ?? '' }}"
                                            data-email="{{ $item['email'] ?? '' }}"
                                            data-phone="{{ $item['phone'] ?? '' }}"
                                            data-next-status="{{ $memberStatus === 'active' ? 'deactivated' : 'active' }}"
                                            title="{{ $memberStatus === 'active' ? 'Deactivate member' : 'Activate member' }}"
                                            aria-label="{{ $memberStatus === 'active' ? 'Deactivate member' : 'Activate member' }}"
                                        ><i class="{{ $memberStatus === 'active' ? 'ri-user-unfollow-line' : 'ri-user-follow-line' }}"></i></button>
                                    </td>
                                </tr>
                            @empty
                                <tr class="core-members-empty-row">
                                    <td colspan="7" class="text-center py-4">No members found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                class="tab-pane fade {{ $activeTab === 'requests' ? 'show active' : '' }}"
                id="core-member-requests-pane"
                role="tabpanel"
                aria-labelledby="core-member-requests-tab"
            >
                <div class="row g-2 mb-3">
                    <div class="col-lg-4">
                        <label class="form-label">Filter Status</label>
                        <select id="coreMemberRequestFilter" class="form-select choice">
                            <option value="all">All</option>
                            <option value="pending">Pending</option>
                            <option value="under_review">Under Review</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="coreMemberRequestsTable" class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Requested</th>
                                <th class="text-end pe-24">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($memberRequests as $item)
                                @php
                                    $requestStatus = strtolower((string) ($item['status'] ?? 'pending'));
                                    $canReview = in_array($requestStatus, ['pending', 'under_review'], true);
                                @endphp
                                <tr data-row-id="{{ $item['id'] }}" data-status="{{ $requestStatus }}">
                                    <td>
                                        <div class="fw-semibold">{{ $item['name'] ?: '-' }}</div>
                                        {{-- <small class="text-secondary-light">{{ $item['user_id'] ?: 'No linked user' }}</small> --}}
                                    </td>
                                    <td>{{ $item['email'] ?: '-' }}</td>
                                    <td>{{ $item['phone'] ?: '-' }}</td>
                                    <td>
                                        <span class="badge {{ $requestStatus === 'approved' ? 'bg-success' : ($requestStatus === 'rejected' ? 'bg-danger' : ($requestStatus === 'under_review' ? 'bg-info' : 'bg-warning text-dark')) }}">
                                            {{ ucfirst(str_replace('_', ' ', $requestStatus)) }}
                                        </span>
                                    </td>
                                    <td>{{ isset($item['created_at']) ? \Illuminate\Support\Carbon::parse($item['created_at'])->format('Y-m-d H:i') : '-' }}</td>
                                    <td class="text-end pe-24">
                                        <a
                                            href="{{ route('core.members.requests.show', ['id' => $item['id']]) }}"
                                            class="btn btn-sm btn-outline-primary"
                                            title="View member request profile"
                                            aria-label="View member request profile"
                                        ><i class="ri-eye-line"></i></a>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-light js-core-member-request-review"
                                            data-id="{{ $item['id'] }}"
                                            data-name="{{ $item['name'] ?? '' }}"
                                            data-first-name="{{ $item['first_name'] ?? '' }}"
                                            data-last-name="{{ $item['last_name'] ?? '' }}"
                                            data-email="{{ $item['email'] ?? '' }}"
                                            data-phone="{{ $item['phone'] ?? '' }}"
                                            data-status="{{ $requestStatus }}"
                                            data-created-at="{{ $item['created_at'] ?? '' }}"
                                            title="Review member request"
                                            aria-label="Review member request"
                                        ><i class="ri-search-eye-line"></i></button>
                                        @if ($canReview)
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-success js-core-member-request-approve"
                                                data-id="{{ $item['id'] }}"
                                                title="Approve request"
                                                aria-label="Approve request"
                                            ><i class="ri-check-line"></i></button>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-danger js-core-member-request-reject"
                                                data-id="{{ $item['id'] }}"
                                                title="Reject request"
                                                aria-label="Reject request"
                                            ><i class="ri-close-line"></i></button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr class="core-member-requests-empty-row">
                                    <td colspan="6" class="text-center py-4">No member requests found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade right-drawer-modal drawer-sm" id="coreMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="coreMemberForm">
                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="coreMemberFormError"></div>
                    <input type="hidden" id="coreMemberId">

                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" id="coreMemberFirstName" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="coreMemberLastName" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="coreMemberEmail">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" id="coreMemberPhone">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Status</label>
                            <select id="coreMemberStatus" class="form-select">
                                <option value="active">Active</option>
                                <option value="deactivated">Deactivated</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-600" id="coreMemberSubmitBtn">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade right-drawer-modal drawer-sm" id="coreMemberRequestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Member Request Review</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" id="coreMemberRequestActionError"></div>

                <input type="hidden" id="coreMemberRequestId">

                <dl class="row mb-0">
                    <dt class="col-sm-4">Name</dt>
                    <dd class="col-sm-8" id="coreMemberRequestName">-</dd>
                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8" id="coreMemberRequestEmail">-</dd>
                    <dt class="col-sm-4">Phone</dt>
                    <dd class="col-sm-8" id="coreMemberRequestPhone">-</dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8" id="coreMemberRequestStatus">-</dd>
                    <dt class="col-sm-4">Requested</dt>
                    <dd class="col-sm-8" id="coreMemberRequestDate">-</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" id="coreMemberRequestRejectBtn">Reject</button>
                <button type="button" class="btn btn-success" id="coreMemberRequestApproveBtn">Approve</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const memberDetailTemplate = @json(route('core.members.show', ['id' => '__ID__']));
        const memberRequestDetailTemplate = @json(route('core.members.requests.show', ['id' => '__ID__']));
        const updateMemberTemplate = @json(route('core.members.update', ['id' => '__ID__']));
        const approveMemberRequestTemplate = @json(route('core.members.requests.approve', ['id' => '__ID__']));
        const rejectMemberRequestTemplate = @json(route('core.members.requests.reject', ['id' => '__ID__']));

        const stats = @json($stats);
        const analytics = @json($analytics);

        const membersTableEl = document.querySelector('#coreMembersTable');
        const memberRequestsTableEl = document.querySelector('#coreMemberRequestsTable');

        if (membersTableEl) {
            new DataTable('#coreMembersTable', {
                pageLength: 10,
                order: [[5, 'desc']],
            });
        }

        if (memberRequestsTableEl) {
            new DataTable('#coreMemberRequestsTable', {
                pageLength: 10,
                order: [[4, 'desc']],
            });
        }

        function normalizeStatus(value, fallback = 'pending') {
            const normalized = String(value || '').trim().toLowerCase().replaceAll(' ', '_');
            return normalized || fallback;
        }

        function ucWords(value) {
            return String(value || '')
                .replaceAll('_', ' ')
                .replace(/\b\w/g, function (char) { return char.toUpperCase(); });
        }

        function escapeHtml(value) {
            return String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function formatDate(value) {
            if (!value) return '-';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) {
                return String(value).slice(0, 10);
            }
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function formatDateTime(value) {
            if (!value) return '-';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) {
                return String(value).replace('T', ' ').slice(0, 16);
            }
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            const h = String(date.getHours()).padStart(2, '0');
            const i = String(date.getMinutes()).padStart(2, '0');
            return `${y}-${m}-${d} ${h}:${i}`;
        }

        function buildUrl(template, id) {
            return template.replace('__ID__', encodeURIComponent(String(id)));
        }

        function memberStatusBadge(status) {
            const normalized = normalizeStatus(status, 'active');
            return normalized === 'active'
                ? '<span class="badge bg-success">Active</span>'
                : '<span class="badge bg-secondary">Deactivated</span>';
        }

        function memberKycStatusBadge(status) {
            const normalized = normalizeStatus(status, 'pending');
            if (normalized === 'verified') {
                return '<span class="badge bg-success">Verified</span>';
            }

            if (normalized === 'rejected') {
                return '<span class="badge bg-danger">Rejected</span>';
            }

            return '<span class="badge bg-warning text-dark">Pending</span>';
        }

        function memberRequestStatusBadge(status) {
            const normalized = normalizeStatus(status, 'pending');

            if (normalized === 'approved') {
                return '<span class="badge bg-success">Approved</span>';
            }

            if (normalized === 'rejected') {
                return '<span class="badge bg-danger">Rejected</span>';
            }

            if (normalized === 'under_review') {
                return '<span class="badge bg-info">Under Review</span>';
            }

            return '<span class="badge bg-warning text-dark">Pending</span>';
        }

        function memberRowHtml(item) {
            const status = normalizeStatus(item.status, 'active');
            const kycStatus = normalizeStatus(item.kyc_status || item.meta?.kyc_status, 'pending');
            const createdAt = formatDate(item.created_at || item.at);
            const firstName = String(item.meta?.first_name || item.first_name || '').trim();
            const lastName = String(item.meta?.last_name || item.last_name || '').trim();
            const id = String(item.id || '');
            const nextStatus = status === 'active' ? 'deactivated' : 'active';

            return `
                <tr data-row-id="${escapeHtml(id)}" data-status="${escapeHtml(status)}" data-kyc-status="${escapeHtml(kycStatus)}">
                    <td>
                        <div class="fw-semibold">${escapeHtml(item.name || '-')}</div>
                        <small class="text-secondary-light">${escapeHtml(item.user_id || item.meta?.user_id || 'No linked user')}</small>
                    </td>
                    <td>${escapeHtml(item.email || '-')}</td>
                    <td>${escapeHtml(item.phone || '-')}</td>
                    <td>${memberKycStatusBadge(kycStatus)}</td>
                    <td>${memberStatusBadge(status)}</td>
                    <td>${escapeHtml(createdAt)}</td>
                    <td class="text-end pe-24">
                        <a
                            href="${escapeHtml(buildUrl(memberDetailTemplate, id))}"
                            class="btn btn-sm btn-outline-primary"
                            title="View member profile"
                            aria-label="View member profile"
                        ><i class="ri-eye-line"></i></a>
                        <button
                            type="button"
                            class="btn btn-sm btn-light js-core-member-edit"
                            data-id="${escapeHtml(id)}"
                            data-first-name="${escapeHtml(firstName)}"
                            data-last-name="${escapeHtml(lastName)}"
                            data-email="${escapeHtml(item.email || '')}"
                            data-phone="${escapeHtml(item.phone || '')}"
                            data-status="${escapeHtml(status)}"
                            title="Edit member"
                            aria-label="Edit member"
                        ><i class="ri-edit-line"></i></button>
                        <button
                            type="button"
                            class="btn btn-sm ${status === 'active' ? 'btn-danger' : 'btn-success'} js-core-member-toggle"
                            data-id="${escapeHtml(id)}"
                            data-first-name="${escapeHtml(firstName)}"
                            data-last-name="${escapeHtml(lastName)}"
                            data-email="${escapeHtml(item.email || '')}"
                            data-phone="${escapeHtml(item.phone || '')}"
                            data-next-status="${escapeHtml(nextStatus)}"
                            title="${status === 'active' ? 'Deactivate member' : 'Activate member'}"
                            aria-label="${status === 'active' ? 'Deactivate member' : 'Activate member'}"
                        ><i class="${status === 'active' ? 'ri-user-unfollow-line' : 'ri-user-follow-line'}"></i></button>
                    </td>
                </tr>
            `;
        }

        function requestRowHtml(item) {
            const status = normalizeStatus(item.status, 'pending');
            const canReview = ['pending', 'under_review'].includes(status);
            const id = String(item.id || '');
            const createdAt = formatDateTime(item.created_at || item.at);
            const firstName = String(item.meta?.first_name || item.first_name || '').trim();
            const lastName = String(item.meta?.last_name || item.last_name || '').trim();

            return `
                <tr data-row-id="${escapeHtml(id)}" data-status="${escapeHtml(status)}">
                    <td>
                        <div class="fw-semibold">${escapeHtml(item.name || '-')}</div>
                        <small class="text-secondary-light">${escapeHtml(item.user_id || item.meta?.user_id || 'No linked user')}</small>
                    </td>
                    <td>${escapeHtml(item.email || '-')}</td>
                    <td>${escapeHtml(item.phone || '-')}</td>
                    <td>${memberRequestStatusBadge(status)}</td>
                    <td>${escapeHtml(createdAt)}</td>
                    <td class="text-end pe-24">
                        <a
                            href="${escapeHtml(buildUrl(memberRequestDetailTemplate, id))}"
                            class="btn btn-sm btn-outline-primary"
                            title="View member request profile"
                            aria-label="View member request profile"
                        ><i class="ri-eye-line"></i></a>
                        <button
                            type="button"
                            class="btn btn-sm btn-light js-core-member-request-review"
                            data-id="${escapeHtml(id)}"
                            data-name="${escapeHtml(item.name || '')}"
                            data-first-name="${escapeHtml(firstName)}"
                            data-last-name="${escapeHtml(lastName)}"
                            data-email="${escapeHtml(item.email || '')}"
                            data-phone="${escapeHtml(item.phone || '')}"
                            data-status="${escapeHtml(status)}"
                            data-created-at="${escapeHtml(item.created_at || item.at || '')}"
                            title="Review member request"
                            aria-label="Review member request"
                        ><i class="ri-search-eye-line"></i></button>
                        ${canReview ? `<button type="button" class="btn btn-sm btn-success js-core-member-request-approve" data-id="${escapeHtml(id)}" title="Approve request" aria-label="Approve request"><i class="ri-check-line"></i></button>` : ''}
                        ${canReview ? `<button type="button" class="btn btn-sm btn-danger js-core-member-request-reject" data-id="${escapeHtml(id)}" title="Reject request" aria-label="Reject request"><i class="ri-close-line"></i></button>` : ''}
                    </td>
                </tr>
            `;
        }

        function ensureEmptyRow(tableSelector, emptyClass, colspan, text) {
            const $tbody = $(`${tableSelector} tbody`);
            if ($tbody.find('tr[data-row-id]').length) {
                return;
            }

            $tbody.html(`<tr class="${emptyClass}"><td colspan="${colspan}" class="text-center py-4">${escapeHtml(text)}</td></tr>`);
        }

        function upsertRow(tableSelector, rowId, html, emptyClass) {
            const $tbody = $(`${tableSelector} tbody`);
            $tbody.find(`.${emptyClass}`).remove();

            const $existing = $tbody.find(`tr[data-row-id="${String(rowId)}"]`);
            if ($existing.length) {
                $existing.replaceWith(html);
                return;
            }

            $tbody.prepend(html);
        }

        function applyRequestFilter() {
            const value = normalizeStatus($('#coreMemberRequestFilter').val(), 'all');

            $('#coreMemberRequestsTable tbody tr[data-row-id]').each(function () {
                const status = normalizeStatus($(this).attr('data-status'), 'pending');
                if (value === 'all' || status === value) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }

        function countStatuses(selector, fallback) {
            const counts = {};
            $(`${selector} tr[data-row-id]`).each(function () {
                const status = normalizeStatus($(this).attr('data-status'), fallback);
                counts[status] = (counts[status] || 0) + 1;
            });
            return counts;
        }

        function setStat(id, value) {
            const el = document.getElementById(id);
            if (el) {
                el.textContent = String(value);
            }
        }

        const charts = {};

        charts.membersStatus = new ApexCharts(document.querySelector('#coreMembersStatusChart'), {
            chart: { type: 'donut', height: 240 },
            series: analytics.membersByStatus.length
                ? analytics.membersByStatus.map((item) => Number(item.value || 0))
                : [1],
            labels: analytics.membersByStatus.length
                ? analytics.membersByStatus.map((item) => item.label)
                : ['No Data'],
            legend: { position: 'bottom' },
            colors: ['#15803d', '#6b7280', '#0ea5e9', '#f59e0b'],
        });
        charts.membersStatus.render();

        charts.requestsStatus = new ApexCharts(document.querySelector('#coreMemberRequestsStatusChart'), {
            chart: { type: 'bar', height: 240, toolbar: { show: false } },
            series: [{
                name: 'Requests',
                data: analytics.memberRequestsByStatus.map((item) => Number(item.value || 0)),
            }],
            xaxis: {
                categories: analytics.memberRequestsByStatus.map((item) => item.label),
            },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '50%' } },
            dataLabels: { enabled: false },
            colors: ['#155eef'],
        });
        charts.requestsStatus.render();

        window.Cocoty = window.Cocoty || {};
        window.Cocoty.coreMembersPage = {
            stats: { ...stats },
            analytics: {
                membersByStatus: analytics.membersByStatus.map((item) => ({ ...item })),
                memberRequestsByStatus: analytics.memberRequestsByStatus.map((item) => ({ ...item })),
            },
            charts,
        };

        function updateChartsFromState() {
            const pageState = window.Cocoty?.coreMembersPage;
            if (!pageState) {
                return;
            }

            const memberStatusSeries = pageState.analytics.membersByStatus;
            const requestStatusSeries = pageState.analytics.memberRequestsByStatus;

            if (pageState.charts.membersStatus) {
                const labels = memberStatusSeries.map((item) => item.label);
                const values = memberStatusSeries.map((item) => Number(item.value || 0));
                pageState.charts.membersStatus.updateOptions({ labels: labels.length ? labels : ['No Data'] });
                pageState.charts.membersStatus.updateSeries(values.length ? values : [1]);
            }

            if (pageState.charts.requestsStatus) {
                pageState.charts.requestsStatus.updateOptions({
                    xaxis: {
                        categories: requestStatusSeries.map((item) => item.label),
                    },
                });

                pageState.charts.requestsStatus.updateSeries([{
                    name: 'Requests',
                    data: requestStatusSeries.map((item) => Number(item.value || 0)),
                }]);
            }
        }

        function recalculateStatsAndCharts() {
            const pageState = window.Cocoty?.coreMembersPage;
            if (!pageState) {
                return;
            }

            const memberCounts = countStatuses('#coreMembersTable tbody', 'active');
            const requestCounts = countStatuses('#coreMemberRequestsTable tbody', 'pending');

            const totalMembers = Object.values(memberCounts).reduce((sum, value) => sum + Number(value || 0), 0);
            const activeMembers = Number(memberCounts.active || 0);
            const deactivatedMembers = Math.max(0, totalMembers - activeMembers);

            const totalRequests = Object.values(requestCounts).reduce((sum, value) => sum + Number(value || 0), 0);
            const pendingRequests = Number(requestCounts.pending || 0);
            const approvedRequests = Number(requestCounts.approved || 0);
            const rejectedRequests = Number(requestCounts.rejected || 0);

            pageState.stats.members = totalMembers;
            pageState.stats.activeMembers = activeMembers;
            pageState.stats.deactivatedMembers = deactivatedMembers;
            pageState.stats.memberRequests = totalRequests;
            pageState.stats.pendingMemberRequests = pendingRequests;
            pageState.stats.approvedMemberRequests = approvedRequests;
            pageState.stats.rejectedMemberRequests = rejectedRequests;

            pageState.analytics.membersByStatus = Object.entries(memberCounts)
                .map(([status, value]) => ({
                    label: ucWords(status),
                    value: Number(value || 0),
                }))
                .filter((item) => item.value > 0);

            pageState.analytics.memberRequestsByStatus = Object.entries(requestCounts)
                .map(([status, value]) => ({
                    label: ucWords(status),
                    value: Number(value || 0),
                }))
                .filter((item) => item.value > 0);

            setStat('core-members-stat-total', totalMembers);
            setStat('core-members-stat-active', activeMembers);
            setStat('core-members-stat-deactivated', deactivatedMembers);
            setStat('core-members-requests-stat-total', totalRequests);
            setStat('core-members-requests-stat-pending', pendingRequests);
            setStat('core-members-requests-stat-approved', approvedRequests);
            setStat('core-members-requests-stat-rejected', rejectedRequests);

            updateChartsFromState();
        }

        const memberModal = new bootstrap.Modal(document.getElementById('coreMemberModal'));
        const memberRequestModal = new bootstrap.Modal(document.getElementById('coreMemberRequestModal'));

        const $memberFormError = $('#coreMemberFormError');
        const $memberSubmitBtn = $('#coreMemberSubmitBtn');

        const $memberId = $('#coreMemberId');
        const $memberFirstName = $('#coreMemberFirstName');
        const $memberLastName = $('#coreMemberLastName');
        const $memberEmail = $('#coreMemberEmail');
        const $memberPhone = $('#coreMemberPhone');
        const memberStatusSelect = document.getElementById('coreMemberStatus');

        const $memberRequestActionError = $('#coreMemberRequestActionError');
        const $memberRequestId = $('#coreMemberRequestId');

        let memberStatusChoice = null;
        if (memberStatusSelect && window.Choices) {
            memberStatusChoice = new window.Choices(memberStatusSelect, {
                searchEnabled: false,
                shouldSort: false,
                itemSelectText: '',
            });
        }

        function selectedMemberStatus() {
            if (memberStatusChoice) {
                const value = memberStatusChoice.getValue(true);
                return Array.isArray(value) ? String(value[0] || 'active') : String(value || 'active');
            }

            return String(memberStatusSelect?.value || 'active');
        }

        function setMemberStatus(value) {
            const normalized = normalizeStatus(value, 'active');
            if (memberStatusChoice) {
                memberStatusChoice.setChoiceByValue(normalized);
                return;
            }

            if (memberStatusSelect) {
                memberStatusSelect.value = normalized;
            }
        }

        function setMemberError(message) {
            if (!message) {
                $memberFormError.addClass('d-none').html('');
                return;
            }

            $memberFormError.removeClass('d-none').html(message);
        }

        function setRequestActionError(message) {
            if (!message) {
                $memberRequestActionError.addClass('d-none').html('');
                return;
            }

            $memberRequestActionError.removeClass('d-none').html(message);
        }

        function memberPayloadFromInputs(statusOverride) {
            return {
                id: String($memberId.val() || '').trim(),
                first_name: String($memberFirstName.val() || '').trim(),
                last_name: String($memberLastName.val() || '').trim(),
                email: String($memberEmail.val() || '').trim(),
                phone_number: String($memberPhone.val() || '').trim(),
                status: normalizeStatus(statusOverride || selectedMemberStatus(), 'active'),
            };
        }

        function submitMemberUpdate(payload) {
            return $.ajax({
                url: buildUrl(updateMemberTemplate, payload.id),
                method: 'POST',
                data: {
                    _method: 'PUT',
                    first_name: payload.first_name,
                    last_name: payload.last_name,
                    email: payload.email,
                    phone_number: payload.phone_number,
                    status: payload.status,
                },
                headers: { Accept: 'application/json' },
            });
        }

        $(document).on('click', '.js-core-member-edit', function () {
            const $btn = $(this);

            $memberId.val($btn.data('id'));
            $memberFirstName.val($btn.data('first-name') || '');
            $memberLastName.val($btn.data('last-name') || '');
            $memberEmail.val($btn.data('email') || '');
            $memberPhone.val($btn.data('phone') || '');
            setMemberStatus($btn.data('status') || 'active');
            setMemberError('');

            memberModal.show();
        });

        $('#coreMemberForm').on('submit', function (event) {
            event.preventDefault();

            const payload = memberPayloadFromInputs();
            if (!payload.id) {
                setMemberError('Member identifier is missing.');
                return;
            }

            $memberSubmitBtn.prop('disabled', true).text('Saving...');
            setMemberError('');

            submitMemberUpdate(payload)
                .done(function (response) {
                    const item = response?.data || payload;
                    upsertRow('#coreMembersTable', item.id, memberRowHtml(item), 'core-members-empty-row');
                    ensureEmptyRow('#coreMembersTable', 'core-members-empty-row', 7, 'No members found.');
                    recalculateStatsAndCharts();
                    memberModal.hide();
                    window.cocoSwal?.success('Member updated successfully.');
                })
                .fail(function (xhr) {
                    const message = xhr.responseJSON?.message || 'Failed to update member.';
                    const details = xhr.responseJSON?.errors || xhr.responseJSON?.error?.details || {};
                    const list = Object.values(details).flat().map((item) => `<li>${item}</li>`).join('');
                    setMemberError(list ? `${message}<ul class="mb-0 ps-3">${list}</ul>` : message);
                    window.cocoSwal?.error(message);
                })
                .always(function () {
                    $memberSubmitBtn.prop('disabled', false).text('Save');
                });
        });

        $(document).on('click', '.js-core-member-toggle', function () {
            const $btn = $(this);
            const id = String($btn.data('id') || '').trim();
            const nextStatus = normalizeStatus($btn.data('next-status'), 'active');

            if (!id) {
                return;
            }

            const payload = {
                id,
                first_name: String($btn.data('first-name') || '').trim(),
                last_name: String($btn.data('last-name') || '').trim(),
                email: String($btn.data('email') || '').trim(),
                phone_number: String($btn.data('phone') || '').trim(),
                status: nextStatus,
            };

            const actionLabel = nextStatus === 'active' ? 'activate' : 'deactivate';

            window.cocoSwal.confirm({
                title: `${ucWords(actionLabel)} member?`,
                text: `This will ${actionLabel} this member account.`,
                confirmButtonText: `Yes, ${actionLabel}`,
            }).then(function (confirmed) {
                if (!confirmed) return;

                submitMemberUpdate(payload)
                    .done(function (response) {
                        const item = response?.data || payload;
                        upsertRow('#coreMembersTable', item.id, memberRowHtml(item), 'core-members-empty-row');
                        recalculateStatsAndCharts();
                        window.cocoSwal?.success(`Member ${actionLabel}d successfully.`);
                    })
                    .fail(function (xhr) {
                        const message = xhr.responseJSON?.message || `Failed to ${actionLabel} member.`;
                        window.cocoSwal?.error(message);
                    });
            });
        });

        function populateRequestModal($btn) {
            const id = String($btn.data('id') || '').trim();
            const name = String($btn.data('name') || '').trim() || `${String($btn.data('first-name') || '')} ${String($btn.data('last-name') || '')}`.trim();
            const email = String($btn.data('email') || '').trim();
            const phone = String($btn.data('phone') || '').trim();
            const status = normalizeStatus($btn.data('status'), 'pending');
            const createdAt = $btn.data('created-at');

            $memberRequestId.val(id);
            $('#coreMemberRequestName').text(name || '-');
            $('#coreMemberRequestEmail').text(email || '-');
            $('#coreMemberRequestPhone').text(phone || '-');
            $('#coreMemberRequestStatus').text(ucWords(status));
            $('#coreMemberRequestDate').text(formatDateTime(createdAt));

            const canReview = ['pending', 'under_review'].includes(status);
            $('#coreMemberRequestApproveBtn').prop('disabled', !canReview);
            $('#coreMemberRequestRejectBtn').prop('disabled', !canReview);
            setRequestActionError('');
        }

        function submitRequestAction(action, requestId) {
            const url = action === 'approve'
                ? buildUrl(approveMemberRequestTemplate, requestId)
                : buildUrl(rejectMemberRequestTemplate, requestId);

            return $.ajax({
                url,
                method: 'POST',
                headers: { Accept: 'application/json' },
            });
        }

        function runRequestAction(action, requestId) {
            const verb = action === 'approve' ? 'approve' : 'reject';

            submitRequestAction(action, requestId)
                .done(function (response) {
                    const requestItem = response?.data?.request || response?.data || {};
                    if (requestItem?.id) {
                        upsertRow('#coreMemberRequestsTable', requestItem.id, requestRowHtml(requestItem), 'core-member-requests-empty-row');
                    }

                    const memberItem = response?.data?.member || null;
                    if (memberItem?.id) {
                        upsertRow('#coreMembersTable', memberItem.id, memberRowHtml(memberItem), 'core-members-empty-row');
                    }

                    ensureEmptyRow('#coreMemberRequestsTable', 'core-member-requests-empty-row', 6, 'No member requests found.');
                    ensureEmptyRow('#coreMembersTable', 'core-members-empty-row', 7, 'No members found.');
                    applyRequestFilter();
                    recalculateStatsAndCharts();
                    memberRequestModal.hide();

                    window.cocoSwal?.success(`Member request ${verb}d successfully.`);
                })
                .fail(function (xhr) {
                    const message = xhr.responseJSON?.message || `Failed to ${verb} request.`;
                    setRequestActionError(message);
                    window.cocoSwal?.error(message);
                });
        }

        $(document).on('click', '.js-core-member-request-review', function () {
            const $btn = $(this);
            populateRequestModal($btn);
            memberRequestModal.show();
        });

        $(document).on('click', '.js-core-member-request-approve, .js-core-member-request-reject', function () {
            const id = String($(this).data('id') || '').trim();
            if (!id) {
                return;
            }

            const action = $(this).hasClass('js-core-member-request-approve') ? 'approve' : 'reject';
            const label = action === 'approve' ? 'Approve' : 'Reject';

            window.cocoSwal.confirm({
                title: `${label} member request?`,
                text: `This will ${action} the selected member request.`,
                confirmButtonText: `Yes, ${label.toLowerCase()}`,
            }).then(function (confirmed) {
                if (!confirmed) return;
                runRequestAction(action, id);
            });
        });

        $('#coreMemberRequestApproveBtn').on('click', function () {
            const id = String($memberRequestId.val() || '').trim();
            if (!id) return;

            runRequestAction('approve', id);
        });

        $('#coreMemberRequestRejectBtn').on('click', function () {
            const id = String($memberRequestId.val() || '').trim();
            if (!id) return;

            runRequestAction('reject', id);
        });

        $('#coreMemberRequestFilter').on('change', function () {
            applyRequestFilter();
        });

        window.addEventListener('core:entity.changed', function (event) {
            const payload = event?.detail || {};

            if (payload.entity === 'member' && payload.id) {
                if (payload.action === 'deleted') {
                    $(`#coreMembersTable tbody tr[data-row-id="${String(payload.id)}"]`).remove();
                    ensureEmptyRow('#coreMembersTable', 'core-members-empty-row', 7, 'No members found.');
                } else {
                    upsertRow('#coreMembersTable', payload.id, memberRowHtml(payload), 'core-members-empty-row');
                }
            }

            if (payload.entity === 'member_request' && payload.id) {
                if (payload.action === 'deleted') {
                    $(`#coreMemberRequestsTable tbody tr[data-row-id="${String(payload.id)}"]`).remove();
                    ensureEmptyRow('#coreMemberRequestsTable', 'core-member-requests-empty-row', 6, 'No member requests found.');
                } else {
                    upsertRow('#coreMemberRequestsTable', payload.id, requestRowHtml(payload), 'core-member-requests-empty-row');
                    applyRequestFilter();
                }
            }

            recalculateStatsAndCharts();
        });

        applyRequestFilter();
        recalculateStatsAndCharts();
    })();
</script>
@endpush
