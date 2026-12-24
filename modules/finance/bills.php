<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';
require_role(['admin', 'garment_manager']);

$msg   = '';
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_bill') {
        $unit     = ($_POST['unit'] ?? 'garment') === 'shop' ? 'shop' : 'garment';
        $billType = ($_POST['bill_type'] ?? 'electricity') === 'water' ? 'water' : 'electricity';
        $bMonth   = $_POST['billing_month'] ?? date('Y-m');
        $units    = (float)($_POST['units_consumed'] ?? 0);
        $amount   = max(0.01, (float)($_POST['amount'] ?? 0));
        $status   = ($_POST['paid_status'] ?? 'unpaid') === 'paid' ? 'paid' : 'unpaid';
        $paidDate = $status === 'paid' ? date('Y-m-d') : null;

        $stmt = $pdo->prepare(
            'INSERT INTO utility_bills (unit, bill_type, billing_month, units_consumed, amount, paid_status, paid_date)
             VALUES (:unit, :btype, :bmonth, :units, :amt, :st, :pdate)'
        );
        $stmt->execute([
            'unit'   => $unit,
            'btype'  => $billType,
            'bmonth' => $bMonth,
            'units'  => $units,
            'amt'    => $amount,
            'st'     => $status,
            'pdate'  => $paidDate,
        ]);
        $msg = ucfirst($unit) . " " . ucfirst($billType) . " bill saved for {$bMonth}.";
    }

    if ($action === 'mark_paid') {
        $billId = (int)($_POST['bill_id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE utility_bills SET paid_status = "paid", paid_date = CURDATE() WHERE id = :id');
        $stmt->execute(['id' => $billId]);
        $msg = 'Bill marked as paid.';
    }
}

$stmt = $pdo->prepare(
    'SELECT * FROM utility_bills
     WHERE billing_month = :month
     ORDER BY unit ASC, bill_type ASC'
);
$stmt->execute(['month' => $month]);
$bills = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Utility Bills (Electricity & Water)</h4>
    <div class="d-flex gap-2">
        <form method="GET" class="d-flex gap-1">
            <input type="month" name="month" value="<?= e($month) ?>" class="form-control form-control-sm">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
        </form>
        <a href="/garment-shop-erp/modules/finance/transactions.php" class="btn btn-outline-dark btn-sm">Transactions</a>
        <a href="/garment-shop-erp/modules/finance/dashboard.php" class="btn btn-dark btn-sm">Profit Dashboard</a>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm p-3 mb-4">
    <h6 class="fw-bold mb-3">Add Monthly Utility Bill</h6>
    <form method="POST" class="row g-2 align-items-end">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="add_bill">
        <div class="col-md-2">
            <label class="form-label small mb-1">Unit</label>
            <select name="unit" class="form-select form-select-sm">
                <option value="garment">Garment</option>
                <option value="shop">Shop</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Bill Type</label>
            <select name="bill_type" class="form-select form-select-sm">
                <option value="electricity">Electricity</option>
                <option value="water">Water (Shop)</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Billing Month</label>
            <input type="month" name="billing_month" value="<?= e($month) ?>" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Units (kWh / m³)</label>
            <input type="number" step="0.01" name="units_consumed" class="form-control form-control-sm" value="0">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Amount (LKR)</label>
            <input type="number" step="0.01" name="amount" class="form-control form-control-sm" min="0.01" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="paid_status" class="form-select form-select-sm">
                <option value="unpaid">Unpaid</option>
                <option value="paid">Paid</option>
            </select>
        </div>
        <div class="col-12 mt-2">
            <button type="submit" class="btn btn-dark btn-sm">Save Bill</button>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Month</th>
                    <th>Unit</th>
                    <th>Utility</th>
                    <th class="text-end">Units</th>
                    <th class="text-end">Amount (LKR)</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bills as $b): ?>
                <tr>
                    <td><?= e($b['billing_month']) ?></td>
                    <td class="fw-semibold"><?= e(ucfirst($b['unit'])) ?></td>
                    <td><?= e(ucfirst($b['bill_type'])) ?></td>
                    <td class="text-end"><?= number_format((float)$b['units_consumed'], 2) ?></td>
                    <td class="text-end fw-bold">LKR <?= number_format((float)$b['amount'], 2) ?></td>
                    <td class="text-center">
                        <span class="badge <?= $b['paid_status'] === 'paid' ? 'bg-success' : 'bg-warning text-dark' ?>">
                            <?= e(ucfirst($b['paid_status'])) ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <?php if ($b['paid_status'] === 'unpaid'): ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="mark_paid">
                                <input type="hidden" name="bill_id" value="<?= (int)$b['id'] ?>">
                                <button type="submit" class="btn btn-outline-success btn-sm py-0">Mark Paid</button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted"><?= e($b['paid_date']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>