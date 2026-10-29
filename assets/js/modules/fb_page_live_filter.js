/**
 * Facebook Page Combobox & Fast Live Filter
 * Transforms batch FB page select into an intuitive, floating searchable combobox.
 * Provides zero-latency real-time search across 90+ FB pages on Mobile & Desktop.
 * Strict FAANG 200-300 lines limit (Rule 3).
 * @version 2.0.0
 */
(function (root) {
    'use strict';

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function initFbPageFilter() {
        const container = document.getElementById('fbPageComboboxContainer');
        const searchInput = document.getElementById('fbPageSearchInput');
        const selectEl = document.getElementById('batchFbPage');
        const countBadge = document.getElementById('fbPageSearchCount');
        const dropdownCount = document.getElementById('fbPageDropdownCount');
        const clearBtn = document.getElementById('fbPageSearchClear');
        const chevron = document.getElementById('fbPageChevron');
        const dropdown = document.getElementById('fbPageDropdownMenu');
        const optionsList = document.getElementById('fbPageOptionsList');

        if (!searchInput || !selectEl || !dropdown || !optionsList) return;

        // Parse and cache all pages from the server-rendered select element
        let pages = [];
        function reloadPagesFromSelect() {
            pages = Array.from(selectEl.options).map(opt => ({
                value: opt.value,
                name: opt.text.replace(/^⭐\s*/, ''),
                fullText: opt.text,
                isAssigned: opt.text.startsWith('⭐'),
                isDefault: opt.value === '0'
            }));
            const countActual = pages.filter(p => !p.isDefault).length;
            if (countBadge) countBadge.textContent = `${countActual}টি`;
            if (dropdownCount) dropdownCount.textContent = `${countActual}টি`;
        }
        reloadPagesFromSelect();

        root.refreshFbPageFilter = function (newVal, newName) {
            reloadPagesFromSelect();
            if (newVal !== undefined && newVal !== null) {
                selectPage(newVal, newName || '', false);
            } else {
                syncInputWithSelection();
            }
        };

        let activeHighlightedIndex = -1;

        function renderList(items, selectedVal) {
            optionsList.innerHTML = '';
            activeHighlightedIndex = -1;

            if (!items.length) {
                const emptyEl = document.createElement('div');
                emptyEl.className = 'p-3 text-center text-xs text-slate-400 font-medium';
                emptyEl.textContent = 'কোনো পেজ পাওয়া যায়নি';
                optionsList.appendChild(emptyEl);
                return;
            }

            items.forEach((page, index) => {
                const item = document.createElement('div');
                const isSelected = String(page.value) === String(selectedVal);
                item.className = `px-3 py-2 text-xs flex items-center justify-between cursor-pointer transition select-none ${
                    isSelected
                        ? 'bg-blue-50 text-blue-900 font-bold border-l-4 border-blue-600'
                        : 'text-slate-700 hover:bg-slate-100 font-medium'
                }`;
                item.dataset.value = page.value;
                item.dataset.name = page.name;
                item.dataset.index = String(index);

                if (page.isDefault) {
                    item.innerHTML = `
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-ban text-slate-400 text-xs"></i>
                            <span>-- ডিফল্ট / কোনো পেজ নয় --</span>
                        </div>
                        ${isSelected ? '<i class="fa-solid fa-check text-blue-600 text-xs"></i>' : ''}
                    `;
                } else {
                    item.innerHTML = `
                        <div class="flex items-center gap-2 truncate">
                            <i class="fa-brands fa-facebook text-blue-600 text-xs shrink-0"></i>
                            <span class="truncate">${page.isAssigned ? '<span class="text-amber-500 font-bold">⭐</span> ' : ''}${escapeHtml(page.name)}</span>
                        </div>
                        ${isSelected ? '<i class="fa-solid fa-check text-blue-600 text-xs shrink-0 ml-1"></i>' : ''}
                    `;
                }

                item.addEventListener('click', () => {
                    selectPage(page.value, page.name, page.isDefault);
                });

                optionsList.appendChild(item);
            });
        }

        function filterPages(query) {
            const q = (query || '').trim().toLowerCase();
            const filtered = pages.filter(p => {
                if (p.isDefault) return true;
                return p.name.toLowerCase().includes(q);
            });

            const countActual = filtered.filter(p => !p.isDefault).length;
            if (countBadge) countBadge.textContent = `${countActual}টি`;
            if (dropdownCount) dropdownCount.textContent = `${countActual}টি`;

            renderList(filtered, selectEl.value);
        }

        function openDropdown() {
            dropdown.classList.remove('hidden');
            if (chevron) chevron.classList.add('rotate-180');
            filterPages(searchInput.value.trim());
        }

        function closeDropdown() {
            dropdown.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
        }

        function selectPage(val, name, isDefault) {
            selectEl.value = val;
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));

            if (isDefault || val === '0') {
                searchInput.value = '';
                if (clearBtn) clearBtn.classList.add('hidden');
            } else {
                searchInput.value = name;
                if (clearBtn) clearBtn.classList.remove('hidden');
            }

            closeDropdown();

            // Auto-advance to product selector for high-speed workflow
            const prod = document.getElementById('batchDefaultProduct');
            if (prod) prod.focus();
        }

        function syncInputWithSelection() {
            const currentVal = selectEl.value;
            const selectedPage = pages.find(p => String(p.value) === String(currentVal));
            if (selectedPage && !selectedPage.isDefault) {
                searchInput.value = selectedPage.name;
                if (clearBtn) clearBtn.classList.remove('hidden');
            } else {
                searchInput.value = '';
                if (clearBtn) clearBtn.classList.add('hidden');
            }
        }

        // Open dropdown on focus or click
        searchInput.addEventListener('focus', () => {
            openDropdown();
            filterPages('');
            searchInput.select();
        });

        searchInput.addEventListener('click', () => {
            if (dropdown.classList.contains('hidden')) {
                openDropdown();
                filterPages('');
                searchInput.select();
            }
        });

        // Live search on text input
        searchInput.addEventListener('input', (e) => {
            if (dropdown.classList.contains('hidden')) {
                openDropdown();
            }
            filterPages(e.target.value);
        });

        // Clear button
        if (clearBtn) {
            clearBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                selectPage('0', '', true);
                searchInput.focus();
            });
        }

        // Chevron click toggles dropdown
        if (chevron && chevron.parentElement) {
            chevron.parentElement.addEventListener('click', (e) => {
                if (e.target === clearBtn) return;
                e.stopPropagation();
                if (dropdown.classList.contains('hidden')) {
                    openDropdown();
                    searchInput.focus();
                } else {
                    closeDropdown();
                }
            });
        }

        // Keyboard navigation
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDropdown();
                syncInputWithSelection();
                return;
            }

            if (dropdown.classList.contains('hidden')) {
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    openDropdown();
                    return;
                }
            }

            const items = optionsList.querySelectorAll('[data-value]');
            if (!items.length) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeHighlightedIndex = (activeHighlightedIndex + 1) % items.length;
                updateHighlight(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeHighlightedIndex = (activeHighlightedIndex - 1 + items.length) % items.length;
                updateHighlight(items);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeHighlightedIndex >= 0 && items[activeHighlightedIndex]) {
                    items[activeHighlightedIndex].click();
                } else if (items.length > 0) {
                    const target = items.length > 1 && items[0].dataset.value === '0' ? items[1] : items[0];
                    target.click();
                }
            }
        });

        function updateHighlight(items) {
            items.forEach((item, idx) => {
                if (idx === activeHighlightedIndex) {
                    item.classList.add('bg-blue-100', 'text-blue-900');
                    item.scrollIntoView({ block: 'nearest' });
                } else if (item.dataset.value !== selectEl.value) {
                    item.classList.remove('bg-blue-100', 'text-blue-900');
                }
            });
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (container && !container.contains(e.target)) {
                closeDropdown();
                syncInputWithSelection();
            }
        });

        // Sync on change if modified elsewhere
        selectEl.addEventListener('change', syncInputWithSelection);

        // Initial sync
        syncInputWithSelection();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFbPageFilter);
    } else {
        initFbPageFilter();
    }
})(typeof window !== 'undefined' ? window : this);
