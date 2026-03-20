<script>
    // KYC Multi-step Form Functionality
    (function() {
        let currentStep = 1;
        const totalSteps = 5;
        const form = document.getElementById('kycSubmissionForm');
        const prevBtn = document.getElementById('kycPrevBtn');
        const nextBtn = document.getElementById('kycNextBtn');
        const submitBtn = document.getElementById('kycSubmitBtn');
        const closeBtn = document.getElementById('kycCloseBtn');
        const stepProgress = document.getElementById('kycStepProgress');

        if (!form) return;

        // Step validation rules
        const stepValidation = {
            1: ['bvn', 'nin'],
            2: ['voters_card_number', 'voters_card_state', 'voters_card_lga'],
            3: ['proof_of_address_type', 'proof_of_address_document'],
            4: ['next_of_kin_name', 'next_of_kin_relationship', 'next_of_kin_phone', 'next_of_kin_address'],
            5: ['id_document']
        };

        function updateStepIndicator() {
            // Update progress bar
            const progress = ((currentStep - 1) / (totalSteps - 1)) * 100;
            stepProgress.style.width = progress + '%';

            // Update step circles
            document.querySelectorAll('.kyc-step').forEach((step, index) => {
                const circle = step.querySelector('.kyc-step-circle');
                const stepNum = index + 1;
                
                if (stepNum < currentStep) {
                    circle.style.background = '#198754'; // success green
                    circle.innerHTML = '<i data-lucide="check" class="icon-sm"></i>';
                } else if (stepNum === currentStep) {
                    circle.style.background = '#0d6efd'; // primary blue
                    circle.innerHTML = '<span>' + stepNum + '</span>';
                } else {
                    circle.style.background = '#e9ecef'; // gray
                    circle.style.color = '#6c757d';
                    circle.innerHTML = '<span>' + stepNum + '</span>';
                }
            });

            // Re-initialize lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Show/hide form steps
            document.querySelectorAll('.kyc-form-step').forEach((stepEl) => {
                const step = parseInt(stepEl.dataset.step);
                if (step === currentStep) {
                    stepEl.classList.remove('d-none');
                } else {
                    stepEl.classList.add('d-none');
                }
            });

            // Update button states
            prevBtn.disabled = currentStep === 1;
            
            if (currentStep === totalSteps) {
                nextBtn.classList.add('d-none');
                submitBtn.classList.remove('d-none');
            } else {
                nextBtn.classList.remove('d-none');
                submitBtn.classList.add('d-none');
            }
        }

        function validateStep(step) {
            const fields = stepValidation[step];
            let isValid = true;
            let firstError = null;

            fields.forEach(field => {
                const input = form.querySelector(`[name="${field}"]`);
                if (input) {
                    // Clear previous validation
                    input.classList.remove('is-invalid');
                    
                    // Check required
                    if (!input.value.trim() && input.hasAttribute('required')) {
                        input.classList.add('is-invalid');
                        showInvalidFeedback(input, 'This field is required');
                        isValid = false;
                        if (!firstError) firstError = input;
                    }

                    // Special validation for BVN and NIN (11 digits)
                    if ((field === 'bvn' || field === 'nin') && input.value) {
                        if (!/^\d{11}$/.test(input.value)) {
                            input.classList.add('is-invalid');
                            showInvalidFeedback(input, 'Must be exactly 11 digits');
                            isValid = false;
                            if (!firstError) firstError = input;
                        }
                    }

                    // File validation
                    if (input.type === 'file' && input.hasAttribute('required') && !input.value) {
                        input.classList.add('is-invalid');
                        showInvalidFeedback(input, 'Please upload a document');
                        isValid = false;
                        if (!firstError) firstError = input;
                    }
                }
            });

            // Validate file sizes
            const fileInputs = form.querySelectorAll('input[type="file"]');
            fileInputs.forEach(input => {
                if (input.files.length > 0) {
                    const file = input.files[0];
                    const maxSize = 5 * 1024 * 1024; // 5MB
                    if (file.size > maxSize) {
                        input.classList.add('is-invalid');
                        showInvalidFeedback(input, 'File size must not exceed 5MB');
                        isValid = false;
                        if (!firstError) firstError = input;
                    }
                }
            });

            if (firstError) {
                firstError.focus();
            }

            return isValid;
        }

        function showInvalidFeedback(input, message) {
            const feedback = input.parentElement.querySelector('.invalid-feedback');
            if (feedback) {
                feedback.textContent = message;
            }
        }

        function clearValidation() {
            form.querySelectorAll('.is-invalid').forEach(el => {
                el.classList.remove('is-invalid');
            });
            document.getElementById('kycFormMessages').innerHTML = '';
        }

        // Event listeners
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                if (currentStep > 1) {
                    currentStep--;
                    updateStepIndicator();
                }
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                if (validateStep(currentStep)) {
                    if (currentStep < totalSteps) {
                        currentStep++;
                        updateStepIndicator();
                    }
                }
            });
        }

        if (submitBtn) {
            submitBtn.addEventListener('click', async () => {
                if (!validateStep(currentStep)) {
                    return;
                }

                // Show loading state
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Submitting...';

                try {
                    const formData = new FormData(form);
                    const orgId = formData.get('org_id');
                    
                    const response = await fetch(`/api/core/members/${orgId}/kyc/submit`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: formData
                    });

                    const result = await response.json();
                    const messagesDiv = document.getElementById('kycFormMessages');

                    if (response.ok && result.success) {
                        messagesDiv.innerHTML = '<div class="alert alert-success">KYC submitted successfully! Your application is now pending review.</div>';
                        submitBtn.classList.add('d-none');
                        prevBtn.classList.add('d-none');
                        closeBtn.classList.remove('d-none');
                        
                        // Reload page after short delay to show updated status
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    } else {
                        let errorMessage = result.message || 'An error occurred. Please try again.';
                        if (result.errors) {
                            errorMessage = '';
                            for (const [field, errors] of Object.entries(result.errors)) {
                                errorMessage += `<div>${field}: ${errors.join(', ')}</div>`;
                            }
                        }
                        messagesDiv.innerHTML = `<div class="alert alert-danger">${errorMessage}</div>`;
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = 'Submit KYC';
                    }
                } catch (error) {
                    console.error('Error:', error);
                    document.getElementById('kycFormMessages').innerHTML = '<div class="alert alert-danger">An error occurred. Please try again later.</div>';
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Submit KYC';
                }
            });
        }

        // Reset form when modal is closed
        const kycModal = document.getElementById('kycSubmissionModal');
        if (kycModal) {
            kycModal.addEventListener('hidden.bs.modal', function() {
                currentStep = 1;
                form.reset();
                clearValidation();
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Submit KYC';
                submitBtn.classList.add('d-none');
                closeBtn.classList.add('d-none');
                nextBtn.classList.remove('d-none');
                prevBtn.disabled = true;
                updateStepIndicator();
            });
        }

        // Real-time validation
        form.querySelectorAll('input, select, textarea').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.hasAttribute('required') && !this.value.trim()) {
                    this.classList.add('is-invalid');
                    showInvalidFeedback(this, 'This field is required');
                } else if (this.value.trim()) {
                    this.classList.remove('is-invalid');
                }
            });

            // BVN/NIN specific validation
            if (this.name === 'bvn' || this.name === 'nin') {
                this.addEventListener('input', function() {
                    this.value = this.value.replace(/\D/g, '');
                    if (this.value.length > 11) {
                        this.value = this.value.substring(0, 11);
                    }
                });
            }
        });

        // Initialize
        updateStepIndicator();
    })();
</script>
