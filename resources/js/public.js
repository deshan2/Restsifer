import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const header = document.querySelector('.site-header');
const menuToggle = document.querySelector('.menu-toggle');
const mainNav = document.querySelector('.main-nav');

const updateHeader = () => {
    if (header) header.classList.toggle('is-scrolled', window.scrollY > 18);
};
updateHeader();
window.addEventListener('scroll', updateHeader, { passive: true });

if (menuToggle && mainNav) {
    menuToggle.addEventListener('click', () => {
        const isOpen = mainNav.classList.toggle('is-open');
        menuToggle.setAttribute('aria-expanded', String(isOpen));
    });

    mainNav.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            mainNav.classList.remove('is-open');
            menuToggle.setAttribute('aria-expanded', 'false');
        });
    });

    document.addEventListener('click', (event) => {
        if (!mainNav.contains(event.target) && !menuToggle.contains(event.target)) {
            mainNav.classList.remove('is-open');
            menuToggle.setAttribute('aria-expanded', 'false');
        }
    });
}

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.documentElement.classList.add('js-ready');

    gsap.from('.hero-content > *', {
        opacity: 0,
        y: 24,
        duration: 0.8,
        stagger: 0.1,
        ease: 'power3.out',
    });

    gsap.from('.hero-visual', {
        opacity: 0,
        x: 35,
        duration: 1,
        delay: 0.2,
        ease: 'power3.out',
    });

    gsap.utils.toArray('[data-reveal]').forEach((element) => {
        ScrollTrigger.create({
            trigger: element,
            start: 'top 88%',
            once: true,
            onEnter: () => element.classList.add('is-visible'),
        });
    });
} else {
    document.querySelectorAll('[data-reveal]').forEach((element) => {
        element.classList.add('is-visible');
    });
}

// =========================================================
// RENTSIFER FAQ PAGE INTERACTIONS V1
// =========================================================

(() => {
    const page = document.querySelector('.fq-page');
    if (!page) return;

    const searchInput = page.querySelector('#fq-search');
    const categoryButtons = [...page.querySelectorAll('.fq-category')];
    const groups = [...page.querySelectorAll('[data-faq-group]')];
    const noResults = page.querySelector('#fq-no-results');
    const clearButton = page.querySelector('#fq-clear-search');
    const countElement = page.querySelector('.fq-count strong');

    let activeCategory = 'all';

    const normalize = (value) =>
        String(value || '').toLocaleLowerCase().trim();

    const updateFaqs = () => {
        const searchTerm = normalize(searchInput?.value);
        let visibleCount = 0;

        groups.forEach((group) => {
            const category = group.dataset.faqGroup || '';
            const categoryMatches =
                activeCategory === 'all' || category === activeCategory;

            const items = [...group.querySelectorAll('[data-faq-item]')];
            let groupVisibleCount = 0;

            items.forEach((item) => {
                const searchableText = normalize(item.textContent);
                const searchMatches =
                    !searchTerm || searchableText.includes(searchTerm);

                const isVisible = categoryMatches && searchMatches;

                item.hidden = !isVisible;

                if (isVisible) {
                    groupVisibleCount++;
                    visibleCount++;
                } else {
                    item.open = false;
                }
            });

            group.hidden = groupVisibleCount === 0;
        });

        if (noResults) {
            noResults.hidden = visibleCount !== 0;
        }

        if (countElement) {
            countElement.textContent = visibleCount;
        }
    };

    if (searchInput) {
        searchInput.addEventListener('input', updateFaqs);
    }

    categoryButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeCategory = button.dataset.category || 'all';

            categoryButtons.forEach((categoryButton) => {
                const isActive = categoryButton === button;

                categoryButton.classList.toggle('is-active', isActive);
                categoryButton.setAttribute('aria-pressed', String(isActive));
            });

            updateFaqs();
        });
    });

    if (clearButton) {
        clearButton.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }

            activeCategory = 'all';

            categoryButtons.forEach((button) => {
                const isActive = button.dataset.category === 'all';

                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-pressed', String(isActive));
            });

            updateFaqs();
        });
    }

    // Keep one expanded answer per category.
    page.querySelectorAll('[data-faq-item]').forEach((item) => {
        item.addEventListener('toggle', () => {
            if (!item.open) return;

            const group = item.closest('[data-faq-group]');
            if (!group) return;

            group.querySelectorAll('[data-faq-item][open]').forEach((other) => {
                if (other !== item) other.open = false;
            });
        });
    });

    updateFaqs();

    // FAQ-specific entrance and scroll reveal animations.
    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    if (!reduceMotion && typeof gsap !== 'undefined') {
        gsap.from('.fq-hero-copy > *', {
            opacity: 0,
            y: 22,
            duration: 0.75,
            stagger: 0.1,
            ease: 'power3.out',
        });

        gsap.from('.fq-question-card', {
            opacity: 0,
            y: 25,
            rotate: -9,
            duration: 1,
            delay: 0.2,
            ease: 'power3.out',
        });

        gsap.utils.toArray('.fq-group, .fq-sidebar, .fq-bottom-inner')
            .forEach((element) => {
                gsap.from(element, {
                    opacity: 0,
                    y: 24,
                    duration: 0.7,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: element,
                        start: 'top 88%',
                        once: true,
                    },
                });
            });
    }
})();

