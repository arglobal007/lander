<?php
declare(strict_types=1);

/**
 * Saved UTM Campaign Links History Table & Delete Handler
 * Extracted from utm_view.php (Rule 3 Modularization: < 80 lines).
 */
?>
<!-- Saved UTM Campaign Links History Table -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="font-bold text-sm text-white">📜 সংরক্ষিত UTM ক্যাম্পেইন হিস্ট্রি</h3>
        <span class="text-xs text-slate-500"><?php echo count($utmLinks); ?> টি লিঙ্ক</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-950 text-slate-400 font-bold border-b border-slate-800">
                <tr>
                    <th class="p-3">তারিখ</th>
                    <th class="p-3">ক্যাম্পেইন নাম</th>
                    <th class="p-3">উৎস ও মিডিয়াম</th>
                    <th class="p-3">পূর্ণাঙ্গ ট্র্যাকিং লিঙ্ক</th>
                    <th class="p-3 text-center">কপি / মুছুন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                <?php if (empty($utmLinks)): ?>
                    <tr><td colspan="5" class="p-6 text-center text-slate-500">কোনো সংরক্ষিত লিঙ্ক নেই। উপরের ফর্ম থেকে লিঙ্ক তৈরি করে সেভ করুন।</td></tr>
                <?php else: ?>
                    <?php foreach ($utmLinks as $ul): ?>
                        <tr class="hover:bg-slate-800/40">
                            <td class="p-3 text-slate-400 font-mono text-[11px]"><?php echo date('d M Y', strtotime($ul['created_at'])); ?></td>
                            <td class="p-3 font-bold text-white"><?php echo htmlspecialchars($ul['campaign_name']); ?></td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-full bg-slate-800 text-[10px] font-bold text-emerald-400 border border-slate-700">
                                    <?php echo htmlspecialchars($ul['utm_source']); ?> / <?php echo htmlspecialchars($ul['utm_medium']); ?>
                                </span>
                            </td>
                            <td class="p-3 max-w-xs truncate font-mono text-slate-400 text-[11px] select-all">
                                <?php echo htmlspecialchars($ul['full_utm_url']); ?>
                            </td>
                            <td class="p-3 text-center space-x-1">
                                <button type="button" onclick="MarketingPortal.copy('<?php echo htmlspecialchars(addslashes($ul['full_utm_url'])); ?>', 'ক্যাম্পেইন লিঙ্ক')" class="px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500 hover:text-white transition text-xs font-bold" title="কপি করুন">
                                    <i class="fa-solid fa-copy"></i>
                                </button>
                                <button type="button" onclick="deleteUtm(<?php echo (int)$ul['id']; ?>)" class="p-1 text-slate-500 hover:text-rose-400 transition" title="মুছে ফেলুন">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
async function deleteUtm(id) {
    if (!confirm('আপনি কি এই ক্যাম্পেইন লিঙ্কটি মুছে ফেলতে চান?')) return;
    try {
        const res = await fetch('api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete_utm', id: id, csrf_token: '<?php echo $csrfToken; ?>' })
        });
        const data = await res.json();
        if (data.success) {
            MarketingPortal.toast('লিঙ্ক মুছে ফেলা হয়েছে!', 'success');
            setTimeout(() => window.location.reload(), 600);
        } else {
            MarketingPortal.toast(data.message || 'মুছতে ব্যর্থ হয়েছে', 'error');
        }
    } catch (e) {
        MarketingPortal.toast('সার্ভার ত্রুটি', 'error');
    }
}
</script>
