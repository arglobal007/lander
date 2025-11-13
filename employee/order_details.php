<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$employeeData = $_SESSION['employee_data'] ?? null;
if (!is_array($employeeData) || empty($employeeData['id'])) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_csrf_token'];

$orderIdRaw = $_GET['id'] ?? null;
$orderId = is_numeric($orderIdRaw) ? (int)$orderIdRaw : 0;

$pdo = baby_katha_db();
$order = null;
$orderItems = [];
$subtotal = 0.0;

if ($orderId > 0) {
    $orderSql = <<<SQL
SELECT
    o.id,
    o.order_number,
    o.customer_name,
    o.customer_phone,
    o.customer_email,
    o.shipping_address,
    o.billing_address,
    o.total_amount,
    o.status,
    o.order_date
FROM orders AS o
LEFT JOIN landing_pages AS lp_direct
    ON lp_direct.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback
    ON lp_fallback.filename = o.source_filename
INNER JOIN landing_page_assignments AS lpa
    ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
WHERE o.id = :order_id
  AND lpa.employee_id = :employee_id
LIMIT 1
SQL;

    $orderStmt = $pdo->prepare($orderSql);
    $orderStmt->execute([
        'order_id' => $orderId,
        'employee_id' => (int)$employeeData['id'],
    ]);
    $order = $orderStmt->fetch();

    if ($order) {
        $itemsSql = <<<SQL
SELECT
    oi.quantity,
    oi.price_per_unit,
    COALESCE(p.name, 'Unknown Product') AS product_name
FROM order_items AS oi
LEFT JOIN products AS p
    ON p.id = oi.product_id
WHERE oi.order_id = :order_id
ORDER BY oi.id ASC
SQL;

        $itemsStmt = $pdo->prepare($itemsSql);
        $itemsStmt->execute(['order_id' => $orderId]);
        $orderItems = $itemsStmt->fetchAll();

        foreach ($orderItems as $item) {
            $lineTotal = ((float)$item['price_per_unit']) * ((int)$item['quantity']);
            $subtotal += $lineTotal;
        }
    }
}

$statusOptions = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];
$currencyCode = defined('CURRENCY_CODE') ? CURRENCY_CODE : 'USD';

function employee_escape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function formatCurrencyValue(float $value, string $currencyCode): string
{
    return sprintf('%s %s', $currencyCode, number_format($value, 2, '.', ','));
}

