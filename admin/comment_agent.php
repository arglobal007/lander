<?php
declare(strict_types=1);
/** AI Comment Agent Desk: leads (phone+intent), page registry, simulate. */
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/comment_agent_service.php';
require_once __DIR__ . '/../includes/services/ai_schedule_service.php';
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 2;
$leads = CommentAgentService::getLeads($pdo, $tenantId);
$pages = CommentAgentService::getPages($pdo, $tenantId);
$sched = AiScheduleService::get($pdo, $tenantId, 0);
$schedActive = AiScheduleService::isActive($pdo, $tenantId, 0);
?>
<div class="p-4 md:p-6 pb-24 lg:pb-6 space-y-6">
  <div class="bg-white p-5 rounded-2xl border border-indigo-200">
    <h1 class="text-xl font-black">🤖 AI Comment Agent Desk</h1>
    <p class="text-xs text-slate-500">প্রতিটি comment-এ AI নিজের ভাষায় instant public reply, খারাপ/spam comment auto-hide, নিতে চাইলে নম্বরসহ lead note। Inbox employee-রাই দেখবেন — AI inbox-এ reply দেয় না। প্রতি Page-এর AI comment agent আলাদা on/off করা যায়, default ON; নতুন Page যোগ হলেও default ON থাকবে। OFF থাকলে ওই Page-এ AI reply/hide/lead কিছুই হবে না।</p>
    <div class="flex gap-2 mt-3 flex-wrap">
      <input id="simMsg" class="border rounded-lg px-3 py-2 text-sm flex-1 min-w-64" placeholder="Test comment লিখুন, যেমন: দাম কত? নিতে চাই 01712345678">
      <button onclick="simulate()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold">Simulate</button>
    </div>
    <pre id="simOut" class="text-xs bg-slate-50 rounded-lg p-3 mt-2 whitespace-pre-wrap"></pre>
  </div>


  <div class="bg-white p-5 rounded-2xl border border-purple-200">
    <h2 class="font-black mb-1">🕐 AI Agent Schedule (Inbox + Comment)</h2>
    <p class="text-xs text-slate-500">Default: রাত 11:20 PM – সকাল 7:20 AM (Asia/Dhaka) সব regular Page-এ AI ON — employee ছুটিতে থাকলে। Schedule-এর বাইরে manual ON Page ছাড়া AI OFF। Admin যেকোনো সময় বদলাতে পারবেন। এখন: <b><?= $schedActive ? '🟢 AI ON (schedule-এর ভিতরে)' : '⚪ AI OFF (schedule-এর বাইরে)' ?></b></p>
    <div class="flex gap-2 mt-3 flex-wrap items-center">
      <select id="schMode" class="border rounded-lg px-3 py-2 text-sm">
        <?php foreach (['schedule'=>'Schedule অনুযায়ী','always_on'=>'সবসময় ON','always_off'=>'সবসময় OFF'] as $v=>$l): ?>
        <option value="<?= $v ?>" <?= $sched['mode']===$v?'selected':'' ?>><?= $l ?></option><?php endforeach; ?>
      </select>
      <label class="text-sm">শুরু <input id="schStart" type="time" value="<?= htmlspecialchars(substr((string)$sched['start_time'],0,5)) ?>" class="border rounded-lg px-2 py-2"></label>
      <label class="text-sm">শেষ <input id="schEnd" type="time" value="<?= htmlspecialchars(substr((string)$sched['end_time'],0,5)) ?>" class="border rounded-lg px-2 py-2"></label>
      <input id="schPage" type="number" placeholder="Page ID (খালি=সব Page/global)" class="border rounded-lg px-3 py-2 text-sm w-56">
      <button onclick="saveSchedule()" class="px-4 py-2 bg-purple-600 text-white rounded-lg text-sm font-bold">Schedule Save</button>
    </div>
    <p class="text-[11px] text-slate-400 mt-1">Per-Page override: Page Registry-র ID বসিয়ে save করুন; ওই Page global-এর বদলে নিজের schedule মানবে।</p>
  </div>
  <div class="bg-white p-5 rounded-2xl border">
    <h2 class="font-black mb-2">📄 Page Registry (<?= count($pages) ?>)</h2>
    <table class="w-full text-left text-xs"><thead><tr class="text-slate-500"><th class="p-2">Page</th><th>FB Page ID</th><th>Token</th><th>Active</th><th>Webhook</th><th>AI Comment Agent</th></tr></thead>
    <tbody><?php foreach ($pages as $p): ?><tr class="border-t"><td class="p-2 font-bold"><?= htmlspecialchars($p['name']) ?></td><td><?= htmlspecialchars($p['fb_page_id']) ?></td>
      <td><?= $p['has_token'] ? '✅ আছে' : '❌ নেই — reply যাবে না' ?></td><td><?= $p['is_active'] ? '✅' : '—' ?></td><td><?= $p['webhook_subscribed'] ? '✅' : '⏳' ?></td>
      <td><label class="inline-flex items-center gap-1 cursor-pointer font-bold">
        <input type="checkbox" <?= !empty($p['comment_agent_enabled']) ? 'checked' : '' ?>
          onchange="togglePage(<?= (int)$p['id'] ?>, this)">
        <span><?= !empty($p['comment_agent_enabled']) ? 'ON' : 'OFF' ?></span></label></td></tr><?php endforeach; ?>
    <?php if (!$pages): ?><tr><td colspan="6" class="p-4 text-slate-400">কোনো Page registry-তে নেই — নিচে যোগ করুন।</td></tr><?php endif; ?></tbody></table>
    <div class="grid md:grid-cols-4 gap-2 mt-3">
      <input id="pgName" class="border rounded-lg px-3 py-2 text-sm" placeholder="Page নাম">
      <input id="pgId" class="border rounded-lg px-3 py-2 text-sm" placeholder="FB Page ID">
      <input id="pgToken" type="password" class="border rounded-lg px-3 py-2 text-sm" placeholder="Page Access Token">
      <button onclick="addPage()" class="px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm font-bold">Page যোগ করুন</button>
    </div>
    <p class="text-[11px] text-slate-400 mt-1">Token শুধু database-এ থাকে, এখানে দেখানো হয় না। Polling চালু: প্রতি ৫ মিনিটে cron নিজে comment টেনে AI reply দেবে (webhook/App Review লাগে না)। Inbox employee-রাই দেখেন।</p>
  </div>

  <div class="bg-white rounded-2xl border overflow-x-auto">
    <h2 class="font-black p-4 pb-0">🎯 Leads — নম্বরসহ অর্ডার আগ্রহ (<?= count($leads) ?>)</h2>
    <table class="w-full text-left text-xs"><thead><tr class="text-slate-500"><th class="p-3">Customer</th><th>Phone</th><th>Product</th><th>Intent</th><th>Comment</th><th>Page</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($leads as $l): ?><tr class="border-t">
      <td class="p-3 font-bold"><?= htmlspecialchars((string)$l['from_name']) ?></td>
      <td><?php if ($l['phone']): ?><a class="text-blue-600" href="tel:<?= htmlspecialchars($l['phone']) ?>"><?= htmlspecialchars($l['phone']) ?></a><?php else: ?>—<?php endif; ?></td>
      <td><?= htmlspecialchars((string)($l['product'] ?? '—')) ?></td><td><?= htmlspecialchars($l['intent']) ?></td>
      <td class="max-w-xs truncate"><?= htmlspecialchars((string)$l['message']) ?></td>
      <td><?= htmlspecialchars((string)($l['page_name'] ?? '')) ?></td>
      <td><select onchange="leadStatus(<?= (int)$l['id'] ?>,this.value)" class="border rounded px-1 py-0.5">
        <?php foreach (['new','contacted','ordered','done'] as $s): ?><option <?= $s===$l['status']?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select></td>
    </tr><?php endforeach; ?><?php if (!$leads): ?><tr><td colspan="7" class="p-6 text-center text-slate-400">এখনো lead নেই</td></tr><?php endif; ?></tbody></table>
  </div>
