<?php
/**
 * facebook.php - Employee-Scoped Facebook Operations Portal
 * Strict 200-300 lines limit enforced (Global Rule 3).
 * Only displays and executes actions on pages assigned to the employee.
 * 
 * @version 2.2.0 (SemVer 2.0.0)
 */
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_employee();

$employee = baby_katha_current_employee();
$employeeId = (int)($employee['id'] ?? 0);
$employeeName = $employee['name'] ?? 'Employee';
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

require_once __DIR__ . '/../includes/services/facebook_service.php';
require_once __DIR__ . '/../includes/services/facebook_commerce_service.php';

$assignedPages = FacebookService::getAssignedPages($employeeId, $tenantId);
$pageId = !empty($_GET['page_id']) ? (int)$_GET['page_id'] : null;
$tab = $_GET['tab'] ?? 'inbox';

$conversations = []; $posts = []; $comments = [];
$quickReplies = FacebookService::getQuickReplies($tenantId);

if (!empty($assignedPages)) {
    $assignedIds = array_column($assignedPages, 'id');
    $validPageId = ($pageId && in_array($pageId, $assignedIds, true)) ? $pageId : null;
    $db = baby_katha_db();

    if ($validPageId) {
        $conversations = FacebookService::getConversations(0, $validPageId);
        $posts = FacebookService::getPosts(0, $validPageId);
        $comments = FacebookService::getComments(0, $validPageId);
    } else {
        $inQuery = implode(',', array_map('intval', $assignedIds));
        $conversations = $db->query("SELECT c.*, p.name AS page_name FROM fb_conversations c JOIN fb_pages p ON c.page_id = p.id WHERE c.page_id IN ($inQuery) ORDER BY c.last_message_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
        $posts = $db->query("SELECT po.*, p.name AS page_name FROM fb_posts po JOIN fb_pages p ON po.page_id = p.id WHERE po.page_id IN ($inQuery) ORDER BY po.created_at DESC LIMIT 40")->fetchAll(PDO::FETCH_ASSOC);
        $comments = $db->query("SELECT c.*, p.name AS page_name FROM fb_comments c JOIN fb_pages p ON c.page_id = p.id WHERE c.page_id IN ($inQuery) ORDER BY c.created_at DESC LIMIT 40")->fetchAll(PDO::FETCH_ASSOC);
    }
}
$pageTitle = 'ফেসবুক ডেস্ক - ' . $employeeName;
require_once __DIR__ . '/includes/header.php';
?>
<div class="space-y-4">
    <!-- Top Header Bar with Page Switcher & Tabs -->
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-800 shadow-sm p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center text-xl shadow-sm"><i class="fa-brands fa-facebook"></i></div>
            <div>
                <h1 class="text-base font-bold text-gray-900 dark:text-slate-100 leading-tight">ফেসবুক ডেস্ক (অপারেটর ইনবক্স ও পোস্ট)</h1>
                <p class="text-xs text-gray-500 dark:text-slate-400">আপনার অ্যাসাইন করা পেজের চ্যাট, কমেন্ট ও পোস্ট পরিচালনা করুন</p>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <select onchange="location.href='facebook.php?page_id=' + this.value + '&tab=<?= htmlspecialchars($tab) ?>'" class="text-xs font-semibold bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-800 dark:text-slate-200 rounded-lg px-3 py-1.5 focus:ring-2 focus:ring-blue-500">
                <option value="">-- সকল অ্যাসাইন করা পেজ (<?= count($assignedPages) ?>টি) --</option>
                <?php foreach ($assignedPages as $ap): ?>
                    <option value="<?= (int)$ap['id'] ?>" <?= $pageId === (int)$ap['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ap['name']) ?> (<?= htmlspecialchars($ap['employee_role']) ?>)</option>
                <?php endforeach; ?>
            </select>

            <div class="inline-flex rounded-lg border border-gray-200 dark:border-slate-700 bg-gray-100 dark:bg-slate-800 p-0.5 text-xs font-bold">
                <a href="facebook.php?page_id=<?= $pageId ?: '' ?>&tab=inbox" class="px-3 py-1.5 rounded-md transition <?= $tab === 'inbox' ? 'bg-white dark:bg-slate-700 text-blue-700 dark:text-blue-300 shadow-xs' : 'text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white' ?>">ইনবক্স</a>
                <a href="facebook.php?page_id=<?= $pageId ?: '' ?>&tab=posts" class="px-3 py-1.5 rounded-md transition <?= $tab === 'posts' ? 'bg-white dark:bg-slate-700 text-blue-700 dark:text-blue-300 shadow-xs' : 'text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white' ?>">পোস্টসমূহ</a>
                <a href="facebook.php?page_id=<?= $pageId ?: '' ?>&tab=comments" class="px-3 py-1.5 rounded-md transition <?= $tab === 'comments' ? 'bg-white dark:bg-slate-700 text-blue-700 dark:text-blue-300 shadow-xs' : 'text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white' ?>">কমেন্টস</a>
                <a href="facebook.php?page_id=<?= $pageId ?: '' ?>&tab=replies" class="px-3 py-1.5 rounded-md transition <?= $tab === 'replies' ? 'bg-white dark:bg-slate-700 text-blue-700 dark:text-blue-300 shadow-xs' : 'text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white' ?>">কুইক রিপ্লাই</a>
            </div>
        </div>
    </div>

    <?php if (empty($assignedPages)): ?>
        <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-xl p-8 text-center text-amber-900 dark:text-amber-200 space-y-2">
            <i class="fa-solid fa-lock text-4xl text-amber-500 block mb-2"></i>
            <h2 class="text-base font-bold">আপনার কোনো ফেসবুক পেজ অ্যাক্সেস নেই</h2>
            <p class="text-xs text-amber-700 dark:text-amber-300 max-w-md mx-auto">অ্যাডমিন এখনো আপনাকে কোনো ফেসবুক পেজে অপারেটর বা মডারেটর হিসেবে নিযুক্ত করেনি। কাজ শুরু করতে অনুগ্রহ করে অ্যাডমিনকে পেজ অ্যাসাইন করতে বলুন।</p>
        </div>
    <?php else: ?>

        <!-- TAB 1: INBOX -->
        <?php if ($tab === 'inbox'): ?>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col md:flex-row h-[700px]">
                <!-- Thread List -->
                <div class="w-full md:w-80 border-r border-gray-200 dark:border-slate-800 flex flex-col bg-gray-50/50 dark:bg-slate-850/50">
                    <div class="p-3 border-b border-gray-200 dark:border-slate-800 space-y-2 bg-white dark:bg-slate-900">
                        <span class="text-xs font-bold text-gray-800 dark:text-slate-200 uppercase tracking-wider flex items-center gap-1.5"><i class="fa-solid fa-inbox text-blue-600"></i> ইনবক্স থ্রেড (<?= count($conversations) ?>)</span>
                        <div class="relative">
                            <input type="text" placeholder="কাস্টমার খুঁজুন..." onkeyup="window.filterEmpThreads(this.value)" class="w-full pl-7 pr-2 py-1 text-xs bg-gray-100 dark:bg-slate-800 text-gray-800 dark:text-slate-100 rounded-lg border-0 focus:ring-1 focus:ring-blue-500">
                            <i class="fa-solid fa-search absolute left-2 top-2 text-gray-400 dark:text-slate-500 text-xs"></i>
                        </div>
                    </div>
                    <div class="flex-1 overflow-y-auto divide-y divide-gray-100 dark:divide-slate-800">
                        <?php if (empty($conversations)): ?>
                            <div class="p-6 text-center text-gray-400 dark:text-slate-500 text-xs">কোনো সক্রিয় বার্তা পাওয়া যায়নি।</div>
                        <?php else: ?>
                            <?php foreach ($conversations as $idx => $conv): ?>
                                <div onclick="window.selectEmpConversation(<?= (int)$conv['id'] ?>, <?= htmlspecialchars(json_encode($conv), ENT_QUOTES) ?>)" class="p-3 hover:bg-white dark:hover:bg-slate-800 cursor-pointer transition flex items-start gap-2.5 emp-thread-item <?= $idx === 0 ? 'bg-blue-50/60 dark:bg-blue-950/40 border-l-4 border-blue-600' : '' ?>" data-id="<?= (int)$conv['id'] ?>" data-name="<?= htmlspecialchars(strtolower($conv['customer_name'] ?: '')) ?>">
                                    <div class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs flex-shrink-0"><?= mb_substr($conv['customer_name'] ?: 'C', 0, 1) ?></div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between mb-0.5">
                                            <span class="text-xs font-bold text-gray-900 dark:text-slate-100 truncate"><?= htmlspecialchars($conv['customer_name'] ?: 'Facebook User') ?></span>
                                            <span class="text-[10px] text-gray-400 dark:text-slate-500"><?= $conv['last_message_at'] ? date('h:i A', strtotime($conv['last_message_at'])) : '' ?></span>
                                        </div>
                                        <p class="text-[11px] text-gray-500 dark:text-slate-400 truncate"><?= htmlspecialchars($conv['last_message_preview'] ?: 'কোনো মেসেজ নেই') ?></p>
                                        <span class="text-[9px] px-1.5 py-0.2 bg-gray-200 dark:bg-slate-750 text-gray-700 dark:text-slate-300 rounded font-medium mt-1 inline-block"><?= htmlspecialchars($conv['page_name']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Chat Messages View -->
                <div class="flex-1 flex flex-col bg-white dark:bg-slate-900">
                    <div class="p-3.5 border-b border-gray-200 dark:border-slate-800 flex items-center justify-between bg-white dark:bg-slate-900 shadow-xs">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100" id="emp-chat-customer-name">কাস্টমার সিলেক্ট করুন</h3>
                            <p class="text-[10px] text-gray-400 dark:text-slate-500" id="emp-chat-subtitle">মেটা মেসেঞ্জার লাইভ</p>
                        </div>
                        <button type="button" onclick="window.openEmpOrderModal()" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-cart-shopping"></i> ১-ক্লিক অর্ডার
                        </button>
                    </div>

                    <div class="flex-1 p-4 overflow-y-auto space-y-3 bg-gray-50/40 dark:bg-slate-950/60" id="emp-messages-container">
                        <div class="text-center text-gray-400 dark:text-slate-500 text-xs py-10">বামপাশের তালিকা থেকে কাস্টমার নির্বাচন করুন।</div>
                    </div>

                    <div class="p-3 border-t border-gray-200 dark:border-slate-800 bg-white dark:bg-slate-900 space-y-2">
                        <div class="flex items-center gap-2">
                            <select onchange="window.insertEmpQuickReply(this.value); this.selectedIndex=0;" class="text-[11px] bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 rounded px-2 py-1 text-gray-700 dark:text-slate-200">
                                <option value="">⚡ কুইক সেভড রিপ্লাই...</option>
                                <?php foreach ($quickReplies as $qr): ?>
                                    <option value="<?= htmlspecialchars($qr['body']) ?>"><?= htmlspecialchars($qr['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <form onsubmit="window.sendEmpMessage(event)" class="flex gap-2">
                            <textarea id="emp-message-input" rows="2" placeholder="মেসেজ লিখুন... (Enter চাপলে পাঠানো হবে)" class="flex-1 text-xs bg-white dark:bg-slate-800 border border-gray-300 dark:border-slate-700 dark:text-slate-100 rounded-lg p-2 focus:ring-2 focus:ring-blue-500 resize-none" onkeydown="if(event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); window.sendEmpMessage(event); }"></textarea>
                            <button type="submit" class="w-14 bg-blue-600 hover:bg-blue-700 text-white rounded-lg flex items-center justify-center text-base transition shadow-sm cursor-pointer"><i class="fa-solid fa-paper-plane"></i></button>
                        </form>
                    </div>
                </div>

                <!-- Customer Side Panel -->
                <div class="w-full md:w-64 border-l border-gray-200 dark:border-slate-800 p-4 bg-gray-50/50 dark:bg-slate-850/50 flex flex-col space-y-4">
                    <h4 class="text-xs font-bold text-gray-800 dark:text-slate-200 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800 pb-2"><i class="fa-solid fa-user text-blue-600"></i> কাস্টমার তথ্য</h4>
                    <div class="space-y-3 text-xs">
                        <div><span class="text-gray-400 dark:text-slate-500 block text-[10px]">নাম:</span><span class="font-bold text-gray-900 dark:text-slate-100" id="emp-panel-customer-name">—</span></div>
                        <div><span class="text-gray-400 dark:text-slate-500 block text-[10px]">ফোন নম্বর:</span><span class="font-mono font-bold text-gray-900 dark:text-slate-100" id="emp-panel-customer-phone">—</span></div>
                        <div><span class="text-gray-400 dark:text-slate-500 block text-[10px]">ঠিকানা:</span><span class="text-gray-700 dark:text-slate-300" id="emp-panel-customer-address">—</span></div>
                    </div>
                    <div class="pt-3 border-t border-gray-200 dark:border-slate-800 mt-auto">
                        <button type="button" onclick="window.openEmpOrderModal()" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm flex items-center justify-center gap-1.5 transition cursor-pointer">
                            <i class="fa-solid fa-cart-shopping"></i> ১-ক্লিক অর্ডার
                        </button>
                    </div>
                </div>
            </div>

        <!-- TABS 2, 3, 4 (POSTS, COMMENTS, REPLIES) VIA MODULAR COMPONENT -->
        <?php else: ?>
            <?php require_once __DIR__ . '/includes/facebook_posts_comments_view.php'; ?>
        <?php endif; ?>

    <?php endif; ?>
</div>

<!-- 1-Click Order From Chat Dialog -->
<?php require_once __DIR__ . '/../admin/includes/components/facebook/fb_order_modal.php'; ?>
<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/employee_facebook.js?v=<?= $appVer ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
