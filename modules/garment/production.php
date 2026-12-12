<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';
require_role(['admin', 'garment_manager']);

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_product') {
        $sku      = strtoupper(trim($_POST['sku'] ?? ''));
        $name     = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $size     = $_POST['size'] ?? 'Free';
        $cost     = (float)($_POST['production_cost'] ?? 0);
        $price    = (float)($_POST['retail_price'] ?? 0);
        $qty      = max(0, (int)($_POST['initial_qty'] ?? 0));

        $stmt = $pdo->prepare(
            'INSERT INTO products (sku, name, category, size, source_type, production_cost, retail_price, garment_stock)
             VALUES (:sku, :name, :cat, :size, "in_house_garment", :cost, :price, :qty)'
        );
        $stmt->execute([
            'sku'   => $sku,
            'name'  => $name,
            'cat'   => $category,
            'size'  => $size,
            'cost'  => $cost,
            'price' => $price,
            'qty'   => $qty,
        ]);
        $msg = 'New ladies\' garment item added to factory catalog.';
    }

    if ($action === 'log_batch') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $batchQty  = max(1, (int)($_POST['batch_qty'] ?? 0));

        $stmt = $pdo->prepare('UPDATE products SET garment_stock = garment_stock + :qty WHERE id = :id');
        $stmt->execute(['qty' => $batchQty, 'id' => $productId]);
        $msg = "Added {$batchQty} finished pieces to Garment Stock.";
    }
}

$products = $pdo->query(
    'SELECT * FROM products WHERE source_type = "in_house_garment" ORDER BY category, name, size'
)->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Garment Production & Stock</h4>
    <div>
        <a href="/garment-shop-erp/modules/garment/workers.php" class="btn btn-outline-dark btn-sm">Workers & O/T</a>
        <a href="/garment-shop-erp/modules/garment/transfer.php" class="btn btn-dark btn-sm">Transfer to Shop</a>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3">Add New Ladies' Garment SKU</h6>
            <form method="POST" class="row g-2">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="add_product">
                <div class="col-md-4">
                    <input type="text" name="sku" class="form-control form-control-sm" placeholder="SKU (e.g. EP-BLK-M)" required>
                </div>
                <div class="col-md-5">
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Item Name (e.g. Elephant Pants)" required>
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select form-select-sm" required>
                        <option value="Trousers/Pants">Trousers/Pants</option>
                        <option value="Tops/Blouses">Tops/Blouses</option>
                        <option value="Dresses">Dresses</option>
                        <option value="Skirts">Skirts</option>
                        <option value="Office Wear">Office Wear</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="size" class="form-select form-select-sm">
                        <option value="Free">Free Size</option>
                        <option value="XS">XS</option>
                        <option value="S">S</option>
                        <option value="M">M</option>
                        <option value="L">L</option>
                        <option value="XL">XL</option>
                        <option value="XXL">XXL</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="number" step="0.01" name="production_cost" class="form-control form-control-sm" placeholder="Prod. Cost (LKR)" required>
                </div>
                <div class="col-md-3">
                    <input type="number" step="0.01" name="retail_price" class="form-control form-control-sm" placeholder="Retail Price (LKR)" required>
                </div>
                <div class="col-md-3">
                    <input type="number" name="initial_qty" class="form-control form-control-sm" placeholder="Initial Qty" value="0" min="0" required>
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-dark btn-sm">Save Garment Item</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card border-0 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3">Log Completed Sewing Batch</h6>
            <form method="POST" class="row g-2">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="log_batch">
                <div class="col-12">
                    <select name="product_id" class="form-select form-select-sm" required>
                        <option value="">-- Select Garment Item --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int)$p['id'] ?>">
                                <?= e($p['sku']) ?> — <?= e($p['name']) ?> (<?= e($p['size']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <input type="number" name="batch_qty" class="form-control form-control-sm" placeholder="Finished Pieces Produced" min="1" required>
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-success btn-sm">Add Batch to Factory Stock</button>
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
                    <th>SKU</th>
                    <th>Category</th>
                    <th>Garment Name</th>
                    <th>Size</th>
                    <th class="text-end">Unit Cost</th>
                    <th class="text-end">Retail Price</th>
                    <th class="text-center">Factory Stock</th>
                    <th class="text-center">Shop Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td class="fw-semibold"><?= e($p['sku']) ?></td>
                    <td><?= e($p['category']) ?></td>
                    <td><?= e($p['name']) ?></td>
                    <td><span class="badge bg-secondary"><?= e($p['size']) ?></span></td>
                    <td class="text-end">LKR <?= number_format((float)$p['production_cost'], 2) ?></td>
                    <td class="text-end">LKR <?= number_format((float)$p['retail_price'], 2) ?></td>
                    <td class="text-center fw-bold text-primary"><?= (int)$p['garment_stock'] ?></td>
                    <td class="text-center text-muted"><?= (int)$p['shop_stock'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>