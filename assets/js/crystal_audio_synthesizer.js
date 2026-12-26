/**
 * FAANG-Grade Crystal Micro-Audio Synthesizer Engine
 * Module: CrystalAudioSynthesizer
 * Standards: Pure W3C Web Audio API (Zero MP3/WAV download footprint)
 * 
 * Generates ultra-crisp, pleasant, low-latency micro acoustic feedback:
 * - pop(): 45ms iOS/Telegram-style subtle pop for button clicks & toggles
 * - click(): 18ms mechanical snap for dropdown selections & tab shifts
 * - chime(): 120ms pleasant dual-tone chime for 1-tap order copy & save
 * - alert(): 90ms soft warning tone for cancellations & hold actions
 * 
 * Line Limit: Strictly < 200 lines (Rule 3)
 */

(function (window, document) {
  'use strict';

  var AudioContextClass = window.AudioContext || window.webkitAudioContext;
  var audioCtx = null;
  var isMuted = false;

  // Retrieve stored micro-sound preference
  try {
    isMuted = localStorage.getItem('kb_micro_sound_muted') === '1';
  } catch (e) {
    isMuted = false;
  }

  function getAudioContext() {
    if (!audioCtx && AudioContextClass) {
      audioCtx = new AudioContextClass();
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume().catch(function () {});
    }
    return audioCtx;
  }

  // Unlock audio context on initial user gesture (W3C autoplay compliance)
  function unlockAudio() {
    var ctx = getAudioContext();
    if (ctx && ctx.state === 'suspended') {
      ctx.resume().catch(function () {});
    }
    ['touchstart', 'touchend', 'click', 'keydown'].forEach(function (evt) {
      document.removeEventListener(evt, unlockAudio, { passive: true });
    });
  }

  ['touchstart', 'touchend', 'click', 'keydown'].forEach(function (evt) {
    document.addEventListener(evt, unlockAudio, { passive: true });
  });

  var CrystalAudio = {
    isSupported: function () {
      return !!AudioContextClass;
    },

    isMuted: function () {
      return isMuted;
    },

    setMuted: function (mute) {
      isMuted = !!mute;
      try {
        localStorage.setItem('kb_micro_sound_muted', isMuted ? '1' : '0');
      } catch (e) {}
      return isMuted;
    },

    toggleMute: function () {
      return this.setMuted(!isMuted);
    },

    /**
     * Synthesize an instantaneous decaying tone
     * @param {number} freqStart Starting frequency in Hz
     * @param {number} freqEnd Ending frequency in Hz
     * @param {number} durationSec Duration in seconds
     * @param {string} type Wave type ('sine', 'triangle')
     * @param {number} peakGain Peak volume gain (0.01 to 0.1)
     */
    playTone: function (freqStart, freqEnd, durationSec, type, peakGain) {
      if (isMuted) return false;
      var ctx = getAudioContext();
      if (!ctx) return false;

      try {
        var osc = ctx.createOscillator();
        var gain = ctx.createGain();
        var now = ctx.currentTime;

        osc.type = type || 'sine';
        osc.frequency.setValueAtTime(freqStart, now);
        if (freqEnd && freqEnd !== freqStart) {
          osc.frequency.exponentialRampToValueAtTime(Math.max(10, freqEnd), now + durationSec);
        }

        var peak = typeof peakGain === 'number' ? peakGain : 0.07; // Ultra subtle, gentle
        gain.gain.setValueAtTime(0.001, now);
        gain.gain.linearRampToValueAtTime(peak, now + 0.004);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + durationSec);

        osc.connect(gain);
        gain.connect(ctx.destination);

        osc.start(now);
        osc.stop(now + durationSec + 0.01);
        return true;
      } catch (err) {
        return false;
      }
    },

    // 45ms Telegram/iOS style subtle pop
    pop: function () {
      return this.playTone(520, 880, 0.045, 'sine', 0.07);
    },

    // 18ms Ultra-crisp mechanical snap
    click: function () {
      return this.playTone(1200, 400, 0.018, 'triangle', 0.05);
    },

    // 120ms Elegant two-tone bell chime for successful 1-tap copy & save
    chime: function () {
      var self = this;
      self.playTone(659.25, 659.25, 0.08, 'sine', 0.08); // E5 note
      setTimeout(function () {
        self.playTone(987.77, 987.77, 0.12, 'sine', 0.09); // B5 note
      }, 40);
      return true;
    },

    // 90ms Soft caution blip
    alert: function () {
      return this.playTone(320, 220, 0.09, 'sine', 0.06);
    },

    init: function () {
      if (!this.isSupported()) return;

      document.addEventListener('click', function (e) {
        var target = e.target;
        if (!target || !(target instanceof HTMLElement)) return;

        var btnEl = target.closest('button');

        // Copy button triggers sweet dual-tone chime
        if (target.closest('.copy-btn, [data-action="copy"]') || (btnEl && btnEl.querySelector('.fa-copy, .fa-clipboard'))) {
          CrystalAudio.chime();
          return;
        }

        // Phone call trigger
        if (target.closest('a[href^="tel:"], .dial-btn') || (btnEl && btnEl.querySelector('.fa-phone'))) {
          CrystalAudio.pop();
          return;
        }

        // Standard interactive button
        var btn = target.closest('button, .btn, a.btn, [role="button"], input[type="submit"]');
        if (btn && !btn.hasAttribute('disabled')) {
          CrystalAudio.click();
        }
      }, { passive: true });
    }
  };

  window.CrystalAudio = CrystalAudio;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      CrystalAudio.init();
    });
  } else {
    CrystalAudio.init();
  }
})(window, document);
