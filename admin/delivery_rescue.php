<?php
declare(strict_types=1);
/** Delivery Rescue Desk (Phase 1): hold/return-risk parcels, staff verify + urgent reattempt tracking. */
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/delivery_rescue_service.php';
$pdo = baby_katha_db();
$summary = DeliveryRescueService::getSummary($pdo);
$cases = DeliveryRescueService::getCases($pdo, 'open', 100);
$notifyStatus = DeliveryRescueService::notificationStatus($pdo);
$notifyLabels = static function (?string $raw): string {
    if (!$raw) return '';
    $parts = [];
    foreach (explode(',', $raw) as $piece) {
        $piece = trim($piece);
        $parts[] = match ($piece) {
            'wa:not_configured' => 'WhatsApp সেটআপ করা নেই',
            'wa:sent' => 'WhatsApp পাঠানো হয়েছে',
            'wa:failed' => 'WhatsApp পাঠানো ব্যর্থ',
            'sms:not_configured' => 'SMS সেটআপ করা নেই',
            'sms:sent' => 'SMS পাঠানো হয়েছে',
            'sms:failed' => 'SMS পাঠানো ব্যর্থ',
            'not_configured' => 'সেটআপ করা নেই',
            default => 'নোটিফিকেশন স্ট্যাটাস আপডেট হচ্ছে',
        };
    }
    return implode(' · ', $parts);
};
$labels = ['new'=>'🆕 নতুন','contacted'=>'📞 যোগাযোগ হয়েছে','customer_confirmed'=>'✅ কাস্টমার নিশ্চিত','reattempt_requested'=>'🚀 Reattempt চাওয়া হয়েছে','resolved'=>'✔️ সমাধান','returned'=>'↩️ রিটার্ন'];
?>
<div class="p-4 md:p-6 pb-24 lg:pb-6 space-y-6">
  <div class="bg-white p-5 md:p-6 rounded-2xl border border-rose-200 shadow-xs">
    <h1 class="text-xl md:text-2xl font-black text-slate-900">🚑 ডেলিভারি রেসকিউ ডেস্ক</h1>
    <p class="text-xs md:text-sm text-slate-500 mt-0.5">প্রতিদিন সকাল ৯টা, দুপুর ২টা, সন্ধ্যা ৭টায় (ঢাকা) hold/return-ঝুঁকির parcel auto সংগ্রহ হয়। কাস্টমারকে ফোন করে যাচাই করুন rider সত্যিই ফোন করেছিল কিনা, তারপর urgent reattempt চান।</p>
    <div class="flex gap-4 mt-3 text-sm flex-wrap">
      <span>খোলা case: <strong><?= (int)$summary['open_count'] ?></strong></span>
      <span>নতুন: <strong><?= (int)$summary['new_count'] ?></strong></span>
      <span>ঝুঁকিতে COD: <strong>৳<?= number_format($summary['cod_at_risk']) ?></strong></span>
      <?php if ($summary['last_run']): ?><span class="text-slate-400">শেষ scan: <?= htmlspecialchars((string)$summary['last_run']['slot_key']) ?> (<?= (int)$summary['last_run']['cases_found'] ?>টি)</span><?php endif; ?>
      <button onclick="scanNow()" class="px-3 py-1.5 bg-rose-600 text-white rounded-lg text-xs font-bold">এখনই scan করুন</button>
    </div>
  </div>
  <?php if (!$notifyStatus['whatsapp_configured'] || !$notifyStatus['sms_configured']): ?>
  <div class="bg-amber-50 border border-amber-300 text-amber-900 rounded-2xl p-4 text-sm">
    <strong>⚠️ সতর্কতা: কাস্টমার notification চালু নেই।</strong>
    <?php if (!$notifyStatus['whatsapp_configured']): ?>WhatsApp gateway সেটআপ করা নেই। <?php endif; ?>
    <?php if (!$notifyStatus['sms_configured']): ?>SMS gateway সেটআপ করা নেই। <?php endif; ?>
    নতুন rescue case-এ কাস্টমারকে auto WhatsApp/SMS যাবে না — staff-কে নিজে ফোন করতে হবে। Gateway সেটআপ শেষ হলে এই warning নিজে থেকেই সরে যাবে।
  </div>
  <?php endif; ?>
  <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-stone-50 text-slate-600 font-bold uppercase"><tr>
        <th class="p-3">অর্ডার / Consignment</th><th class="p-3">কাস্টমার</th><th class="p-3">কারণ</th>
        <th class="p-3 text-center">Attempt</th><th class="p-3 text-center">COD</th><th class="p-3">স্ট্যাটাস</th><th class="p-3">Instant Alert</th><th class="p-3">অ্যাকশন</th>
      </tr></thead>
      <tbody class="divide-y divide-stone-100">
      <?php if (!$cases): ?><tr><td colspan="8" class="p-8 text-center text-slate-400">কোনো খোলা rescue case নেই 🎉</td></tr><?php endif; ?>
      <?php foreach ($cases as $c): $phone = preg_replace('/\D+/', '', (string)$c['customer_phone']); $wa = str_starts_with($phone,'0') ? '88'.$phone : $phone; ?>
        <tr>
          <td class="p-3"><strong><?= htmlspecialchars((string)($c['order_number'] ?? ('#'.$c['order_id']))) ?></strong><br><span class="text-slate-400"><?= htmlspecialchars((string)($c['consignment_id'] ?? '')) ?> · <?= htmlspecialchars((string)($c['courier_provider'] ?? '')) ?></span></td>
          <td class="p-3"><?= htmlspecialchars((string)($c['customer_name'] ?? '')) ?><br>
            <a class="text-blue-600" href="tel:<?= htmlspecialchars($phone) ?>"><?= htmlspecialchars((string)($c['customer_phone'] ?? '')) ?></a>
            · <a class="text-emerald-600" target="_blank" href="https://wa.me/<?= htmlspecialchars($wa) ?>">WhatsApp</a></td>
          <td class="p-3"><?= htmlspecialchars((string)($c['reason'] ?? '')) ?></td>
          <td class="p-3 text-center"><?= (int)$c['delivery_attempt'] ?></td>
          <td class="p-3 text-center">৳<?= number_format((float)$c['cod_amount']) ?></td>
          <td class="p-3"><?= $labels[$c['case_status']] ?? htmlspecialchars((string)$c['case_status']) ?></td>
          <td class="p-3"><?= !empty($c['customer_notified_at']) ? '📩 '.htmlspecialchars((string)$c['customer_notified_at']).'<br><span class="text-slate-400">'.htmlspecialchars($notifyLabels($c['notify_status'] ?? null)).'</span>' : '<span class="text-rose-600 font-bold">⏳ পাঠানো হয়নি</span>' ?></td>
          <td class="p-3"><select onchange="updateCase(<?= (int)$c['id'] ?>, this.value)" class="border rounded-lg px-2 py-1">
            <?php foreach ($labels as $k=>$v): ?><option value="<?= $k ?>" <?= $k===$c['case_status']?'selected':'' ?>><?= $v ?></option><?php endforeach; ?>
          </select></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<script>
async function api(body){const r=await fetch('api_delivery_rescue.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});return r.json();}
async function scanNow(){await api({action:'scan'});location.reload();}
async function updateCase(id,status){await api({action:'update',id,status});location.reload();}
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
