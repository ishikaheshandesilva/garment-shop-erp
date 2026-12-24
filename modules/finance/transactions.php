<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';
require_role(['admin', 'garment_manager']);

$msg   = '';
$month =$_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {$month = date('Y-m');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $unit    = in_array($_POST['unit'] ?? '', ['garment', 'shop', 'shared'], true) ? $_POST['unit'] : 'garment';$type    = ($_POST['type'] ?? 'income') === 'expense' ? 'expense' : 'income';$channel = $_POST['sales_channel'] ?? 'internal_expense';$allowedChannels = ['shop_pos', 'direct_buyer', 'social_media', 'website', 'internal_expense'];
    if (!in_array($channel, $allowedChannels, true)) {$channel = 'internal_expense';
    }
    $category = trim($_POST['category'] ?? 'General');
    $amount   = max(0.01, (float)($_POST['amount'] ?? 0));
    $date     =$_POST['transaction_date'] ?? date('Y-m-d');
    $desc     = trim($_POST['description'] ?? '');

    $stmt = $pdo->prepare( 'INSERT INTO transactions (unit, type, category, sales_channel, amount, transaction_date, description, created_by) VALUES (:unit, :type, :cat, :chan, :amt, :tdate, :desc, :uid)' );$stmt->execute([
        'unit'  => $unit,
        'type'  => $type,
        'cat'   => $category,
        'chan'  => $channel,
        'amt'   => $amount,
        'tdate' => $date,
        'desc'  => $desc,
        'uid'   => $_SESSION['user_id'] ?? null,
    ]);
    $msg = ucfirst($type) . " transaction recorded for " . ucfirst($unit) . ".";
}

$stmt =$pdo->prepare(
    'SELECT t.*, u.username
     FROM transactions t
     LEFT JOIN users u ON t.created_by = u.id
     WHERE DATE_FORMAT(t.transaction_date, "%Y-%m") = :month
     ORDER BY t.transaction_date DESC, t.id DESC'
);
$stmt->execute(['month' =>$month]);
$transactions =$stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Income, Expenses & Sales Channels</h4>
    <div class="d-flex gap-2">
        <form method="GET" class="d-flex gap-1">
            <input type="month" name="month" value="<?= e($month) ?>" class="form-control form-control-sm">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
        </form>
        <a href="/garment-shop-erp/modules/finance/bills.php" class="btn btn-outline-dark btn-sm">Utility Bills</a>
        <a href="/garment-shop-erp/modules/finance/dashboard.php" class="btn btn-dark btn-sm">Profit Dashboard</a>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm p-3 mb-4">
    <h6 class="fw-bold mb-3">Log Income or Outcome</h6>
    <form method="POST" class="row g-2">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <div class="col-md-2">
            <label class="form-label small mb-1">Unit</label>
            <select name="unit" class="form-select form-select-sm" required>
                <option value="garment">Garment</option>
                <option value="shop">Shop</option>
                <option value="shared">Shared</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Type</label>
            <select name="type" class="form-select form-select-sm" required>
                <option value="income">Income (+)</option>
                <option value="expense">Outcome / Expense (-)</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Sales Channel</label>
            <select name="sales_channel" class="form-select form-select-sm">
                <option value="direct_buyer">Direct Buyer</option>
                <option value="social_media">Social Media</option>
                <option value="website">Website / Online</option>
                <option value="shop_pos">Shop POS</option>
                <option value="internal_expense">Expense / N/A</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Category</label>
            <input type="text" name="category" class="form-control form-control-sm" placeholder="e.g. Fabric, Sales" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Amount (LKR)</label>
            <input type="number" step="0.01" name="amount" class="form-control form-control-sm" min="0.01" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Date</label>
            <input type="date" name="transaction_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="col-md-10">
            <input type="text" name="description" class="form-control form-control-sm" placeholder="Description (e.g. 50m linen fabric roll or IG order #104)">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark btn-sm w-100">Record Entry</button>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Unit</th>
                    <th>Type</th>
                    <th>Channel</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th class="text-end">Amount (LKR)</th>
                    <th>Logged By</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as$t): ?>
                <tr>
                    <td><?= e($t['transaction_date']) ?></td>
                    <td><span class="badge bg-secondary"><?= e(ucfirst($t['unit'])) ?></span></td>
                    <td>
                        <span class="badge <?= $t['type'] === 'income' ? 'bg-success' : 'bg-danger' ?>">
                            <?= e(ucfirst($t['type'])) ?>
                        </span>
                    </td>
                    <td><?= e(ucwords(str_replace('_', ' ', $t['sales_channel']))) ?></td>
                    <td><?= e($t['category']) ?></td>
                    <td class="text-muted"><?= e($t['description']) ?></td>
                    <td class="text-end fw-bold <?= $t['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                        <?= $t['type'] === 'income' ? '+' : '-' ?><?= number_format((float)$t['amount'], 2) ?>
                    </td>
                    <td class="text-muted"><?= e($t['username'] ?? 'system') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>