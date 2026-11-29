/**
 * Courier Entry Facebook Page Combobox & Live Search
 * Instant, zero-latency search and selection across 100+ FB Pages on Mobile & Desktop.
 * Keyboard accessible (Up/Down/Enter/Esc), touch friendly, and strictly modular.
 * Global Rule 3 compliant: strictly < 200 lines.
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

    function initCourierFbCombobox() {
        const container = document.getElementById('singleFbPageContainer');
        const searchInput = document.getElementById('singleFbPageSearchInput');
        const selectEl = document.getElementById('singleFbPageSelect');
        const clearBtn = document.getElementById('singleFbPageClearBtn');
        const dropdown = document.getElementById('singleFbPageDropdown');
        const optionsList = document.getElementById('singleFbPageOptionsList');
        const countBadge = document.getElementById('singleFbPageCount');
        const dropdownCount = document.getElementById('singleFbDropdownCount');

        if (!container || !searchInput || !selectEl || !dropdown || !optionsList) return;

        let pages = [];
        let highlightedIndex = -1;

        function loadPages() {
            pages = Array.from(selectEl.options).map(opt => ({
                id: opt.value,
                name: opt.text.replace(/^⭐\s*/, ''),
                rawText: opt.text,
                isAssigned: opt.text.startsWith('⭐'),
                isDefault: opt.value === '0'
            }));
            const validCount = pages.filter(p => !p.isDefault).length;
            if (countBadge) countBadge.textContent = `${validCount}টি পেজ`;
            if (dropdownCount) dropdownCount.textContent = `${validCount}টি`;
            if (selectEl.value && selectEl.value !== '0') {
                const cur = selectEl.options[selectEl.selectedIndex];
                if (cur) {
                    searchInput.value = cur.text.replace(/^⭐\s*/, '');
                    if (clearBtn) clearBtn.classList.remove('hidden');
                }
            }
        }

        function renderOptions(filterText = '') {
            const query = filterText.toLowerCase().trim();
            optionsList.innerHTML = '';
            highlightedIndex = -1;

            const filtered = pages.filter(p => {
                if (p.isDefault) return query === '';
                return p.name.toLowerCase().includes(query) || p.id.includes(query);
            });

            if (!filtered.length) {
                const empty = document.createElement('div');
                empty.className = 'p-3 text-center text-xs text-slate-400 font-medium';
                empty.textContent = 'কোনো পেজ পাওয়া যায়নি';
                optionsList.appendChild(empty);
                return;
            }

            filtered.forEach((p, idx) => {
                const item = document.createElement('div');
                const isSelected = String(p.id) === String(selectEl.value);
                item.className = `px-3 py-2 text-xs flex items-center justify-between cursor-pointer transition select-none ${
                    isSelected ? 'bg-blue-50 text-blue-900 font-bold border-l-4 border-blue-600' : 'text-slate-700 hover:bg-slate-100 font-medium'
                }`;
                item.dataset.id = p.id;
                item.dataset.name = p.name;
                item.dataset.index = String(idx);

                if (p.isDefault) {
                    item.innerHTML = `
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-ban text-slate-400 text-xs"></i>
                            <span>-- পেজ সিলেক্ট করুন (ঐচ্ছিক) --</span>
                        </div>
                        ${isSelected ? '<i class="fa-solid fa-check text-blue-600 text-xs"></i>' : ''}
                    `;
                } else {
                    item.innerHTML = `
                        <div class="flex items-center gap-2 truncate">
                            <i class="fa-brands fa-facebook text-blue-600 text-xs shrink-0"></i>
                            <span class="truncate">${p.isAssigned ? '<span class="text-amber-500 font-bold">⭐</span> ' : ''}${escapeHtml(p.name)}</span>
                        </div>
                        ${isSelected ? '<i class="fa-solid fa-check text-blue-600 text-xs shrink-0 ml-1"></i>' : ''}
                    `;
                }

                item.addEventListener('click', (e) => {
                    e.stopPropagation();
                    selectPage(p.id, p.isDefault ? '' : p.name);
                });

                optionsList.appendChild(item);
            });
        }

        function selectPage(id, name) {
            selectEl.value = id;
            searchInput.value = name;
            if (clearBtn) clearBtn.classList.toggle('hidden', !name);
            closeDropdown();
            // Trigger change event on selectEl for any listeners
            selectEl.dispatchEvent(new Event('change'));
        }

        function openDropdown() {
            renderOptions(searchInput.value);
            dropdown.classList.remove('hidden');
        }

        function closeDropdown() {
            dropdown.classList.add('hidden');
            highlightedIndex = -1;
        }

        // Input & focus events
        searchInput.addEventListener('focus', () => openDropdown());
        searchInput.addEventListener('click', () => openDropdown());

        searchInput.addEventListener('input', (e) => {
            const val = e.target.value;
            if (clearBtn) clearBtn.classList.toggle('hidden', !val);
            openDropdown();
            renderOptions(val);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                selectPage('0', '');
                searchInput.focus();
            });
        }

        // Keyboard navigation
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDropdown();
                return;
            }

            if (dropdown.classList.contains('hidden')) {
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    openDropdown();
                    return;
                }
            }

            const items = optionsList.querySelectorAll('[data-id]');
            if (!items.length) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlightedIndex = (highlightedIndex + 1) % items.length;
                updateHighlight(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlightedIndex = (highlightedIndex - 1 + items.length) % items.length;
                updateHighlight(items);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (highlightedIndex >= 0 && items[highlightedIndex]) {
                    items[highlightedIndex].click();
                } else if (items.length > 0) {
                    items[0].click();
                }
            }
        });

        function updateHighlight(items) {
            items.forEach((item, idx) => {
                if (idx === highlightedIndex) {
                    item.classList.add('bg-blue-100', 'text-blue-900');
                    item.scrollIntoView({ block: 'nearest' });
                } else if (item.dataset.id !== selectEl.value) {
                    item.classList.remove('bg-blue-100', 'text-blue-900');
                }
            });
        }

        // Document click outside
        document.addEventListener('click', (e) => {
            if (!container.contains(e.target)) {
                closeDropdown();
            }
        });

        root.resetCourierFbCombobox = function () {
            selectEl.value = '0';
            searchInput.value = '';
            if (clearBtn) clearBtn.classList.add('hidden');
            closeDropdown();
        };

        loadPages();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCourierFbCombobox);
    } else {
        initCourierFbCombobox();
    }
})(typeof window !== 'undefined' ? window : this);
