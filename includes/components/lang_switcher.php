<?php
declare(strict_types=1);

/**
 * Universal 1-Tap Dual-Language Switcher Component
 * Works seamlessly across Mobile Phone View and Desktop View
 * Strictly Dual-Language: English (en - Default), বাংলা (bn)
 * Line limit: < 100 lines
 */
$currentLang = $_COOKIE['_kb_lang'] ?? 'en';
if (!in_array($currentLang, ['en', 'bn'], true)) {
    $currentLang = 'en';
}
$langIsMisty = function_exists('kintecay_store_info')
    && (int)(kintecay_store_info()['id'] ?? 0) === 2;
?>
<div class="inline-flex items-center rounded-xl bg-gray-100 p-0.5 border border-gray-200 shadow-2xs text-xs font-bold shrink-0" data-kb-lang-switcher>
    <button 
        type="button" 
        onclick="kbSelectLang('en')" 
        data-lang-btn="en"
        class="min-h-[34px] min-w-[34px] px-2 py-1 rounded-lg text-[11px] <?= $currentLang === 'en' ? 'font-black bg-white text-orange-600 shadow-xs' : 'font-semibold text-gray-500 hover:text-gray-900' ?> transition active:scale-95 cursor-pointer"
        <?= $langIsMisty ? 'style="min-height:40px;min-width:40px;"' : '' ?> title="Switch to English"
        aria-label="Switch to English"
    >
        EN
    </button>
    <button 
        type="button" 
        onclick="kbSelectLang('bn')" 
        data-lang-btn="bn"
        class="min-h-[34px] min-w-[34px] px-2 py-1 rounded-lg text-[11px] <?= $currentLang === 'bn' ? 'font-black bg-white text-orange-600 shadow-xs' : 'font-semibold text-gray-500 hover:text-gray-900' ?> transition active:scale-95 cursor-pointer"
        <?= $langIsMisty ? 'style="min-height:40px;min-width:40px;"' : '' ?> title="বাংলা ভাষায় পরিবর্তন করুন"
        aria-label="Switch to Bangla"
    >
        বাং
    </button>
</div>

<script>
if (typeof window.kbSelectLang === 'undefined') {
    window.kbSelectLang = function(lang) {
        if (window.kbI18n) {
            window.kbI18n.setLanguage(lang);
        } else {
            document.cookie = '_kb_lang=' + lang + '; path=/; max-age=31536000; SameSite=Lax';
            try { localStorage.setItem('_kb_panel_lang', lang); } catch (e) {}
            location.reload();
        }
    };
}
</script>
