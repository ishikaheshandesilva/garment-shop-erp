<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

// 1. Income & Expenses by Unit
$stmtTx = $pdo->prepare(
    'SELECT unit, type, COALESCE(SUM(amount), 0) AS total
     FROM transactions
     WHERE DATE_FORMAT(transaction_date, "%Y-%m") = :month
     GROUP BY unit, type'
);
$stmtTx->execute(['month' => $month]);
$txSummary = ['garment' => ['income' => 0.0, 'expense' => 0.0], 'shop' => ['income' => 0.0, 'expense' => 0.0], 'shared' => ['income' => 0.0, 'expense' => 0.0]];
foreach ($stmtTx->fetchAll() as $row) {
    $txSummary[$row['unit']][$row['type']] = (float)$row['total'];
}

// 2. Utility Bills by Unit
$stmtBills = $pdo->prepare(
    'SELECT unit, COALESCE(SUM(amount), 0) AS total
     FROM utility_bills
     WHERE billing_month = :month
     GROUP BY unit'
);
$stmtBills->execute(['month' => $month]);
$billSummary = ['garment' => 0.0, 'shop' => 0.0];
foreach ($stmtBills->fetchAll() as $row) {
    $billSummary[$row['unit']] = (float)$row['total'];
}

// 3. Sales Channel Breakdown
$stmtChan = $pdo->prepare(
    'SELECT sales_channel, COALESCE(SUM(amount), 0) AS total
     FROM transactions
     WHERE type = "income" AND DATE_FORMAT(transaction_date, "%Y-%m") = :month
     GROUP BY sales_channel
     ORDER BY total DESC'
);
$stmtChan->execute(['month' => $month]);
$channels = $stmtChan->fetchAll();

$garmentProfit  = $txSummary['garment']['income'] - ($txSummary['garment']['expense'] + $billSummary['garment']);
$shopProfit     = $txSummary['shop']['income'] - ($txSummary['shop']['expense'] + $billSummary['shop']);
$combinedProfit = ($txSummary['garment']['income'] + $txSummary['shop']['income'] + $txSummary['shared']['income'])
                - ($txSummary['garment']['expense'] + $txSummary['shop']['expense'] + $txSummary['shared']['expense'] + $billSummary['garment'] + $billSummary['shop']);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Executive Profit Dashboard</h4>
    <form method="GET" class="d-flex gap-1">
        <input type="month" name="month" value="<?= e($month) ?>" class="form-control form-control-sm">
        <button type="submit" class="btn btn-dark btn-sm">View Month</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <span class="text-muted small">Garment Net Profit (<?= e($month) ?>)</span>
            <h3 class="fw-bold mb-1 <?= $garmentProfit >= 0 ? 'text-success' : 'text-danger' ?>">
                LKR <?= number_format($garmentProfit, 2) ?>
            </h3>
            <div class="small text-muted">
                Income: <?= number_format($txSummary['garment']['income'], 2) ?> |
                Bills: <?= number_format($billSummary['garment'], 2) ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <span class="text-muted small">Shop Net Profit (<?= e($month) ?>)</span>
            <h3 class="fw-bold mb-1 <?= $shopProfit >= 0 ? 'text-success' : 'text-danger' ?>">
                LKR <?= number_format($shopProfit, 2) ?>
            </h3>
            <div class="small text-muted">
                Income: <?= number_format($txSummary['shop']['income'], 2) ?> |
                Bills: <?= number_format($billSummary['shop'], 2) ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-dark text-white">
            <span class="text-white-50 small">Combined Business Profit</span>
            <h3 class="fw-bold mb-1">LKR <?= number_format($combinedProfit, 2) ?></h3>
            <div class="small text-white-50">All units & utility bills included</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold small">Revenue by Sales Channel (<?= e($month) ?>)</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Channel</th>
                    <th class="text-end">Total Revenue (LKR)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($channels)): ?>
                    <tr><td colspan="2" class="text-center text-muted py-3">No income recorded for this month yet.</td></tr>
                <?php else: foreach ($channels as $c): ?>
                    <tr>
                        <td class="fw-semibold"><?= e(ucwords(str_replace('_', ' ', $c['sales_channel']))) ?></td>
                        <td class="text-end text-success fw-bold">LKR <?= number_format((float)$c['total'], 2) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>