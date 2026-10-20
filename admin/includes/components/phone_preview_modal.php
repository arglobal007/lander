<?php
declare(strict_types=1);

/**
 * Universal Mobile Phone Frame Preview Modal Component
 * FAANG-Grade Smartphone Mockup (390px responsive canvas)
 */
?>
<div id="phone-preview-modal" class="fixed inset-0 bg-slate-950/80 z-[100] hidden items-center justify-center p-2 sm:p-4 backdrop-blur-sm transition-all duration-300">
    <div class="flex flex-col items-center max-h-[96vh] w-full max-w-5xl">
        <!-- Control Bar -->
        <div class="flex items-center justify-between w-full max-w-md md:max-w-2xl bg-slate-900 text-white px-4 py-2.5 rounded-2xl shadow-xl mb-3 border border-slate-700/60">
            <div class="flex items-center gap-2 min-w-0">
                <span class="inline-flex h-2.5 w-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span id="phone-preview-title" class="text-xs sm:text-sm font-semibold truncate text-slate-200">Phone Frame Preview</span>
            </div>
            
            <div class="flex items-center gap-1.5 sm:gap-2">
                <!-- Device View Switcher -->
                <div class="inline-flex p-0.5 bg-slate-800 rounded-xl border border-slate-700 text-xs">
                    <button type="button" id="phone-view-mobile-btn" class="px-2.5 py-1 rounded-lg font-medium transition bg-indigo-600 text-white shadow-sm flex items-center gap-1" title="Mobile Phone View (390px)">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                        <span class="hidden sm:inline">390px</span>
                    </button>
                    <button type="button" id="phone-view-desktop-btn" class="px-2.5 py-1 rounded-lg font-medium transition text-slate-400 hover:text-white flex items-center gap-1" title="Desktop View (Wide)">
                        <i class="fa-solid fa-desktop"></i>
                        <span class="hidden sm:inline">Wide</span>
                    </button>
                </div>

                <!-- Reload Button -->
                <button type="button" id="phone-preview-reload-btn" class="p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 transition" title="Reload Frame">
                    <i class="fa-solid fa-rotate-right text-xs"></i>
                </button>

                <!-- Open in New Tab -->
                <a id="phone-preview-external-link" href="#" target="_blank" class="p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 transition" title="Open in New Tab">
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                </a>

                <!-- Close Button -->
                <button type="button" id="phone-preview-close-btn" class="p-1.5 text-rose-400 hover:text-rose-300 rounded-lg hover:bg-rose-500/10 transition text-sm ml-1" title="Close (ESC)">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <!-- Phone Frame Container -->
        <div id="phone-device-wrapper" class="relative transition-all duration-300 w-[390px] max-w-[95vw] h-[780px] max-h-[82vh] bg-slate-900 rounded-[50px] p-3 shadow-2xl border-[4px] border-slate-700/80 flex flex-col items-center">
            
            <!-- Dynamic Island / Speaker Notch (Only in Mobile Mode) -->
            <div id="phone-notch-bar" class="absolute top-4 left-1/2 -translate-x-1/2 w-28 h-5 bg-slate-950 rounded-full z-20 flex items-center justify-end pr-2.5 pointer-events-none shadow-sm">
                <span class="h-2 w-2 rounded-full bg-slate-800 border border-slate-700"></span>
            </div>

            <!-- Screen Area with Iframe -->
            <div id="phone-screen-container" class="w-full h-full bg-white rounded-[38px] overflow-hidden relative shadow-inner">
                <iframe id="phone-preview-iframe" class="w-full h-full border-0 bg-white" sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-modals"></iframe>
            </div>

            <!-- Home Indicator Bar (Mobile Mode) -->
            <div id="phone-home-indicator" class="absolute bottom-2 left-1/2 -translate-x-1/2 w-32 h-1 bg-slate-500/70 rounded-full z-20 pointer-events-none"></div>
        </div>
    </div>
</div>

