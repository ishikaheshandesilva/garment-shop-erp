<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/auth_guard.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garment & Shop ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/garment-shop-erp/modules/finance/dashboard.php">Garment & Shop ERP</a>
        <div class="navbar-nav me-auto">
            <a class="nav-link" href="/garment-shop-erp/modules/finance/dashboard.php">Dashboard</a>
            <a class="nav-link" href="/garment-shop-erp/modules/garment/production.php">Garment</a>
            <a class="nav-link" href="/garment-shop-erp/modules/shop/pos_sales.php">Shop</a>
            <a class="nav-link" href="/garment-shop-erp/modules/finance/bills.php">Bills & Finance</a>
        </div>
        <span class="navbar-text text-white me-3 small">
            <?= e($_SESSION['username']) ?> (<?= e($_SESSION['role']) ?>)
        </span>
        <a href="/garment-shop-erp/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
</nav>
<div class="container"></div>