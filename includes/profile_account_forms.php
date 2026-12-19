    <!-- Card 2: Personal Information -->
    <section class="pf-card <?= $activeEditSection === 'personal' ? 'is-editing' : '' ?>" id="personalInfoCard" data-search-keywords="personal information first name last name email phone date of birth role">
        <div class="pf-card-header">
            <h2 class="pf-card-title">Personal Information</h2>
            <button type="button" class="pf-btn-orange" id="editPersonalBtn" aria-expanded="<?= $activeEditSection === 'personal' ? 'true' : 'false' ?>" aria-controls="personalEditForm">
                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                <span><?= $activeEditSection === 'personal' ? 'Editing' : 'Edit' ?></span>
            </button>
        </div>

        <!-- View Mode -->
        <div class="pf-view-panel" id="personalViewPanel">
            <div class="pf-info-grid">
                <div class="pf-info-item">
                    <span class="pf-info-label">First Name</span>
                    <span class="pf-info-value <?= $derivedFirst === '' ? 'is-empty' : '' ?>">
                        <?= $derivedFirst !== '' ? e($derivedFirst) : 'Not set' ?>
                    </span>
                </div>
                <div class="pf-info-item">
                    <span class="pf-info-label">Last Name</span>
                    <span class="pf-info-value <?= $derivedLast === '' ? 'is-empty' : '' ?>">
                        <?= $derivedLast !== '' ? e($derivedLast) : 'Not set' ?>
                    </span>
                </div>
                <div class="pf-info-item">
                    <span class="pf-info-label">Date of Birth</span>
                    <span class="pf-info-value <?= $dobFormatted === '' ? 'is-empty' : '' ?>">
                        <?= $dobFormatted !== '' ? e($dobFormatted) : 'Not set' ?>
                    </span>
                </div>
                <div class="pf-info-item">
                    <span class="pf-info-label">Email Address</span>
                    <span class="pf-info-value"><?= e($user['email'] ?? '') ?></span>
                </div>
                <div class="pf-info-item">
                    <span class="pf-info-label">Phone Number</span>
                    <span class="pf-info-value <?= empty($user['phone']) ? 'is-empty' : '' ?>">
                        <?= !empty($user['phone']) ? e($user['phone']) : 'Not set' ?>
                    </span>
                </div>
                <div class="pf-info-item">
                    <span class="pf-info-label">User Role</span>
                    <span class="pf-info-value"><?= e($roleDisplay) ?></span>
                </div>
            </div>
        </div>

        <!-- Edit Mode -->
        <form action="<?= e(BASE_URL) ?>/profile.php" method="POST" class="pf-edit-form" id="personalEditForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action_type" value="update_personal_info">

            <?php if (!empty($fieldErrors['personal']['_form'])): ?>
                <div class="pf-inline-alert" role="alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <span><?= e($fieldErrors['personal']['_form']) ?></span>
                </div>
            <?php endif; ?>

            <div class="pf-form-grid">
                <div class="pf-form-group">
                    <label for="first_name" class="pf-form-label">First Name <span class="pf-req">*</span></label>
                    <input type="text"
                           id="first_name"
                           name="first_name"
                           maxlength="60"
                           required
                           class="pf-input <?= !empty($fieldErrors['personal']['first_name']) ? 'is-invalid' : '' ?>"
                           value="<?= e($personalForm['first_name']) ?>"
                           placeholder="e.g. System">
                    <?php if (!empty($fieldErrors['personal']['first_name'])): ?>
                        <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['personal']['first_name']) ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="pf-form-group">
                    <label for="last_name" class="pf-form-label">Last Name <span class="pf-req">*</span></label>
                    <input type="text"
                           id="last_name"
                           name="last_name"
                           maxlength="60"
                           required
                           class="pf-input <?= !empty($fieldErrors['personal']['last_name']) ? 'is-invalid' : '' ?>"
                           value="<?= e($personalForm['last_name']) ?>"
                           placeholder="e.g. Administrator">
                    <?php if (!empty($fieldErrors['personal']['last_name'])): ?>
                        <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['personal']['last_name']) ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="pf-form-group">
                    <label for="date_of_birth" class="pf-form-label">Date of Birth</label>
                    <input type="date"
                           id="date_of_birth"
                           name="date_of_birth"
                           max="<?= e(date('Y-m-d')) ?>"
                           min="1900-01-01"
                           class="pf-input <?= !empty($fieldErrors['personal']['date_of_birth']) ? 'is-invalid' : '' ?>"
                           value="<?= e($personalForm['date_of_birth']) ?>">
                    <?php if (!empty($fieldErrors['personal']['date_of_birth'])): ?>
                        <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['personal']['date_of_birth']) ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="pf-form-group">
                    <label for="email" class="pf-form-label">Email Address <span class="pf-req">*</span></label>
                    <input type="email"
                           id="email"
                           name="email"
                           maxlength="150"
                           required
                           class="pf-input <?= !empty($fieldErrors['personal']['email']) ? 'is-invalid' : '' ?>"
                           value="<?= e($personalForm['email']) ?>"
                           placeholder="admin@university.edu">
                    <?php if (!empty($fieldErrors['personal']['email'])): ?>
                        <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['personal']['email']) ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="pf-form-group">
                    <label for="phone" class="pf-form-label">Phone Number</label>
                    <input type="tel"
                           id="phone"
                           name="phone"
                           maxlength="30"
                           class="pf-input <?= !empty($fieldErrors['personal']['phone']) ? 'is-invalid' : '' ?>"
                           value="<?= e($personalForm['phone']) ?>"
                           placeholder="+1 (555) 234-5678">
                    <?php if (!empty($fieldErrors['personal']['phone'])): ?>
                        <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['personal']['phone']) ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="pf-form-group">
                    <label for="role_readonly" class="pf-form-label">User Role</label>
                    <input type="text"
                           id="role_readonly"
                           class="pf-input"
                           value="<?= e($roleDisplay) ?>"
                           readonly
                           tabindex="-1">
                    <span class="pf-field-hint">Role is managed by system policy.</span>
                </div>
            </div>

            <div class="pf-form-actions">
                <button type="button" class="pf-btn-outline" id="cancelPersonalBtn">Cancel</button>
                <button type="submit" class="pf-btn-orange">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span>Save Changes</span>
                </button>
            </div>
        </form>
    </section>

    <!-- Card 3: Address & Department -->
    <section class="pf-card <?= $activeEditSection === 'address' ? 'is-editing' : '' ?>" id="addressCard" data-search-keywords="address country city postal code department bio organization">
        <div class="pf-card-header">
            <h2 class="pf-card-title">Address &amp; Department</h2>
            <button type="button" class="pf-btn-outline" id="editAddressBtn" aria-expanded="<?= $activeEditSection === 'address' ? 'true' : 'false' ?>" aria-controls="addressEditForm">
                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                <span><?= $activeEditSection === 'address' ? 'Editing' : 'Edit' ?></span>
            </button>
        </div>

        <!-- View Mode -->
        <div class="pf-view-panel" id="addressViewPanel">
            <div class="pf-info-grid">
                <div class="pf-info-item">
                    <span class="pf-info-label">Country</span>
                    <span class="pf-info-value <?= empty($user['country']) ? 'is-empty' : '' ?>">
                        <?= !empty($user['country']) ? e($user['country']) : 'Not set' ?>
                    </span>
                </div>
                <div class="pf-info-item">
                    <span class="pf-info-label">City</span>
                    <span class="pf-info-value <?= empty($user['city']) ? 'is-empty' : '' ?>">
                        <?= !empty($user['city']) ? e($user['city']) : 'Not set' ?>
                    </span>
                </div>
                <div class="pf-info-item">
                    <span class="pf-info-label">Postal Code</span>
                    <span class="pf-info-value <?= empty($user['postal_code']) ? 'is-empty' : '' ?>">
                        <?= !empty($user['postal_code']) ? e($user['postal_code']) : 'Not set' ?>
                    </span>
                </div>
                <div class="pf-info-item">
                    <span class="pf-info-label">Department</span>
                    <span class="pf-info-value <?= empty($user['department']) ? 'is-empty' : '' ?>">
                        <?= !empty($user['department']) ? e($user['department']) : 'Not set' ?>
                    </span>
                </div>
                <div class="pf-info-item pf-span-2">
                    <span class="pf-info-label">Bio</span>
                    <span class="pf-info-value <?= empty($user['bio']) ? 'is-empty' : '' ?>">
                        <?= !empty($user['bio']) ? nl2br(e($user['bio'])) : 'No bio added yet.' ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Edit Mode -->
        <form action="<?= e(BASE_URL) ?>/profile.php" method="POST" class="pf-edit-form" id="addressEditForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action_type" value="update_address">

            <?php if (!empty($fieldErrors['address']['_form'])): ?>
                <div class="pf-inline-alert" role="alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <span><?= e($fieldErrors['address']['_form']) ?></span>
                </div>
            <?php endif; ?>

            <div class="pf-form-grid">
                <div class="pf-form-group">
                    <label for="country" class="pf-form-label">Country</label>
                    <input type="text"
                           id="country"
                           name="country"
                           maxlength="100"
                           class="pf-input <?= !empty($fieldErrors['address']['country']) ? 'is-invalid' : '' ?>"
                           value="<?= e($addressForm['country']) ?>"
                           placeholder="e.g. United Kingdom">
                    <?php if (!empty($fieldErrors['address']['country'])): ?>
                        <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['address']['country']) ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="pf-form-group">
                    <label for="city" class="pf-form-label">City</label>
                    <input type="text"
                           id="city"
                           name="city"
                           maxlength="100"
                           class="pf-input <?= !empty($fieldErrors['address']['city']) ? 'is-invalid' : '' ?>"
                           value="<?= e($addressForm['city']) ?>"
                           placeholder="e.g. Leeds">
                    <?php if (!empty($fieldErrors['address']['city'])): ?>
                        <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['address']['city']) ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="pf-form-group">
                    <label for="postal_code" class="pf-form-label">Postal Code</label>
                    <input type="text"
                           id="postal_code"
                           name="postal_code"
                           maxlength="30"
                           class="pf-input <?= !empty($fieldErrors['address']['postal_code']) ? 'is-invalid' : '' ?>"
                           value="<?= e($addressForm['postal_code']) ?>"
                           placeholder="e.g. LS1 4AP">
                    <?php if (!empty($fieldErrors['address']['postal_code'])): ?>
                        <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['address']['postal_code']) ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="pf-form-group">
                    <label for="department" class="pf-form-label">Department</label>
                    <input type="text"
                           id="department"
                           name="department"
                           maxlength="120"
                           class="pf-input <?= !empty($fieldErrors['address']['department']) ? 'is-invalid' : '' ?>"
                           value="<?= e($addressForm['department']) ?>"
                           placeholder="e.g. Academic Systems & IT">
                    <?php if (!empty($fieldErrors['address']['department'])): ?>
                        <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['address']['department']) ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="pf-form-group pf-span-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="bio" class="pf-form-label mb-0">Bio</label>
                        <span class="pf-field-hint" id="bioCharCount"><?= mb_strlen($addressForm['bio']) ?> / 500</span>
                    </div>
                    <textarea id="bio"
                              name="bio"
                              maxlength="500"
                              class="pf-textarea <?= !empty($fieldErrors['address']['bio']) ? 'is-invalid' : '' ?>"
                              placeholder="Short summary of your role or responsibilities..."><?= e($addressForm['bio']) ?></textarea>
                    <?php if (!empty($fieldErrors['address']['bio'])): ?>
                        <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['address']['bio']) ?></span></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="pf-form-actions">
                <button type="button" class="pf-btn-outline" id="cancelAddressBtn">Cancel</button>
                <button type="submit" class="pf-btn-forest">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span>Save Changes</span>
                </button>
            </div>
        </form>
    </section>

    <!-- Card 4 Row: Security & Password + Recent Account Activity -->
    <div class="pf-bottom-grid">
        <!-- Left Card: Security & Password -->
        <section class="pf-card" id="securityCard" data-search-keywords="security password change credentials authentication">
            <div class="pf-card-header">
                <h2 class="pf-card-title">
                    <i class="bi bi-shield-lock" aria-hidden="true"></i>
                    <span>Security &amp; Password</span>
                </h2>
            </div>

            <form action="<?= e(BASE_URL) ?>/profile.php" method="POST" id="passwordForm" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action_type" value="change_password">

                <?php if (!empty($fieldErrors['password']['_form'])): ?>
                    <div class="pf-inline-alert" role="alert">
                        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                        <span><?= e($fieldErrors['password']['_form']) ?></span>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-column gap-3">
                    <div class="pf-form-group">
                        <label for="current_password" class="pf-form-label">Current Password <span class="pf-req">*</span></label>
                        <div class="pf-password-wrap">
                            <input type="password"
                                   id="current_password"
                                   name="current_password"
                                   required
                                   autocomplete="current-password"
                                   class="pf-input <?= !empty($fieldErrors['password']['current_password']) ? 'is-invalid' : '' ?>"
                                   placeholder="Enter your current password">
                            <button type="button" class="pf-pw-toggle" data-target="current_password" aria-label="Toggle current password visibility">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <?php if (!empty($fieldErrors['password']['current_password'])): ?>
                            <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['password']['current_password']) ?></span></div>
                        <?php endif; ?>
                    </div>

                    <div class="pf-form-group">
                        <label for="new_password" class="pf-form-label">New Password <span class="pf-req">*</span></label>
                        <div class="pf-password-wrap">
                            <input type="password"
                                   id="new_password"
                                   name="new_password"
                                   required
                                   minlength="8"
                                   autocomplete="new-password"
                                   class="pf-input <?= !empty($fieldErrors['password']['new_password']) ? 'is-invalid' : '' ?>"
                                   placeholder="Minimum 8 characters">
                            <button type="button" class="pf-pw-toggle" data-target="new_password" aria-label="Toggle new password visibility">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="pf-pw-strength" aria-live="polite">
                            <div class="pf-pw-bar-track">
                                <div class="pf-pw-bar-fill" id="pwStrengthBar"></div>
                            </div>
                            <span class="pf-pw-strength-label" id="pwStrengthLabel">Use at least 8 characters with letters, numbers, or symbols.</span>
                        </div>
                        <?php if (!empty($fieldErrors['password']['new_password'])): ?>
                            <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['password']['new_password']) ?></span></div>
                        <?php endif; ?>
                    </div>

                    <div class="pf-form-group">
                        <label for="confirm_password" class="pf-form-label">Confirm New Password <span class="pf-req">*</span></label>
                        <div class="pf-password-wrap">
                            <input type="password"
                                   id="confirm_password"
                                   name="confirm_password"
                                   required
                                   minlength="8"
                                   autocomplete="new-password"
                                   class="pf-input <?= !empty($fieldErrors['password']['confirm_password']) ? 'is-invalid' : '' ?>"
                                   placeholder="Re-enter your new password">
                            <button type="button" class="pf-pw-toggle" data-target="confirm_password" aria-label="Toggle confirm password visibility">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <?php if (!empty($fieldErrors['password']['confirm_password'])): ?>
                            <div class="pf-field-error"><i class="bi bi-exclamation-circle"></i><span><?= e($fieldErrors['password']['confirm_password']) ?></span></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pf-form-actions">
                    <button type="submit" class="pf-btn-forest w-100">
                        <i class="bi bi-key-fill" aria-hidden="true"></i>
                        <span>Update Password</span>
                    </button>
                </div>
            </form>
        </section>
