/**
 * Biometric Auth Manager: W3C WebAuthn & FIDO2 Platform Authenticator Client
 * Enables 1-Tap Fingerprint / FaceID Login & Device Credential Management
 * 
 * Line Limit: Strictly < 200 lines (Global Rule 3)
 * @version 1.0.0
 */

(function (window, document) {
  'use strict';

  const toB64Url = (buf) => window.BiometricRegisterHelper ? BiometricRegisterHelper.bufferToBase64Url(buf) : '';
  const toBuffer = (str) => window.BiometricRegisterHelper ? BiometricRegisterHelper.base64UrlToBuffer(str) : new ArrayBuffer(0);

  const BiometricAuthManager = {
    async isSupported() {
      if (!window.PublicKeyCredential) return false;
      try {
        if (typeof PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable === 'function') {
          return await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
        }
      } catch (_) {}
      return false;
    },

    registerDeviceBiometrics(btnEl = null) {
      if (window.BiometricRegisterHelper) {
        return BiometricRegisterHelper.register(btnEl, () => this.isSupported());
      }
      return Promise.resolve(false);
    },

    async loginWithBiometrics(btnEl = null) {
      const supported = await this.isSupported();
      if (!supported) return false;

      const origHtml = btnEl ? btnEl.innerHTML : '';
      if (btnEl) {
        btnEl.disabled = true;
        btnEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ফিঙ্গারপ্রিন্ট স্ক্যান করুন...';
      }

      try {
        const res = await fetch('/api/biometric_auth.php?action=login_options', { method: 'POST' });
        const json = await res.json();
        if (!json.ok || !json.options) throw new Error(json.error || 'Failed to get login options');

        const opt = json.options;
        opt.challenge = toBuffer(opt.challenge);
        if (Array.isArray(opt.allowCredentials)) {
          opt.allowCredentials = opt.allowCredentials.map(c => ({
            ...c,
            id: toBuffer(c.id)
          }));
        }

        const assertion = await navigator.credentials.get({ publicKey: opt });
        if (!assertion) throw new Error('Biometric login cancelled');

        const payload = {
          id: assertion.id,
          rawId: toB64Url(assertion.rawId),
          type: assertion.type,
          response: {
            authenticatorData: toB64Url(assertion.response.authenticatorData),
            clientDataJSON: toB64Url(assertion.response.clientDataJSON),
            signature: toB64Url(assertion.response.signature)
          }
        };

        const verifyRes = await fetch('/api/biometric_auth.php?action=login_verify', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const verifyData = await verifyRes.json();

        if (verifyData && verifyData.ok) {
          if (window.VipAudio?.playChime) window.VipAudio.playChime('success');
          window.location.href = verifyData.redirect || '/employee/orders.php';
          return true;
        }
        throw new Error(verifyData.error || 'Authentication failed');
      } catch (err) {
        if (err.name !== 'NotAllowedError') {
          alert('বায়োমেট্রিক লগইন ত্রুটি: ' + err.message);
        }
      } finally {
        if (btnEl) {
          btnEl.disabled = false;
          btnEl.innerHTML = origHtml;
        }
      }
      return false;
    },

    async mountLoginFormButton() {
      const loginForm = document.querySelector('form[action*="login"], form');
      const supported = await this.isSupported();
      if (!loginForm || !supported) return;

      const submitBtn = loginForm.querySelector('button[type="submit"]');
      if (!submitBtn || document.getElementById('biometricLoginBtn')) return;

      const bioBtn = document.createElement('button');
      bioBtn.type = 'button';
      bioBtn.id = 'biometricLoginBtn';
      bioBtn.className = 'w-full mt-3 py-2.5 px-4 rounded-xl border border-indigo-200 dark:border-indigo-800/60 bg-indigo-50/80 dark:bg-indigo-950/40 hover:bg-indigo-100 text-indigo-700 dark:text-indigo-300 font-bold text-sm flex items-center justify-center gap-2 transition active:scale-98 shadow-2xs';
      bioBtn.innerHTML = '<i class="fas fa-fingerprint text-lg text-indigo-600 dark:text-indigo-400"></i> <span>ফিঙ্গারপ্রিন্ট দিয়ে ১-ট্যাপে লগইন</span>';
      bioBtn.onclick = () => this.loginWithBiometrics(bioBtn);

      submitBtn.parentNode.insertBefore(bioBtn, submitBtn.nextSibling);
    },

    init() {
      const isLoginPage = window.location.pathname.includes('login.php');
      if (isLoginPage) {
        this.mountLoginFormButton();
      }
    }
  };

  window.BiometricAuthManager = BiometricAuthManager;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => BiometricAuthManager.init());
  } else {
    BiometricAuthManager.init();
  }
})(window, document);