$shippingEstimate = 0.0;
$totalAmount = $order ? (float)$order['total_amount'] : 0.0;
if ($subtotal > 0 && $totalAmount > $subtotal) {
    $shippingEstimate = $totalAmount - $subtotal;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details</title>
    <style>
        :root {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #0f172a;
            background-color: #f4f6f8;
        }

        body {
            margin: 0;
            background-color: #f4f6f8;
        }

        header {
            background: #0f172a;
            color: #fff;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        header a {
            color: #93c5fd;
            text-decoration: none;
            font-weight: 600;
        }

        .page-container {
            max-width: 1100px;
            margin: 32px auto;
            padding: 0 20px 48px;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
            padding: 28px;
        }

        h1 {
            margin-top: 0;
        }

        .order-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .order-meta div {
            background: #f8fafc;
            border-radius: 10px;
            padding: 14px 16px;
        }

        .section-title {
            margin-top: 32px;
            margin-bottom: 12px;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .details-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f0f2f5;
        }

        th, td {
            padding: 12px 10px;
            border-bottom: 1px solid #e3e8ef;
            text-align: left;
        }

        .summary {
            max-width: 360px;
            margin-left: auto;
            margin-top: 24px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .summary-row.total {
            font-weight: 700;
            font-size: 1.05rem;
        }

        .status-row {
            margin-top: 16px;
        }

        select.order-status-select {
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #d0d5dd;
            min-width: 180px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 0;
            color: #475467;
        }
    </style>
</head>
<body>
<header>
    <div>
        <a href="dashboard.php">&larr; Back to Dashboard</a>
    </div>
    <div>
        <a href="logout.php">Logout</a>
    </div>
</header>
<div class="page-container">
    <div class="card">
        <?php if (!$order): ?>
            <div class="empty-state">
                <h2>Order Not Found or Access Denied</h2>
                <p>The requested order either does not exist or you do not have permission to view it.</p>
            </div>
        <?php else: ?>
            <h1>Order #<?= employee_escape($order['order_number']); ?></h1>
            <div class="order-meta">
                <div>
                    <strong>Status</strong>
                    <div class="status-row">
                        <?php
                        $normalizedStatus = strtolower((string)$order['status']);
                        if (!array_key_exists($normalizedStatus, $statusOptions)) {
                            $normalizedStatus = 'pending';
                        }
                        ?>
                        <select
                            class="order-status-select"
                            data-order-id="<?= (int)$order['id']; ?>"
                            data-original-value="<?= employee_escape($normalizedStatus); ?>"
                        >
                            <?php foreach ($statusOptions as $value => $label): ?>
                                <option value="<?= employee_escape($value); ?>" <?= $value === $normalizedStatus ? 'selected' : ''; ?>>
                                    <?= employee_escape($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <strong>Order Date</strong>
                    <div><?= employee_escape(date('M j, Y g:i A', strtotime($order['order_date'] ?? 'now'))); ?></div>
                </div>
                <div>
                    <strong>Customer Email</strong>
                    <div><?= employee_escape($order['customer_email'] ?? ''); ?></div>
                </div>
            </div>

            <div class="details-grid">
                <div class="details-card">
                    <div class="section-title">Customer Details</div>
                    <p><strong>Name:</strong> <?= employee_escape($order['customer_name']); ?></p>
                    <p><strong>Phone:</strong> <?= employee_escape($order['customer_phone'] ?? ''); ?></p>
                    <p><strong>Email:</strong> <?= employee_escape($order['customer_email'] ?? ''); ?></p>
                </div>
                <div class="details-card">
                    <div class="section-title">Shipping Address</div>
                    <p><?= nl2br(employee_escape($order['shipping_address'] ?? '')); ?></p>
                </div>
                <div class="details-card">
                    <div class="section-title">Billing Address</div>
                    <p><?= nl2br(employee_escape($order['billing_address'] ?? '')); ?></p>
                </div>
            </div>

            <div class="section-title">Products</div>
            <?php if (!$orderItems): ?>
                <div class="empty-state">No products recorded for this order.</div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Line Total</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orderItems as $item): ?>
                            <?php
                            $quantity = (int)$item['quantity'];
                            $unitPrice = (float)$item['price_per_unit'];
                            $lineTotal = $quantity * $unitPrice;
                            ?>
                            <tr>
                                <td><?= employee_escape($item['product_name']); ?></td>
                                <td><?= $quantity; ?></td>
                                <td><?= employee_escape(formatCurrencyValue($unitPrice, $currencyCode)); ?></td>
                                <td><?= employee_escape(formatCurrencyValue($lineTotal, $currencyCode)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="summary">
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span><?= employee_escape(formatCurrencyValue($subtotal, $currencyCode)); ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span><?= employee_escape(formatCurrencyValue($shippingEstimate, $currencyCode)); ?></span>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span><?= employee_escape(formatCurrencyValue($totalAmount, $currencyCode)); ?></span>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php if ($order): ?>
<script>
    (function () {
        const select = document.querySelector('.order-status-select');
        if (!select) {
            return;
        }

        const csrfToken = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES); ?>;

        function setMessage(message, type = 'info') {
            let toast = document.getElementById('status-toast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'status-toast';
                toast.style.position = 'fixed';
                toast.style.bottom = '20px';
                toast.style.right = '20px';
                toast.style.padding = '12px 18px';
                toast.style.borderRadius = '8px';
                toast.style.fontWeight = '600';
                toast.style.color = '#fff';
                toast.style.boxShadow = '0 8px 20px rgba(15, 23, 42, 0.25)';
                toast.style.zIndex = '9999';
                document.body.appendChild(toast);
            }

            toast.textContent = message;
            toast.style.backgroundColor = type === 'success' ? '#10b981' : (type === 'error' ? '#ef4444' : '#2563eb');
            toast.style.opacity = '1';
            setTimeout(() => {
                toast.style.transition = 'opacity 0.5s ease';
                toast.style.opacity = '0';
            }, 1800);
        }

        select.addEventListener('change', function () {
            const orderId = this.dataset.orderId;
            const previousValue = this.dataset.originalValue || this.value;
            const newValue = this.value;

            if (!orderId || !newValue) {
                setMessage('Invalid selection.', 'error');
                this.value = previousValue;
                return;
            }

            this.disabled = true;
            setMessage('Updating status...', 'info');

            const formData = new URLSearchParams();
            formData.append('order_id', orderId);
            formData.append('new_status', newValue);
            formData.append('csrf_token', csrfToken);

            fetch('ajax_update_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData.toString()
            })
                .then((response) => response.json())
                .then((data) => {
                    if (data && data.success) {
                        this.dataset.originalValue = newValue;
                        setMessage('Status updated.', 'success');
                    } else {
                        this.value = previousValue;
                        setMessage(data && data.message ? data.message : 'Update failed.', 'error');
                    }
                })
                .catch(() => {
                    this.value = previousValue;
                    setMessage('Network error.', 'error');
                })
                .finally(() => {
                    this.disabled = false;
                });
        });
    })();
</script>
<?php endif; ?>
</body>
</html>
