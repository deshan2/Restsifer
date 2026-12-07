/* LANDLORD WORKSPACE THEME TOGGLE */
(() => {
    'use strict';

    const button = document.getElementById('landlord-theme-toggle');
    const label = document.getElementById('landlord-theme-label');
    const icon = document.getElementById('landlord-theme-icon');
    const themeColor = document.querySelector('meta[name="theme-color"]');

    const applyTheme = (theme) => {
        const dark = theme === 'dark';
        document.documentElement.dataset.theme = dark ? 'dark' : 'light';

        if (label) label.textContent = dark ? 'Light mode' : 'Dark mode';
        if (icon) icon.textContent = dark ? '☀' : '☾';

        if (button) {
            button.setAttribute('aria-pressed', String(dark));
            button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        }

        if (themeColor) themeColor.content = dark ? '#0d1726' : '#f5f7fb';
    };

    let currentTheme = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
    applyTheme(currentTheme);

    if (button) {
        button.addEventListener('click', () => {
            currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
            applyTheme(currentTheme);

            try {
                localStorage.setItem('rentsifer-landlord-theme', currentTheme);
            } catch (_) {}
        });
    }
})();
(() => {
    'use strict';

    const app = document.getElementById('landlord-app');
    const toggle = document.getElementById('landlord-menu-toggle');
    const overlay = document.getElementById('landlord-overlay');

    if (!app || !toggle || !overlay) return;

    const closeMenu = () => {
        app.classList.remove('sidebar-open');
        toggle.setAttribute('aria-expanded', 'false');
    };

    toggle.addEventListener('click', () => {
        const open = app.classList.toggle('sidebar-open');
        toggle.setAttribute('aria-expanded', String(open));
    });

    overlay.addEventListener('click', closeMenu);

    app.querySelectorAll('.landlord-nav-link').forEach((link) => {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeMenu();
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 800) closeMenu();
    });
})();