// END RENTSIFER FAQ PAGE INTERACTIONS V1

// RENTSIFER LOGIN PAGE INTERACTIONS V1
(() => {
    'use strict';

    const form = document.querySelector('#lg-login-form');
    if (!form) return;

    const emailInput = document.querySelector('#lg-email');
    const passwordInput = document.querySelector('#lg-password');
    const passwordToggle = document.querySelector('#lg-password-toggle');
    const alertBox = document.querySelector('#lg-alert');
    const submitButton = document.querySelector('#lg-submit');
    const submitText = submitButton?.querySelector('.lg-submit-text');

    if (!emailInput || !passwordInput || !submitButton || !alertBox) return;

    const getFieldError = (input) =>
        input.closest('.lg-field')?.querySelector('.lg-field-error');

    const clearFieldError = (input) => {
        input.removeAttribute('aria-invalid');
        const error = getFieldError(input);
        if (error) error.textContent = '';
    };

    const showFieldError = (input, message) => {
        input.setAttribute('aria-invalid', 'true');
        const error = getFieldError(input);
        if (error) error.textContent = message;
    };

    const showAlert = (message) => {
        alertBox.textContent = message;
        alertBox.hidden = false;
    };

    const hideAlert = () => {
        alertBox.textContent = '';
        alertBox.hidden = true;
    };

    const validateForm = () => {
        let valid = true;

        clearFieldError(emailInput);
        clearFieldError(passwordInput);
        hideAlert();

        const email = emailInput.value.trim();
        const password = passwordInput.value;

        if (!email) {
            showFieldError(emailInput, 'Please enter your email address.');
            valid = false;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showFieldError(emailInput, 'Please enter a valid email address.');
            valid = false;
        }

        if (!password) {
            showFieldError(passwordInput, 'Please enter your password.');
            valid = false;
        }

        return valid;
    };

    emailInput.addEventListener('input', () => clearFieldError(emailInput));
    passwordInput.addEventListener('input', () => clearFieldError(passwordInput));

    passwordToggle?.addEventListener('click', () => {
        const isPassword = passwordInput.type === 'password';

        passwordInput.type = isPassword ? 'text' : 'password';
        passwordToggle.textContent = isPassword ? 'Hide' : 'Show';
        passwordToggle.setAttribute('aria-pressed', String(isPassword));
        passwordToggle.setAttribute(
            'aria-label',
            isPassword ? 'Hide password' : 'Show password'
        );
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!validateForm()) return;

        submitButton.disabled = true;
        if (submitText) submitText.textContent = 'Signing in...';

        try {
            const csrfResponse = await fetch('/api/auth/csrf-token', {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!csrfResponse.ok) {
                throw new Error('Unable to establish a secure login session. Please refresh and try again.');
            }

            const csrfData = await csrfResponse.json();

            if (!csrfData.csrf_token) {
                throw new Error('Security token was not received. Please refresh the page.');
            }

            const loginResponse = await fetch('/api/auth/login', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfData.csrf_token,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    email: emailInput.value.trim(),
                    password: passwordInput.value
                })
            });

            const result = await loginResponse.json().catch(() => ({}));

            if (!loginResponse.ok) {
                if (result.errors) {
                    if (result.errors.email?.length) {
                        showFieldError(emailInput, result.errors.email[0]);
                    }

                    if (result.errors.password?.length) {
                        showFieldError(passwordInput, result.errors.password[0]);
                    }
                }

                if (loginResponse.status === 422) {
                    showAlert(result.message || 'Please check your login details.');
                } else if (loginResponse.status === 429) {
                    showAlert('Too many login attempts. Please wait before trying again.');
                } else if (loginResponse.status === 419) {
                    showAlert('Your session expired. Please refresh the page and try again.');
                } else if (loginResponse.status === 403 && result.code === 'email_not_verified') {
                    showAlert('Please verify your email address before signing in.');

                    const verificationLink = document.createElement('a');
                    verificationLink.href = '/verify-email';
                    verificationLink.textContent = 'Open email verification';
                    verificationLink.className = 'lg-verification-link';
                    alertBox.appendChild(document.createElement('br'));
                    alertBox.appendChild(verificationLink);
                } else if (loginResponse.status === 401) {
                    showAlert('The email address or password you entered is incorrect.');
                } else {
                    showAlert(result.message || 'Login failed. Please try again.');
                }

                return;
            }

            if (result.user) {
                if (submitText) submitText.textContent = 'Login successful!';

                if (result.user.role === 'tenant') {
                    window.location.assign('/tenant/dashboard');
                } else {
                    window.location.assign('/');
                }

                return;
            }

            showAlert('The server response was unexpected. Please try again.');

        } catch (error) {
            showAlert(
                error.message || 'A connection error occurred. Please try again.'
            );
        } finally {
            if (submitText && submitText.textContent !== 'Login successful!') {
                submitText.textContent = 'Sign in to your account';
            }

            submitButton.disabled = false;
        }
    });
})();
// END RENTSIFER LOGIN PAGE INTERACTIONS V1



