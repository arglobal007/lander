/**
 * voice_order.js - Storefront Browser Bengali Audio Recorder & Uploader
 * Strict Line Limit: strictly < 220 lines (FAANG Modular Rule 3)
 * @version 1.6.0 (SemVer 2.0.0)
 */

const KhajuraVoiceOrder = {
    mediaRecorder: null,
    audioChunks: [],
    recordedBlob: null,
    isRecording: false,
    timerInterval: null,
    secondsElapsed: 0,
    recognition: null,
    transcriptText: '',

    init() {
        if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
            const SpeechAPI = window.SpeechRecognition || window.webkitSpeechRecognition;
            this.recognition = new SpeechAPI();
            this.recognition.lang = 'bn-BD';
            this.recognition.continuous = true;
            this.recognition.interimResults = true;

            this.recognition.onresult = (event) => {
                let full = '';
                for (let i = 0; i < event.results.length; i++) {
                    full += event.results[i][0].transcript + ' ';
                }
                this.transcriptText = full.trim();
                const preview = document.getElementById('voiceLiveTranscript');
                if (preview) preview.textContent = this.transcriptText;

                // Check for phone number in transcript
                const match = this.transcriptText.match(/01[3-9]\d{8}/);
                if (match) {
                    const phoneInput = document.getElementById('voiceCustomerPhone');
                    if (phoneInput && !phoneInput.value) phoneInput.value = match[0];
                }
            };
        }
    },

    openModal() {
        document.getElementById('modalVoiceOrder')?.classList.remove('hidden');
    },

    closeModal() {
        if (this.isRecording) this.stopRecording();
        document.getElementById('modalVoiceOrder')?.classList.add('hidden');
    },

    async toggleRecord() {
        if (this.isRecording) {
            this.stopRecording();
        } else {
            await this.startRecording();
        }
    },

    async startRecording() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            this.mediaRecorder = new MediaRecorder(stream);
            this.audioChunks = [];

            this.mediaRecorder.ondataavailable = (e) => {
                if (e.data.size > 0) this.audioChunks.push(e.data);
            };

            this.mediaRecorder.onstop = () => {
                this.recordedBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
                const submitBtn = document.getElementById('btnSubmitVoice');
                if (submitBtn) submitBtn.disabled = false;
                stream.getTracks().forEach(t => t.stop());
            };

            this.mediaRecorder.start();
            this.isRecording = true;
            this.secondsElapsed = 0;

            if (this.recognition) {
                try { this.recognition.start(); } catch (e) {}
            }

            // UI updates
            document.getElementById('voicePulseRing')?.classList.remove('hidden');
            const icon = document.getElementById('micIconState');
            if (icon) icon.className = 'fa-solid fa-stop text-rose-300';
            const btn = document.getElementById('btnToggleRecord');
            if (btn) btn.className = 'relative w-20 h-20 rounded-full bg-rose-600 text-white flex items-center justify-center text-3xl shadow-xl animate-pulse';

            this.timerInterval = setInterval(() => {
                this.secondsElapsed++;
                const mins = String(Math.floor(this.secondsElapsed / 60)).padStart(2, '0');
                const secs = String(this.secondsElapsed % 60).padStart(2, '0');
                const timer = document.getElementById('voiceTimer');
                if (timer) timer.textContent = `রেকর্ডিং হচ্ছে: ${mins}:${secs} (থামাতে চাপুন)`;

                if (this.secondsElapsed >= 60) this.stopRecording();
            }, 1000);
        } catch (err) {
            alert('মাইক্রোফোন অ্যাক্সেস করতে অনুমতি প্রয়োজন। অনুগ্রহ করে অনুমতি প্রদান করুন।');
        }
    },

    stopRecording() {
        if (!this.isRecording) return;
        this.isRecording = false;
        clearInterval(this.timerInterval);

        if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
            this.mediaRecorder.stop();
        }
        if (this.recognition) {
            try { this.recognition.stop(); } catch (e) {}
        }

        document.getElementById('voicePulseRing')?.classList.add('hidden');
        const icon = document.getElementById('micIconState');
        if (icon) icon.className = 'fa-solid fa-microphone';
        const btn = document.getElementById('btnToggleRecord');
        if (btn) btn.className = 'relative w-20 h-20 rounded-full bg-gradient-to-tr from-purple-600 to-indigo-600 text-white flex items-center justify-center text-3xl shadow-xl';
        const timer = document.getElementById('voiceTimer');
        if (timer) timer.textContent = `রেকর্ড সম্পন্ন (~${this.secondsElapsed}s) • পাঠাতে নিচে চাপুন`;
    },

    async submitVoiceOrder() {
        if (!this.recordedBlob) {
            alert('প্রথমে আপনার কথা রেকর্ড করুন।');
            return;
        }

        const phoneInput = document.getElementById('voiceCustomerPhone');
        const phone = (phoneInput?.value || '').replace(/\D+/g, '');
        if (!/^01[3-9]\d{8}$/.test(phone)) {
            alert('অনুগ্রহ করে সঠিক ১১ ডিজিটের মোবাইল নম্বর প্রদান করুন।');
            phoneInput?.focus();
            return;
        }

        const btn = document.getElementById('btnSubmitVoice');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> পাঠানো হচ্ছে...';

        const fd = new FormData();
        fd.append('audio', this.recordedBlob, 'voice_order.webm');
        fd.append('phone', phone);
        fd.append('transcript', this.transcriptText);
        fd.append('duration', this.secondsElapsed);

        try {
            const res = await fetch('api_voice_order.php', {
                method: 'POST',
                body: fd
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'ভয়েস অর্ডার সফলভাবে গৃহীত হয়েছে!');
                this.closeModal();
            } else {
                alert(data.message || 'ভয়েস অর্ডার জমা দেওয়া সম্ভব হয়নি।');
            }
        } catch (err) {
            alert('সার্ভার যোগাযোগে ত্রুটি ঘটেছে।');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> <span>ভয়েস অর্ডার পাঠিয়ে দিন</span>';
        }
    }
};

document.addEventListener('DOMContentLoaded', () => KhajuraVoiceOrder.init());
