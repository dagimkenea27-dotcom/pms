<?php
require_once 'config/db.php';

// Fetch sales with product details
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$product_name = $_GET['product_name'] ?? '';

$sql = "SELECT s.*, p.product_name, p.product_sku 
        FROM sales s 
        JOIN in_house_products p ON s.product_id = p.id 
        WHERE 1=1";
$params = [];

if ($start_date) {
    $sql .= " AND DATE(s.sale_date) >= ?";
    $params[] = $start_date;
}

if ($end_date) {
    $sql .= " AND DATE(s.sale_date) <= ?";
    $params[] = $end_date;
}

if ($product_name) {
    $sql .= " AND p.product_name LIKE ?";
    $params[] = "%$product_name%";
}

$sql .= " ORDER BY s.sale_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
    <h1>Sales History</h1>
    <a href="record_sale.php" class="btn btn-primary">Record New Sale</a>
</div>

<div class="card" style="margin-bottom: 1.5rem;">
    <form action="" method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; align-items: end;">
        <div class="form-group" style="margin-bottom: 0;">
            <label for="start_date">Start Date</label>
            <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="end_date">End Date</label>
            <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="product_name">Product Name</label>
            <input type="text" id="product_name" name="product_name" placeholder="Search product..." value="<?= htmlspecialchars($product_name) ?>">
        </div>
        <div style="display: flex; gap: 0.5rem;">
            <button type="submit" class="btn btn-primary" style="flex: 1;">Filter</button>
            <a href="sales.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Customer</th>
                    <th>Quantity</th>
                    <th>Total Price</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($sales) > 0): ?>
                    <?php foreach ($sales as $sale): ?>
                        <tr>
                            <td><?= date('M d, Y H:i', strtotime($sale['sale_date'])) ?></td>
                            <td><?= htmlspecialchars($sale['product_name']) ?></td>
                            <td><?= htmlspecialchars($sale['product_sku']) ?></td>
                            <td><?= htmlspecialchars($sale['customer_name']) ?></td>
                            <td><?= htmlspecialchars($sale['quantity']) ?></td>
                            <td>$<?= number_format($sale['total_price'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 2rem;">No sales recorded yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