// RENTSIFER REGISTER PAGE INTERACTIONS V1
(() => {
    const form = document.querySelector('#rg-register-form');
    if (!form || form.dataset.initialized === 'true') return;

    form.dataset.initialized = 'true';

    const nameInput = document.querySelector('#rg-name');
    const emailInput = document.querySelector('#rg-email');
    const phoneInput = document.querySelector('#rg-phone');
    const passwordInput = document.querySelector('#rg-password');
    const confirmInput = document.querySelector('#rg-confirm-password');
    const termsInput = document.querySelector('#rg-terms');
    const alertBox = document.querySelector('#rg-alert');
    const submitButton = document.querySelector('#rg-submit');
    const submitText = form.querySelector('.rg-submit-text');

    const fields = {
        name: nameInput,
        email: emailInput,
        phone: phoneInput,
        password: passwordInput,
        password_confirmation: confirmInput
    };

    const showAlert = (message, type = 'error') => {
        if (!alertBox) return;
        alertBox.textContent = message;
        alertBox.hidden = false;
        alertBox.dataset.type = type;
    };

    const clearAlert = () => {
        if (!alertBox) return;
        alertBox.textContent = '';
        alertBox.hidden = true;
        delete alertBox.dataset.type;
    };

    const clearErrors = () => {
        form.querySelectorAll('.rg-error').forEach((element) => {
            element.textContent = '';
        });

        Object.values(fields).forEach((field) => {
            field?.removeAttribute('aria-invalid');
        });
    };

    const showFieldError = (fieldName, message) => {
        const field = fields[fieldName];
        if (!field) return;

        field.setAttribute('aria-invalid', 'true');

        const errorElement = field.parentElement?.querySelector('.rg-error');
        if (errorElement) errorElement.textContent = message;
    };

    // Password visibility controls
    form.querySelectorAll('.rg-toggle[data-target]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.querySelector(button.dataset.target);
            if (!target) return;

            const isPassword = target.type === 'password';
            target.type = isPassword ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isPassword));
            button.setAttribute(
                'aria-label',
                isPassword ? 'Hide password' : 'Show password'
            );
        });
    });

    const validate = () => {
        clearErrors();
        clearAlert();

        let valid = true;

        const name = nameInput.value.trim();
        const email = emailInput.value.trim();
        const phone = phoneInput.value.trim();
        const password = passwordInput.value;
        const confirmation = confirmInput.value;

        if (!name) {
            showFieldError('name', 'Please enter your full name.');
            valid = false;
        }

        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showFieldError('email', 'Please enter a valid email address.');
            valid = false;
        }

        if (!/^[0-9+\-\s()]{7,20}$/.test(phone)) {
            showFieldError('phone', 'Please enter a valid phone number.');
            valid = false;
        }

        if (password.length < 8) {
            showFieldError('password', 'Password must contain at least 8 characters.');
            valid = false;
        }

        if (!confirmation || confirmation !== password) {
            showFieldError('password_confirmation', 'Passwords do not match.');
            valid = false;
        }

        if (!termsInput?.checked) {
            showAlert('Please accept the Terms and Conditions to continue.');
            valid = false;
        }

        return valid;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!validate()) return;

        clearAlert();

        if (submitButton) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
        }

        if (submitText) submitText.textContent = 'Creating your account...';

        try {
            const csrfResponse = await fetch('/api/auth/csrf-token', {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const csrfData = await csrfResponse.json().catch(() => ({}));

            if (!csrfResponse.ok || !csrfData.csrf_token) {
                throw new Error('Unable to start a secure registration session. Please refresh and try again.');
            }

            const response = await fetch('/api/auth/register', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfData.csrf_token,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    name: nameInput.value.trim(),
                    email: emailInput.value.trim(),
                    phone: phoneInput.value.trim(),
                    password: passwordInput.value,
                    password_confirmation: confirmInput.value
                })
            });

            const result = await response.json().catch(() => ({}));

            if (response.status === 422 && result.errors) {
                Object.entries(result.errors).forEach(([field, messages]) => {
                    if (fields[field]) {
                        showFieldError(
                            field,
                            Array.isArray(messages) ? messages[0] : String(messages)
                        );
                    }
                });

                showAlert('Please check the information you entered.');
                return;
            }

            if (response.status === 419) {
                showAlert('Your security session expired. Please refresh the page and try again.');
                return;
            }

            if (response.status === 429) {
                showAlert('Too many attempts. Please wait a moment and try again.');
                return;
            }

            if (!response.ok || !result.verification_required) {
                throw new Error(result.message || 'Registration failed. Please try again.');
            }

            showAlert(
                result.verification_email_sent
                    ? 'Your account has been created. Check your inbox for the verification link.'
                    : 'Your account has been created. Please use the verification page to request an email link.',
                'success'
            );

            if (submitText) submitText.textContent = 'Check your email!';

            window.location.assign('/verify-email');

        } catch (error) {
            showAlert(error.message || 'Something went wrong. Please try again.');
        } finally {
            if (submitButton && !submitButton.disabled) {
                submitButton.removeAttribute('aria-busy');
            }

            if (submitButton && submitButton.disabled && submitText?.textContent !== 'Check your email!') {
                submitButton.disabled = false;
                submitButton.removeAttribute('aria-busy');
                if (submitText) submitText.textContent = 'Create account';
            }
        }
    });
})();
// END RENTSIFER REGISTER PAGE INTERACTIONS V1



