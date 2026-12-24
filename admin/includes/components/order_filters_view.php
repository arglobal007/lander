<?php declare(strict_types=1);

/**
 * Mobile-First Compact Order Filters Component
 * FAANG-Grade 2-Column Responsive Grid with Smart Gap Elimination
 * Line limit: < 150 lines
 */
?>
<form id="ordersFilters" class="border-b border-slate-100 p-3 sm:p-4 transition-all">
    <!-- Row 1: Search Bar + Mobile Filter Accordion Toggle -->
    <div class="flex items-center gap-2 mb-2.5 sm:mb-3">
        <div class="relative flex-1">
            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs sm:text-sm">
                <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <label for="ordersSearchFilter" class="sr-only">অর্ডার খুঁজুন</label>
            <input
                type="search"
                id="ordersSearchFilter"
                name="search"
                aria-label="অর্ডার খুঁজুন"
                autocomplete="off"
                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 py-2 pl-9 pr-3 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-orange-500 focus:bg-white focus:ring-2 focus:ring-orange-100 transition shadow-inner"
                placeholder="অর্ডার খুঁজুন (#আইডি, কাস্টমার, ফোন নম্বর)..."
            >
        </div>
        <button
            type="button"
            id="toggleMobileFiltersBtn"
            onclick="toggleOrderFiltersMobile()"
            class="lg:hidden inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 hover:bg-slate-100 active:scale-95 transition whitespace-nowrap shadow-xs"
            title="ফিল্টার অপশন প্রদর্শন / সংকুচিত করুন"
        >
            <i class="fa-solid fa-sliders text-indigo-600 text-[11px]"></i>
            <span id="filterToggleLabel" class="hidden xs:inline">ফিল্টার</span>
            <i id="filterToggleIcon" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200"></i>
        </button>
    </div>

    <!-- Collapsible Filters & Actions Section (Collapsed by default on Mobile/Tablet, Always Visible on Desktop) -->
    <div id="filterCollapsibleSection" class="hidden lg:block transition-all duration-300">
        <!-- Row 2-4: Responsive 2-Column Side-by-Side Grid on Mobile/Tablet -->
        <div id="filterFieldsWrapper" class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3 pt-2">
            <!-- Col 1: Status (Left) -->
            <label class="text-xs font-semibold text-slate-600">
                <span class="mb-1 block truncate" data-i18n="filter_status"><?= lander_t('filter_status', 'Status', 'স্ট্যাটাস') ?></span>
                <select
                    name="status"
                    class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs sm:text-sm font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                >
                    <option value="all">All statuses</option>
                    <?php foreach ($options['statuses'] as $key => $meta): if ($key === 'all') { continue; } ?>
                        <option value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <!-- Col 2: Product (Right, side-by-side with Status!) -->
            <label class="text-xs font-semibold text-slate-600">
                <span class="mb-1 block truncate" data-i18n="filter_product"><?= lander_t('filter_product', 'Product', 'প্রোডাক্ট') ?></span>
                <select name="product_id" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs sm:text-sm font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 truncate">
                    <option value="0">All products</option>
                    <?php foreach ($options['products'] as $prod): ?>
                        <option value="<?php echo (int)$prod['id']; ?>"><?php echo htmlspecialchars($prod['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <!-- Col 3: Start Date (Left) -->
            <label class="text-xs font-semibold text-slate-600">
                <span class="mb-1 block truncate" data-i18n="filter_start_date"><?= lander_t('filter_start_date', 'Start Date', 'শুরুর তারিখ') ?></span>
                <input type="date" name="start_date" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs sm:text-sm text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
            </label>

            <!-- Col 4: End Date (Right, side-by-side with Start Date!) -->
            <label class="text-xs font-semibold text-slate-600">
                <span class="mb-1 block truncate" data-i18n="filter_end_date"><?= lander_t('filter_end_date', 'End Date', 'শেষ তারিখ') ?></span>
                <input type="date" name="end_date" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs sm:text-sm text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
            </label>

            <!-- Col 5: Landing Page (Left) -->
            <label class="text-xs font-semibold text-slate-600">
                <span class="mb-1 block truncate" data-i18n="filter_landing_page"><?= lander_t('filter_landing_page', 'Landing Page', 'ল্যান্ডিং পেজ') ?></span>
                <select name="landing_page" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs sm:text-sm font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 truncate">
                    <option value="0">All landing pages</option>
                    <?php foreach ($options['landing_pages'] as $landing): ?>
                        <option value="<?php echo (int)$landing['id']; ?>"><?php echo htmlspecialchars($landing['title'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <!-- Col 5b: Facebook Page -->
            <?php if (!empty($options['fb_pages'])): ?>
            <label class="text-xs font-semibold text-slate-600">
                <span class="mb-1 block truncate"><i class="fa-brands fa-facebook text-blue-600 mr-1"></i>FB Page</span>
                <select name="fb_page" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs sm:text-sm font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 truncate">
                    <option value="0">All FB pages</option>
                    <?php foreach ($options['fb_pages'] as $fbp): ?>
                        <option value="<?php echo (int)$fbp['id']; ?>"><?php echo htmlspecialchars($fbp['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php endif; ?>

            <!-- Col 6: Employee (Right) -->
            <?php if (!empty($scope['is_admin'])): ?>
                <label class="text-xs font-semibold text-slate-600">
                    <span class="mb-1 block truncate" data-i18n="filter_employee"><?= lander_t('filter_employee', 'Employee', 'এমপ্লয়ি') ?></span>
                    <select name="employee" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs sm:text-sm font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 truncate">
                        <option value="0">Entire team</option>
                        <option value="-1">সরাসরি স্টোর / আন-অ্যাসাইনড</option>
                        <?php foreach ($options['employees'] as $employee): ?>
                            <option value="<?php echo (int)$employee['id']; ?>"><?php echo htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endif; ?>

            <!-- Col 7: Rows per page -->
            <label class="text-xs font-semibold text-slate-600 <?php echo empty($scope['is_admin']) ? '' : 'col-span-2 md:col-span-1'; ?>">
                <span class="mb-1 block truncate" data-i18n="filter_rows_per_page"><?= lander_t('filter_rows_per_page', 'Rows per page', 'প্রতি পেজে') ?></span>
                <select name="per_page" class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs sm:text-sm font-medium text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    <?php foreach ($options['per_page'] as $size): ?>
                        <option value="<?php echo (int)$size; ?>"><?php echo (int)$size; ?> rows</option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <!-- Row 5: Action Bar (Compact, 1 Row) -->
        <div class="flex items-center gap-2 pt-2.5 mt-2.5 border-t border-slate-100">
            <button type="submit" class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs sm:text-sm font-bold text-white shadow-xs hover:bg-indigo-700 active:scale-95 transition">
                <i class="fa-solid fa-filter text-[11px]"></i>
                <span data-i18n="btn_apply_filters"><?= lander_t('btn_apply_filters', 'Apply Filter', 'ফিল্টার প্রয়োগ') ?></span>
            </button>
            <button type="button" id="resetFilters" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-50 active:scale-95 transition">
                <i class="fa-solid fa-rotate-left mr-1 text-[11px]"></i>
                <span data-i18n="btn_reset"><?= lander_t('btn_reset', 'Reset', 'রিসেট') ?></span>
            </button>
            <button type="button" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs sm:text-sm font-bold text-white shadow-xs hover:bg-emerald-700 active:scale-95 transition ml-auto" data-modal-toggle="exportOrdersModal">
                <i class="fa-solid fa-file-arrow-down text-[11px]"></i>
                <span class="hidden sm:inline" data-i18n="btn_export"><?= lander_t('btn_export', 'Export', 'এক্সপোর্ট') ?></span>
            </button>
        </div>
    </div>
</form>

<script>
function toggleOrderFiltersMobile() {
    const section = document.getElementById('filterCollapsibleSection');
    const icon = document.getElementById('filterToggleIcon');
    if (!section) return;
    const isHidden = section.classList.contains('hidden');
    if (isHidden) {
        section.classList.remove('hidden');
        if (icon) icon.style.transform = 'rotate(180deg)';
    } else {
        section.classList.add('hidden');
        if (icon) icon.style.transform = 'rotate(0deg)';
    }
}
</script>
