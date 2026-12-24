<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';
require_role(['admin', 'shop_cashier']);

$msg   = '';
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_worker') {
        $stmt = $pdo->prepare(
            'INSERT INTO workers (name, unit, position, pay_type, base_rate, ot_hourly_rate, status, joined_date)
             VALUES (:name, "shop", :pos, :pay_type, :base, :ot, "active", :joined)'
        );
        $stmt->execute([
            'name'     => trim($_POST['name'] ?? ''),
            'pos'      => trim($_POST['position'] ?? 'Sales Staff'),
            'pay_type' => $_POST['pay_type'] ?? 'monthly',
            'base'     => (float)($_POST['base_rate'] ?? 0),
            'ot'       => (float)($_POST['ot_hourly_rate'] ?? 0),
            'joined'   => $_POST['joined_date'] ?? date('Y-m-d'),
        ]);
        $msg = 'Shop staff member added.';
    }

    if ($action === 'log_attendance') {
        $stmt = $pdo->prepare(
            'INSERT INTO attendance_logs (worker_id, work_date, status, regular_hours, ot_hours, pieces_completed)
             VALUES (:wid, :wdate, :st, :reg, :ot, 0)'
        );
        $stmt->execute([
            'wid'   => (int)($_POST['worker_id'] ?? 0),
            'wdate' => $_POST['work_date'] ?? date('Y-m-d'),
            'st'    => $_POST['status'] ?? 'present',
            'reg'   => (float)($_POST['regular_hours'] ?? 0),
            'ot'    => (float)($_POST['ot_hours'] ?? 0),
        ]);
        $msg = 'Shop shift, off day, and O/T logged.';
    }
}

$stmt = $pdo->prepare(
    'SELECT w.*,
        COALESCE(SUM(CASE WHEN a.status = "present" THEN 1 ELSE 0 END), 0) AS days_present,
        COALESCE(SUM(CASE WHEN a.status = "off" THEN 1 ELSE 0 END), 0) AS off_days,
        COALESCE(SUM(CASE WHEN a.status = "unpaid_leave" THEN 1 ELSE 0 END), 0) AS unpaid_leaves,
        COALESCE(SUM(a.regular_hours), 0) AS total_reg_hours,
        COALESCE(SUM(a.ot_hours), 0) AS total_ot_hours
     FROM workers w
     LEFT JOIN attendance_logs a
       ON w.id = a.worker_id AND DATE_FORMAT(a.work_date, "%Y-%m") = :month
     WHERE w.unit = "shop"
     GROUP BY w.id
     ORDER BY w.status ASC, w.name ASC'
);
$stmt->execute(['month' => $month]);
$workers = $stmt->fetchAll();

function calculate_shop_pay(array $w): float {
    $base  = (float)$w['base_rate'];
    $otPay = (float)$w['total_ot_hours'] * (float)$w['ot_hourly_rate'];
    return match ($w['pay_type']) {
        'daily'   => ($base * (int)$w['days_present']) + $otPay,
        'monthly' => max(0.0, $base - (($base / 26) * (int)$w['unpaid_leaves'])) + $otPay,
        default   => 0.0,
    };
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Shop Workers (Fees, Hours, Off & O/T)</h4>
    <div class="d-flex gap-2">
        <form method="GET" class="d-flex gap-1">
            <input type="month" name="month" value="<?= e($month) ?>" class="form-control form-control-sm">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
        </form>
        <a href="/garment-shop-erp/modules/shop/pos_sales.php" class="btn btn-outline-dark btn-sm">Shop POS</a>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3">Add Shop Staff</h6>
            <form method="POST" class="row g-2">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="add_worker">
                <div class="col-md-6">
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Staff Name" required>
                </div>
                <div class="col-md-6">
                    <input type="text" name="position" class="form-control form-control-sm" placeholder="Role (e.g. Cashier)" required>
                </div>
                <div class="col-md-4">
                    <select name="pay_type" class="form-select form-select-sm">
                        <option value="monthly">Monthly Fee</option>
                        <option value="daily">Daily Fee</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="number" step="0.01" name="base_rate" class="form-control form-control-sm" placeholder="Base Fee (LKR)" required>
                </div>
                <div class="col-md-4">
                    <input type="number" step="0.01" name="ot_hourly_rate" class="form-control form-control-sm" placeholder="O/T Rate / Hr" required>
                </div>
                <div class="col-md-6">
                    <input type="date" name="joined_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-6">
                    <button type="submit" class="btn btn-dark btn-sm w-100">Add Shop Staff</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3">Log Shift Hours, Off & O/T</h6>
            <form method="POST" class="row g-2">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="log_attendance">
                <div class="col-md-6">
                    <select name="worker_id" class="form-select form-select-sm" required>
                        <option value="">-- Select Shop Staff --</option>
                        <?php foreach ($workers as $w): if ($w['status'] === 'active'): ?>
                            <option value="<?= (int)$w['id'] ?>"><?= e($w['name']) ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <input type="date" name="work_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select form-select-sm">
                        <option value="present">Present</option>
                        <option value="off">Weekly Off</option>
                        <option value="paid_leave">Paid Leave</option>
                        <option value="unpaid_leave">Unpaid Leave</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="number" step="0.5" name="regular_hours" class="form-control form-control-sm" value="8">
                </div>
                <div class="col-md-4">
                    <input type="number" step="0.5" name="ot_hours" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-success btn-sm w-100">Record Shift</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Role</th>
                    <th>Fee Type</th>
                    <th class="text-center">Present / Off</th>
                    <th class="text-center">Reg / O/T Hrs</th>
                    <th class="text-end">Calculated Pay (<?= e($month) ?>)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($workers as $w): ?>
                <tr>
                    <td class="fw-semibold"><?= e($w['name']) ?></td>
                    <td><?= e($w['position']) ?></td>
                    <td><?= e(ucfirst($w['pay_type'])) ?> (<?= number_format((float)$w['base_rate'], 2) ?>)</td>
                    <td class="text-center"><?= (int)$w['days_present'] ?>d / <?= (int)$w['off_days'] ?> off</td>
                    <td class="text-center"><?= (float)$w['total_reg_hours'] ?>h / <span class="text-danger fw-bold"><?= (float)$w['total_ot_hours'] ?>h O/T</span></td>
                    <td class="text-end fw-bold text-success">LKR <?= number_format(calculate_shop_pay($w), 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>