// RENTSIFER FORGOT RESET PAGE INTERACTIONS V1
(() => {
    'use strict';

    const getCsrfToken = async () => {
        const response = await fetch('/api/auth/csrf-token', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        let data = {};
        try {
            data = await response.json();
        } catch (_) {
            throw new Error('Unable to initialize the security session. Please refresh the page.');
        }

        if (!response.ok || !data.csrf_token) {
            throw new Error(data.message || 'Unable to initialize the security session. Please refresh the page.');
        }

        return data.csrf_token;
    };

    const parseResponse = async (response) => {
        try {
            return await response.json();
        } catch (_) {
            return {};
        }
    };

    const showMessage = (element, message) => {
        if (!element) return;
        element.textContent = message;
        element.hidden = false;
    };

    const hideMessage = (element) => {
        if (!element) return;
        element.textContent = '';
        element.hidden = true;
    };

    const clearErrors = (form) => {
        form.querySelectorAll('.pr-field-error').forEach((element) => {
            element.textContent = '';
        });

        form.querySelectorAll('[aria-invalid="true"]').forEach((element) => {
            element.removeAttribute('aria-invalid');
        });
    };

    const showFieldError = (form, field, message) => {
        const errorElement = form.querySelector(`#${field}-error`);
        const input = form.querySelector(`#${field}`);

        if (errorElement) errorElement.textContent = message;
        if (input) input.setAttribute('aria-invalid', 'true');
    };

    const showValidationErrors = (form, errors) => {
        if (!errors || typeof errors !== 'object') return false;

        let displayed = false;

        Object.entries(errors).forEach(([field, messages]) => {
            const message = Array.isArray(messages) ? messages[0] : messages;
            const fieldMap = {
                email: 'rp-email',
                password: 'rp-password',
                password_confirmation: 'rp-confirm'
            };

            const target = fieldMap[field];

            if (target && message) {
                showFieldError(form, target, String(message));
                displayed = true;
            }
        });

        return displayed;
    };

    // Forgot Password
    const forgotForm = document.getElementById('fp-form');

    if (forgotForm) {
        const emailInput = document.getElementById('fp-email');
        const alertBox = document.getElementById('fp-alert');
        const successBox = document.getElementById('fp-success');
        const submitButton = document.getElementById('fp-submit');
        const submitText = document.getElementById('fp-submit-text');

        forgotForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            clearErrors(forgotForm);
            hideMessage(alertBox);
            hideMessage(successBox);

            const email = emailInput?.value.trim() || '';

            if (!email) {
                showFieldError(forgotForm, 'fp-email', 'Please enter your email address.');
                emailInput?.focus();
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showFieldError(forgotForm, 'fp-email', 'Please enter a valid email address.');
                emailInput?.focus();
                return;
            }

            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            if (submitText) submitText.textContent = 'Sending...';

            try {
                const csrfToken = await getCsrfToken();

                const response = await fetch('/api/auth/forgot-password', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ email })
                });

                const result = await parseResponse(response);

                if (response.status === 419) {
                    throw new Error('Your security session expired. Please refresh the page and try again.');
                }

                if (response.status === 429) {
                    throw new Error('Too many requests. Please wait before trying again.');
                }

                if (response.status === 422) {
                    const message = result.errors?.email?.[0] || result.message || 'Please check the email address.';
                    showFieldError(forgotForm, 'fp-email', message);
                    return;
                }

                if (!response.ok) {
                    throw new Error(result.message || 'Unable to process your request. Please try again.');
                }

                showMessage(
                    successBox,
                    result.message || 'If an account exists for that email, a password reset link has been sent. Please check your inbox and spam folder.'
                );

                forgotForm.reset();

            } catch (error) {
                showMessage(alertBox, error.message || 'Something went wrong. Please try again.');
            } finally {
                submitButton.disabled = false;
                submitButton.removeAttribute('aria-busy');
                if (submitText) submitText.textContent = 'Send reset link';
            }
        });
    }

    // Password visibility toggles
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-password-toggle');
            const input = targetId ? document.getElementById(targetId) : null;

            if (!input) return;

            const shouldShow = input.type === 'password';
            input.type = shouldShow ? 'text' : 'password';
            button.textContent = shouldShow ? 'Hide' : 'Show';
            button.setAttribute('aria-label', shouldShow ? 'Hide password' : 'Show password');
        });
    });

    // Reset Password
    const resetForm = document.getElementById('rp-form');

    if (resetForm) {
        const tokenInput = document.getElementById('rp-token');
        const emailInput = document.getElementById('rp-email');
        const passwordInput = document.getElementById('rp-password');
        const confirmInput = document.getElementById('rp-confirm');
        const alertBox = document.getElementById('rp-alert');
        const successBox = document.getElementById('rp-success');
        const submitButton = document.getElementById('rp-submit');
        const submitText = document.getElementById('rp-submit-text');

        resetForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            clearErrors(resetForm);
            hideMessage(alertBox);
            hideMessage(successBox);

            const token = tokenInput?.value || '';
            const email = emailInput?.value.trim() || '';
            const password = passwordInput?.value || '';
            const confirmation = confirmInput?.value || '';

            let hasError = false;

            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showFieldError(resetForm, 'rp-email', 'Please enter a valid email address.');
                hasError = true;
            }

            if (password.length < 8) {
                showFieldError(resetForm, 'rp-password', 'Your password must contain at least 8 characters.');
                hasError = true;
            }

            if (password !== confirmation) {
                showFieldError(resetForm, 'rp-confirm', 'The password confirmation does not match.');
                hasError = true;
            }

            if (!token) {
                showMessage(alertBox, 'This password reset link is invalid. Please request a new one.');
                hasError = true;
            }

            if (hasError) return;

            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            if (submitText) submitText.textContent = 'Updating...';

            try {
                const csrfToken = await getCsrfToken();

                const response = await fetch('/api/auth/reset-password', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        token,
                        email,
                        password,
                        password_confirmation: confirmation
                    })
                });

                const result = await parseResponse(response);

                if (response.status === 419) {
                    throw new Error('Your security session expired. Please refresh the page and try again.');
                }

                if (response.status === 429) {
                    throw new Error('Too many attempts. Please wait before trying again.');
                }

                if (response.status === 422) {
                    const hasFieldErrors = showValidationErrors(resetForm, result.errors);

                    if (!hasFieldErrors) {
                        throw new Error(result.message || 'This reset link is invalid or has expired. Please request a new one.');
                    }

                    return;
                }

                if (!response.ok) {
                    throw new Error(result.message || 'Unable to reset your password. Please try again.');
                }

                showMessage(
                    successBox,
                    result.message || 'Your password has been reset successfully. You can now sign in with your new password.'
                );

                if (submitText) submitText.textContent = 'Password updated';

                resetForm.querySelectorAll('input').forEach((input) => {
                    if (input.type !== 'hidden') input.disabled = true;
                });

                window.setTimeout(() => {
                    window.location.assign('/login');
                }, 2200);

            } catch (error) {
                showMessage(alertBox, error.message || 'Something went wrong. Please try again.');
            } finally {
                if (!successBox || successBox.hidden) {
                    submitButton.disabled = false;
                    submitButton.removeAttribute('aria-busy');
                    if (submitText) submitText.textContent = 'Update password';
                }
            }
        });
    }
})();
// END RENTSIFER FORGOT RESET PAGE INTERACTIONS V1


