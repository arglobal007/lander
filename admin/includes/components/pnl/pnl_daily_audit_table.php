<?php
declare(strict_types=1);

/**
 * Enterprise P&L Daily Cohort Audit Table Component
 * Multi-Asset Lifecycle Audit: Couriers, Floating COD, Staff Ad Spend & Landing Pages.
 * Strictly FAANG Modular Rule 3 Compliant (< 295 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */
?>

<div class="bg-white rounded-2xl shadow-sm border border-stone-200 overflow-hidden">
  <!-- Table Header -->
  <div class="p-4 border-b border-stone-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 bg-stone-50/50">
    <div class="flex items-center gap-2">
      <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-orange-500/10 text-orange-600 text-xs">
        <i class="fa-solid fa-calendar-days"></i>
      </span>
      <div>
        <h2 class="text-sm font-black text-slate-800 flex items-center gap-1.5">
          <span>দৈনিক পারফরম্যান্স ও আসল লাভ-ক্ষতি (কোহর্ট ভিত্তিক অডিট)</span>
          <span class="text-[10px] font-bold px-2 py-0.5 rounded-md whitespace-nowrap bg-orange-100 text-orange-800">রিয়েল-টাইম কুরিয়ার ও অ্যাড ইন্টেলিজেন্স</span>
        </h2>
        <p class="text-[10px] text-slate-500">অর্ডারের তারিখ অনুযায়ী কুরিয়ার ডেলিভারি, ইন-ট্রানজিট ক্যাশ, এমপ্লয়ি ডলার খরচ ও চূড়ান্ত নিষ্পত্তির খতিয়ান।</p>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <span class="text-[11px] text-slate-500 font-bold hidden md:inline"><i class="fa-solid fa-circle-info text-orange-400 mr-1"></i>প্রতিটি লাইনে ক্লিক করে বিস্তারিত অডিট দেখুন</span>
      <button onclick="window.print()" class="text-xs font-bold text-slate-600 hover:text-slate-900 border border-stone-200 bg-white px-2.5 py-1 rounded-lg shadow-2xs transition flex items-center gap-1 cursor-pointer">
        <i class="fa-solid fa-print text-orange-600"></i> প্রিন্ট
      </button>
    </div>
  </div>

  <!-- Mobile & Tablet Dual-View Daily Cards -->
  <div class="block lg:hidden p-3 space-y-3">
    <?php if (!empty($dailyRecords)): ?>
      <?php foreach ($dailyRecords as $idx => $day): ?>
        <?php $cardId = 'mob-audit-' . $idx; ?>
        <div class="rounded-xl border border-stone-200 bg-white p-3.5 shadow-xs space-y-2.5 transition">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-1.5 font-black text-slate-800 text-xs">
              <i class="fa-regular fa-calendar text-orange-600 text-[11px]"></i>
              <span><?= htmlspecialchars($day['day']) ?></span>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold <?= $day['is_settled'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
              <?= $day['is_settled'] ? '✅ ১০০% নিষ্পত্তি' : '⏳ চলমান (' . $day['transit_count'] . 'টি ট্রানজিট)' ?>
            </span>
          </div>

          <div class="grid grid-cols-4 gap-1.5 py-2 px-2 bg-stone-50/70 rounded-lg border border-stone-100 text-center text-xs">
            <div><span class="text-[9px] text-slate-400 font-bold block">অর্ডার</span><span class="font-bold text-slate-700"><?= $day['orders_count'] ?></span></div>
            <div><span class="text-[9px] text-emerald-600 font-bold block">ডেলিভার্ড</span><span class="font-bold text-emerald-600"><?= $day['delivered'] ?></span></div>
            <div><span class="text-[9px] text-amber-600 font-bold block">ইন-ট্রানজিট</span><span class="font-bold text-amber-600"><?= $day['transit_count'] ?></span></div>
            <div><span class="text-[9px] text-rose-500 font-bold block">রিটার্ন</span><span class="font-bold text-rose-500"><?= $day['returned'] ?></span></div>
          </div>

          <div class="space-y-1 text-xs pt-1 border-t border-stone-100">
            <div class="flex justify-between text-slate-600">
              <span>মোট বুকিং COD:</span>
              <span class="font-bold text-slate-900 font-mono">৳ <?= number_format($day['total_gross_cod']) ?></span>
            </div>
            <div class="flex justify-between text-slate-500">
              <span>অ্যাড খরচ:</span>
              <span class="font-bold text-rose-600 font-mono">৳ <?= number_format($day['ad_spend']) ?> <?= $day['ad_spend_usd'] > 0 ? "(\$" . number_format($day['ad_spend_usd'], 1) . ")" : "" ?></span>
            </div>
            <div class="flex justify-between text-slate-800 font-bold pt-1 border-t border-stone-100">
              <span>আসল নিট লাভ:</span>
              <span class="font-mono text-sm <?= $day['realized_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
                ৳ <?= number_format($day['realized_profit']) ?>
              </span>
            </div>
          </div>

          <button type="button" onclick="document.getElementById('<?= $cardId ?>').classList.toggle('hidden')" class="w-full mt-2 py-1.5 px-3 bg-orange-50 hover:bg-orange-100 text-orange-700 text-xs font-bold rounded-lg border border-orange-200 transition flex items-center justify-center gap-1.5">
            <i class="fa-solid fa-magnifying-glass-chart text-[10px]"></i> পূর্ণাঙ্গ অডিট ড্রিলডাউন
          </button>

          <!-- Mobile Drawer Container -->
          <div id="<?= $cardId ?>" class="hidden pt-3 border-t border-stone-100 space-y-2.5 text-[11px]">
            <!-- Courier Split -->
            <div class="bg-amber-50/50 p-2.5 rounded-xl border border-amber-200/60">
              <span class="font-bold text-amber-900 block mb-1 text-xs"><i class="fa-solid fa-truck-moving text-amber-600 mr-1"></i>কুরিয়ার ডিস্ট্রিবিউশন:</span>
              <?php foreach ($day['couriers'] as $c): ?>
                <div class="flex justify-between items-center py-0.5 border-b border-amber-100/60 last:border-none">
                  <span class="font-bold capitalize text-slate-700"><?= htmlspecialchars($c['provider']) ?>:</span>
                  <span class="text-slate-600"><?= $c['orders'] ?>টি (ট্রানজিট: <?= $c['transit'] ?>, ডেলিভার্ড: <?= $c['delivered'] ?>) • ৳<?= number_format($c['total_cod']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Ad Spend Items -->
            <?php if (!empty($day['ad_spend_items'])): ?>
              <div class="bg-rose-50/50 p-2.5 rounded-xl border border-rose-200/60">
                <span class="font-bold text-rose-900 block mb-1 text-xs"><i class="fa-solid fa-rectangle-ad text-rose-500 mr-1"></i>এমপ্লয়ি অ্যাড খরচ:</span>
                <?php foreach ($day['ad_spend_items'] as $ad): ?>
                  <div class="py-1 border-b border-rose-100/60 last:border-none">
                    <div class="flex justify-between font-bold text-slate-800">
                      <span><?= htmlspecialchars($ad['emp_name']) ?></span>
                      <span class="text-rose-600">$<?= number_format($ad['usd'], 2) ?> (৳<?= number_format($ad['bdt']) ?>)</span>
                    </div>
                    <div class="text-[10px] text-slate-500 italic"><?= htmlspecialchars($ad['lp_title']) ?> • <?= htmlspecialchars($ad['notes']) ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="py-8 text-center text-xs text-slate-400 bg-stone-50 rounded-xl border border-dashed border-stone-200">কোনো সেলস রেকর্ড পাওয়া যায়নি।</div>
    <?php endif; ?>
  </div>

  <!-- Desktop Comprehensive Cohort Audit Table -->
  <div class="hidden lg:block overflow-x-auto">
    <table class="w-full text-left text-xs">
      <thead class="bg-stone-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-stone-200">
        <tr>
          <th class="py-2.5 px-1.5">তারিখ</th>
          <th class="py-2.5 px-1.5 text-center">বুকিং ও মূল্য</th>
          <th class="py-2.5 px-1.5 text-center">কুরিয়ার</th>
          <th class="py-2.5 px-1.5 text-center">ডেলিভার্ড ও আদায়</th>
          <th class="py-2.5 px-1.5 text-center">রিটার্ন ক্ষতি</th>
          <th class="py-2.5 px-1.5 text-center">ইন-ট্রানজিট</th>
          <th class="py-2.5 px-1.5 text-right">অ্যাড খরচ</th>
          <th class="py-2.5 px-1.5 text-right">নিট লাভ</th>
          <th class="py-2.5 px-1.5 text-center">অ্যাকশন</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-stone-100">
        <?php if (!empty($dailyRecords)): ?>
          <?php foreach ($dailyRecords as $idx => $day): ?>
            <?php $drawerId = 'audit-drawer-' . $idx; ?>
            <tr class="hover:bg-amber-50/40 transition cursor-pointer group" onclick="toggleAuditDrawer('<?= $drawerId ?>')">
              <td class="py-2.5 px-1.5 font-black text-slate-800 whitespace-nowrap">
                <div class="flex items-center gap-1">
                  <span id="icon-<?= $drawerId ?>" class="flex h-4 w-4 items-center justify-center rounded-md bg-stone-100 text-slate-500 group-hover:bg-orange-100 group-hover:text-orange-600 text-[9.5px] transition">
                    <i class="fa-solid fa-chevron-right"></i>
                  </span>
                  <span><?= htmlspecialchars($day['day']) ?></span>
                </div>
              </td>
              <td class="py-2.5 px-1.5 text-center whitespace-nowrap">
                <span class="inline-block px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-800 font-bold text-[11px]"><?= $day['orders_count'] ?> টি</span>
                <div class="text-[10px] text-slate-500 font-mono mt-0.5">৳ <?= number_format($day['total_gross_cod']) ?></div>
              </td>
              <td class="py-2.5 px-1.5 text-center">
                <div class="flex items-center justify-center gap-1 flex-wrap">
                  <?php foreach ($day['couriers'] as $c): ?>
                    <?php if ($c['orders'] > 0): ?>
                      <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold border <?= $c['provider'] === 'pathao' ? 'bg-rose-50 text-rose-700 border-rose-200' : ($c['provider'] === 'steadfast' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200') ?>">
                        <?= ucfirst($c['provider']) ?>: <?= $c['orders'] ?>
                      </span>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </div>
              </td>
              <td class="py-2.5 px-1.5 text-center font-semibold text-emerald-700 whitespace-nowrap">
                <span class="inline-block px-1.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 font-bold text-[11px]"><?= $day['delivered'] ?> টি</span>
                <div class="text-[10px] text-emerald-800 font-mono mt-0.5 font-bold">৳ <?= number_format($day['delivered_revenue']) ?></div>
              </td>
              <td class="py-2.5 px-1.5 text-center font-semibold text-rose-600 whitespace-nowrap">
                <span class="inline-block px-1.5 py-0.5 rounded-md bg-rose-50 border border-rose-200 font-bold text-[11px]"><?= $day['returned'] ?> টি</span>
                <div class="text-[10px] text-rose-500 font-mono mt-0.5">-৳ <?= number_format($day['return_penalty']) ?></div>
              </td>
              <td class="py-2.5 px-1.5 text-center whitespace-nowrap">
                <?php if ($day['transit_count'] > 0): ?>
                  <span class="px-1.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">⏳ <?= $day['transit_count'] ?> টি</span>
                  <div class="text-[10px] text-amber-700 font-mono mt-0.5">৳ <?= number_format($day['transit_cod']) ?></div>
                <?php else: ?>
                  <span class="px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">✅ ০ টি</span>
                <?php endif; ?>
              </td>
              <td class="py-2.5 px-1.5 text-right font-mono font-bold whitespace-nowrap <?= $day['ad_spend'] > 0 ? 'text-rose-600' : 'text-slate-400' ?>">
                ৳ <?= number_format($day['ad_spend']) ?>
                <?php if ($day['ad_spend_usd'] > 0): ?>
                  <div class="text-[10px] text-slate-500 font-normal font-sans">$<?= number_format($day['ad_spend_usd'], 2) ?></div>
                <?php endif; ?>
              </td>
              <td class="py-2.5 px-1.5 text-right font-mono font-black text-xs whitespace-nowrap <?= $day['realized_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
                ৳ <?= number_format($day['realized_profit']) ?>
              </td>
              <td class="py-2.5 px-1.5 text-center whitespace-nowrap" onclick="event.stopPropagation()">
                <button type="button" onclick="toggleAuditDrawer('<?= $drawerId ?>')" class="px-2 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 text-[10.5px] font-bold border border-orange-200 transition shadow-2xs flex items-center gap-1 mx-auto cursor-pointer">
                  <i class="fa-solid fa-magnifying-glass-chart text-[10px]"></i> বিস্তারিত
                </button>
              </td>
            </tr>

            <!-- Expandable Multi-Asset Audit Accordion Drawer -->
            <tr id="<?= $drawerId ?>" class="hidden bg-stone-50/80 border-y border-stone-200">
              <td colspan="9" class="p-4 md:p-5">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <!-- Panel 1: Courier Breakdown & In-Transit COD -->
                  <div class="bg-white p-3.5 rounded-xl border border-stone-200 shadow-2xs space-y-2">
                    <div class="flex items-center justify-between pb-2 border-b border-stone-100">
                      <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-truck-moving text-orange-500"></i> কুরিয়ার লাইভ স্ট্যাটাস
                      </span>
                      <span class="text-[10px] font-bold text-slate-400"><?= htmlspecialchars($day['day']) ?></span>
                    </div>
                    <div class="space-y-1.5 text-xs">
                      <?php foreach ($day['couriers'] as $c): ?>
                        <div class="p-2 rounded-lg bg-stone-50 border border-stone-100 flex justify-between items-center">
                          <div>
                            <span class="font-bold capitalize text-slate-800"><?= htmlspecialchars($c['provider']) ?></span>
                            <span class="text-[10px] text-slate-500 block">মোট: <?= $c['orders'] ?>টি | ট্রানজিট: <?= $c['transit'] ?>টি | ডেলিভার্ড: <?= $c['delivered'] ?>টি</span>
                          </div>
                          <div class="text-right">
                            <span class="font-bold text-slate-900 font-mono">৳ <?= number_format($c['total_cod']) ?></span>
                            <span class="text-[10px] text-amber-700 font-mono block">চলমান: ৳<?= number_format($c['transit_cod']) ?></span>
                          </div>
                        </div>
                      <?php endforeach; ?>
                      <?php if ($day['ready_count'] > 0 || $day['new_count'] > 0): ?>
                        <div class="p-2 rounded-lg bg-amber-50/60 border border-amber-200/60 flex justify-between items-center text-[11px]">
                          <span class="font-bold text-amber-900">গোডাউনে প্রস্তুত / পেন্ডিং:</span>
                          <span class="font-mono font-bold text-amber-800">প্রস্তুত: <?= $day['ready_count'] ?>টি (৳<?= number_format($day['ready_cod']) ?>) | নতুন: <?= $day['new_count'] ?>টি</span>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>

                  <!-- Panel 2: Staff Ad Spend ($ USD & ৳ BDT) -->
                  <div class="bg-white p-3.5 rounded-xl border border-stone-200 shadow-2xs space-y-2">
                    <div class="flex items-center justify-between pb-2 border-b border-stone-100">
                      <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-rectangle-ad text-rose-500"></i> কর্মী অনুযায়ী অ্যাড ডলার খরচ
                      </span>
                      <span class="text-[10px] font-bold text-rose-600 font-mono">মোট: $<?= number_format($day['ad_spend_usd'], 2) ?></span>
                    </div>
                    <div class="space-y-1.5 text-xs">
                      <?php if (!empty($day['ad_spend_items'])): ?>
                        <?php foreach ($day['ad_spend_items'] as $ad): ?>
                          <div class="p-2 rounded-lg bg-rose-50/40 border border-rose-100">
                            <div class="flex justify-between items-center font-bold text-slate-800">
                              <span><i class="fa-solid fa-user-tie text-slate-400 mr-1"></i><?= htmlspecialchars($ad['emp_name']) ?></span>
                              <span class="font-mono text-rose-600">$<?= number_format($ad['usd'], 2) ?> (৳<?= number_format($ad['bdt']) ?>)</span>
                            </div>
                            <div class="text-[10px] text-slate-500 mt-0.5 truncate" title="<?= htmlspecialchars($ad['lp_title']) ?> • <?= htmlspecialchars($ad['notes']) ?>">
                              <?= htmlspecialchars($ad['lp_title']) ?> • <?= htmlspecialchars($ad['notes']) ?>
                            </div>
                          </div>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <div class="py-4 text-center text-slate-400 text-xs italic">কোনো অ্যাড খরচ এন্ট্রি নেই।</div>
                      <?php endif; ?>
                    </div>
                  </div>

                  <!-- Panel 3: Landing Page & Campaign Orders Split -->
                  <div class="bg-white p-3.5 rounded-xl border border-stone-200 shadow-2xs space-y-2">
                    <div class="flex items-center justify-between pb-2 border-b border-stone-100">
                      <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-bullseye text-emerald-600"></i> ল্যান্ডিং পেজ ও সেলস চ্যানেল
                      </span>
                      <span class="text-[10px] font-bold text-slate-500"><?= count($day['landing_pages']) ?>টি চ্যানেল</span>
                    </div>
                    <div class="space-y-1.5 text-xs max-h-48 overflow-y-auto">
                      <?php foreach ($day['landing_pages'] as $lp): ?>
                        <div class="p-2 rounded-lg bg-stone-50 border border-stone-100 flex justify-between items-center">
                          <div class="truncate mr-2">
                            <span class="font-bold text-slate-800 block truncate" title="<?= htmlspecialchars($lp['lp_title']) ?>"><?= htmlspecialchars($lp['lp_title']) ?></span>
                            <span class="text-[10px] text-slate-500"><?= htmlspecialchars($lp['emp_name']) ?> • ডেলিভার্ড: <?= $lp['delivered'] ?> | ট্রানজিট: <?= $lp['transit'] ?></span>
                          </div>
                          <div class="text-right whitespace-nowrap">
                            <span class="font-bold text-emerald-700 block"><?= $lp['orders'] ?>টি অর্ডার</span>
                            <span class="text-[10px] font-mono text-slate-600">৳ <?= number_format($lp['total_cod']) ?></span>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="9" class="py-8 text-center text-slate-400">এই সময়সীমার মধ্যে কোনো সেলস রেকর্ড পাওয়া যায়নি।</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<script>
function toggleAuditDrawer(id) {
  const row = document.getElementById(id), icon = document.getElementById('icon-' + id);
  if (!row) return;
  const isHidden = row.classList.contains('hidden');
  row.classList.toggle('hidden', !isHidden);
  if (icon) {
    icon.innerHTML = isHidden ? '<i class="fa-solid fa-chevron-down"></i>' : '<i class="fa-solid fa-chevron-right"></i>';
    icon.className = isHidden ? 'flex h-5 w-5 items-center justify-center rounded-md bg-orange-500 text-white text-[10px] transition' : 'flex h-5 w-5 items-center justify-center rounded-md bg-stone-100 text-slate-500 group-hover:bg-orange-100 group-hover:text-orange-600 text-[10px] transition';
  }
}
</script>
