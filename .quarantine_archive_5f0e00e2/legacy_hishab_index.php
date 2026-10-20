<?php
session_start();
// কনফিগারেশন
$app_password = "1234"; 
$host = "localhost";
$dbname = "u156476271_hishab"; 
$username = "u156476271_Khajura_Bazar"; 
$password = "A34981755r@"; 

// লগইন
if (isset($_GET['logout'])) { session_destroy(); header("Location: index.php"); exit(); }
if (isset($_POST['do_login'])) {
    if ($_POST['login_pass'] === $app_password) { $_SESSION['auth'] = true; } 
    else { $error = "ভুল পাসওয়ার্ড!"; }
}
if (!isset($_SESSION['auth'])) {
    echo '<!DOCTYPE html><html lang="bn"><head><script src="https://cdn.tailwindcss.com"></script><link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet"><style>body{font-family:"Hind Siliguri",sans-serif;}</style></head><body class="bg-slate-900 flex items-center justify-center h-screen"><div class="bg-white p-8 rounded-xl shadow-2xl w-96 text-center"><h2 class="text-2xl font-bold mb-2 text-slate-800">Khajura Bazar</h2><p class="text-gray-500 mb-6">POS System Login</p><form method="POST"><input type="password" name="login_pass" placeholder="Password" class="border p-3 w-full mb-4 rounded-lg focus:outline-none focus:ring-2 ring-blue-500 text-center"><button name="do_login" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 rounded-lg w-full">লগইন</button></form></div></body></html>';
    exit();
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("DB Error"); }

$script = "";

// --- অ্যাকশন হ্যান্ডলার ---

// ১. পণ্য অ্যাড
if (isset($_POST['add_product'])) {
    $barcode = $_POST['barcode'] ?: rand(100000, 999999); // অটো বারকোড
    $stmt = $pdo->prepare("INSERT INTO products (barcode, name, buy_price, sell_price, stock) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$barcode, $_POST['name'], $_POST['buy_price'], $_POST['sell_price'], $_POST['stock']]);
    $script = "Swal.fire('সফল', 'পণ্য যুক্ত হয়েছে। বারকোড: $barcode', 'success');";
}

// ২. সেল কনফার্ম
if (isset($_POST['confirm_sale'])) {
    $inv = "KB-" . date('ymd') . "-" . rand(10,99);
    $cust = $_POST['customer_name'] ?: 'Walk-in Customer';
    $phone = $_POST['customer_phone'];
    $pid = $_POST['product_id']; 
    $qty = $_POST['qty']; 
    $paid = $_POST['paid_amount'];
    
    $total_bill = 0;
    $total_profit = 0;
    $items = [];

    if(is_array($pid)){
        for ($i = 0; $i < count($pid); $i++) {
            $p_id = $pid[$i];
            $q = $qty[$i];
            
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$p_id]);
            $prod = $stmt->fetch();

            if ($prod && $prod['stock'] >= $q) {
                $line_total = $prod['sell_price'] * $q;
                $line_profit = ($prod['sell_price'] - $prod['buy_price']) * $q;
                
                $total_bill += $line_total;
                $total_profit += $line_profit;
                
                $items[] = ['name' => $prod['name'], 'price' => $prod['sell_price'], 'qty' => $q, 'total' => $line_total];
                $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$q, $p_id]);
            }
        }
    }

    if ($total_bill > 0) {
        $due = $total_bill - $paid;
        $items_json = json_encode($items);
        $stmt = $pdo->prepare("INSERT INTO sales (invoice_no, customer_name, customer_phone, total_bill, paid_amount, due_amount, profit, items, sale_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$inv, $cust, $phone, $total_bill, $paid, $due, $total_profit, $items_json]);
        $sale_id = $pdo->lastInsertId();
        $script = "Swal.fire({title: 'বিক্রি সফল!', text: 'ইনভয়েস: $inv', icon: 'success', showCancelButton: true, confirmButtonText: 'প্রিন্ট মেমো', cancelButtonText: 'বন্ধ করুন'}).then((r) => { if(r.isConfirmed){ printInvoice($sale_id); } });";
    } else {
        $script = "Swal.fire('ত্রুটি', 'পণ্য সিলেক্ট করেননি', 'error');";
    }
}

