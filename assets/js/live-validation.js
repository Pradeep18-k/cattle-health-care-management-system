(function () {
    function debounce(fn, delay) {
        var timer = null;

        return function () {
            var args = arguments;
            var context = this;

            clearTimeout(timer);
            timer = setTimeout(function () {
                fn.apply(context, args);
            }, delay);
        };
    }

    function groupFor(input) {
        return input ? input.closest('.input-group, .form-group') : null;
    }

    function ensureFeedback(input) {
        var group = groupFor(input);

        if (!group) {
            return null;
        }

        var feedback = group.querySelector('.field-feedback');

        if (!feedback) {
            feedback = document.createElement('div');
            feedback.className = 'field-feedback';
            group.appendChild(feedback);
        }

        return feedback;
    }

    function setFieldState(input, state, message) {
        var group = groupFor(input);
        var feedback = ensureFeedback(input);

        if (!group || !feedback) {
            return;
        }

        group.classList.remove('is-valid', 'is-invalid', 'is-checking');

        if (state === 'valid') {
            group.classList.add('is-valid');
        } else if (state === 'invalid') {
            group.classList.add('is-invalid');
        } else if (state === 'checking') {
            group.classList.add('is-checking');
        }

        feedback.textContent = message || '';
        feedback.style.display = message ? 'block' : 'none';
    }

    function postValidation(action, payload) {
        var params = new URLSearchParams();
        params.set('action', action);

        Object.keys(payload || {}).forEach(function (key) {
            params.set(key, payload[key] == null ? '' : String(payload[key]));
        });

        return fetch(window.CATTLECARE_VALIDATION_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: params.toString(),
            cache: 'no-store'
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Validation request failed.');
            }

            return response.json();
        });
    }

    function localPasswordChecks(password) {
        return {
            length: password.length >= 8,
            uppercase: /[A-Z]/.test(password),
            lowercase: /[a-z]/.test(password),
            digit: /[0-9]/.test(password),
            special: /[^A-Za-z0-9]/.test(password)
        };
    }

    function passwordMessage(checks) {
        var missing = [];

        if (!checks.length) {
            missing.push('at least 8 characters');
        }
        if (!checks.uppercase) {
            missing.push('one uppercase letter');
        }
        if (!checks.lowercase) {
            missing.push('one lowercase letter');
        }
        if (!checks.digit) {
            missing.push('one digit');
        }
        if (!checks.special) {
            missing.push('one special character');
        }

        if (missing.length === 0) {
            return 'Password looks good.';
        }

        return 'Password needs ' + missing.join(', ') + '.';
    }

    function allChecksValid(checks) {
        return checks.length && checks.uppercase && checks.lowercase && checks.digit && checks.special;
    }

    function initRegisterForm() {
        var form = document.getElementById('regForm');

        if (!form) {
            return;
        }

        var emailInput = form.querySelector('input[name="email"]');
        var phoneInput = form.querySelector('input[name="phone"]');
        var passwordInput = document.getElementById('pw');
        var confirmInput = document.getElementById('cpw');
        var roleSelect = document.getElementById('roleSelect');
        var clinicInput = form.querySelector('input[name="clinic_name"]');
        var addressInput = form.querySelector('input[name="address"]');
        var districtInput = form.querySelector('input[name="district"]');
        var emailToken = 0;
        var lastEmailValue = '';
        var lastEmailValid = false;
        var emailPending = null;

        function validatePhone() {
            var value = (phoneInput.value || '').trim();

            if (value === '') {
                setFieldState(phoneInput, '', '');
                return false;
            }

            if (!/^[0-9]{10}$/.test(value)) {
                setFieldState(phoneInput, 'invalid', 'Phone number must be exactly 10 digits.');
                return false;
            }

            setFieldState(phoneInput, 'valid', 'Phone number looks valid.');
            return true;
        }

        function validatePassword() {
            var value = passwordInput.value || '';

            if (value === '') {
                setFieldState(passwordInput, '', '');
                return false;
            }

            var checks = localPasswordChecks(value);
            var valid = allChecksValid(checks);
            setFieldState(passwordInput, valid ? 'valid' : 'invalid', passwordMessage(checks));
            return valid;
        }

        function validateConfirm() {
            var value = confirmInput.value || '';

            if (value === '') {
                setFieldState(confirmInput, '', '');
                return false;
            }

            if ((passwordInput.value || '') !== value) {
                setFieldState(confirmInput, 'invalid', 'Passwords do not match.');
                return false;
            }

            setFieldState(confirmInput, 'valid', 'Passwords match.');
            return true;
        }

        function validateRoleFields(strict) {
            var role = roleSelect ? roleSelect.value : '';
            var valid = true;

            if (role === 'vet') {
                if (clinicInput && clinicInput.value.trim() === '') {
                    setFieldState(clinicInput, strict ? 'invalid' : '', strict ? 'Clinic name is required for veterinarians.' : '');
                    valid = false;
                } else if (clinicInput) {
                    setFieldState(clinicInput, clinicInput.value.trim() ? 'valid' : '', clinicInput.value.trim() ? 'Clinic name looks good.' : '');
                }

                if (addressInput) {
                    setFieldState(addressInput, '', '');
                }
                if (districtInput) {
                    setFieldState(districtInput, '', '');
                }
            } else if (role === 'owner') {
                if (addressInput && addressInput.value.trim() === '') {
                    setFieldState(addressInput, strict ? 'invalid' : '', strict ? 'Farm address is required for owners.' : '');
                    valid = false;
                } else if (addressInput) {
                    setFieldState(addressInput, addressInput.value.trim() ? 'valid' : '', addressInput.value.trim() ? 'Address looks good.' : '');
                }

                if (districtInput && districtInput.value.trim() === '') {
                    setFieldState(districtInput, strict ? 'invalid' : '', strict ? 'District is required for owners.' : '');
                    valid = false;
                } else if (districtInput) {
                    setFieldState(districtInput, districtInput.value.trim() ? 'valid' : '', districtInput.value.trim() ? 'District looks good.' : '');
                }

                if (clinicInput) {
                    setFieldState(clinicInput, '', '');
                }
            } else {
                if (clinicInput) {
                    setFieldState(clinicInput, '', '');
                }
                if (addressInput) {
                    setFieldState(addressInput, '', '');
                }
                if (districtInput) {
                    setFieldState(districtInput, '', '');
                }
            }

            return valid;
        }

        function runEmailValidation(force) {
            var value = (emailInput.value || '').trim();

            if (value === '') {
                lastEmailValue = '';
                lastEmailValid = false;
                emailPending = null;
                setFieldState(emailInput, '', '');
                return Promise.resolve(false);
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                lastEmailValue = value;
                lastEmailValid = false;
                emailPending = null;
                setFieldState(emailInput, 'invalid', 'Please enter a valid email address.');
                return Promise.resolve(false);
            }

            if (!force && value === lastEmailValue && emailPending === null) {
                setFieldState(emailInput, lastEmailValid ? 'valid' : 'invalid', lastEmailValid ? 'Email is available.' : 'An account with this email already exists.');
                return Promise.resolve(lastEmailValid);
            }

            emailToken += 1;
            var currentToken = emailToken;
            setFieldState(emailInput, 'checking', 'Checking email...');

            emailPending = postValidation('register_email', { email: value })
                .then(function (data) {
                    if (currentToken !== emailToken) {
                        return false;
                    }

                    lastEmailValue = value;
                    lastEmailValid = !!data.valid;
                    setFieldState(emailInput, data.valid ? 'valid' : 'invalid', data.message || '');
                    return !!data.valid;
                })
                .catch(function () {
                    if (currentToken !== emailToken) {
                        return false;
                    }

                    lastEmailValue = value;
                    lastEmailValid = false;
                    setFieldState(emailInput, 'invalid', 'Could not validate email right now.');
                    return false;
                })
                .finally(function () {
                    if (currentToken === emailToken) {
                        emailPending = null;
                    }
                });

            return emailPending;
        }

        var debouncedEmailValidation = debounce(function () {
            runEmailValidation(false);
        }, 350);

        emailInput.addEventListener('input', debouncedEmailValidation);
        emailInput.addEventListener('blur', function () {
            runEmailValidation(true);
        });
        phoneInput.addEventListener('input', validatePhone);
        passwordInput.addEventListener('input', function () {
            validatePassword();
            if (confirmInput.value) {
                validateConfirm();
            }
        });
        confirmInput.addEventListener('input', validateConfirm);

        if (roleSelect) {
            roleSelect.addEventListener('change', function () {
                validateRoleFields(false);
            });
        }
        if (clinicInput) {
            clinicInput.addEventListener('input', function () {
                validateRoleFields(true);
            });
        }
        if (addressInput) {
            addressInput.addEventListener('input', function () {
                validateRoleFields(true);
            });
        }
        if (districtInput) {
            districtInput.addEventListener('input', function () {
                validateRoleFields(true);
            });
        }

        form.addEventListener('submit', function (event) {
            if (form.dataset.allowSubmit === 'true') {
                form.dataset.allowSubmit = '';
                return;
            }

            event.preventDefault();

            if (!form.reportValidity()) {
                return;
            }

            Promise.resolve(runEmailValidation(true)).then(function (emailOk) {
                var phoneOk = validatePhone();
                var passwordOk = validatePassword();
                var confirmOk = validateConfirm();
                var roleOk = validateRoleFields(true);

                if (emailOk && phoneOk && passwordOk && confirmOk && roleOk) {
                    form.dataset.allowSubmit = 'true';
                    form.submit();
                }
            });
        });
    }

    function initForgotForm() {
        var form = document.getElementById('forgotForm');

        if (!form) {
            return;
        }

        var emailInput = form.querySelector('input[name="email"]');
        var emailToken = 0;
        var emailPending = null;
        var lastValue = '';
        var lastValid = false;

        function validateRegisteredEmail(force) {
            var value = (emailInput.value || '').trim();

            if (value === '') {
                lastValue = '';
                lastValid = false;
                setFieldState(emailInput, '', '');
                return Promise.resolve(false);
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                lastValue = value;
                lastValid = false;
                setFieldState(emailInput, 'invalid', 'Please enter a valid email address.');
                return Promise.resolve(false);
            }

            if (!force && value === lastValue && emailPending === null) {
                setFieldState(emailInput, lastValid ? 'valid' : 'invalid', lastValid ? 'Account found. You can continue.' : 'No account found with that email address.');
                return Promise.resolve(lastValid);
            }

            emailToken += 1;
            var currentToken = emailToken;
            setFieldState(emailInput, 'checking', 'Checking email...');

            emailPending = postValidation('registered_email', { email: value })
                .then(function (data) {
                    if (currentToken !== emailToken) {
                        return false;
                    }

                    lastValue = value;
                    lastValid = !!data.valid;
                    setFieldState(emailInput, data.valid ? 'valid' : 'invalid', data.message || '');
                    return !!data.valid;
                })
                .catch(function () {
                    if (currentToken !== emailToken) {
                        return false;
                    }

                    lastValue = value;
                    lastValid = false;
                    setFieldState(emailInput, 'invalid', 'Could not validate email right now.');
                    return false;
                })
                .finally(function () {
                    if (currentToken === emailToken) {
                        emailPending = null;
                    }
                });

            return emailPending;
        }

        var debouncedEmailValidation = debounce(function () {
            validateRegisteredEmail(false);
        }, 350);

        emailInput.addEventListener('input', debouncedEmailValidation);
        emailInput.addEventListener('blur', function () {
            validateRegisteredEmail(true);
        });

        form.addEventListener('submit', function (event) {
            if (form.dataset.allowSubmit === 'true') {
                form.dataset.allowSubmit = '';
                return;
            }

            event.preventDefault();

            if (!form.reportValidity()) {
                return;
            }

            Promise.resolve(validateRegisteredEmail(true)).then(function (ok) {
                if (ok) {
                    form.dataset.allowSubmit = 'true';
                    form.submit();
                }
            });
        });
    }

    function initResetForm() {
        var form = document.getElementById('resetPasswordForm');

        if (!form) {
            return;
        }

        var passwordInput = form.querySelector('input[name="new_password"]');
        var confirmInput = form.querySelector('input[name="confirm_password"]');

        function validatePassword() {
            var value = passwordInput.value || '';

            if (value === '') {
                setFieldState(passwordInput, '', '');
                return false;
            }

            var checks = localPasswordChecks(value);
            var valid = allChecksValid(checks);
            setFieldState(passwordInput, valid ? 'valid' : 'invalid', passwordMessage(checks));
            return valid;
        }

        function validateConfirm() {
            var value = confirmInput.value || '';

            if (value === '') {
                setFieldState(confirmInput, '', '');
                return false;
            }

            if ((passwordInput.value || '') !== value) {
                setFieldState(confirmInput, 'invalid', 'Passwords do not match.');
                return false;
            }

            setFieldState(confirmInput, 'valid', 'Passwords match.');
            return true;
        }

        passwordInput.addEventListener('input', function () {
            validatePassword();
            if (confirmInput.value) {
                validateConfirm();
            }
        });
        confirmInput.addEventListener('input', validateConfirm);

        form.addEventListener('submit', function (event) {
            if (form.dataset.allowSubmit === 'true') {
                form.dataset.allowSubmit = '';
                return;
            }

            event.preventDefault();

            if (!form.reportValidity()) {
                return;
            }

            if (validatePassword() && validateConfirm()) {
                form.dataset.allowSubmit = 'true';
                form.submit();
            }
        });
    }

    function init() {
        initRegisterForm();
        initForgotForm();
        initResetForm();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
