<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <span class="text-muted small">Garment Net Profit</span>
            <h3 class="fw-bold mb-0">LKR 0.00</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <span class="text-muted small">Shop Net Profit</span>
            <h3 class="fw-bold mb-0">LKR 0.00</h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-dark text-white">
            <span class="text-white-50 small">Combined Net Profit</span>
            <h3 class="fw-bold mb-0">LKR 0.00</h3>
        </div>
    </div>
</div>
<div class="alert alert-info">Wave 1 Foundation Active. Ready for Wave 2 (Garment Module).</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>