// ৩. খরচ অ্যাড
if (isset($_POST['add_expense'])) {
    $pdo->prepare("INSERT INTO expenses (reason, amount, expense_date) VALUES (?, ?, NOW())")->execute([$_POST['reason'], $_POST['amount']]);
    $script = "Swal.fire('সেভড', 'খরচ যুক্ত হয়েছে', 'success');";
}

// ৪. বাকি আদায় (Due Collection)
if (isset($_POST['pay_due'])) {
    $sale_id = $_POST['sale_id'];
    $amount = $_POST['amount'];
    
    // আগের সেল আপডেট
    $sale = $pdo->query("SELECT * FROM sales WHERE id=$sale_id")->fetch();
    $new_paid = $sale['paid_amount'] + $amount;
    $new_due = $sale['total_bill'] - $new_paid;
    
    $pdo->prepare("UPDATE sales SET paid_amount=?, due_amount=? WHERE id=?")->execute([$new_paid, $new_due, $sale_id]);
    
    // পেমেন্ট হিস্ট্রি (যদি টেবিল থাকে)
    // $pdo->prepare("INSERT INTO payments (sale_id, amount, payment_date) VALUES (?, ?, NOW())")->execute([$sale_id, $amount]);
    
    $script = "Swal.fire('সফল', 'টাকা জমা হয়েছে। বর্তমান বাকি: $new_due', 'success');";
}