// RENTSIFER EMAIL VERIFICATION INTERACTIONS V1
(() => {
    'use strict';

    const form = document.querySelector('#ev-form');
    if (!form) return;

    const emailInput = document.querySelector('#ev-email');
    const alertBox = document.querySelector('#ev-alert');
    const successBox = document.querySelector('#ev-success');
    const submitButton = document.querySelector('#ev-submit');
    const submitText = document.querySelector('#ev-submit-text');
    const fieldError = document.querySelector('#ev-email-error');

    if (!emailInput || !alertBox || !submitButton) return;

    const showError = (message) => {
        alertBox.textContent = message;
        alertBox.hidden = false;
        alertBox.dataset.type = 'error';
        if (successBox) successBox.hidden = true;
    };

    const showSuccess = (message) => {
        if (successBox) {
            successBox.textContent = message;
            successBox.hidden = false;
        } else {
            alertBox.textContent = message;
            alertBox.hidden = false;
            alertBox.dataset.type = 'success';
        }
    };

    emailInput.addEventListener('input', () => {
        emailInput.removeAttribute('aria-invalid');
        if (fieldError) fieldError.textContent = '';
        alertBox.hidden = true;
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const email = emailInput.value.trim();

        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            emailInput.setAttribute('aria-invalid', 'true');
            if (fieldError) fieldError.textContent = 'Please enter a valid email address.';
            return;
        }

        emailInput.removeAttribute('aria-invalid');
        if (fieldError) fieldError.textContent = '';

        submitButton.disabled = true;
        if (submitText) submitText.textContent = 'Sending verification link...';

        try {
            const csrfResponse = await fetch('/api/auth/csrf-token', {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const csrfData = await csrfResponse.json().catch(() => ({}));

            if (!csrfResponse.ok || !csrfData.csrf_token) {
                throw new Error('Unable to establish a secure session. Please refresh and try again.');
            }

            const response = await fetch('/api/auth/verification/resend', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfData.csrf_token,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ email })
            });

            const result = await response.json().catch(() => ({}));

            if (response.status === 422) {
                showError(result.errors?.email?.[0] || 'Please enter a valid email address.');
                return;
            }

            if (response.status === 429) {
                showError('Too many requests. Please wait before requesting another link.');
                return;
            }

            if (response.status === 419) {
                showError('Your session expired. Please refresh the page and try again.');
                return;
            }

            if (!response.ok) {
                throw new Error(result.message || 'Unable to process your request. Please try again.');
            }

            showSuccess(
                result.message || 'If an unverified account exists for that email, a verification link has been sent.'
            );

        } catch (error) {
            showError(error.message || 'A connection error occurred. Please try again.');
        } finally {
            submitButton.disabled = false;
            if (submitText) submitText.textContent = 'Resend verification email';
        }
    });
})();
// END RENTSIFER EMAIL VERIFICATION INTERACTIONS V1

