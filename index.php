<?php
require_once 'config/db.php';
include 'includes/header.php';

// Fetch Metrics
// 1. Total Products
$stmt = $pdo->query("SELECT COUNT(*) FROM in_house_products");
$total_products = $stmt->fetchColumn();

// 2. Low Stock (less than 10)
$stmt = $pdo->query("SELECT COUNT(*) FROM in_house_products WHERE sl < 10");
$low_stock_count = $stmt->fetchColumn();

// 3. Total Sales (All time)
$stmt = $pdo->query("SELECT SUM(total_price) FROM sales");
$total_sales = $stmt->fetchColumn() ?: 0;

// 4. Recent Sales (Last 5)
$stmt = $pdo->query("SELECT s.*, p.product_name FROM sales s JOIN in_house_products p ON s.product_id = p.id ORDER BY s.sale_date DESC LIMIT 5");
$recent_sales = $stmt->fetchAll();

// 5. Low Stock Items (for list)
$stmt = $pdo->query("SELECT * FROM in_house_products WHERE sl < 10 LIMIT 5");
$low_stock_items = $stmt->fetchAll();
?>

<div style="margin-bottom: 2rem;">
    <h1>Dashboard</h1>
    <p style="color: var(--secondary-color);">Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>!</p>
</div>

<!-- Metrics Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
    <div class="card" style="border-left: 4px solid var(--primary-color);">
        <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Total Products</h3>
        <p style="font-size: 2rem; font-weight: 700; color: var(--text-color);"><?= $total_products ?></p>
    </div>
    
    <div class="card" style="border-left: 4px solid var(--danger-color);">
        <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Low Stock Items</h3>
        <p style="font-size: 2rem; font-weight: 700; color: var(--danger-color);"><?= $low_stock_count ?></p>
    </div>

    <div class="card" style="border-left: 4px solid var(--success-color);">
        <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Total Sales</h3>
        <p style="font-size: 2rem; font-weight: 700; color: var(--success-color);">$<?= number_format($total_sales, 2) ?></p>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
    <!-- Recent Sales -->
    <div class="card">
        <div class="d-flex justify-content-between align-items-center mb-4" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3>Recent Sales</h3>
            <a href="sales.php" style="color: var(--primary-color); font-size: 0.875rem;">View All</a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Date</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_sales as $sale): ?>
                    <tr>
                        <td><?= htmlspecialchars($sale['product_name']) ?></td>
                        <td><?= date('M d', strtotime($sale['sale_date'])) ?></td>
                        <td>$<?= number_format($sale['total_price'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Low Stock Alerts -->
    <div class="card">
        <div class="d-flex justify-content-between align-items-center mb-4" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3>Low Stock Alerts</h3>
            <a href="products.php" style="color: var(--primary-color); font-size: 0.875rem;">View All</a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Stock</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($low_stock_items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td style="color: var(--danger-color); font-weight: 600;"><?= $item['sl'] ?></td>
                        <td><a href="edit_product.php?id=<?= $item['id'] ?>" class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">Restock</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
