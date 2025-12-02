<?php
require_once 'config/db.php';

// Fetch Metrics
// 1. Total Products
$stmt = $pdo->query("SELECT COUNT(*) FROM in_house_products");
$total_products = $stmt->fetchColumn();

// 2. Low Stock (less than 10)
$stmt = $pdo->query("SELECT COUNT(*) FROM in_house_products WHERE stock_quantity < 10");
$low_stock_count = $stmt->fetchColumn();

// 3. Total Sales (All time)
$stmt = $pdo->query("SELECT SUM(total_price) FROM sales");
$total_sales = $stmt->fetchColumn() ?: 0;

// 4. Recent Sales (Last 5)
$stmt = $pdo->query("SELECT s.*, p.product_name FROM sales s JOIN in_house_products p ON s.product_id = p.id ORDER BY s.sale_date DESC LIMIT 5");
$recent_sales = $stmt->fetchAll();

// 5. Low Stock Items (for list)
$stmt = $pdo->query("SELECT * FROM in_house_products WHERE stock_quantity < 10 LIMIT 5");
$low_stock_items = $stmt->fetchAll();

// 6. Sales data for chart (last 7 days)
$stmt = $pdo->query("
    SELECT 
        DATE(sale_date) as date,
        SUM(total_price) as daily_total
    FROM sales 
    WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(sale_date)
    ORDER BY date ASC
");
$sales_data = $stmt->fetchAll();

// 7. Category distribution for chart
$stmt = $pdo->query("
    SELECT 
        category_name,
        COUNT(*) as product_count
    FROM in_house_products
    WHERE category_name IS NOT NULL
    GROUP BY category_name
    ORDER BY product_count DESC
    LIMIT 5
");
$category_data = $stmt->fetchAll();

// Prepare data for charts
$sales_dates = [];
$sales_totals = [];
foreach ($sales_data as $data) {
    $sales_dates[] = $data['date'];
    $sales_totals[] = (float)$data['daily_total'];
}

$category_names = [];
$category_counts = [];
foreach ($category_data as $data) {
    $category_names[] = $data['category_name'];
    $category_counts[] = (int)$data['product_count'];
}

// Ensure we have data for all 7 days even if no sales
$full_sales_dates = [];
$full_sales_totals = [];
$today = new DateTime();
for ($i = 6; $i >= 0; $i--) {
    $date = clone $today;
    $date->modify("-{$i} days");
    $date_str = $date->format('Y-m-d');
    $full_sales_dates[] = $date_str;
    
    $found = false;
    foreach ($sales_data as $data) {
        if ($data['date'] == $date_str) {
            $full_sales_totals[] = (float)$data['daily_total'];
            $found = true;
            break;
        }
    }
    if (!$found) {
        $full_sales_totals[] = 0;
    }
}

include 'includes/header.php';
?>
<div style="margin-bottom: 2rem;">
    <h1>Dashboard</h1>
    <p style="color: var(--secondary-color);">Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>!</p>
</div>

<!-- Metrics Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
    <div class="card" style="border-left: 4px solid var(--primary-color);">
        <div class="card-body">
            <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Total Products</h3>
            <p style="font-size: 2rem; font-weight: 700; color: var(--text-color);"><?= $total_products ?></p>
        </div>
    </div>
    
    <div class="card" style="border-left: 4px solid var(--danger-color);">
        <div class="card-body">
            <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Low Stock Items</h3>
            <p style="font-size: 2rem; font-weight: 700; color: var(--danger-color);"><?= $low_stock_count ?></p>
        </div>
    </div>

    <div class="card" style="border-left: 4px solid var(--success-color);">
        <div class="card-body">
            <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Total Sales</h3>
            <p style="font-size: 2rem; font-weight: 700; color: var(--success-color);"><?= number_format($total_sales, 2) ?> ETB</p>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
    <!-- Sales Trend Chart -->
    <div class="card">
        <div class="card-header">
            <h3>Sales Trend (Last 7 Days)</h3>
        </div>
        <div class="card-body">
            <canvas id="salesChart" height="300"></canvas>
        </div>
    </div>
    
    <!-- Category Distribution Chart -->
    <div class="card">
        <div class="card-header">
            <h3>Products by Category</h3>
        </div>
        <div class="card-body">
            <canvas id="categoryChart" height="300"></canvas>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
    <!-- Recent Sales -->
    <div class="card">
        <div class="card-header">
            <h3>Recent Sales</h3>
            <a href="sales.php" style="color: var(--primary-color); font-size: 0.875rem;">View All</a>
        </div>
        <div class="card-body">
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
                            <td><?= number_format($sale['total_price'], 2) ?> ETB</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Low Stock Alerts -->
    <div class="card">
        <div class="card-header">
            <h3>Low Stock Alerts</h3>
            <a href="products.php" style="color: var(--primary-color); font-size: 0.875rem;">View All</a>
        </div>
        <div class="card-body">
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
                            <td style="color: var(--danger-color); font-weight: 600;"><?= $item['stock_quantity'] ?></td>
                            <td><a href="edit_product.php?id=<?= $item['id'] ?>" class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;">Restock</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sales Chart
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($full_sales_dates) ?>,
            datasets: [{
                label: 'Daily Sales (ETB)',
                data: <?= json_encode($full_sales_totals) ?>,
                borderColor: 'rgb(37, 99, 235)',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'ETB ' + Number(value).toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Category Chart
    const categoryNames = <?= json_encode($category_names) ?>;
    const categoryCounts = <?= json_encode($category_counts) ?>;
    
    // Only create chart if we have data
    if (categoryNames.length > 0 && categoryCounts.length > 0) {
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryChart = new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: categoryNames,
                datasets: [{
                    data: categoryCounts,
                    backgroundColor: [
                        'rgb(37, 99, 235)',
                        'rgb(34, 197, 94)',
                        'rgb(239, 68, 68)',
                        'rgb(245, 158, 11)',
                        'rgb(139, 92, 246)'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>