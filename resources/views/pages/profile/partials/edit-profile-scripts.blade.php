<script>
    // Profile Edit Functionality
    (function() {
        const editProfileBtn = document.getElementById('editProfileBtn');
        const editProfileModal = document.getElementById('editProfileModal');
        const editProfileForm = document.getElementById('editProfileForm');
        const saveProfileBtn = document.getElementById('saveProfileBtn');
        const profileEditMessages = document.getElementById('editProfileMessages');

        // Open edit profile modal
        const openEditModal = function() {
            const modal = new bootstrap.Modal(editProfileModal);
            modal.show();
        };

        if (editProfileBtn) {
            editProfileBtn.addEventListener('click', openEditModal);
        }

        // Also handle dropdown edit button
        const editProfileBtnDropdown = document.getElementById('editProfileBtnDropdown');
        if (editProfileBtnDropdown) {
            editProfileBtnDropdown.addEventListener('click', openEditModal);
        }

        // Save profile changes via API
        if (saveProfileBtn) {
            saveProfileBtn.addEventListener('click', async function() {
                // Clear previous messages
                profileEditMessages.innerHTML = '';
                editProfileForm.querySelectorAll('.is-invalid').forEach(el => {
                    el.classList.remove('is-invalid');
                });

                // Show loading state
                saveProfileBtn.disabled = true;
                saveProfileBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Saving...';

                try {
                    const formData = new FormData(editProfileForm);
                    
                    // Get the member ID if exists
                    const memberId = '{{ user()->member?->id }}';
                    
                    // Prepare the data
                    const data = {
                        name: formData.get('name'),
                        first_name: formData.get('first_name'),
                        last_name: formData.get('last_name'),
                        phone_number: formData.get('phone_number'),
                        date_of_birth: formData.get('date_of_birth'),
                        address: formData.get('address'),
                        city: formData.get('city'),
                        state: formData.get('state'),
                        country: formData.get('country'),
                        postal_code: formData.get('postal_code'),
                        _token: '{{ csrf_token() }}',
                        _method: 'PUT'
                    };

                    // Submit user data via API
                    const userResponse = await fetch(`/api/auth/me`, {
                        method: 'PUT',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ name: data.name })
                    });

                    let userResult = { success: true };
                    if (userResponse.ok) {
                        userResult = await userResponse.json();
                    }

                    // Submit member data via API if member exists
                    if (memberId) {
                        const orgId = '{{ user()->organization?->id }}';
                        const memberResponse = await fetch(`/api/core/members/${orgId}/${memberId}`, {
                            method: 'PUT',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                first_name: data.first_name,
                                last_name: data.last_name,
                                phone_number: data.phone_number,
                                date_of_birth: data.date_of_birth,
                                address: data.address,
                                city: data.city,
                                state: data.state,
                                country: data.country,
                                postal_code: data.postal_code
                            })
                        });

                        const memberResult = await memberResponse.json();

                        if (!memberResponse.ok) {
                            if (memberResult.errors) {
                                for (const [field, errors] of Object.entries(memberResult.errors)) {
                                    const input = editProfileForm.querySelector(`[name="${field}"]`);
                                    if (input) {
                                        input.classList.add('is-invalid');
                                        const feedback = input.parentElement.querySelector('.invalid-feedback');
                                        if (feedback) {
                                            feedback.textContent = errors.join(', ');
                                        }
                                    }
                                }
                            }
                            profileEditMessages.innerHTML = `<div class="alert alert-danger">${memberResult.message || 'Failed to update member profile'}</div>`;
                            saveProfileBtn.disabled = false;
                            saveProfileBtn.innerHTML = 'Save Changes';
                            return;
                        }
                    }

                    profileEditMessages.innerHTML = '<div class="alert alert-success">Profile updated successfully!</div>';
                    
                    // Reload after short delay
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                    
                } catch (error) {
                    console.error('Error:', error);
                    profileEditMessages.innerHTML = '<div class="alert alert-danger">An error occurred. Please try again later.</div>';
                    saveProfileBtn.disabled = false;
                    saveProfileBtn.innerHTML = 'Save Changes';
                }
            });
        }

        // Close modal and reset
        if (editProfileModal) {
            editProfileModal.addEventListener('hidden.bs.modal', function() {
                profileEditMessages.innerHTML = '';
                editProfileForm.querySelectorAll('.is-invalid').forEach(el => {
                    el.classList.remove('is-invalid');
                });
                saveProfileBtn.disabled = false;
                saveProfileBtn.innerHTML = 'Save Changes';
            });
        }
    })();
</script>
