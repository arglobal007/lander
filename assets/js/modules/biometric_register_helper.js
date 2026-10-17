/**
 * Biometric WebAuthn Registration & Codec Helper
 * FAANG Modular Architecture - Safe Buffer 70-110 Lines
 */
const BiometricRegisterHelper = {
  bufferToBase64Url(buffer) {
    const bytes = new Uint8Array(buffer);
    let binary = '';
    for (let i = 0; i < bytes.byteLength; i++) {
      binary += String.fromCharCode(bytes[i]);
    }
    return window.btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  },

  base64UrlToBuffer(base64url) {
    const padding = '='.repeat((4 - (base64url.length % 4)) % 4);
    const base64 = (base64url + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
      outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray.buffer;
  },

  async register(btnEl = null, isSupportedFn = null) {
    const supported = isSupportedFn ? await isSupportedFn() : true;
    if (!supported) {
      alert('আপনার এই ডিভাইসে ফিঙ্গারপ্রিন্ট বা বায়োমেট্রিক সেন্সর সক্রিয় নেই বা ব্রাউজারে সাপোর্ট করছে না।');
      return false;
    }

    const origHtml = btnEl ? btnEl.innerHTML : '';
    if (btnEl) {
      btnEl.disabled = true;
      btnEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i> সেন্সর চেক হচ্ছে...';
    }

    try {
      const res = await fetch('/api/biometric_auth.php?action=register_options', { method: 'POST' });
      const json = await res.json();
      if (!json.ok || !json.options) throw new Error(json.error || 'Failed to fetch options');

      const opt = json.options;
      opt.challenge = this.base64UrlToBuffer(opt.challenge);
      opt.user.id = this.base64UrlToBuffer(opt.user.id);

      const credential = await navigator.credentials.create({ publicKey: opt });
      if (!credential) throw new Error('Biometric setup cancelled');

      const payload = {
        id: credential.id,
        rawId: this.bufferToBase64Url(credential.rawId),
        type: credential.type,
        deviceName: navigator.userAgent.includes('Mobile') ? 'Mobile Biometrics' : 'Desktop Biometrics',
        response: {
          clientDataJSON: this.bufferToBase64Url(credential.response.clientDataJSON),
          attestationObject: this.bufferToBase64Url(credential.response.attestationObject)
        }
      };

      const verifyRes = await fetch('/api/biometric_auth.php?action=register_verify', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const verifyData = await verifyRes.json();

      if (verifyData && verifyData.ok) {
        if (window.VipAudio?.playChime) window.VipAudio.playChime('success');
        alert('✅ বায়োমেট্রিক ফিঙ্গারপ্রিন্ট সফলভাবে সক্রিয় হয়েছে! এখন থেকে ১-ট্যাপে লগইন করতে পারবেন।');
        return true;
      }
      throw new Error(verifyData.error || 'Verification failed');
    } catch (err) {
      if (err.name !== 'NotAllowedError') {
        alert('বায়োমেট্রিক রেজিস্ট্রেশন ত্রুটি: ' + err.message);
      }
    } finally {
      if (btnEl) {
        btnEl.disabled = false;
        btnEl.innerHTML = origHtml;
      }
    }
    return false;
  }
};
window.BiometricRegisterHelper = BiometricRegisterHelper;