</div>
<script>
async function api(b){const r=await fetch('api_comment_agent.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(b)});return r.json();}
async function simulate(){const r=await api({action:'simulate',message:document.getElementById('simMsg').value});
  document.getElementById('simOut').textContent=JSON.stringify(r,null,2);}
async function addPage(){const r=await api({action:'register_page',name:pgName.value,fb_page_id:pgId.value,access_token:pgToken.value});
  alert(r.ok?'Page যোগ হয়েছে ✅':'Error: '+r.error); if(r.ok)location.reload();}
async function saveSchedule(){const r=await api({action:'save_schedule',page_id:schPage.value?parseInt(schPage.value):0,mode:schMode.value,start_time:schStart.value,end_time:schEnd.value});
  alert(r.ok?'Schedule save হয়েছে ✅':'Error: '+(r.error||'failed')); if(r.ok)location.reload();}
async function leadStatus(id,status){await api({action:'lead_status',id,status});}
async function togglePage(pageId,el){el.disabled=true;
  const r=await api({action:'toggle_page',page_id:pageId,enabled:el.checked?1:0});
  if(r.ok){el.nextElementSibling.textContent=el.checked?'ON':'OFF';}
  else{el.checked=!el.checked;alert('Error: '+(r.error||'toggle failed'));}
  el.disabled=false;}
</script>
