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

// Get sales summary
$total_sales_stmt = $pdo->query("SELECT COUNT(*) FROM sales");
$total_transactions = $total_sales_stmt->fetchColumn();

$total_revenue_stmt = $pdo->query("SELECT SUM(total_price) FROM sales");
$total_revenue = $total_revenue_stmt->fetchColumn() ?: 0;

$avg_transaction_stmt = $pdo->query("SELECT AVG(total_price) FROM sales");
$avg_transaction = $avg_transaction_stmt->fetchColumn() ?: 0;

// Get sales data for chart (grouped by date)
$chart_sql = "SELECT DATE(sale_date) as date, SUM(total_price) as daily_total 
              FROM sales 
              WHERE 1=1";
$chart_params = [];

if ($start_date) {
    $chart_sql .= " AND DATE(sale_date) >= ?";
    $chart_params[] = $start_date;
}

if ($end_date) {
    $chart_sql .= " AND DATE(sale_date) <= ?";
    $chart_params[] = $end_date;
}

$chart_sql .= " GROUP BY DATE(sale_date) ORDER BY date ASC";

$chart_stmt = $pdo->prepare($chart_sql);
$chart_stmt->execute($chart_params);
$sales_chart_data = $chart_stmt->fetchAll();

// Prepare chart data
$chart_dates = [];
$chart_revenues = [];
foreach ($sales_chart_data as $data) {
    $chart_dates[] = $data['date'];
    $chart_revenues[] = (float)$data['daily_total'];
}

// Top selling products
$top_products_stmt = $pdo->query("
    SELECT p.product_name, SUM(s.quantity) as total_quantity, SUM(s.total_price) as total_revenue
    FROM sales s
    JOIN in_house_products p ON s.product_id = p.id
    GROUP BY s.product_id, p.product_name
    ORDER BY total_revenue DESC
    LIMIT 5
");
$top_products = $top_products_stmt->fetchAll();

// Generate full date range for chart if filtering by date
$full_chart_dates = $chart_dates;
$full_chart_revenues = $chart_revenues;

if ($start_date && $end_date) {
    $full_chart_dates = [];
    $full_chart_revenues = [];
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $end->modify('+1 day'); // Include end date
    
    $interval = DateInterval::createFromDateString('1 day');
    $period = new DatePeriod($start, $interval, $end);
    
    foreach ($period as $date) {
        $date_str = $date->format('Y-m-d');
        $full_chart_dates[] = $date_str;
        
        $found = false;
        foreach ($sales_chart_data as $data) {
            if ($data['date'] == $date_str) {
                $full_chart_revenues[] = (float)$data['daily_total'];
                $found = true;
                break;
            }
        }
        if (!$found) {
            $full_chart_revenues[] = 0;
        }
    }
}

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
    <h1>Sales History</h1>
    <a href="record_sale.php" class="btn btn-primary">Record New Sale</a>
</div>

<!-- Summary Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="card" style="border-left: 4px solid var(--primary-color);">
        <div class="card-body">
            <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Total Transactions</h3>
            <p style="font-size: 1.5rem; font-weight: 700; color: var(--text-color); margin: 0;"><?= $total_transactions ?></p>
        </div>
    </div>
    
    <div class="card" style="border-left: 4px solid var(--success-color);">
        <div class="card-body">
            <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Total Revenue</h3>
            <p style="font-size: 1.5rem; font-weight: 700; color: var(--success-color); margin: 0;"><?= number_format($total_revenue, 2) ?> ETB</p>
        </div>
    </div>
    
    <div class="card" style="border-left: 4px solid var(--warning-color);">
        <div class="card-body">
            <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Avg. Transaction</h3>
            <p style="font-size: 1.5rem; font-weight: 700; color: var(--warning-color); margin: 0;"><?= number_format($avg_transaction, 2) ?> ETB</p>
        </div>
    </div>
</div>

<!-- Sales Chart -->
<div class="card mb-4">
    <div class="card-header">
        <h3>Revenue Trend</h3>
    </div>
    <div class="card-body">
        <canvas id="revenueChart" height="300"></canvas>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
    <!-- Top Selling Products -->
    <div class="card">
        <div class="card-header">
            <h3>Top Selling Products</h3>
        </div>
        <div class="card-body">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($top_products) > 0): ?>
                        <?php foreach ($top_products as $product): ?>
                            <tr>
                                <td><?= htmlspecialchars($product['product_name']) ?></td>
                                <td><?= $product['total_quantity'] ?></td>
                                <td><?= number_format($product['total_revenue'], 2) ?> ETB</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; padding: 1rem;">No sales data available.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Filter Form -->
    <div class="card">
        <div class="card-header">
            <h3>Filter Sales</h3>
        </div>
        <div class="card-body">
            <form action="" method="GET" style="display: grid; grid-template-columns: 1fr; gap: 1rem;">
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
    </div>
</div>

<div class="card">
    <div class="card-body">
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
                                <td><?= number_format($sale['total_price'], 2) ?> ETB</td>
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
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Revenue Chart
    const ctx = document.getElementById('revenueChart').getContext('2d');
    const revenueChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($full_chart_dates) ?>,
            datasets: [{
                label: 'Daily Revenue (ETB)',
                data: <?= json_encode($full_chart_revenues) ?>,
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
});
</script>

<?php include 'includes/footer.php'; ?>