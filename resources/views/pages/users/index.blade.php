@extends('layouts.app')

@section('title', 'Users | '.config('app.name'))

@section('content')

    <!-- Page Header -->
    <div class="d-flex d-block align-items-center justify-content-between flex-wrap gap-3 mb-3">
        <div>
            <h6>Users</h6>
        </div>
        <div class="d-flex my-xl-auto right-content align-items-center flex-wrap gap-2">
            <div class="dropdown">
                <a href="javascript:void(0);" class="btn btn-outline-white d-inline-flex align-items-center"
                    data-bs-toggle="dropdown">
                    <i class="isax isax-export-1 me-1"></i>Export
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a class="dropdown-item" href="#">Download as PDF</a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="#">Download as Excel</a>
                    </li>
                </ul>
            </div>
            <div>
                <a href="javascript:void(0);" class="btn btn-primary d-flex align-items-center" data-bs-toggle="modal"
                    data-bs-target="#add_modal">
                    <i class="isax isax-add-circle5 me-1"></i>New User
                </a>
            </div>
        </div>
    </div>
    <!-- End Page Header -->

    <div class="mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center flex-wrap gap-2">
                <div class="table-search d-flex align-items-center mb-0">
                    <div class="search-input">
                        <a href="javascript:void(0);" class="btn-searchset"><i
                                class="isax isax-search-normal fs-12"></i></a>
                    </div>
                </div>
                <a class="btn btn-outline-white fw-normal d-inline-flex align-items-center" href="javascript:void(0);"
                    data-bs-toggle="offcanvas" data-bs-target="#customcanvas">
                    <i class="isax isax-filter me-1"></i>Filter
                </a>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <div class="dropdown">
                    <a href="javascript:void(0);"
                        class="dropdown-toggle btn btn-outline-white d-inline-flex align-items-center"
                        data-bs-toggle="dropdown">
                        <i class="isax isax-sort me-1"></i>Sort By : <span class="fw-normal ms-1">Latest</span>
                    </a>
                    <ul class="dropdown-menu  dropdown-menu-end">
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item">Latest</a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item">Oldest</a>
                        </li>
                    </ul>
                </div>
                <div class="dropdown">
                    <a href="javascript:void(0);"
                        class="dropdown-toggle btn btn-outline-white d-inline-flex align-items-center"
                        data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        <i class="isax isax-grid-3 me-1"></i>Column
                    </a>
                    <ul class="dropdown-menu  dropdown-menu">
                        <li>
                            <label class="dropdown-item d-flex align-items-center form-switch">
                                <i class="fa-solid fa-grip-vertical me-3 text-default"></i>
                                <input class="form-check-input m-0 me-2" type="checkbox" checked>
                                <span>User</span>
                            </label>
                        </li>
                        <li>
                            <label class="dropdown-item d-flex align-items-center form-switch">
                                <i class="fa-solid fa-grip-vertical me-3 text-default"></i>
                                <input class="form-check-input m-0 me-2" type="checkbox" checked>
                                <span>Phone</span>
                            </label>
                        </li>
                        <li>
                            <label class="dropdown-item d-flex align-items-center form-switch">
                                <i class="fa-solid fa-grip-vertical me-3 text-default"></i>
                                <input class="form-check-input m-0 me-2" type="checkbox" checked>
                                <span>Role</span>
                            </label>
                        </li>
                        <li>
                            <label class="dropdown-item d-flex align-items-center form-switch">
                                <i class="fa-solid fa-grip-vertical me-3 text-default"></i>
                                <input class="form-check-input m-0 me-2" type="checkbox">
                                <span>Last Activity</span>
                            </label>
                        </li>
                        <li>
                            <label class="dropdown-item d-flex align-items-center form-switch">
                                <i class="fa-solid fa-grip-vertical me-3 text-default"></i>
                                <input class="form-check-input m-0 me-2" type="checkbox" checked>
                                <span>Created On</span>
                            </label>
                        </li>
                        <li>
                            <label class="dropdown-item d-flex align-items-center form-switch">
                                <i class="fa-solid fa-grip-vertical me-3 text-default"></i>
                                <input class="form-check-input m-0 me-2" type="checkbox" checked>
                                <span>Status</span>
                            </label>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="align-items-center gap-2 flex-wrap filter-info mt-3">
            <h6 class="fs-13 fw-semibold">Filters</h6>
            <span class="tag bg-light border rounded-1 fs-12 text-dark badge"><span
                    class="num-count d-inline-flex align-items-center justify-content-center bg-success fs-10 me-1">5</span>Users
                Selected<span class="ms-1 tag-close"><i class="fa-solid fa-x fs-10"></i></span></span>
            <span class="tag bg-light border rounded-1 fs-12 text-dark badge"><span
                    class="num-count d-inline-flex align-items-center justify-content-center bg-success fs-10 me-1">5</span>Status
                Selected<span class="ms-1 tag-close"><i class="fa-solid fa-x fs-10"></i></span></span>
            <a href="#" class="link-danger fw-medium text-decoration-underline ms-md-1">Clear All</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-nowrap datatable">
            <thead class="thead-light">
                <tr>
                    <th class="no-sort">
                        <div class="form-check form-check-md">
                            <input class="form-check-input" type="checkbox" id="select-all">
                        </div>
                    </th>
                    <th>User</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th class="no-sort">Last Activity</th>
                    <th>Create On</th>
                    <th class="no-sort">Status</th>
                    <th class="no-sort"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>
                            <div class="form-check form-check-md">
                                <input class="form-check-input" type="checkbox">
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <a href="javascript:void(0);"
                                    class="avatar avatar-sm rounded-circle me-2 flex-shrink-0">

                                    <img src="{{ $user->hasAttachment('profile-icon') ? $user->getAttachment('profile-icon')->file_url : asset('assets/img/favicon.png') }}"
                                        class="rounded-circle" alt="img" height="35px" width="35px"
                                        style="height: 35px !important; width: 35px !important;">
                                </a>
                                <div>
                                    <h6 class="fs-14 fw-medium mb-0"><a
                                            href="javascript:void(0);">{{ $user->name }}</a>
                                    </h6>
                                </div>
                            </div>
                        </td>
                        <td>{{ $user->phone }}</td>
                        <td class="text-dark">{{ $user->roles->pluck('name') }}</td>
                        <td class="text-dark">-</td>
                        <td>{{ $user->created_at->format('d M, Y') }}</td>
                        <td>
                            <span
                                class="badge badge-soft-{{ $user->isActive() ? 'success' : 'danger' }} d-inline-flex align-items-center">{{ $user->getStatusTextAttribute() }}
                                @if (!$user->isActive())
                                    <i class="isax isax-close-circle ms-1"></i>
                                @else
                                    <i class="fa fa-check-circle ms-1"></i>
                                @endif
                            </span>
                        </td>
                        <td class="action-item">
                            <a href="javascript:void(0);" data-bs-toggle="dropdown">
                                <i class="isax isax-more"></i>
                            </a>
                            <ul class="dropdown-menu">
                                <li>
                                    <a href="javascript:void(0);" class="dropdown-item d-flex align-items-center"
                                        id="edit-user-btn"
                                        data-route="{{ route('core-api.users.update', $user->id) }}"
                                        data-img="{{ $user->hasAttachment('profile-icon') ? $user->getAttachment('profile-icon')->file_url : asset('assets/img/favicon.png') }}"
                                        data-item="{{ $user->load('roles') }}" data-bs-toggle="modal"
                                        data-bs-target="#edit_modal"><i class="isax isax-edit me-2"></i>Edit</a>
                                </li>
                                <li>
                                    <a href="javascript:void(0);" class="dropdown-item d-flex align-items-center"
                                        data-route="{{ route('core-api.users.destroy', $user->id) }}"
                                        data-val="{{ $user->id }}"  id="del-user-btn"
                                        ><i class="isax isax-trash me-2"></i>Delete</a>
                                </li>
                            </ul>
                        </td>
                    </tr>
                @endforeach

            </tbody>
        </table>
        <!-- end table -->

    </div>

    @include('codizium-core::pages.users.partials.modals')
@endsection
