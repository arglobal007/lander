<?php
declare(strict_types=1);

/**
 * Superadmin B2B Catalog - Push to Specific Tenant Modal Component
 * Extracted from superadmin/b2b_catalog.php (Rule 3 Modularization: < 40 lines).
 */
?>
    <!-- Modal: Push to Specific Tenant -->
    <div x-show="pushModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
        <div @click.away="pushModal = false" class="bg-slate-900 border border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl space-y-4">
            <div class="flex justify-between items-center border-b border-slate-800 pb-3">
                <h3 class="text-sm font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-store text-amber-500"></i> নির্দিষ্ট স্টোরে প্রোডাক্ট পুশ করুন
                </h3>
                <button @click="pushModal = false" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form method="POST" class="space-y-3.5 text-xs">
                <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                <input type="hidden" name="action" value="push_single">
                <input type="hidden" name="b2b_id" :value="selectedProduct ? selectedProduct.id : ''">
                <div>
                    <span class="block font-bold text-slate-300 mb-1">প্রোডাক্টের নাম</span>
                    <p class="font-bold text-amber-400 text-xs truncate" x-text="selectedProduct ? selectedProduct.name : ''"></p>
                </div>
                <div>
                    <label for="push_tenant_id" class="block font-bold text-slate-300 mb-1">মার্চেন্ট স্টোর নির্বাচন করুন</label>
                    <select id="push_tenant_id" name="tenant_id" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white">
                        <?php foreach ($tenants as $t): ?>
                        <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['name']) ?> (Store #<?= (int)$t['id'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="pushModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold hover:bg-slate-700">বাতিল</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold">পুশ নিশ্চিত করুন</button>
                </div>
            </form>
        </div>
    </div>
