<!-- Start Modal  -->
<div id="add_modal" class="modal fade">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Add New User</h4>
                <button type="button" class="btn-close btn-close-modal custom-btn-close" data-bs-dismiss="modal"
                    aria-label="Close"><i class="fa-solid fa-x"></i></button>
            </div> <!-- end modal-header -->
            <form action="{{ route('core-api.users.store') }}" method="POST" enctype="multipart/form-data"
                id="add-user-form">
                @csrf
                <div class="modal-body pb-0">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="mb-3">
                                <span class="text-gray-9 fw-bold mb-2 d-flex">Image</span>
                                <div class="d-flex align-items-center">
                                    <div
                                        class="avatar avatar-xxl border border-dashed bg-light me-3 flex-shrink-0 image-box">
                                        <img src="{{ asset('assets/img/favicon.png') }}" alt="" id="image"
                                            style="height: 80px !important; width: 100%;">
                                    </div>
                                    <div class="d-inline-flex flex-column align-items-start">
                                        <div class="drag-upload-btn btn btn-sm btn-primary position-relative mb-2">
                                            <i class="isax isax-image me-1"></i>Upload Image
                                            <input type="file" class="form-control image-sign" name="avatar"
                                                accept="image/*" id="avatar">
                                        </div>
                                        <span class="text-gray-9 fs-12">JPG or PNG format, not exceeding 5MB.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">First Name<span class="text-danger ms-1">*</span></label>
                                <input type="text" class="form-control" name="first_name" id="first_name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Last Name<span class="text-danger ms-1">*</span></label>
                                <input type="text" class="form-control" name="last_name" id="last_name">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">User Name<span class="text-danger ms-1">*</span></label>
                                <input type="text" class="form-control" name="username" id="username">
                                <span id="feedback" class="text-danger"></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Email<span class="text-danger ms-1">*</span></label>
                                <input type="text" class="form-control" name="email" id="email">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label d-block">Phone Number<span
                                        class="text-danger ms-1">*</span></label>
                                <input type="text" class="form-control" id="phone" name="phone">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <div class="position-relative" id="passwordInput">
                                    <input type="password" class="pass-inputs form-control" name="password"
                                        id="password">
                                    <span class="isax toggle-passwords isax-eye-slash text-gray-7 fs-14"></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Confirm Password<span
                                        class="text-danger ms-1">*</span></label>
                                <div class="position-relative">
                                    <input type="password" class="pass-inputa form-control" name="password_confirmation"
                                        id="password_confirm">
                                    <span class="isax toggle-passworda isax-eye-slash text-gray-7 fs-14"></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Role<span class="text-danger ms-1">*</span></label>
                                <select class="select" name="roles[]" multiple id="role">
                                    @foreach (\Spatie\Permission\Models\Role::all() as $role)
                                        <option value="{{ $role->name }}">{{ ucwords($role->name) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                    </div> <!-- end row -->
                </div> <!-- end modal-body -->
                <div class="modal-footer d-flex align-items-center justify-content-between gap-1">
                    <button type="button" class="btn btn-outline-white" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary sub-btn">Create</button>
                </div> <!-- end modal-footer -->
            </form>
        </div> <!-- end modal-content -->
    </div>
</div>
<!-- End Modal -->

<!-- Start Modal  -->
<div class="modal fade" id="delete_modal">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center">
                <div class="mb-3">
                    <img src="{{ asset('assets/img/icons/delete.svg') }}" alt="img">
                </div>
                <h6 class="mb-1">Delete User</h6>
                <p class="mb-3">Are you sure, you want to delete User?</p>
                <div class="d-flex justify-content-center">
                    <a href="javascript:void(0);" class="btn btn-white me-3" data-bs-dismiss="modal">Cancel</a>
                    <form method="post" id="delete-user-form">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-primary del-btn">Yes, Delete</button>
                    </form>
                </div>
            </div> <!-- end modal-body -->
        </div> <!-- end modal-content -->
    </div>
</div>


@push('scripts')
    <script>
        $('#avatar').on('change', function() {

        });
        $('#add-user-form').on('submit', function(e) {
            e.preventDefault();

            Swal.fire({
                title: 'Please Wait...',
                html: 'Processing your request...',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading()
            });

            const formData = new FormData($(this)[0]);

            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message || 'Operation successfully!',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => location.reload());
                },
                error(xhr) {
                    const errorMessage = getErrorMessage(xhr);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        html: errorMessage
                    });
                },
                complete() {
                    // 
                }
            });
        });
        $('#delete-user-form').on('submit', function(e) {
            e.preventDefault();

            Swal.fire({
                title: 'Please Wait...',
                html: 'Deleting user...',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading()
            });

            const formData = new FormData($(this)[0]);

            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message || 'Operation successfully!',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => location.reload());
                },
                error(xhr) {
                    const errorMessage = getErrorMessage(xhr);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        html: errorMessage
                    });
                },
                complete() {
                    // 
                }
            });
        });

        $(document).on('click', '#edit-user-btn', function() {
            $this = $(this);
            $data = $this.data('item');
            $url = $this.data('route');
            $('#add-user-form')[0].reset();
            $('#role').val('').trigger('change')

            $('#add-user-form').attr('action', $url);
            $('#add-user-form').append('{{ method_field('PUT') }}');

            $('#first_name').val($data.name.split(' ')[0]);
            $('#last_name').val($data.name.split(' ')[1]);
            $('#email').val($data.email);
            $('#phone').val($data.phone);
            $('#username').val($data.username);
            console.log($data)
            $data.roles.forEach(role => {
                $('#role').val(role.name).trigger('change')
            });

            $('#image').attr('src', $this.data('img'))
            $('.sub-btn').text('Update')

            $('#add_modal').find('.modal-title').html('Edit User ( ' + $data.name + ' )');
            $('#add_modal').modal('show');
        });

        $('#add_modal').on('hide.bs.modal', function() {
            $(this).find('.modal-title').html('Add New User')
            $('#image').attr('src', "{{ asset('assets/img/favicon.png') }}");
            $('#add-user-form')[0].reset();
            $('#role').val('').trigger('change')
            $('.sub-btn').text('Create')
        });

        $(document).on('click', '#del-user-btn', function(){
            $('#delete-user-form').attr('action', $(this).data('route'))
            $('#delete_modal').modal('show');
        });

        function getErrorMessage(xhr) {
            let errorMessage = 'An error occurred. Please try again.';

            if (xhr.responseJSON) {
                if (xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }

                if (xhr.responseJSON.errors) {
                    const errors = Object.values(xhr.responseJSON.errors).flat();
                    errorMessage = errors.join('<br>');
                }
            }

            return errorMessage;
        }
    </script>
@endpush