// RENTSIFER PROPERTY ACTION FORMS V1
(() => {
    const forms = document.querySelectorAll('[data-property-action]');

    if (!forms.length) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    const messages = {
        enquiry: 'Your enquiry has been submitted successfully.',
        viewing: 'Your viewing request has been submitted successfully.',
        report: 'Your report has been submitted successfully.'
    };

    forms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (form.dataset.busy === 'true') return;

            const feedback = form.querySelector('.pd-form-feedback');
            const submitButton = form.querySelector('button[type="submit"]');

            const showMessage = (message, type = 'error') => {
                if (!feedback) return;
                feedback.textContent = message;
                feedback.dataset.type = type;
            };

            if (!csrfToken) {
                showMessage('Your secure session could not be verified. Please refresh the page.');
                return;
            }

            form.dataset.busy = 'true';
            if (submitButton) submitButton.disabled = true;
            showMessage('Submitting your request...', 'info');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(form)
                });

                const result = await response.json().catch(() => ({}));

                if (response.status === 401 || response.status === 403) {
                    showMessage('Your session may have expired or you may not have permission. Please sign in again.');
                    return;
                }

                if (response.status === 419) {
                    showMessage('Your session expired. Please refresh the page and try again.');
                    return;
                }

                if (response.status === 422) {
                    const errors = Object.values(result.errors || {}).flat();
                    showMessage(errors[0] || result.message || 'Please check the information you entered.');
                    return;
                }

                if (response.status === 429) {
                    showMessage('Too many requests. Please wait before trying again.');
                    return;
                }

                if (!response.ok) {
                    throw new Error(result.message || 'Unable to submit your request. Please try again.');
                }

                showMessage(
                    result.message || messages[form.dataset.propertyAction] || 'Your request was submitted.',
                    'success'
                );

                form.reset();

            } catch (error) {
                showMessage(error.message || 'A connection error occurred. Please try again.');
            } finally {
                form.dataset.busy = 'false';
                if (submitButton) submitButton.disabled = false;
            }
        });
    });
})();
// END RENTSIFER PROPERTY ACTION FORMS V1