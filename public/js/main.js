/**
 * AgriPulse — Core Frontend Utilities, Navigation, Validation & Auth Flows
 */

(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const baseMeta = document.querySelector('meta[name="app-base-url"]');

    const App = {
        baseUrl: baseMeta ? baseMeta.getAttribute('content') : '',
        csrfToken: csrfMeta ? csrfMeta.getAttribute('content') : '',

        url(path) {
            const clean = String(path || '').replace(/^\/+/, '');
            return this.baseUrl + (clean ? '/' + clean : '');
        },

        async apiFetch(endpoint, options = {}) {
            const method = (options.method || 'GET').toUpperCase();
            const headers = Object.assign(
                {
                    Accept: 'application/json',
                    'X-CSRF-Token': this.csrfToken,
                },
                options.headers || {}
            );

            let body = options.body;
            if (body && typeof body === 'object' && !(body instanceof FormData)) {
                headers['Content-Type'] = 'application/json';
                body = JSON.stringify(body);
            }

            const response = await fetch(this.url(endpoint), {
                method,
                headers,
                body,
                credentials: 'same-origin',
            });

            let payload = null;
            try {
                payload = await response.json();
            } catch (_) {
                payload = { success: false, message: 'Unexpected server response.' };
            }

            if (!response.ok) {
                const err = new Error(payload.message || 'Request failed.');
                err.status = response.status;
                err.errors = payload.errors || {};
                throw err;
            }

            return payload;
        },

        showFormAlert(container, type, message) {
            if (!container) return;
            container.className = 'alert alert-' + type;
            container.textContent = message;
            container.classList.remove('is-hidden');
        },

        clearFormErrors(form) {
            form.querySelectorAll('.field-error').forEach((el) => {
                el.textContent = '';
            });
            form.querySelectorAll('.is-invalid').forEach((el) => {
                el.classList.remove('is-invalid');
            });
        },

        applyFieldErrors(form, errors) {
            Object.entries(errors || {}).forEach(([field, msg]) => {
                const input = form.querySelector('[name="' + field + '"]');
                if (input) {
                    input.classList.add('is-invalid');
                }
                const errSpan = form.querySelector('[data-error-for="' + field + '"]');
                if (errSpan) {
                    errSpan.textContent = msg;
                }
            });
        },

        setButtonLoading(button, isLoading, loadingText) {
            if (!button) return;
            if (isLoading) {
                button.dataset.originalText = button.textContent;
                button.textContent = loadingText || 'Please wait...';
                button.disabled = true;
            } else {
                button.textContent = button.dataset.originalText || button.textContent;
                button.disabled = false;
            }
        },
    };

    window.AgriPulse = App;

    function initMobileNav() {
        const toggle = document.getElementById('publicNavToggle');
        const menu = document.getElementById('publicNavMenu');
        if (!toggle || !menu) return;

        toggle.addEventListener('click', () => {
            const isOpen = menu.classList.toggle('open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    function initLocationCascade() {
        const stateSel = document.getElementById('locState');
        const districtSel = document.getElementById('locDistrict');
        const blockSel = document.getElementById('locBlock');
        const villageSel = document.getElementById('locVillage');
        if (!stateSel || !districtSel || !blockSel || !villageSel) return;

        const resetSelect = (sel, placeholder) => {
            sel.innerHTML = '<option value="">' + placeholder + '</option>';
            sel.disabled = true;
        };

        const loadStates = async () => {
            try {
                const res = await App.apiFetch('api/auth/locations.php?level=states');
                res.items.forEach((stateName) => {
                    const opt = document.createElement('option');
                    opt.value = stateName;
                    opt.textContent = stateName;
                    stateSel.appendChild(opt);
                });
            } catch (_) {
                // Keep manual fallback graceful if DB is not seeded yet
            }
        };

        stateSel.addEventListener('change', async () => {
            resetSelect(districtSel, 'Select District');
            resetSelect(blockSel, 'Select Block');
            resetSelect(villageSel, 'Select Village');
            if (!stateSel.value) return;

            try {
                const res = await App.apiFetch(
                    'api/auth/locations.php?level=districts&state=' + encodeURIComponent(stateSel.value)
                );
                res.items.forEach((district) => {
                    const opt = document.createElement('option');
                    opt.value = district;
                    opt.textContent = district;
                    districtSel.appendChild(opt);
                });
                districtSel.disabled = res.items.length === 0;
            } catch (_) {}
        });

        districtSel.addEventListener('change', async () => {
            resetSelect(blockSel, 'Select Block');
            resetSelect(villageSel, 'Select Village');
            if (!districtSel.value) return;

            try {
                const res = await App.apiFetch(
                    'api/auth/locations.php?level=blocks&state=' +
                        encodeURIComponent(stateSel.value) +
                        '&district=' +
                        encodeURIComponent(districtSel.value)
                );
                res.items.forEach((block) => {
                    const opt = document.createElement('option');
                    opt.value = block;
                    opt.textContent = block;
                    blockSel.appendChild(opt);
                });
                blockSel.disabled = res.items.length === 0;
            } catch (_) {}
        });

        blockSel.addEventListener('change', async () => {
            resetSelect(villageSel, 'Select Village');
            if (!blockSel.value) return;

            try {
                const res = await App.apiFetch(
                    'api/auth/locations.php?level=villages&state=' +
                        encodeURIComponent(stateSel.value) +
                        '&district=' +
                        encodeURIComponent(districtSel.value) +
                        '&block=' +
                        encodeURIComponent(blockSel.value)
                );
                res.items.forEach((v) => {
                    const opt = document.createElement('option');
                    opt.value = v.id;
                    opt.textContent = v.village + (v.pincode ? ' (' + v.pincode + ')' : '');
                    villageSel.appendChild(opt);
                });
                villageSel.disabled = res.items.length === 0;
            } catch (_) {}
        });

        loadStates();
    }

    function initLoginForm() {
        const form = document.getElementById('loginForm');
        if (!form) return;

        const alertBox = document.getElementById('loginAlert');
        const submitBtn = document.getElementById('loginSubmitBtn');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const identifier = form.identifier.value.trim();
            const password = form.password.value;
            const clientErrors = {};

            if (!identifier) clientErrors.identifier = 'Please enter your email or phone number.';
            if (!password) clientErrors.password = 'Please enter your password.';

            if (Object.keys(clientErrors).length > 0) {
                App.applyFieldErrors(form, clientErrors);
                return;
            }

            App.setButtonLoading(submitBtn, true, 'Signing In...');
            try {
                const data = await App.apiFetch('api/auth/login.php', {
                    method: 'POST',
                    body: {
                        csrf_token: form.csrf_token.value,
                        identifier,
                        password,
                    },
                });
                App.showFormAlert(alertBox, 'success', 'Signed in. Redirecting to your portal...');
                window.location.href = data.redirect;
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });
    }

    function initRegisterForm() {
        const form = document.getElementById('registerForm');
        if (!form) return;

        const alertBox = document.getElementById('registerAlert');
        const submitBtn = document.getElementById('registerSubmitBtn');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const payload = {
                csrf_token: form.csrf_token.value,
                full_name: form.full_name.value.trim(),
                email: form.email.value.trim(),
                phone: form.phone.value.trim(),
                preferred_lang: form.preferred_lang.value,
                farming_type: form.farming_type.value,
                location_id: form.location_id ? form.location_id.value : '',
                address_line: form.address_line ? form.address_line.value.trim() : '',
                password: form.password.value,
                confirm_password: form.confirm_password.value,
            };

            const clientErrors = {};
            if (payload.full_name.length < 2) {
                clientErrors.full_name = 'Full name must be at least 2 characters.';
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.email)) {
                clientErrors.email = 'Enter a valid email address.';
            }
            if (payload.phone && !/^[0-9+\-]{7,20}$/.test(payload.phone)) {
                clientErrors.phone = 'Enter a valid 7-20 digit phone number.';
            }
            if (payload.password.length < 8) {
                clientErrors.password = 'Password must be at least 8 characters.';
            }
            if (payload.password !== payload.confirm_password) {
                clientErrors.confirm_password = 'Passwords do not match.';
            }

            if (Object.keys(clientErrors).length > 0) {
                App.applyFieldErrors(form, clientErrors);
                App.showFormAlert(alertBox, 'danger', 'Please fix the highlighted fields before continuing.');
                return;
            }

            App.setButtonLoading(submitBtn, true, 'Creating Account...');
            try {
                const data = await App.apiFetch('api/auth/register.php', {
                    method: 'POST',
                    body: payload,
                });
                App.showFormAlert(alertBox, 'success', data.message);
                window.location.href = data.redirect;
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });
    }

    function initContactForm() {
        const form = document.getElementById('contactForm');
        if (!form) return;

        const alertBox = document.getElementById('contactAlert');
        const submitBtn = document.getElementById('contactSubmitBtn');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const payload = {
                csrf_token: form.csrf_token.value,
                name: form.name.value.trim(),
                email: form.email.value.trim(),
                subject: form.subject.value.trim(),
                message: form.message.value.trim(),
            };

            const clientErrors = {};
            if (payload.name.length < 2) clientErrors.name = 'Please enter your name.';
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.email)) clientErrors.email = 'Please enter a valid email.';
            if (payload.subject.length < 3) clientErrors.subject = 'Please enter a subject.';
            if (payload.message.length < 10) clientErrors.message = 'Message must be at least 10 characters.';

            if (Object.keys(clientErrors).length > 0) {
                App.applyFieldErrors(form, clientErrors);
                return;
            }

            App.setButtonLoading(submitBtn, true, 'Sending...');
            try {
                const data = await App.apiFetch('api/auth/contact.php', {
                    method: 'POST',
                    body: payload,
                });
                form.reset();
                App.showFormAlert(alertBox, 'success', data.message);
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });
    }

    function initLanguageSwitcher() {
        const switcher = document.getElementById('globalLangSwitcher');
        if (!switcher) return;

        switcher.addEventListener('change', async () => {
            try {
                await App.apiFetch('api/farmer/language.php', {
                    method: 'POST',
                    body: {
                        csrf_token: App.csrfToken,
                        lang: switcher.value,
                    },
                });
                window.location.reload();
            } catch (err) {
                console.error(err);
            }
        });
    }

    function initForgotAndResetForms() {
        const forgotForm = document.getElementById('forgotPasswordForm');
        if (forgotForm) {
            const alertBox = document.getElementById('forgotAlert');
            const submitBtn = document.getElementById('forgotSubmitBtn');
            const devBox = document.getElementById('devResetLinkBox');

            forgotForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                App.clearFormErrors(forgotForm);
                if (alertBox) alertBox.classList.add('is-hidden');
                if (devBox) devBox.classList.add('is-hidden');

                const email = forgotForm.email.value.trim();
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    App.applyFieldErrors(forgotForm, { email: 'Enter a valid email address.' });
                    return;
                }

                App.setButtonLoading(submitBtn, true, 'Sending...');
                try {
                    const data = await App.apiFetch('api/auth/forgot-password.php', {
                        method: 'POST',
                        body: { csrf_token: forgotForm.csrf_token.value, email },
                    });
                    App.showFormAlert(alertBox, 'success', data.message);
                    if (devBox && data.dev_reset_url) {
                        devBox.textContent = '';
                        const label = document.createElement('strong');
                        label.textContent = 'Development Mode Reset Link: ';
                        const link = document.createElement('a');
                        link.href = data.dev_reset_url;
                        link.textContent = data.dev_reset_url;
                        devBox.appendChild(label);
                        devBox.appendChild(link);
                        devBox.classList.remove('is-hidden');
                    }
                } catch (err) {
                    App.applyFieldErrors(forgotForm, err.errors);
                    App.showFormAlert(alertBox, 'danger', err.message);
                } finally {
                    App.setButtonLoading(submitBtn, false);
                }
            });
        }

        const resetForm = document.getElementById('resetPasswordForm');
        if (resetForm) {
            const alertBox = document.getElementById('resetAlert');
            const submitBtn = document.getElementById('resetSubmitBtn');

            resetForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                App.clearFormErrors(resetForm);
                if (alertBox) alertBox.classList.add('is-hidden');

                const password = resetForm.password.value;
                const confirmPassword = resetForm.confirm_password.value;
                const clientErrors = {};
                if (password.length < 8) clientErrors.password = 'Password must be at least 8 characters.';
                if (password !== confirmPassword) clientErrors.confirm_password = 'Passwords do not match.';

                if (Object.keys(clientErrors).length > 0) {
                    App.applyFieldErrors(resetForm, clientErrors);
                    return;
                }

                App.setButtonLoading(submitBtn, true, 'Updating...');
                try {
                    const data = await App.apiFetch('api/auth/reset-password.php', {
                        method: 'POST',
                        body: {
                            csrf_token: resetForm.csrf_token.value,
                            token: resetForm.token.value,
                            password,
                            confirm_password: confirmPassword,
                        },
                    });
                    App.showFormAlert(alertBox, 'success', data.message);
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 1200);
                } catch (err) {
                    App.applyFieldErrors(resetForm, err.errors);
                    App.showFormAlert(alertBox, 'danger', err.message);
                } finally {
                    App.setButtonLoading(submitBtn, false);
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        initMobileNav();
        initLanguageSwitcher();
        initLocationCascade();
        initLoginForm();
        initRegisterForm();
        initContactForm();
        initForgotAndResetForms();
    });
})();