// LANDLORD AUTHENTICATION FORMS
(() => {
    'use strict';

    const loginForm = document.getElementById('lauth-login-form');
    const registerForm = document.getElementById('lauth-register-form');

    const alertBox = document.getElementById('lauth-alert');

    const showAlert = (message, success = false) => {
        if (!alertBox) return;
        alertBox.replaceChildren();
        alertBox.hidden = false;
        alertBox.classList.toggle('is-success', success);
        alertBox.textContent = message;
    };

    const clearAlert = () => {
        if (!alertBox) return;
        alertBox.hidden = true;
        alertBox.classList.remove('is-success');
        alertBox.replaceChildren();
    };

    const clearErrors = (form) => {
        form.querySelectorAll('[data-error-for]').forEach((element) => {
            element.textContent = '';
        });
        form.querySelectorAll('.is-invalid').forEach((element) => {
            element.classList.remove('is-invalid');
        });
    };

    const showErrors = (form, errors) => {
        Object.entries(errors || {}).forEach(([field, messages]) => {
            const input = form.querySelector(`[name="${field}"]`);
            const error = form.querySelector(`[data-error-for="${field}"]`);

            if (input) input.classList.add('is-invalid');
            if (error) error.textContent = Array.isArray(messages) ? messages[0] : String(messages);
        });
    };

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;

            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.textContent = reveal ? 'Hide' : 'Show';
            button.setAttribute('aria-pressed', String(reveal));
        });
    });

    const getCsrfToken = async () => {
        const response = await fetch('/api/auth/csrf-token', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok || !data.csrf_token) {
            throw new Error('Unable to establish a secure session. Please refresh and try again.');
        }

        return data.csrf_token;
    };

    const sendRequest = async (url, payload, csrfToken) => {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        });

        const data = await response.json().catch(() => ({}));
        return { response, data };
    };

    if (loginForm) {
        const button = document.getElementById('lauth-login-submit');
        const buttonText = document.getElementById('lauth-login-submit-text');

        loginForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearAlert();
            clearErrors(loginForm);

            const email = loginForm.elements.email.value.trim();
            const password = loginForm.elements.password.value;

            if (!email || !password) {
                showAlert('Please enter your email address and password.');
                return;
            }

            button.disabled = true;
            if (buttonText) buttonText.textContent = 'Signing in...';

            try {
                const csrfToken = await getCsrfToken();
                const { response, data } = await sendRequest('/landlord/login', {
                    email,
                    password
                }, csrfToken);

                if (!response.ok) {
                    if (response.status === 422) {
                        showErrors(loginForm, data.errors);
                        showAlert('Please check your login details.');
                    } else if (response.status === 429) {
                        showAlert('Too many attempts. Please wait before trying again.');
                    } else if (response.status === 419) {
                        showAlert('Your session expired. Refresh the page and try again.');
                    } else if (data.code === 'approval_pending') {
                        showAlert('Your landlord application is still awaiting administrator approval. You can sign in once it has been approved.');
                    } else {
                        showAlert(data.message || 'Unable to sign in. Please check your credentials.');
                    }
                    return;
                }

                if (data.user?.role === 'landlord') {
                    if (buttonText) buttonText.textContent = 'Welcome back!';
                    window.location.assign(data.redirect || '/landlord/dashboard');
                    return;
                }

                showAlert('Unexpected server response. Please try again.');

            } catch (error) {
                showAlert(error.message || 'A connection error occurred.');
            } finally {
                if (button) button.disabled = false;
                if (buttonText && buttonText.textContent === 'Signing in...') {
                    buttonText.textContent = 'Sign in to your workspace';
                }
            }
        });
    }

    if (registerForm) {
        const button = document.getElementById('lauth-register-submit');
        const buttonText = document.getElementById('lauth-register-submit-text');

        registerForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearAlert();
            clearErrors(registerForm);

            const name = registerForm.elements.name.value.trim();
            const email = registerForm.elements.email.value.trim();
            const phone = registerForm.elements.phone.value.trim();
            const password = registerForm.elements.password.value;
            const confirmation = registerForm.elements.password_confirmation.value;
            const terms = document.getElementById('lauth-register-terms');

            if (!name || !email || !phone || !password || !confirmation) {
                showAlert('Please complete all required fields.');
                return;
            }

            if (password !== confirmation) {
                showAlert('Your password confirmation does not match.');
                return;
            }

            if (!terms?.checked) {
                showAlert('Please accept the Terms and Conditions to continue.');
                return;
            }

            button.disabled = true;
            if (buttonText) buttonText.textContent = 'Submitting application...';

            try {
                const csrfToken = await getCsrfToken();
                const { response, data } = await sendRequest('/landlord/register', {
                    name,
                    email,
                    phone,
                    password,
                    password_confirmation: confirmation,
                    terms: true
                }, csrfToken);

                if (!response.ok) {
                    if (response.status === 422) {
                        showErrors(registerForm, data.errors);
                        showAlert('Please review the information you entered.');
                    } else if (response.status === 429) {
                        showAlert('Too many registration attempts. Please wait and try again.');
                    } else if (response.status === 419) {
                        showAlert('Your session expired. Refresh the page and try again.');
                    } else {
                        showAlert(data.message || 'Registration could not be completed.');
                    }
                    return;
                }

                if (data.success && data.approval_required) {
                    registerForm.reset();
                    registerForm.querySelectorAll('input').forEach((input) => {
                        input.disabled = true;
                    });

                    showAlert(
                        'Your landlord application has been submitted successfully. Your account is pending administrator approval. You can sign in after the Admin team activates your account.',
                        true
                    );

                    if (buttonText) buttonText.textContent = 'Application submitted';
                    return;
                }

                showAlert(data.message || 'Unexpected server response.');

            } catch (error) {
                showAlert(error.message || 'A connection error occurred.');
            } finally {
                if (button && !button.disabled) button.disabled = false;

                if (button && buttonText && buttonText.textContent === 'Submitting application...') {
                    button.disabled = false;
                    buttonText.textContent = 'Submit landlord application';
                }
            }
        });
    }
})();

