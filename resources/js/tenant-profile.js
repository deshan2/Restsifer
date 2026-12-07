(() => {
    const form = document.getElementById('tenant-profile-form');
    if (!form) return;

    const loading = document.getElementById('tenant-profile-loading');
    const alertBox = document.getElementById('tenant-profile-alert');
    const saveButton = document.getElementById('tenant-profile-save');
    const photoInput = document.getElementById('tenant-profile-photo');
    const photoPreview = document.getElementById('tenant-profile-photo-preview');
    const initial = document.getElementById('tenant-profile-initial');
    const displayName = document.getElementById('tenant-profile-display-name');
    const verificationBadge = document.getElementById('tenant-profile-verification-badge');
    const verificationDescription = document.getElementById('tenant-profile-verification-description');
    const citySelect = document.getElementById('tenant-profile-city');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let originalEmail = '';
    let previewUrl = null;

    const fields = {
        name: document.getElementById('tenant-profile-name'),
        email: document.getElementById('tenant-profile-email'),
        phone: document.getElementById('tenant-profile-phone'),
        emailPreference: document.getElementById('tenant-pref-email'),
        smsPreference: document.getElementById('tenant-pref-sms'),
        inAppPreference: document.getElementById('tenant-pref-in-app'),
    };

    function showAlert(message, type = 'success') {
        alertBox.textContent = message;
        alertBox.className = `tenant-profile-alert is-${type}`;
        alertBox.hidden = false;
    }

    function hideAlert() {
        alertBox.hidden = true;
        alertBox.textContent = '';
    }

    function setVerification(verified) {
        verificationBadge.textContent = verified ? 'Verified' : 'Not verified';
        verificationBadge.classList.toggle('is-verified', Boolean(verified));
        verificationBadge.classList.toggle('is-unverified', !verified);
        verificationDescription.textContent = verified
            ? 'Your email address has been verified.'
            : 'Please verify your email address to secure your account.';
    }

    function setPhoto(url) {
        if (url) {
            photoPreview.src = url;
            photoPreview.hidden = false;
            initial.hidden = true;
        } else {
            photoPreview.removeAttribute('src');
            photoPreview.hidden = true;
            initial.hidden = false;
        }
    }

    function setInitial(name) {
        const letter = (name || 'T').trim().charAt(0).toUpperCase() || 'T';
        initial.textContent = letter;
    }

    async function loadProfile() {
        const response = await fetch('/api/tenant/profile', {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (response.status === 401 || response.status === 419) {
            window.location.href = '/login';
            return;
        }

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(data.message || 'Unable to load your profile.');
        }

        const user = data.user || {};
        const profile = data.profile || {};
        const preferences = profile.contact_preferences || {};

        fields.name.value = user.name || '';
        fields.email.value = user.email || '';
        fields.phone.value = user.phone || '';
        originalEmail = user.email || '';

        displayName.textContent = user.name || 'Tenant';
        setInitial(user.name);
        setPhoto(profile.photo_url || null);
        setVerification(Boolean(user.email_verified));

        citySelect.replaceChildren(new Option('Choose your preferred city', ''));

        (data.cities || []).forEach((city) => {
            citySelect.add(new Option(city.city_name, city.id));
            if (city.city_name === profile.preferred_city) {
                citySelect.value = String(city.id);
            }
        });

        fields.emailPreference.checked = preferences.email ?? true;
        fields.smsPreference.checked = preferences.sms ?? false;
        fields.inAppPreference.checked = preferences.in_app ?? true;

        loading.hidden = true;
        form.hidden = false;
    }

    photoInput.addEventListener('change', () => {
        hideAlert();

        const file = photoInput.files?.[0];
        if (!file) return;

        const allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowed.includes(file.type)) {
            photoInput.value = '';
            showAlert('Choose a JPG, PNG or WebP image.', 'error');
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            photoInput.value = '';
            showAlert('The profile photo must be 2 MB or smaller.', 'error');
            return;
        }

        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);
        setPhoto(previewUrl);
    });

    fields.name.addEventListener('input', () => {
        displayName.textContent = fields.name.value.trim() || 'Tenant';
        setInitial(fields.name.value);
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        hideAlert();

        if (!form.reportValidity()) return;

        const formData = new FormData(form);
        formData.set('_method', 'PUT');
        formData.set('contact_preferences[email]', fields.emailPreference.checked ? '1' : '0');
        formData.set('contact_preferences[sms]', fields.smsPreference.checked ? '1' : '0');
        formData.set('contact_preferences[in_app]', fields.inAppPreference.checked ? '1' : '0');

        saveButton.disabled = true;
        saveButton.textContent = 'Saving...';

        try {
            const response = await fetch('/api/tenant/profile', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                credentials: 'same-origin',
                body: formData,
            });

            const data = await response.json().catch(() => ({}));

            if (response.status === 401 || response.status === 419) {
                window.location.href = '/login';
                return;
            }

            if (!response.ok) {
                const messages = data.errors
                    ? Object.values(data.errors).flat().join(' ')
                    : (data.message || 'Unable to save your profile.');
                throw new Error(messages);
            }

            const emailChanged = fields.email.value.trim().toLowerCase() !== originalEmail.toLowerCase();

            await loadProfile();

            if (emailChanged) {
                if (data.verification_email_sent === false) {
                    showAlert('Your profile was saved, but the verification email could not be sent. Please request a new verification email.', 'error');
                } else {
                    showAlert('Your profile was saved. Please verify your new email address using the link sent to you.');
                }
            } else {
                showAlert(data.message || 'Your profile has been updated successfully.');
            }
        } catch (error) {
            showAlert(error.message || 'Something went wrong. Please try again.', 'error');
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = 'Save changes';
        }
    });

    loadProfile().catch((error) => {
        loading.hidden = true;
        showAlert(error.message || 'Unable to load your profile. Refresh the page and try again.', 'error');
    });
})();