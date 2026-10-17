/**
 * Tracking UI & API Helpers
 * Toast alerts, button states, token toggles, and JSON AJAX gateways.
 *
 * @package Khajurabazar
 * @version 3.124.0
 */

(function (window) {
    'use strict';

    function showToast(container, message, tone = 'success') {
        if (!container) return;
        const toast = document.createElement('div');
        const toneClasses = tone === 'error'
            ? 'bg-red-600 text-white'
            : 'bg-emerald-600 text-white';
        toast.className = `pointer-events-auto rounded-lg px-4 py-3 text-sm font-semibold shadow-lg transition duration-200 opacity-0 translate-x-2 ${toneClasses}`;
        toast.innerHTML = message;
        container.appendChild(toast);

        requestAnimationFrame(() => {
            toast.classList.remove('opacity-0', 'translate-x-2');
        });

        setTimeout(() => {
            toast.classList.add('opacity-0', 'translate-x-2');
            setTimeout(() => toast.remove(), 200);
        }, 4000);
    }

    function showAlert(alertBox, container, message, tone = 'success') {
        showToast(container, message, tone);
        if (!alertBox) return;
        alertBox.innerHTML = message;
        alertBox.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-700', 'border-emerald-300', 'bg-red-100', 'text-red-700', 'border-red-300');
        
        const tones = {
            success: ['bg-emerald-100', 'text-emerald-700', 'border-emerald-300'],
            error: ['bg-red-100', 'text-red-700', 'border-red-300']
        };
        
        alertBox.classList.add(...(tones[tone] || tones.success));
        alertBox.classList.remove('hidden');
        
        if (!message.includes('session')) {
            setTimeout(() => alertBox.classList.add('hidden'), 5000);
        }
    }

    function setButtonLoading(button, isLoading) {
        if (!button) return;
        const label = button.querySelector('[data-label]');
        const icon = button.querySelector('i');
        const loadingText = button.dataset.loadingText || 'Working...';
        
        button.disabled = isLoading;
        if (isLoading) {
            button.dataset.originalLabel = label ? label.textContent : '';
            button.dataset.originalIcon = icon ? icon.className : '';
            if (label) label.textContent = loadingText;
            if (icon) icon.className = 'fas fa-spinner fa-spin';
            button.classList.add('opacity-75', 'cursor-not-allowed');
        } else {
            if (label) label.textContent = button.dataset.originalLabel || 'Action';
            if (icon) icon.className = button.dataset.originalIcon || '';
            button.classList.remove('opacity-75', 'cursor-not-allowed');
        }
    }

    function initPasswordToggle(toggleBtn, inputEl) {
        if (!toggleBtn || !inputEl) return;
        toggleBtn.addEventListener('click', () => {
            const revealing = inputEl.type === 'password';
            inputEl.type = revealing ? 'text' : 'password';
            const icon = toggleBtn.querySelector('i');
            if (icon) {
                icon.className = revealing ? 'fas fa-eye-slash' : 'fas fa-eye';
            }
            toggleBtn.setAttribute('aria-label', revealing ? 'Hide access token' : 'Show access token');
        });
    }

    function apiRequest(endpoint, body = {}, csrfToken = '') {
        const payload = Object.assign({}, body, { csrf_token: csrfToken });

        return fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        }).then(async (res) => {
            const contentType = (res.headers.get('content-type') || '').toLowerCase();
            if (contentType.includes('application/json')) {
                const json = await res.json();
                if (json.status === 'ok' || json.success === true) {
                    return json;
                }
                throw new Error(json.error || json.message || 'API request failed.');
            }

            const raw = (await res.text()).trim();
            if (res.status === 401 || res.status === 419 || raw.includes('login') || raw.startsWith('<!DOCTYPE')) {
                throw new Error('আপনার সেশনটির মেয়াদ শেষ হয়েছে। আবার লগইন করে চেষ্টা করুন। <a href="../login.php" class="underline font-bold">লগইন পেজে যান</a>');
            }
            if (raw !== '') {
                throw new Error(raw);
            }
            throw new Error(`Unexpected response (HTTP ${res.status}).`);
        });
    }

    function callGateway(gatewayEndpoint, action, body = {}, csrfToken = '') {
        if (!action) {
            return Promise.reject(new Error('No action specified for gateway request.'));
        }
        if (!gatewayEndpoint) {
            return Promise.reject(new Error('Gateway endpoint is not configured.'));
        }
        const payload = Object.assign({}, body, { action });
        return apiRequest(gatewayEndpoint, payload, csrfToken);
    }

    window.TrackingUI = {
        showToast,
        showAlert,
        setButtonLoading,
        initPasswordToggle,
        apiRequest,
        callGateway
    };
})(window);