// LANDLORD PROPERTY EDIT FORM
(() => {
    'use strict';

    const form = document.getElementById('landlord-property-edit-form');
    if (!form) return;

    const feedback = document.getElementById('le-feedback');
    const submitButton = document.getElementById('le-save-button');
    const citySelect = document.getElementById('le-city');
    const areaSelect = document.getElementById('le-area');

    const showFeedback = (message, type = 'error') => {
        feedback.hidden = false;
        feedback.className = `le-feedback is-${type}`;
        feedback.textContent = message;
    };

    const clearErrors = () => {
        form.querySelectorAll('[data-error-for]').forEach((element) => {
            element.textContent = '';
        });
        form.querySelectorAll('.is-invalid').forEach((element) => {
            element.classList.remove('is-invalid');
        });
    };

    const filterAreas = () => {
        const cityId = citySelect.value;
        let selectedStillVisible = false;

        [...areaSelect.options].forEach((option) => {
            const visible = option.value !== '' && option.dataset.cityId === cityId;
            option.hidden = !visible;
            option.disabled = !visible;
            if (visible && option.selected) selectedStillVisible = true;
        });

        if (!selectedStillVisible) areaSelect.value = '';
    };

    citySelect.addEventListener('change', filterAreas);
    filterAreas();

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();
        feedback.hidden = true;

        const data = new FormData(form);
        const payload = {
            title: String(data.get('title') || '').trim(),
            description: String(data.get('description') || '').trim() || null,
            rules: String(data.get('rules') || '').trim() || null,
            property_type_id: Number(data.get('property_type_id')),
            rent: data.get('rent'),
            deposit: data.get('deposit') || null,
            currency: String(data.get('currency') || 'LKR').trim().toUpperCase(),
            rent_period: data.get('rent_period'),
            city_id: Number(data.get('city_id')),
            area_id: Number(data.get('area_id')),
            bedrooms: Number(data.get('bedrooms') || 0),
            bathrooms: Number(data.get('bathrooms') || 0),
            size: data.get('size') || null,
            size_unit: data.get('size_unit'),
            is_furnished: form.elements.is_furnished.checked,
            available_from: data.get('available_from') || null,
            amenities: data.getAll('amenities').map(Number)
        };

        submitButton.disabled = true;
        submitButton.textContent = 'Saving changes...';

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const response = await fetch(`/api/properties/${encodeURIComponent(form.dataset.propertyId)}`, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json().catch(() => ({}));

            if (response.status === 422) {
                Object.entries(result.errors || {}).forEach(([field, messages]) => {
                    const input = form.querySelector(`[name="${field}"], [name="${field}[]"]`);
                    const error = form.querySelector(`[data-error-for="${field}"]`);
                    if (input) input.classList.add('is-invalid');
                    if (error) error.textContent = Array.isArray(messages) ? messages[0] : String(messages);
                });
                showFeedback('Please correct the highlighted fields and try again.');
                return;
            }

            if (response.status === 401 || response.status === 419) {
                showFeedback('Your session may have expired. Please sign in again.');
                return;
            }

            if (!response.ok) {
                showFeedback(result.message || 'The property could not be updated.');
                return;
            }

            showFeedback(result.message || 'Property updated and submitted for moderation.', 'success');
            submitButton.textContent = 'Saved successfully';

            window.setTimeout(() => {
                window.location.href = form.dataset.redirectUrl;
            }, 1100);
        } catch (error) {
            showFeedback('A connection error occurred. Please try again.');
        } finally {
            if (submitButton.textContent !== 'Saved successfully') {
                submitButton.disabled = false;
                submitButton.textContent = 'Save changes';
            }
        }
    });
})();

