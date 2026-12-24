<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';
require_role(['admin', 'garment_manager']);

$msg   = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $productId = (int)($_POST['product_id'] ?? 0);
    $qty       = max(1, (int)($_POST['quantity'] ?? 0));
    $notes     = trim($_POST['notes'] ?? '');

    $pdo->beginTransaction();
    try {
        $stmtProd = $pdo->prepare('SELECT production_cost, garment_stock, name FROM products WHERE id = :id FOR UPDATE');
        $stmtProd->execute(['id' => $productId]);
        $product = $stmtProd->fetch();

        if (!$product) {
            throw new RuntimeException('Selected product not found.');
        }
        if ((int)$product['garment_stock'] < $qty) {
            throw new RuntimeException('Insufficient factory stock for this transfer.');
        }

        // 1. Deduct from Garment Stock
        $updGarment = $pdo->prepare('UPDATE products SET garment_stock = garment_stock - :qty WHERE id = :id');
        $updGarment->execute(['qty' => $qty, 'id' => $productId]);

        // 2. Add to Shop Stock
        $updShop = $pdo->prepare('UPDATE products SET shop_stock = shop_stock + :qty WHERE id = :id');
        $updShop->execute(['qty' => $qty, 'id' => $productId]);

        // 3. Log Transfer
        $insTransfer = $pdo->prepare(
            'INSERT INTO stock_transfers (product_id, quantity, unit_transfer_cost, notes)
             VALUES (:pid, :qty, :cost, :notes)'
        );
        $insTransfer->execute([
            'pid'   => $productId,
            'qty'   => $qty,
            'cost'  => (float)$product['production_cost'],
            'notes' => $notes,
        ]);

        $pdo->commit();
        $msg = "Transferred {$qty} units of {$product['name']} to the Shop.";
    } catch (Throwable $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

$products = $pdo->query(
    'SELECT id, sku, name, size, garment_stock, shop_stock, production_cost
     FROM products
     WHERE source_type = "in_house_garment"
     ORDER BY name, size'
)->fetchAll();

$transfers = $pdo->query(
    'SELECT t.id, t.quantity, t.unit_transfer_cost, t.transfer_date, t.notes, p.sku, p.name, p.size
     FROM stock_transfers t
     JOIN products p ON t.product_id = p.id
     ORDER BY t.transfer_date DESC
     LIMIT 25'
)->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Stock Transfer (Garment &rarr; Shop)</h4>
    <div>
        <a href="/garment-shop-erp/modules/garment/production.php" class="btn btn-outline-dark btn-sm">Production</a>
        <a href="/garment-shop-erp/modules/shop/pos_sales.php" class="btn btn-dark btn-sm">Shop POS</a>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger py-2"><?= e($error) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm p-3 mb-4">
    <h6 class="fw-bold mb-3">Move Finished Stock to Retail Shop</h6>
    <form method="POST" class="row g-2 align-items-end">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <div class="col-md-5">
            <label class="form-label small mb-1">Garment Item</label>
            <select name="product_id" class="form-select form-select-sm" required>
                <option value="">-- Select Item --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int)$p['id'] ?>">
                        <?= e($p['sku']) ?> — <?= e($p['name']) ?> (<?= e($p['size']) ?>) | Factory: <?= (int)$p['garment_stock'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Quantity</label>
            <input type="number" name="quantity" class="form-control form-control-sm" min="1" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Notes (Optional)</label>
            <input type="text" name="notes" class="form-control form-control-sm" placeholder="e.g. Weekend restock">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark btn-sm w-100">Transfer Stock</button>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold small">Recent Transfers</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>SKU</th>
                    <th>Item</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Unit Cost</th>
                    <th class="text-end">Transfer Value</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transfers as $t): ?>
                <tr>
                    <td><?= e($t['transfer_date']) ?></td>
                    <td class="fw-semibold"><?= e($t['sku']) ?></td>
                    <td><?= e($t['name']) ?> (<?= e($t['size']) ?>)</td>
                    <td class="text-center fw-bold text-primary"><?= (int)$t['quantity'] ?></td>
                    <td class="text-end">LKR <?= number_format((float)$t['unit_transfer_cost'], 2) ?></td>
                    <td class="text-end">LKR <?= number_format((float)$t['unit_transfer_cost'] * (int)$t['quantity'], 2) ?></td>
                    <td class="text-muted"><?= e($t['notes']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>