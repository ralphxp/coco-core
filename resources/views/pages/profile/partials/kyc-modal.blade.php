<!-- KYC Submission Modal -->
<div class="modal fade" id="kycSubmissionModal" tabindex="-1" aria-labelledby="kycSubmissionModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="kycSubmissionModalLabel">KYC Submission</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Step Indicator -->
                <div class="kyc-steps mb-4">
                    <div class="d-flex justify-content-between position-relative">
                        <div class="kyc-step-indicator position-absolute" style="top: 50%; left: 0; right: 0; height: 2px; background: #e9ecef; z-index: 0;"></div>
                        <div class="kyc-step-progress position-absolute" id="kycStepProgress" style="top: 50%; left: 0; height: 2px; background: #0d6efd; z-index: 1; width: 0%;"></div>
                        <div class="kyc-step text-center" data-step="1">
                            <div class="kyc-step-circle rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 40px; height: 40px; background: #0d6efd; color: white; z-index: 2;">
                                <span>1</span>
                            </div>
                            <small class="text-muted">Personal IDs</small>
                        </div>
                        <div class="kyc-step text-center" data-step="2">
                            <div class="kyc-step-circle rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 40px; height: 40px; background: #e9ecef; color: #6c757d; z-index: 2;">
                                <span>2</span>
                            </div>
                            <small class="text-muted">Voter's Card</small>
                        </div>
                        <div class="kyc-step text-center" data-step="3">
                            <div class="kyc-step-circle rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 40px; height: 40px; background: #e9ecef; color: #6c757d; z-index: 2;">
                                <span>3</span>
                            </div>
                            <small class="text-muted">Proof of Address</small>
                        </div>
                        <div class="kyc-step text-center" data-step="4">
                            <div class="kyc-step-circle rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 40px; height: 40px; background: #e9ecef; color: #6c757d; z-index: 2;">
                                <span>4</span>
                            </div>
                            <small class="text-muted">Next of Kin</small>
                        </div>
                        <div class="kyc-step text-center" data-step="5">
                            <div class="kyc-step-circle rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2" style="width: 40px; height: 40px; background: #e9ecef; color: #6c757d; z-index: 2;">
                                <span>5</span>
                            </div>
                            <small class="text-muted">Documents</small>
                        </div>
                    </div>
                </div>

                <form id="kycSubmissionForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="org_id" value="{{ user()->organization?->id }}">
                    
                    <!-- Step 1: Personal IDs -->
                    <div class="kyc-form-step" data-step="1">
                        <h6 class="fw-bold mb-3">Step 1: Personal Identification Numbers</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="bvn" class="form-label">Bank Verification Number (BVN) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="bvn" name="bvn" maxlength="11" placeholder="Enter 11-digit BVN" required>
                                <div class="invalid-feedback"></div>
                                <small class="text-muted">Must be exactly 11 digits</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nin" class="form-label">National Identification Number (NIN) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nin" name="nin" maxlength="11" placeholder="Enter 11-digit NIN" required>
                                <div class="invalid-feedback"></div>
                                <small class="text-muted">Must be exactly 11 digits</small>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Voter's Card Details -->
                    <div class="kyc-form-step d-none" data-step="2">
                        <h6 class="fw-bold mb-3">Step 2: Voter's Card Details</h6>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="voters_card_number" class="form-label">Voter's Card Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="voters_card_number" name="voters_card_number" placeholder="Enter Voter's Card Number" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="voters_card_state" class="form-label">State <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="voters_card_state" name="voters_card_state" placeholder="Enter State" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="voters_card_lga" class="form-label">Local Government Area (LGA) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="voters_card_lga" name="voters_card_lga" placeholder="Enter LGA" required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Proof of Address -->
                    <div class="kyc-form-step d-none" data-step="3">
                        <h6 class="fw-bold mb-3">Step 3: Proof of Address</h6>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="proof_of_address_type" class="form-label">Proof Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="proof_of_address_type" name="proof_of_address_type" required>
                                    <option value="">Select Proof Type</option>
                                    <option value="utility_bill">Utility Bill</option>
                                    <option value="bank_statement">Bank Statement</option>
                                    <option value="government_letter">Government Letter</option>
                                    <option value="tenancy_agreement">Tenancy Agreement</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label for="proof_of_address_document" class="form-label">Upload Document <span class="text-danger">*</span></label>
                                <input type="file" class="form-control" id="proof_of_address_document" name="proof_of_address_document" accept=".pdf,.jpg,.jpeg,.png" required>
                                <div class="invalid-feedback"></div>
                                <small class="text-muted">Maximum file size: 5MB. Supported formats: PDF, JPG, JPEG, PNG</small>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Next of Kin -->
                    <div class="kyc-form-step d-none" data-step="4">
                        <h6 class="fw-bold mb-3">Step 4: Next of Kin Information</h6>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="next_of_kin_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="next_of_kin_name" name="next_of_kin_name" placeholder="Enter Next of Kin Full Name" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="next_of_kin_relationship" class="form-label">Relationship <span class="text-danger">*</span></label>
                                <select class="form-select" id="next_of_kin_relationship" name="next_of_kin_relationship" required>
                                    <option value="">Select Relationship</option>
                                    <option value="father">Father</option>
                                    <option value="mother">Mother</option>
                                    <option value="sibling">Sibling</option>
                                    <option value="spouse">Spouse</option>
                                    <option value="child">Child</option>
                                    <option value="other">Other</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="next_of_kin_phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="next_of_kin_phone" name="next_of_kin_phone" placeholder="Enter Phone Number" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label for="next_of_kin_address" class="form-label">Address <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="next_of_kin_address" name="next_of_kin_address" rows="3" placeholder="Enter Next of Kin Address" required></textarea>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 5: Document Uploads -->
                    <div class="kyc-form-step d-none" data-step="5">
                        <h6 class="fw-bold mb-3">Step 5: Document Uploads</h6>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="id_document" class="form-label">ID Document (National ID, Passport, etc.) <span class="text-danger">*</span></label>
                                <input type="file" class="form-control" id="id_document" name="id_document" accept=".pdf,.jpg,.jpeg,.png" required>
                                <div class="invalid-feedback"></div>
                                <small class="text-muted">Maximum file size: 5MB. Supported formats: PDF, JPG, JPEG, PNG</small>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label for="utility_bill" class="form-label">Utility Bill (Optional)</label>
                                <input type="file" class="form-control" id="utility_bill" name="utility_bill" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="invalid-feedback"></div>
                                <small class="text-muted">Maximum file size: 5MB. Supported formats: PDF, JPG, JPEG, PNG</small>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label for="bank_statement" class="form-label">Bank Statement (Optional)</label>
                                <input type="file" class="form-control" id="bank_statement" name="bank_statement" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="invalid-feedback"></div>
                                <small class="text-muted">Maximum file size: 5MB. Supported formats: PDF, JPG, JPEG, PNG</small>
                            </div>
                        </div>
                    </div>

                    <!-- Error/Success Messages -->
                    <div id="kycFormMessages" class="mb-3"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="kycPrevBtn" disabled>Previous</button>
                <button type="button" class="btn btn-primary" id="kycNextBtn">Next</button>
                <button type="button" class="btn btn-success d-none" id="kycSubmitBtn">Submit KYC</button>
                <button type="button" class="btn btn-secondary d-none" id="kycCloseBtn" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