// LANDLORD ADD PROPERTY FORM
(() => {
    'use strict';

    const form = document.getElementById('landlord-property-create-form');
    if (!form) return;

    const feedback = document.getElementById('la-create-feedback');
    const submitButton = document.getElementById('la-create-button');
    const citySelect = document.getElementById('le-city');
    const areaSelect = document.getElementById('le-area');
    const fileInput = document.getElementById('la-property-images');
    const previewGrid = document.getElementById('la-image-preview-grid');
    const uploadZone = document.getElementById('la-upload-zone');
    const uploadError = document.getElementById('la-upload-error');
    const retryPanel = document.getElementById('la-retry-panel');
    const retryButton = document.getElementById('la-retry-upload');

    let createdPropertyId = null;
    let selectedFiles = [];

    const showFeedback = (message, type = 'error') => {
        feedback.hidden = false;
        feedback.className = `le-feedback is-${type}`;
        feedback.textContent = message;
    };

    const clearErrors = () => {
        form.querySelectorAll('[data-error-for]').forEach((element) => {
            element.textContent = '';
        });
        form.querySelectorAll('.is-invalid').forEach((element) => {
            element.classList.remove('is-invalid');
        });
    };

    const filterAreas = () => {
        const cityId = citySelect.value;
        let available = 0;

        [...areaSelect.options].forEach((option) => {
            if (!option.value) return;
            const visible = option.dataset.cityId === cityId && cityId !== '';
            option.hidden = !visible;
            option.disabled = !visible;
            if (visible) available++;
        });

        areaSelect.value = '';
        areaSelect.disabled = !cityId || available === 0;

        const placeholder = areaSelect.options[0];
        placeholder.textContent = !cityId
            ? 'Select city first'
            : available
                ? 'Select area'
                : 'No areas available for this city';
    };

    citySelect.addEventListener('change', filterAreas);
    filterAreas();

    const syncFiles = () => {
        const transfer = new DataTransfer();
        selectedFiles.forEach((file) => transfer.items.add(file));
        fileInput.files = transfer.files;
    };

    const renderPreviews = () => {
        previewGrid.replaceChildren();

        selectedFiles.forEach((file, index) => {
            const card = document.createElement('div');
            card.className = 'la-image-preview';

            const image = document.createElement('img');
            image.alt = `Property photo ${index + 1}`;
            image.src = URL.createObjectURL(file);
            image.onload = () => URL.revokeObjectURL(image.src);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.setAttribute('aria-label', `Remove photo ${index + 1}`);
            remove.addEventListener('click', () => {
                selectedFiles.splice(index, 1);
                syncFiles();
                renderPreviews();
            });

            const label = document.createElement('small');
            label.textContent = `${index + 1} / ${selectedFiles.length}`;

            card.append(image, remove, label);
            previewGrid.append(card);
        });
    };

    const addFiles = (files) => {
        uploadError.hidden = true;

        const incoming = [...files];
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const errors = [];

        for (const file of incoming) {
            if (!allowedTypes.includes(file.type)) {
                errors.push(`${file.name}: unsupported image format.`);
                continue;
            }

            if (file.size > 2 * 1024 * 1024) {
                errors.push(`${file.name}: image exceeds 2 MB.`);
                continue;
            }

            if (selectedFiles.length >= 10) {
                errors.push('You can select a maximum of 10 photos.');
                break;
            }

            if (!selectedFiles.some((existing) =>
                existing.name === file.name &&
                existing.size === file.size &&
                existing.lastModified === file.lastModified
            )) {
                selectedFiles.push(file);
            }
        }

        if (errors.length) {
            uploadError.hidden = false;
            uploadError.textContent = errors.join(' ');
        }

        syncFiles();
        renderPreviews();
    };

    fileInput.addEventListener('change', () => addFiles(fileInput.files));

    uploadZone.addEventListener('dragover', (event) => {
        event.preventDefault();
        uploadZone.classList.add('is-dragging');
    });

    uploadZone.addEventListener('dragleave', () => {
        uploadZone.classList.remove('is-dragging');
    });

    uploadZone.addEventListener('drop', (event) => {
        event.preventDefault();
        uploadZone.classList.remove('is-dragging');
        addFiles(event.dataTransfer.files);
    });

    const uploadPhotos = async () => {
        if (!selectedFiles.length) {
            window.location.href = form.dataset.redirectUrl;
            return;
        }

        retryButton.disabled = true;
        retryButton.textContent = 'Uploading photos...';

        const imageData = new FormData();
        selectedFiles.forEach((file) => imageData.append('images[]', file));

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

            const response = await fetch(
                `/api/properties/${encodeURIComponent(createdPropertyId)}/images`,
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: imageData
                }
            );

            const result = await response.json().catch(() => ({}));

            if (!response.ok) {
                const message = result.message || 'Photo upload failed.';
                showFeedback(
                    `Property created successfully. Photos were not uploaded: ${message}`,
                    'error'
                );
                retryPanel.hidden = false;
                return;
            }

            showFeedback('Property and photos submitted successfully.', 'success');
            window.setTimeout(() => {
                window.location.href = form.dataset.redirectUrl;
            }, 1000);
        } catch (error) {
            showFeedback(
                'Property created successfully, but photo uploading failed because of a connection error. You can retry.',
                'error'
            );
            retryPanel.hidden = false;
        } finally {
            retryButton.disabled = false;
            retryButton.textContent = 'Retry photo upload';
        }
    };

    retryButton.addEventListener('click', uploadPhotos);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (createdPropertyId) return;

        clearErrors();
        feedback.hidden = true;
        retryPanel.hidden = true;

        const data = new FormData(form);

        const payload = {
            title: String(data.get('title') || '').trim(),
            description: String(data.get('description') || '').trim() || null,
            rules: String(data.get('rules') || '').trim() || null,
            property_type_id: Number(data.get('property_type_id')),
            rent: data.get('rent'),
            deposit: data.get('deposit') || null,
            currency: String(data.get('currency') || 'LKR').trim().toUpperCase(),
            rent_period: data.get('rent_period'),
            city_id: Number(data.get('city_id')),
            area_id: Number(data.get('area_id')),
            bedrooms: Number(data.get('bedrooms') || 0),
            bathrooms: Number(data.get('bathrooms') || 0),
            size: data.get('size') || null,
            size_unit: data.get('size_unit'),
            is_furnished: form.elements.is_furnished.checked,
            available_from: data.get('available_from') || null,
            amenities: data.getAll('amenities').map(Number)
        };

        submitButton.disabled = true;
        submitButton.textContent = 'Creating property...';

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

            const response = await fetch(form.dataset.createUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json().catch(() => ({}));

            if (response.status === 422) {
                Object.entries(result.errors || {}).forEach(([field, messages]) => {
                    const input = form.querySelector(
                        `[name="${field}"], [name="${field}[]"]`
                    );
                    const error = form.querySelector(`[data-error-for="${field}"]`);

                    if (input) input.classList.add('is-invalid');
                    if (error) {
                        error.textContent = Array.isArray(messages)
                            ? messages[0]
                            : String(messages);
                    }
                });

                showFeedback('Please correct the highlighted fields and try again.');
                return;
            }

            if (response.status === 401 || response.status === 419) {
                showFeedback('Your session may have expired. Please sign in again.');
                return;
            }

            if (!response.ok || !result.data?.id) {
                showFeedback(result.message || 'The property could not be created.');
                return;
            }

            createdPropertyId = result.data.id;

            submitButton.textContent = 'Property created';
            showFeedback(
                'Property created and submitted for moderation.',
                'success'
            );

            if (!selectedFiles.length) {
                window.setTimeout(() => {
                    window.location.href = form.dataset.redirectUrl;
                }, 1000);
                return;
            }

            await uploadPhotos();
        } catch (error) {
            showFeedback('A connection error occurred. Please try again.');
        } finally {
            if (!createdPropertyId) {
                submitButton.disabled = false;
                submitButton.textContent = 'Create property';
            } else {
                submitButton.disabled = true;
            }
        }
    });
})();
// LANDLORD EDIT PROPERTY PHOTO MANAGER V1
(() => {
    'use strict';

    const manager = document.getElementById('le-photo-manager');
    if (!manager) return;

    const propertyId = manager.dataset.propertyId;
    const gallery = document.getElementById('le-photo-gallery');
    const fileInput = document.getElementById('le-new-photos');
    const uploadButton = document.getElementById('le-upload-photos');
    const uploadError = document.getElementById('le-photo-upload-error');
    const feedback = document.getElementById('le-photo-feedback');

    let selectedFiles = [];

    const baseUrl = `/api/properties/${encodeURIComponent(propertyId)}/images`;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const showFeedback = (message, success = false) => {
        feedback.hidden = false;
        feedback.className = `le-photo-manager-feedback ${success ? 'is-success' : 'is-error'}`;
        feedback.textContent = message;
    };

    const request = async (url, options = {}) => {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                ...(options.headers || {})
            }
        });

        const result = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(result.message || 'The photo operation could not be completed.');
        }

        return result;
    };

    const getCards = () => [...gallery.querySelectorAll('.le-photo-card')];

    const refreshOrderButtons = () => {
        const cards = getCards();

        cards.forEach((card, index) => {
            card.querySelector('.le-photo-up').disabled = index === 0;
            card.querySelector('.le-photo-down').disabled = index === cards.length - 1;
        });
    };

    const saveOrder = async () => {
        const imageIds = getCards().map(card => Number(card.dataset.imageId));

        if (!imageIds.length) return;

        try {
            showFeedback('Saving photo order...');

            await request(`${baseUrl}/reorder`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ image_ids: imageIds })
            });

            showFeedback('Photo order updated successfully.', true);
            refreshOrderButtons();
        } catch (error) {
            showFeedback(error.message);
            window.location.reload();
        }
    };

    gallery.addEventListener('click', async (event) => {
        const card = event.target.closest('.le-photo-card');
        if (!card) return;

        const imageId = card.dataset.imageId;

        if (event.target.closest('.le-photo-up') || event.target.closest('.le-photo-down')) {
            const cards = getCards();
            const index = cards.indexOf(card);
            const direction = event.target.closest('.le-photo-up') ? -1 : 1;
            const target = cards[index + direction];

            if (!target) return;

            if (direction < 0) {
                gallery.insertBefore(card, target);
            } else {
                gallery.insertBefore(target, card);
            }

            refreshOrderButtons();
            await saveOrder();
            return;
        }

        if (event.target.closest('.le-photo-delete')) {
            if (!window.confirm('Are you sure you want to delete this property photo?')) return;

            const button = event.target.closest('.le-photo-delete');
            button.disabled = true;

            try {
                await request(`${baseUrl}/${encodeURIComponent(imageId)}`, {
                    method: 'DELETE'
                });

                card.remove();

                if (!getCards().length) {
                    const empty = document.createElement('p');
                    empty.className = 'le-photo-empty';
                    empty.textContent = 'No property photos have been uploaded yet.';
                    gallery.append(empty);
                }

                refreshOrderButtons();
                showFeedback('Property photo deleted successfully.', true);
            } catch (error) {
                button.disabled = false;
                showFeedback(error.message);
            }
        }
    });

    gallery.addEventListener('change', async (event) => {
        if (!event.target.matches('.le-photo-alt')) return;

        const card = event.target.closest('.le-photo-card');
        const input = event.target;
        const imageId = card.dataset.imageId;

        input.disabled = true;

        try {
            await request(`${baseUrl}/${encodeURIComponent(imageId)}`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ alt_text: input.value.trim() || null })
            });

            showFeedback('Photo description updated.', true);
        } catch (error) {
            showFeedback(error.message);
        } finally {
            input.disabled = false;
        }
    });

    fileInput.addEventListener('change', () => {
        selectedFiles = [...fileInput.files];
        uploadError.hidden = true;

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const invalid = selectedFiles.filter(file =>
            !allowedTypes.includes(file.type) || file.size > 2 * 1024 * 1024
        );

        if (invalid.length || selectedFiles.length > 10) {
            uploadError.hidden = false;
            uploadError.textContent = selectedFiles.length > 10
                ? 'You can upload a maximum of 10 photos at once.'
                : 'Only JPG, PNG or WebP images up to 2 MB are allowed.';

            selectedFiles = [];
            fileInput.value = '';
        }

        uploadButton.disabled = selectedFiles.length === 0;
    });

    uploadButton.addEventListener('click', async () => {
        if (!selectedFiles.length) return;

        uploadButton.disabled = true;
        uploadButton.textContent = 'Uploading photos...';

        const data = new FormData();
        selectedFiles.forEach(file => data.append('images[]', file));

        try {
            await request(baseUrl, {
                method: 'POST',
                body: data
            });

            showFeedback('Photos uploaded successfully.', true);
            window.location.reload();
        } catch (error) {
            showFeedback(error.message);
            uploadButton.disabled = false;
            uploadButton.textContent = 'Upload selected photos';
        }
    });

    refreshOrderButtons();
})();
// LANDLORD ENQUIRY DETAILS PAGE V1
(() => {
    const page = document.getElementById('landlord-enquiry-details');
    if (!page) return;

    const feedback = document.getElementById('led-feedback');
    const csrf = page.dataset.csrf;
    const currentUser = page.dataset.currentUser || 'You';

    const showFeedback = (message, type = 'success') => {
        feedback.textContent = message;
        feedback.className = `led-feedback is-${type}`;
        feedback.hidden = false;
        feedback.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    const request = async (url, method = 'GET', body = null) => {
        const options = {
            method,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        if (body !== null) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const response = await fetch(url, options);
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            const validationErrors = data.errors
                ? Object.values(data.errors).flat().join(' ')
                : '';

            throw new Error(
                validationErrors ||
                data.message ||
                'The request could not be completed. Please try again.'
            );
        }

        return data;
    };

    const setBusy = (button, busy, originalText) => {
        if (!button) return;
        button.disabled = busy;
        button.textContent = busy ? 'Please wait...' : originalText;
    };

    // Show / hide the report form.
    const reportToggle = document.getElementById('led-report-toggle');
    const reportForm = document.getElementById('led-report-form');

    reportToggle?.addEventListener('click', () => {
        const opening = reportForm.hidden;
        reportForm.hidden = !opening;
        reportToggle.setAttribute('aria-expanded', String(opening));
        reportToggle.querySelector('span').textContent = opening ? '−' : '＋';
    });

    // Send a reply.
    const replyForm = document.getElementById('led-reply-form');

    replyForm?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = replyForm.querySelector('button[type="submit"]');
        const originalText = button.textContent;
        const textarea = replyForm.elements.message_text;
        const messageText = textarea.value.trim();

        if (!messageText) {
            showFeedback('Please enter a message before sending.', 'error');
            return;
        }

        setBusy(button, true, originalText);

        try {
            const data = await request(
                page.dataset.messageUrl,
                'POST',
                { message_text: messageText }
            );

            const message = data.message;
            const list = document.getElementById('led-message-list');

            const article = document.createElement('article');
            article.className = 'led-message led-message-owner';

            const meta = document.createElement('div');
            meta.className = 'led-message-meta';

            const sender = document.createElement('strong');
            sender.textContent = currentUser;

            const time = document.createElement('time');
            time.textContent = new Date().toLocaleString();

            meta.append(sender, time);

            const paragraph = document.createElement('p');
            paragraph.textContent = messageText;

            article.append(meta, paragraph);
            list.appendChild(article);

            textarea.value = '';

            const count = document.querySelector('.led-count');
            if (count) {
                const current = Number.parseInt(count.textContent, 10) || 0;
                count.textContent = `${current + 1} replies`;
            }

            const status = document.querySelector('.led-status');
            if (status && status.textContent.trim().toLowerCase() === 'pending') {
                status.textContent = 'Responded';
                status.className = 'led-status led-status-responded';
            }

            showFeedback(data.message || 'Your reply was sent successfully.');
            article.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } catch (error) {
            showFeedback(error.message, 'error');
        } finally {
            setBusy(button, false, originalText);
        }
    });

    // Close enquiry.
    document.getElementById('led-close-enquiry')?.addEventListener('click', async (event) => {
        if (!confirm('Are you sure you want to close this enquiry?')) return;

        const button = event.currentTarget;
        const originalText = button.textContent;
        setBusy(button, true, originalText);

        try {
            await request(page.dataset.closeUrl, 'PATCH');
            window.location.reload();
        } catch (error) {
            showFeedback(error.message, 'error');
            setBusy(button, false, originalText);
        }
    });

    // Send viewing invitation.
    const viewingForm = document.getElementById('led-viewing-form');

    viewingForm?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = viewingForm.querySelector('button[type="submit"]');
        const originalText = button.textContent;
        const requestedAt = viewingForm.elements.requested_at.value;
        const notes = viewingForm.elements.notes.value.trim();

        if (!requestedAt || new Date(requestedAt) <= new Date()) {
            showFeedback('Please select a future date and time for the viewing.', 'error');
            return;
        }

        setBusy(button, true, originalText);

        try {
            const data = await request(
                page.dataset.invitationUrl,
                'POST',
                { requested_at: requestedAt, notes: notes || null }
            );

            showFeedback(data.message || 'Viewing invitation sent successfully.');
            window.setTimeout(() => window.location.reload(), 900);
        } catch (error) {
            showFeedback(error.message, 'error');
            setBusy(button, false, originalText);
        }
    });

    // Submit enquiry report.
    reportForm?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = reportForm.querySelector('button[type="submit"]');
        const originalText = button.textContent;
        const category = reportForm.elements.category.value;
        const reason = reportForm.elements.reason.value.trim();

        if (!category || reason.length < 10 || reason.length > 255) {
            showFeedback('Select a category and enter a reason between 10 and 255 characters.', 'error');
            return;
        }

        setBusy(button, true, originalText);

        try {
            const data = await request(page.dataset.reportUrl, 'POST', {
                enquiry_id: Number(page.dataset.enquiryId),
                category,
                reason
            });

            reportForm.reset();
            reportForm.hidden = true;
            reportToggle.setAttribute('aria-expanded', 'false');
            reportToggle.querySelector('span').textContent = '＋';

            showFeedback(data.message || 'Your report was submitted successfully.');
        } catch (error) {
            showFeedback(error.message, 'error');
        } finally {
            setBusy(button, false, originalText);
        }
    });

    // Block renter.
    document.getElementById('led-block')?.addEventListener('click', async (event) => {
        const reason = prompt('Optional: Enter a reason for blocking this renter (maximum 255 characters).');
        if (reason === null) return;

        if (reason.length > 255) {
            showFeedback('The block reason cannot exceed 255 characters.', 'error');
            return;
        }

        if (!confirm('Block this renter? Messaging and viewing invitations will be disabled.')) return;

        const button = event.currentTarget;
        const originalText = button.textContent;
        setBusy(button, true, originalText);

        try {
            const data = await request(
                page.dataset.blockUrl,
                'POST',
                { reason: reason.trim() || null }
            );

            showFeedback(data.message || 'Renter blocked successfully.');
            window.setTimeout(() => window.location.reload(), 900);
        } catch (error) {
            showFeedback(error.message, 'error');
            setBusy(button, false, originalText);
        }
    });

    // Unblock renter.
    document.getElementById('led-unblock')?.addEventListener('click', async (event) => {
        if (!confirm('Unblock this renter and allow communication again?')) return;

        const button = event.currentTarget;
        const originalText = button.textContent;
        setBusy(button, true, originalText);

        try {
            const data = await request(page.dataset.unblockUrl, 'DELETE');

            showFeedback(data.message || 'Renter unblocked successfully.');
            window.setTimeout(() => window.location.reload(), 900);
        } catch (error) {
            showFeedback(error.message, 'error');
            setBusy(button, false, originalText);
        }
    });
})();