// ডাটা লোড
$products = $pdo->query("SELECT * FROM products ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$sales = $pdo->query("SELECT * FROM sales ORDER BY id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
$expenses = $pdo->query("SELECT * FROM expenses ORDER BY id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
$dues = $pdo->query("SELECT * FROM sales WHERE due_amount > 0 ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// চার্ট ডাটা
$sales_data = []; $dates = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare("SELECT SUM(total_bill) FROM sales WHERE DATE(sale_date) = ?");
    $stmt->execute([$date]);
    $sales_data[] = $stmt->fetchColumn() ?: 0;
    $dates[] = date('d M', strtotime($date));
}

$today_sales = $pdo->query("SELECT SUM(total_bill) FROM sales WHERE DATE(sale_date) = CURDATE()")->fetchColumn() ?: 0;
$today_profit = $pdo->query("SELECT SUM(profit) FROM sales WHERE DATE(sale_date) = CURDATE()")->fetchColumn() ?: 0;
$today_expense = $pdo->query("SELECT SUM(amount) FROM expenses WHERE DATE(expense_date) = CURDATE()")->fetchColumn() ?: 0;

?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khajura Bazar Ultimate POS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; background-color: #f1f5f9; }
        .sidebar-link { transition: all 0.3s; }
        .sidebar-link:hover, .active-tab { background: #2563eb; color: white; transform: translateX(5px); box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.3); }
        /* Thermal Printer Style */
        @media print {
            body * { visibility: hidden; }
            #invoice-pos, #invoice-pos * { visibility: visible; }
            #invoice-pos { position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0; }
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-slate-300 z-20 hidden md:flex flex-col shadow-2xl">
        <div class="h-20 flex items-center gap-3 px-6 border-b border-slate-800">
            <div class="w-10 h-10 bg-yellow-400 rounded-lg flex items-center justify-center text-slate-900 font-bold text-xl">KB</div>
            <div>
                <h1 class="font-bold text-white text-lg leading-none">POS Master</h1>
                <p class="text-[10px] text-slate-500">Ultimate Version</p>
            </div>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            <button onclick="switchTab('dashboard')" id="nav-dashboard" class="sidebar-link active-tab w-full flex items-center gap-3 px-4 py-3 rounded-lg font-medium">
                <i class="fa-solid fa-chart-pie w-5"></i> ড্যাশবোর্ড
            </button>
            <button onclick="switchTab('pos')" id="nav-pos" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-lg font-medium">
                <i class="fa-solid fa-cart-shopping w-5"></i> বিল করুন (POS)
            </button>
            <button onclick="switchTab('products')" id="nav-products" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-lg font-medium">
                <i class="fa-solid fa-box w-5"></i> পণ্য ও বারকোড
            </button>
            <button onclick="switchTab('expenses')" id="nav-expenses" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-lg font-medium">
                <i class="fa-solid fa-wallet w-5"></i> খরচ / ব্যয়
            </button>
            <button onclick="switchTab('dues')" id="nav-dues" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-lg font-medium">
                <i class="fa-solid fa-hand-holding-dollar w-5"></i> বাকি খাতা
            </button>
            <button onclick="switchTab('reports')" id="nav-reports" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-lg font-medium">
                <i class="fa-solid fa-file-invoice w-5"></i> রিপোর্টস
            </button>
        </nav>
        <div class="p-4 border-t border-slate-800">
            <a href="?logout=true" class="flex items-center gap-2 text-red-400 hover:text-red-300 font-medium px-4 justify-center">
                <i class="fa-solid fa-right-from-bracket"></i> লগ আউট
            </a>
        </div>
    </aside>

    <!-- Main -->
    <main class="flex-1 overflow-y-auto relative bg-slate-50">
        <!-- Mobile Header -->
        <div class="md:hidden bg-slate-900 text-white p-4 shadow flex justify-between items-center sticky top-0 z-50">
            <h2 class="font-bold text-yellow-400">Khajura Bazar</h2>
            <button onclick="location.href='?logout=true'" class="text-xs bg-red-600 px-3 py-1 rounded">Logout</button>
        </div>

        <!-- 1. DASHBOARD -->
        <section id="tab-dashboard" class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="bg-white p-6 rounded-2xl shadow-sm border-l-4 border-blue-500">
                    <p class="text-slate-500 text-sm">আজকের বিক্রি</p>
                    <h2 class="text-2xl font-bold text-slate-800">৳ <?php echo number_format($today_sales); ?></h2>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border-l-4 border-green-500">
                    <p class="text-slate-500 text-sm">আজকের লাভ</p>
                    <h2 class="text-2xl font-bold text-green-600">৳ <?php echo number_format($today_profit); ?></h2>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border-l-4 border-red-500">
                    <p class="text-slate-500 text-sm">আজকের খরচ</p>
                    <h2 class="text-2xl font-bold text-red-600">৳ <?php echo number_format($today_expense); ?></h2>
                </div>
                <div class="bg-gradient-to-r from-slate-800 to-slate-900 p-6 rounded-2xl shadow-lg text-white">
                    <p class="text-slate-400 text-sm">ক্যাশ ইন হ্যান্ড</p>
                    <h2 class="text-3xl font-bold">৳ <?php echo number_format(($today_sales - $today_expense)); ?></h2>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm">
                <h3 class="font-bold text-slate-700 mb-4">বিক্রির গ্রাফ (৭ দিন)</h3>
                <div class="h-64">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </section>

        <!-- 2. POS SYSTEM -->
        <section id="tab-pos" class="p-6 hidden h-full flex flex-col">
            <form method="POST" class="flex-1 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left -->
                <div class="lg:col-span-2 bg-white p-6 rounded-2xl shadow-sm flex flex-col">
                    <div class="mb-4 flex gap-4">
                        <input type="text" id="barcode_input" placeholder="স্ক্যান বারকোড..." class="flex-1 border p-3 rounded-xl focus:ring-2 ring-blue-500 outline-none" autofocus>
                        <select id="manual_product" class="flex-1 border p-3 rounded-xl bg-slate-50" onchange="addProductToCart(this.value)">
                            <option value="">ম্যানুয়াল সার্চ...</option>
                            <?php foreach($products as $p): ?>
                                <option value="<?php echo $p['id']; ?>" data-obj='<?php echo json_encode($p); ?>'>
                                    <?php echo $p['name']; ?> (৳<?php echo $p['sell_price']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex-1 overflow-y-auto border rounded-xl">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-100 sticky top-0">
                                <tr><th class="p-3">পণ্য</th><th class="p-3">দাম</th><th class="p-3">পরিমাণ</th><th class="p-3 text-right">মোট</th><th class="p-3">X</th></tr>
                            </thead>
                            <tbody id="cart_body"></tbody>
                        </table>
                        <div id="empty_cart_msg" class="p-10 text-center text-slate-400">কার্ট খালি!</div>
                    </div>
                </div>
                <!-- Right -->
                <div class="bg-white p-6 rounded-2xl shadow-lg h-fit">
                    <h3 class="font-bold text-lg mb-4">কাস্টমার তথ্য</h3>
                    <div class="space-y-3 mb-6">
                        <input type="text" name="customer_name" placeholder="নাম" class="w-full border p-2 rounded-lg">
                        <input type="text" name="customer_phone" placeholder="ফোন" class="w-full border p-2 rounded-lg">
                    </div>
                    <div class="border-t border-b py-4 mb-4 space-y-2">
                        <div class="flex justify-between text-lg font-bold"><span>মোট বিল:</span> <span>৳ <span id="grand_total">0</span></span></div>
                    </div>
                    <div class="space-y-3">
                        <div>
                            <label class="text-xs font-bold text-green-600">জমা (Paid)</label>
                            <input type="number" name="paid_amount" id="paid_amount" oninput="calcDue()" class="w-full p-3 border-2 border-green-200 rounded-xl font-bold" required>
                        </div>
                        <div class="flex justify-between text-red-500 font-bold px-2"><span>বাকি:</span> ৳ <span id="due_amount">0</span></div>
                    </div>
                    <button type="submit" name="confirm_sale" class="w-full bg-blue-600 text-white py-4 rounded-xl font-bold mt-6 hover:bg-blue-700 shadow-lg">বিক্রি করুন</button>
                </div>
            </form>
        </section>

        <!-- 3. PRODUCTS -->
        <section id="tab-products" class="p-6 hidden">
            <div class="bg-white p-6 rounded-2xl shadow-sm mb-6">
                <h3 class="font-bold mb-4">নতুন পণ্য</h3>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                    <div class="md:col-span-2">
                        <label class="text-xs text-slate-500">নাম</label>
                        <input type="text" name="name" required class="w-full border p-2 rounded">
                    </div>
                    <div><label class="text-xs text-slate-500">কেনা</label><input type="number" name="buy_price" required class="w-full border p-2 rounded"></div>
                    <div><label class="text-xs text-slate-500">বেচা</label><input type="number" name="sell_price" required class="w-full border p-2 rounded"></div>
                    <div><label class="text-xs text-slate-500">স্টক</label><input type="number" name="stock" required class="w-full border p-2 rounded"></div>
                    <div class="md:col-span-5"><button type="submit" name="add_product" class="bg-slate-800 text-white px-6 py-2 rounded w-full md:w-auto">সেভ</button></div>
                </form>
            </div>
            <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                <table class="w-full text-left text-sm"><thead class="bg-slate-50"><tr><th class="p-3">বারকোড</th><th class="p-3">নাম</th><th class="p-3">দাম</th><th class="p-3">স্টক</th></tr></thead><tbody>
                <?php foreach($products as $p): ?>
                    <tr class="border-b"><td class="p-3 font-mono text-slate-500"><?php echo $p['barcode']; ?></td><td class="p-3 font-bold"><?php echo $p['name']; ?></td><td class="p-3">৳<?php echo $p['sell_price']; ?></td><td class="p-3 font-bold <?php echo $p['stock']<5?'text-red-500':'text-green-600'; ?>"><?php echo $p['stock']; ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </section>

        <!-- 4. EXPENSES -->
        <section id="tab-expenses" class="p-6 hidden grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-2xl shadow-sm h-fit">
                <h3 class="font-bold mb-4">খরচ এন্ট্রি</h3>
                <form method="POST" class="space-y-4">
                    <input type="text" name="reason" placeholder="কারণ (যেমন: ভাড়া)" required class="w-full border p-2 rounded">
                    <input type="number" name="amount" placeholder="টাকা" required class="w-full border p-2 rounded">
                    <button type="submit" name="add_expense" class="w-full bg-red-600 text-white py-2 rounded font-bold">খরচ সেভ</button>
                </form>
            </div>
            <div class="md:col-span-2 bg-white rounded-2xl shadow-sm overflow-hidden">
                <table class="w-full text-left text-sm"><thead class="bg-slate-50"><tr><th class="p-3">তারিখ</th><th class="p-3">কারণ</th><th class="p-3 text-right">টাকা</th></tr></thead><tbody>
                <?php foreach($expenses as $e): ?>
                    <tr class="border-b"><td class="p-3"><?php echo date('d M', strtotime($e['expense_date'])); ?></td><td class="p-3 font-bold"><?php echo $e['reason']; ?></td><td class="p-3 text-right text-red-600">-৳<?php echo $e['amount']; ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </section>

        <!-- 5. DUES (BAKI KHATA) -->
        <section id="tab-dues" class="p-6 hidden">
            <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                <h3 class="p-4 font-bold border-b">বাকি তালিকা (যাদের কাছে টাকা পাবেন)</h3>
                <table class="w-full text-left text-sm"><thead class="bg-slate-50"><tr><th class="p-3">কাস্টমার</th><th class="p-3">ফোন</th><th class="p-3 text-right">বাকি আছে</th><th class="p-3 text-center">জমা নিন</th></tr></thead><tbody>
                <?php foreach($dues as $d): ?>
                    <tr class="border-b"><td class="p-3 font-bold"><?php echo $d['customer_name']; ?></td><td class="p-3"><?php echo $d['customer_phone']; ?></td><td class="p-3 text-right font-bold text-red-500">৳<?php echo $d['due_amount']; ?></td>
                    <td class="p-3 text-center">
                        <form method="POST" class="flex justify-center gap-2">
                            <input type="hidden" name="sale_id" value="<?php echo $d['id']; ?>">
                            <input type="number" name="amount" placeholder="টাকা" class="border p-1 rounded w-20 text-xs" max="<?php echo $d['due_amount']; ?>" required>
                            <button type="submit" name="pay_due" class="bg-green-600 text-white px-2 py-1 rounded text-xs">জমা</button>
                        </form>
                    </td></tr>
                <?php endforeach; ?>
                <?php if(empty($dues)): ?><tr><td colspan="4" class="p-6 text-center text-slate-400">কোনো বাকি নেই!</td></tr><?php endif; ?>
                </tbody></table>
            </div>
        </section>

        <!-- 6. REPORTS -->
        <section id="tab-reports" class="p-6 hidden">
            <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                <table class="w-full text-left text-sm"><thead class="bg-slate-50"><tr><th class="p-3">ইনভয়েস</th><th class="p-3">কাস্টমার</th><th class="p-3 text-right">বিল</th><th class="p-3 text-right text-red-500">বাকি</th><th class="p-3 text-center">একশন</th></tr></thead><tbody>
                <?php foreach($sales as $s): ?>
                    <tr class="border-b"><td class="p-3 font-mono"><?php echo $s['invoice_no']; ?></td><td class="p-3 font-bold"><?php echo $s['customer_name']; ?></td><td class="p-3 text-right">৳<?php echo $s['total_bill']; ?></td><td class="p-3 text-right font-bold text-red-500"><?php echo $s['due_amount']>0?$s['due_amount']:'-'; ?></td><td class="p-3 text-center"><button onclick="printInvoice(<?php echo $s['id']; ?>)" class="text-blue-600"><i class="fa-solid fa-print"></i></button></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </section>
    </main>

    <!-- Invoice Print -->
    <div id="invoice-pos" class="hidden bg-white text-black p-2 text-center font-mono text-sm" style="width: 300px;">
        <h2 class="font-bold text-xl">Khajura Bazar</h2>
        <p class="text-xs">Super Shop</p>
        <p class="border-b border-black my-2"></p>
        <div id="inv-details" class="text-left mb-2"></div>
        <table class="w-full text-left text-xs mb-2"><thead><tr><th>Item</th><th class="text-right">Price</th></tr></thead><tbody id="inv-items" class="border-b border-black"></tbody></table>
        <div class="text-right font-bold text-sm">Total: <span id="inv-total"></span></div>
        <p class="mt-4 text-[10px]">Thank You!</p>
    </div>

    <script>
        function switchTab(tab) {
            document.querySelectorAll('section[id^="tab-"]').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('button[id^="nav-"]').forEach(el => el.classList.remove('active-tab'));
            document.getElementById('tab-' + tab).classList.remove('hidden');
            document.getElementById('nav-' + tab).classList.add('active-tab');
        }

        let cart = [];
        const products = <?php echo json_encode($products); ?>;

        function addProductToCart(pid) {
            if(!pid) return;
            const prod = products.find(p => p.id == pid);
            const exist = cart.find(i => i.id == pid);
            if(exist) { if(exist.qty < prod.stock) exist.qty++; else Swal.fire('স্টক শেষ!'); }
            else { cart.push({...prod, qty: 1}); }
            renderCart();
        }

        function renderCart() {
            const tbody = document.getElementById('cart_body'); tbody.innerHTML = '';
            let total = 0;
            cart.forEach((i, idx) => {
                total += i.sell_price * i.qty;
                tbody.innerHTML += `<tr class="border-b"><td class="p-2">${i.name}<input type="hidden" name="product_id[]" value="${i.id}"></td><td class="p-2 text-center">${i.sell_price}</td><td class="p-2 text-center"><input type="number" name="qty[]" value="${i.qty}" class="w-10 border text-center" readonly></td><td class="p-2 text-right">${i.sell_price*i.qty}</td><td class="p-2 text-center"><button type="button" onclick="cart.splice(${idx},1);renderCart()" class="text-red-500">X</button></td></tr>`;
            });
            document.getElementById('empty_cart_msg').classList.toggle('hidden', cart.length > 0);
            document.getElementById('grand_total').innerText = total;
            document.getElementById('paid_amount').value = total;
            calcDue();
        }

        function calcDue() {
            document.getElementById('due_amount').innerText = Math.max(0, parseFloat(document.getElementById('grand_total').innerText) - (parseFloat(document.getElementById('paid_amount').value)||0));
        }

        function printInvoice(saleId) {
            const sales = <?php echo json_encode($sales); ?>;
            const s = sales.find(i => i.id == saleId);
            if(s) {
                document.getElementById('inv-details').innerHTML = `Inv: ${s.invoice_no}<br>Date: ${s.sale_date}`;
                document.getElementById('inv-total').innerText = s.total_bill;
                const items = JSON.parse(s.items || '[]');
                document.getElementById('inv-items').innerHTML = items.map(i => `<tr><td>${i.name} x${i.qty}</td><td class="text-right">${i.total}</td></tr>`).join('');
                window.print();
            }
        }

        new Chart(document.getElementById('salesChart'), {
            type: 'line',
            data: { labels: <?php echo json_encode(array_reverse($dates)); ?>, datasets: [{ label: 'Sales', data: <?php echo json_encode(array_reverse($sales_data)); ?>, borderColor: '#3b82f6', tension: 0.3 }] }
        });

        <?php echo $script; ?>
    </script>
</body>
</html>