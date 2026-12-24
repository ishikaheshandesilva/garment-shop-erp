<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';
require_role(['admin', 'shop_cashier']);

$msg   = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'record_sale') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty       = max(1, (int)($_POST['qty'] ?? 0));
        $salePrice = (float)($_POST['unit_price'] ?? 0);
        $saleDate  = $_POST['sale_date'] ?? date('Y-m-d');

        $pdo->beginTransaction();
        try {
            $stmtP = $pdo->prepare('SELECT name, shop_stock, retail_price FROM products WHERE id = :id FOR UPDATE');
            $stmtP->execute(['id' => $productId]);
            $prod = $stmtP->fetch();

            if (!$prod) {
                throw new RuntimeException('Product not found.');
            }
            if ((int)$prod['shop_stock'] < $qty) {
                throw new RuntimeException('Insufficient shop stock for this sale.');
            }

            $finalUnitPrice = $salePrice > 0 ? $salePrice : (float)$prod['retail_price'];
            $totalAmount    = $finalUnitPrice * $qty;

            $upd = $pdo->prepare('UPDATE products SET shop_stock = shop_stock - :qty WHERE id = :id');
            $upd->execute(['qty' => $qty, 'id' => $productId]);

            $ins = $pdo->prepare(
                'INSERT INTO transactions (unit, type, category, sales_channel, amount, transaction_date, description, created_by)
                 VALUES ("shop", "income", "retail_sales", "shop_pos", :amt, :tdate, :desc, :uid)'
            );
            $ins->execute([
                'amt'   => $totalAmount,
                'tdate' => $saleDate,
                'desc'  => "POS Sale: {$qty} x {$prod['name']}",
                'uid'   => $_SESSION['user_id'] ?? null,
            ]);

            $pdo->commit();
            $msg = "Sale recorded: {$qty} x {$prod['name']} (LKR " . number_format($totalAmount, 2) . ").";
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }

    if ($action === 'add_external') {
        $sku      = strtoupper(trim($_POST['sku'] ?? ''));
        $name     = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? 'Accessories');
        $size     = $_POST['size'] ?? 'Free';
        $cost     = (float)($_POST['cost'] ?? 0);
        $price    = (float)($_POST['retail_price'] ?? 0);
        $qty      = max(0, (int)($_POST['qty'] ?? 0));

        $stmt = $pdo->prepare(
            'INSERT INTO products (sku, name, category, size, source_type, production_cost, retail_price, garment_stock, shop_stock)
             VALUES (:sku, :name, :cat, :size, "external_supplier", :cost, :price, 0, :qty)'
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
        $msg = 'External supplier product added to shop inventory.';
    }
}

$products = $pdo->query(
    'SELECT * FROM products ORDER BY source_type, category, name'
)->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Shop POS Sales & Inventory</h4>
    <a href="/garment-shop-erp/modules/shop/workers.php" class="btn btn-outline-dark btn-sm">Shop Workers & O/T</a>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= e($msg) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger py-2"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3">Record Daily POS Sale</h6>
            <form method="POST" class="row g-2">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="record_sale">
                <div class="col-12">
                    <select name="product_id" class="form-select form-select-sm" required>
                        <option value="">-- Select Product in Shop --</option>
                        <?php foreach ($products as $p): if ((int)$p['shop_stock'] > 0): ?>
                            <option value="<?= (int)$p['id'] ?>">
                                <?= e($p['sku']) ?> — <?= e($p['name']) ?> (<?= e($p['size']) ?>) | Stock: <?= (int)$p['shop_stock'] ?> | LKR <?= number_format((float)$p['retail_price'], 2) ?>
                            </option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="number" name="qty" class="form-control form-control-sm" placeholder="Qty Sold" min="1" value="1" required>
                </div>
                <div class="col-md-4">
                    <input type="number" step="0.01" name="unit_price" class="form-control form-control-sm" placeholder="Override Price">
                </div>
                <div class="col-md-4">
                    <input type="date" name="sale_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-success btn-sm w-100">Complete Sale</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3">Add External Supplier Item (Optional)</h6>
            <form method="POST" class="row g-2">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="add_external">
                <div class="col-md-4">
                    <input type="text" name="sku" class="form-control form-control-sm" placeholder="SKU" required>
                </div>
                <div class="col-md-5">
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Product Name" required>
                </div>
                <div class="col-md-3">
                    <input type="text" name="category" class="form-control form-control-sm" placeholder="Category" value="External">
                </div>
                <div class="col-md-3">
                    <select name="size" class="form-select form-select-sm">
                        <option value="Free">Free</option>
                        <option value="S">S</option>
                        <option value="M">M</option>
                        <option value="L">L</option>
                        <option value="XL">XL</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="number" step="0.01" name="cost" class="form-control form-control-sm" placeholder="Buy Cost" required>
                </div>
                <div class="col-md-3">
                    <input type="number" step="0.01" name="retail_price" class="form-control form-control-sm" placeholder="Sell Price" required>
                </div>
                <div class="col-md-3">
                    <input type="number" name="qty" class="form-control form-control-sm" placeholder="Qty" min="0" value="0" required>
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-dark btn-sm w-100">Add External Stock</button>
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
                    <th>Source</th>
                    <th>Name</th>
                    <th>Size</th>
                    <th class="text-end">Retail Price</th>
                    <th class="text-center">Shop Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td class="fw-semibold"><?= e($p['sku']) ?></td>
                    <td>
                        <span class="badge <?= $p['source_type'] === 'in_house_garment' ? 'bg-dark' : 'bg-info text-dark' ?>">
                            <?= $p['source_type'] === 'in_house_garment' ? 'Garment' : 'External' ?>
                        </span>
                    </td>
                    <td><?= e($p['name']) ?></td>
                    <td><?= e($p['size']) ?></td>
                    <td class="text-end">LKR <?= number_format((float)$p['retail_price'], 2) ?></td>
                    <td class="text-center fw-bold <?= (int)$p['shop_stock'] <= 3 ? 'text-danger' : 'text-success' ?>">
                        <?= (int)$p['shop_stock'] ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>