// LANDLORD PROFILE PAGE V1
(() => {
    'use strict';

    const profilePage = document.querySelector('.lprof-page');
    if (!profilePage) return;

    // Individual / agency field visibility
    const typeInputs = profilePage.querySelectorAll('input[name="profile_type"]');
    const agencyFields = profilePage.querySelectorAll('.lprof-agency-field');

    const updateProfileType = () => {
        const selected = profilePage.querySelector('input[name="profile_type"]:checked');
        const isAgency = selected?.value === 'agency';

        agencyFields.forEach((field) => {
            field.classList.toggle('is-hidden', !isAgency);

            const input = field.querySelector('input, select, textarea');
            if (input) {
                input.disabled = !isAgency;
                input.required = isAgency && input.name === 'business_name';
            }
        });
    };

    typeInputs.forEach((input) => input.addEventListener('change', updateProfileType));
    updateProfileType();

    // Profile photo preview
    const photoInput = profilePage.querySelector('#lprof-photo');
    const photoName = profilePage.querySelector('#lprof-photo-name');
    const photoPreviews = profilePage.querySelectorAll('.lprof-photo-preview, .lprof-avatar');

    if (photoInput) {
        photoInput.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                photoInput.value = '';
                if (photoName) photoName.textContent = 'Please select a valid image.';
                return;
            }

            if (photoName) photoName.textContent = file.name;

            const reader = new FileReader();
            reader.onload = () => {
                photoPreviews.forEach((preview) => {
                    preview.replaceChildren();
                    const image = document.createElement('img');
                    image.src = String(reader.result);
                    image.alt = 'Selected profile photo preview';
                    preview.appendChild(image);
                });
            };
            reader.readAsDataURL(file);
        });
    }

    // Verification document filename
    const documentInput = profilePage.querySelector('.lprof-document-form input[type="file"]');
    if (documentInput) {
        documentInput.addEventListener('change', () => {
            const file = documentInput.files?.[0];
            const helper = documentInput.closest('.lprof-field')?.querySelector('small');
            if (helper && file) {
                helper.textContent = `${file.name} · ${(file.size / 1024 / 1024).toFixed(2)} MB`;
            }
        });
    }
})();