<?php
require_once 'config/db.php';

// Fetch products
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';
$stock_filter = $_GET['stock'] ?? '';

$sql = "SELECT * FROM in_house_products";
$params = [];
$conditions = [];

if ($search) {
    $conditions[] = "(product_name LIKE ? OR product_sku LIKE ? OR brand LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_filter) {
    $conditions[] = "category_name = ?";
    $params[] = $category_filter;
}

if ($status_filter) {
    $conditions[] = "status = ?";
    $params[] = $status_filter;
}

if ($stock_filter === 'low') {
    $conditions[] = "stock_quantity <= 10 AND stock_quantity > 0";
} elseif ($stock_filter === 'out') {
    $conditions[] = "stock_quantity = 0";
} elseif ($stock_filter === 'in_stock') {
    $conditions[] = "stock_quantity > 0";
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY sl ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get unique categories for filter
$category_stmt = $pdo->query("SELECT DISTINCT category_name FROM in_house_products WHERE category_name IS NOT NULL ORDER BY category_name");
$categories = $category_stmt->fetchAll();

// Get statistics for summary cards
$total_products_stmt = $pdo->query("SELECT COUNT(*) FROM in_house_products");
$total_products = $total_products_stmt->fetchColumn();

$active_products_stmt = $pdo->query("SELECT COUNT(*) FROM in_house_products WHERE status = 'active'");
$active_products = $active_products_stmt->fetchColumn();

$out_of_stock_stmt = $pdo->query("SELECT COUNT(*) FROM in_house_products WHERE stock_quantity = 0");
$out_of_stock = $out_of_stock_stmt->fetchColumn();

$low_stock_stmt = $pdo->query("SELECT COUNT(*) FROM in_house_products WHERE stock_quantity > 0 AND stock_quantity <= 10");
$low_stock = $low_stock_stmt->fetchColumn();

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Product List</h1>
    <div class="btn-group">
        <a href="export_products.php" class="btn btn-secondary">Export CSV</a>
        <a href="import_products.php" class="btn btn-secondary">Import CSV</a>
        <a href="create_product.php" class="btn btn-primary">Add New Product</a>
    </div>
</div>

<!-- Summary Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="card" style="border-left: 4px solid var(--primary-color);">
        <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Total Products</h3>
        <p style="font-size: 1.5rem; font-weight: 700; color: var(--text-color); margin: 0;"><?= $total_products ?></p>
    </div>
    
    <div class="card" style="border-left: 4px solid var(--success-color);">
        <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Active Products</h3>
        <p style="font-size: 1.5rem; font-weight: 700; color: var(--success-color); margin: 0;"><?= $active_products ?></p>
    </div>
    
    <div class="card" style="border-left: 4px solid var(--warning-color);">
        <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Low Stock</h3>
        <p style="font-size: 1.5rem; font-weight: 700; color: var(--warning-color); margin: 0;"><?= $low_stock ?></p>
    </div>
    
    <div class="card" style="border-left: 4px solid var(--danger-color);">
        <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Out of Stock</h3>
        <p style="font-size: 1.5rem; font-weight: 700; color: var(--danger-color); margin: 0;"><?= $out_of_stock ?></p>
    </div>
</div>

<!-- Enhanced Filters -->
<div class="card mb-4">
    <form action="" method="GET" class="filter-form">
        <div class="form-row">
            <div class="form-group">
                <input type="text" name="search" placeholder="Search by Name, SKU or Brand..." 
                       value="<?= htmlspecialchars($search) ?>" class="form-control">
            </div>
            <div class="form-group">
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat['category_name']) ?>" 
                            <?= $category_filter === $cat['category_name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="form-group">
                <select name="stock" class="form-control">
                    <option value="">All Stock</option>
                    <option value="in_stock" <?= $stock_filter === 'in_stock' ? 'selected' : '' ?>>In Stock</option>
                    <option value="low" <?= $stock_filter === 'low' ? 'selected' : '' ?>>Low Stock (≤10)</option>
                    <option value="out" <?= $stock_filter === 'out' ? 'selected' : '' ?>>Out of Stock</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Filter</button>
                <?php if ($search || $category_filter || $status_filter || $stock_filter): ?>
                    <a href="products.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<!-- Products Count -->
<div class="mb-3">
    <strong><?= count($products) ?></strong> product(s) found
</div>

<div class="card">
    <div class="table-responsive">
        <table class="product-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>SKU</th>
                    <th>Category</th>
                    <th>Brand</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td class="image-cell">
                                <?php if ($product['product_image']): ?>
                                    <img src="<?= htmlspecialchars($product['product_image']) ?>" 
                                         alt="<?= htmlspecialchars($product['product_name']) ?>" 
                                         class="product-image">
                                <?php elseif ($product['image_url']): ?>
                                    <img src="<?= htmlspecialchars($product['image_url']) ?>" 
                                         alt="<?= htmlspecialchars($product['product_name']) ?>" 
                                         class="product-image">
                                <?php else: ?>
                                    <span class="no-image">No Image</span>
                                <?php endif; ?>
                            </td>
                            <td class="product-name" title="<?= htmlspecialchars($product['product_name']) ?>">
                                <?= htmlspecialchars($product['product_name']) ?>
                                <?php if ($product['product_type']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($product['product_type']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="sku"><?= htmlspecialchars($product['product_sku']) ?></td>
                            <td class="category">
                                <?= htmlspecialchars($product['category_name']) ?>
                                <?php if ($product['sub_category_name']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($product['sub_category_name']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="brand"><?= htmlspecialchars($product['brand']) ?></td>
                            <td class="price">
                                <?= number_format($product['price'], 2) ?> ETB
                                <?php if ($product['discount'] > 0): ?>
                                    <br><small class="discount-text">
                                        -<?= number_format($product['discount'], 2) ?> ETB
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td class="stock">
                                <div class="stock-control">
                                    <span class="stock-quantity <?= $product['stock_quantity'] > 10 ? 'in-stock' : ($product['stock_quantity'] > 0 ? 'low-stock' : 'out-of-stock') ?>">
                                        <?= $product['stock_quantity'] ?>
                                    </span>
                                    <div class="stock-actions">
                                        <a href="update_stock.php?id=<?= $product['id'] ?>&action=increase" class="stock-btn increase" title="Increase Stock">+</a>
                                        <a href="update_stock.php?id=<?= $product['id'] ?>&action=decrease" class="stock-btn decrease" title="Decrease Stock">-</a>
                                        <a href="update_stock.php?id=<?= $product['id'] ?>&action=set" class="stock-btn set" title="Set Stock">✎</a>
                                    </div>
                                </div>
                            </td>
                            <td class="status">
                                <span class="badge <?= $product['status'] === 'active' ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= ucfirst(htmlspecialchars($product['status'])) ?>
                                </span>
                            </td>
                            <td class="actions">
                                <div class="action-buttons">
                                    <a href="edit_product.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-secondary" title="Edit">
                                        Edit
                                    </a>
                                    <a href="delete_product.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete <?= htmlspecialchars(addslashes($product['product_name'])) ?>?')" title="Delete">
                                        Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="no-products">
                            <div class="text-center py-4">
                                <p>No products found.</p>
                                <?php if ($search || $category_filter || $status_filter || $stock_filter): ?>
                                    <p>Try adjusting your filters or <a href="products.php">clear all filters</a>.</p>
                                <?php else: ?>
                                    <p>Start by <a href="create_product.php">adding a new product</a> or <a href="import_products.php">importing from CSV</a>.</p>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.filter-form .form-row {
    display: flex;
    gap: 1rem;
    align-items: end;
    flex-wrap: wrap;
}

.filter-form .form-group {
    flex: 1;
    min-width: 150px;
}

.table-responsive {
    overflow-x: auto;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
}

.product-table th {
    background: #f8f9fa;
    padding: 0.75rem;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
}

.product-table td {
    padding: 0.75rem;
    border-bottom: 1px solid #dee2e6;
    vertical-align: middle;
}

.product-image {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 4px;
    border: 1px solid #dee2e6;
}

.image-cell {
    width: 70px;
}

.product-name {
    max-width: 200px;
    word-wrap: break-word;
}

.sku {
    font-family: monospace;
    background: #f8f9fa;
    padding: 0.25rem 0.5rem;
    border-radius: 3px;
    font-size: 0.875rem;
}

/* Stock Styles */
.stock-control {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.stock-quantity {
    padding: 0.375rem 0.75rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.875rem;
    min-width: 40px;
    text-align: center;
}

.stock-quantity.in-stock {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.stock-quantity.low-stock {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fde68a;
}

.stock-quantity.out-of-stock {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.stock-actions {
    display: flex;
    gap: 0.125rem;
}

.stock-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    border: none;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s;
}

.stock-btn.increase {
    background: #dcfce7;
    color: #166534;
}

.stock-btn.decrease {
    background: #fef3c7;
    color: #92400e;
}

.stock-btn.set {
    background: #dbeafe;
    color: #1e40af;
}

.stock-btn:hover {
    opacity: 0.8;
    transform: scale(1.1);
}


.badge-active {
    background: #dcfce7;
    color: #166534;
    padding: 0.5rem 0.75rem;
    border-radius: 12px;
    font-size: 0.75rem;
}

.badge-inactive {
    background: #f3f4f6;
    color: #6b7280;
    padding: 0.5rem 0.75rem;
    border-radius: 12px;
    font-size: 0.75rem;
}

.action-buttons {
    display: flex;
    gap: 0.25rem;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}

.no-products {
    text-align: center;
    padding: 3rem !important;
    color: #6b7280;
}

.text-muted {
    color: #6b7280 !important;
    font-size: 0.75rem;
}

.discount-text {
    color: #dc2626;
    font-size: 0.75rem;
}

@media (max-width: 768px) {
    .filter-form .form-row {
        flex-direction: column;
    }
    
    .filter-form .form-group {
        min-width: 100%;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .stock-control {
        flex-direction: column;
        align-items: start;
        gap: 0.25rem;
    }
}

</style>

<?php include 'includes/footer.php'; ?>