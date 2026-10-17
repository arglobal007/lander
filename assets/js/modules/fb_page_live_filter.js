/**
 * Facebook Page Live Search & Fast Filter
 * Provides zero-latency character-by-character search across ~100 FB pages on Mobile & Desktop.
 * Strict FAANG 200-300 lines limit (Rule 3).
 * @version 1.0.0
 */
(function (root) {
    'use strict';

    function initFbPageFilter() {
        const searchInput = document.getElementById('fbPageSearchInput');
        const selectEl = document.getElementById('batchFbPage');
        const countBadge = document.getElementById('fbPageSearchCount');
        const clearBtn = document.getElementById('fbPageSearchClear');
        if (!searchInput || !selectEl) return;

        // Cache all original options in memory once loaded
        const originalOptions = Array.from(selectEl.options).map(opt => ({
            value: opt.value,
            text: opt.text,
            isAssigned: opt.text.startsWith('⭐'),
            selected: opt.selected
        }));

        function applyFilter(query) {
            const q = query.trim().toLowerCase();
            const currentSelectedValue = selectEl.value;

            // Show or hide clear button
            if (clearBtn) {
                clearBtn.classList.toggle('hidden', !q);
            }

            // Reconstruct select options from cache
            selectEl.innerHTML = '';
            let matchCount = 0;

            originalOptions.forEach(opt => {
                // Always preserve the default/null option
                if (opt.value === '0') {
                    selectEl.appendChild(new Option(opt.text, opt.value));
                    return;
                }

                const cleanText = opt.text.replace(/^⭐\s*/, '').toLowerCase();
                if (!q || cleanText.includes(q)) {
                    matchCount++;
                    selectEl.appendChild(new Option(opt.text, opt.value));
                }
            });

            // Update badge text
            if (countBadge) {
                countBadge.textContent = q ? `${matchCount}টি মিল` : `${Math.max(0, originalOptions.length - 1)}টি`;
            }

            // Selection state management
            if (matchCount === 1) {
                selectEl.selectedIndex = 1;
            } else if (Array.from(selectEl.options).some(o => o.value === currentSelectedValue)) {
                selectEl.value = currentSelectedValue;
            } else {
                selectEl.selectedIndex = 0;
            }
        }

        searchInput.addEventListener('input', (e) => {
            applyFilter(e.target.value);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                searchInput.value = '';
                applyFilter('');
                searchInput.focus();
            });
        }

        // Enter key shortcut: jump directly to Product dropdown
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (selectEl.options.length > 1 && selectEl.selectedIndex === 0) {
                    selectEl.selectedIndex = 1;
                }
                const prod = document.getElementById('batchDefaultProduct');
                if (prod) prod.focus();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFbPageFilter);
    } else {
        initFbPageFilter();
    }
})(typeof window !== 'undefined' ? window : this);