<script>
(function() {
    const modal = document.getElementById('phone-preview-modal');
    const iframe = document.getElementById('phone-preview-iframe');
    const titleEl = document.getElementById('phone-preview-title');
    const closeBtn = document.getElementById('phone-preview-close-btn');
    const reloadBtn = document.getElementById('phone-preview-reload-btn');
    const externalLink = document.getElementById('phone-preview-external-link');
    const mobileBtn = document.getElementById('phone-view-mobile-btn');
    const desktopBtn = document.getElementById('phone-view-desktop-btn');
    const deviceWrapper = document.getElementById('phone-device-wrapper');
    const screenContainer = document.getElementById('phone-screen-container');
    const notchBar = document.getElementById('phone-notch-bar');
    const homeIndicator = document.getElementById('phone-home-indicator');

    let currentPayload = { urlOrHtml: '', title: '', isHtml: false };
    let currentDeviceMode = 'mobile';

    function setDeviceMode(mode) {
        currentDeviceMode = mode;
        if (mode === 'mobile') {
            deviceWrapper.className = 'relative transition-all duration-300 w-[390px] max-w-[95vw] h-[780px] max-h-[82vh] bg-slate-900 rounded-[50px] p-3 shadow-2xl border-[4px] border-slate-700/80 flex flex-col items-center';
            screenContainer.className = 'w-full h-full bg-white rounded-[38px] overflow-hidden relative shadow-inner';
            notchBar?.classList.remove('hidden');
            homeIndicator?.classList.remove('hidden');
            mobileBtn?.classList.add('bg-indigo-600', 'text-white');
            mobileBtn?.classList.remove('text-slate-400');
            desktopBtn?.classList.remove('bg-indigo-600', 'text-white');
            desktopBtn?.classList.add('text-slate-400');
        } else {
            deviceWrapper.className = 'relative transition-all duration-300 w-full max-w-4xl h-[780px] max-h-[82vh] bg-slate-900 rounded-2xl p-2.5 shadow-2xl border-2 border-slate-700 flex flex-col items-center';
            screenContainer.className = 'w-full h-full bg-white rounded-xl overflow-hidden relative shadow-inner';
            notchBar?.classList.add('hidden');
            homeIndicator?.classList.add('hidden');
            desktopBtn?.classList.add('bg-indigo-600', 'text-white');
            desktopBtn?.classList.remove('text-slate-400');
            mobileBtn?.classList.remove('bg-indigo-600', 'text-white');
            mobileBtn?.classList.add('text-slate-400');
        }
    }

    function openModal(urlOrHtml, title = 'Landing Page Preview', isHtml = false) {
        currentPayload = { urlOrHtml, title, isHtml };
        if (titleEl) titleEl.textContent = title;
        
        if (isHtml) {
            iframe.src = 'about:blank';
            setTimeout(() => {
                iframe.srcdoc = urlOrHtml;
            }, 50);
            if (externalLink) externalLink.style.display = 'none';
        } else {
            iframe.removeAttribute('srcdoc');
            iframe.src = urlOrHtml;
            if (externalLink) {
                externalLink.style.display = 'inline-flex';
                externalLink.href = urlOrHtml;
            }
        }

        setDeviceMode('mobile');
        modal?.classList.remove('hidden');
        modal?.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function closeModal() {
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        if (iframe) iframe.src = 'about:blank';
    }

    function reloadFrame() {
        if (currentPayload.isHtml) {
            iframe.srcdoc = currentPayload.urlOrHtml;
        } else {
            iframe.src = currentPayload.urlOrHtml;
        }
    }

    // Event Listeners
    closeBtn?.addEventListener('click', closeModal);
    reloadBtn?.addEventListener('click', reloadFrame);
    mobileBtn?.addEventListener('click', () => setDeviceMode('mobile'));
    desktopBtn?.addEventListener('click', () => setDeviceMode('desktop'));

    modal?.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal?.classList.contains('hidden')) {
            closeModal();
        }
    });

    // Universal Global Access
    window.openPhonePreview = openModal;
    window.closePhonePreview = closeModal;
})();
</script>
