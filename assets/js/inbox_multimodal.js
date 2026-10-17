/**
 * KhajuraBazar Multimodal Client Controller (Voice Note & Photo AI)
 * Handles customer audio transcription & camera screenshot matching
 * 
 * Strict Line Limit: < 200 lines
 */

const InboxMultimodal = {
    isProcessing: false,

    async simulateVoiceNote() {
        if (!InboxDesk.activeConvId || this.isProcessing) return;
        this.isProcessing = true;

        const btn = document.getElementById('btnSimulateVoice');
        if (btn) btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-amber-500"></i> <span class="hidden sm:inline">ভয়েস শুনছে...</span>';

        try {
            const formData = new FormData();
            formData.append('conversation_id', InboxDesk.activeConvId);

            const res = await fetch('api_inbox_multimodal.php?action=simulate_voice_note', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success) {
                await InboxDesk.loadMessages(InboxDesk.activeConvId);
                InboxDesk.loadConversations();
            } else {
                alert(data.message || 'ভয়েস প্রসেসিং ব্যর্থ হয়েছে');
            }
        } catch (e) {
            console.error('Voice processing error', e);
        } finally {
            this.isProcessing = false;
            if (btn) btn.innerHTML = '<i class="fa-solid fa-microphone text-rose-500"></i> <span class="hidden sm:inline">ভয়েস টেস্ট</span>';
        }
    },

    async simulateCustomerPhoto() {
        if (!InboxDesk.activeConvId || this.isProcessing) return;
        this.isProcessing = true;

        const btn = document.getElementById('btnSimulatePhoto');
        if (btn) btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-sky-500"></i> <span class="hidden sm:inline">ছবি স্ক্যান...</span>';

        try {
            const formData = new FormData();
            formData.append('conversation_id', InboxDesk.activeConvId);

            const res = await fetch('api_inbox_multimodal.php?action=simulate_customer_photo', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success) {
                await InboxDesk.loadMessages(InboxDesk.activeConvId);
                InboxDesk.loadConversations();
            } else {
                alert(data.message || 'ছবি স্ক্যান ব্যর্থ হয়েছে');
            }
        } catch (e) {
            console.error('Photo recognition error', e);
        } finally {
            this.isProcessing = false;
            if (btn) btn.innerHTML = '<i class="fa-solid fa-camera text-sky-500"></i> <span class="hidden sm:inline">ছবি টেস্ট</span>';
        }
    },

    async handleFileUpload(fileInput) {
        if (!fileInput.files || !fileInput.files[0] || !InboxDesk.activeConvId) return;
        const file = fileInput.files[0];
        const formData = new FormData();
        formData.append('conversation_id', InboxDesk.activeConvId);
        formData.append('media', file);

        try {
            const res = await fetch('api_inbox_multimodal.php?action=upload_media', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (data.success) {
                await InboxDesk.loadMessages(InboxDesk.activeConvId);
                InboxDesk.loadConversations();
            } else {
                alert(data.message || 'মিডিয়া আপলোড ব্যর্থ হয়েছে');
            }
        } catch (e) {
            console.error('Media upload error', e);
        } finally {
            fileInput.value = '';
        }
    }
};
