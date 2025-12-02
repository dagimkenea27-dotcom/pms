<?php
require_once 'config/db.php';

$message = '';

// Fetch active products for dropdown
$stmt = $pdo->query("SELECT id, product_name, price, stock_quantity FROM in_house_products WHERE status = 'active' AND stock_quantity > 0");
$products = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        $customer_name = $_POST['customer_name'];
        
        // Get current product price and stock
        $stmt = $pdo->prepare("SELECT price, stock_quantity FROM in_house_products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if ($product) {
            if ($product['stock_quantity'] < $quantity) {
                throw new Exception("Insufficient stock! Available: " . $product['stock_quantity']);
            }

            $total_price = $product['price'] * $quantity;

            $pdo->beginTransaction();

            // Insert sale
            $sql = "INSERT INTO sales (product_id, quantity, total_price, customer_name) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$product_id, $quantity, $total_price, $customer_name]);

            // Update stock
            $updateSql = "UPDATE in_house_products SET stock_quantity = stock_quantity - ? WHERE id = ?";
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute([$quantity, $product_id]);

            $pdo->commit();

            header("Location: sales.php");
            exit;
        } else {
            throw new Exception("Product not found.");
        }

    } catch(Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = "Error: " . $e->getMessage();
    }
}

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4" style="margin-bottom: 1.5rem;">
    <h1>Record New Sale</h1>
    <a href="sales.php" class="btn btn-secondary">Back to History</a>
</div>

<?php if ($message): ?>
    <div style="background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem;">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="card">
    <form action="" method="POST">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div class="form-group">
                <label for="product_id">Product *</label>
                <select id="product_id" name="product_id" required onchange="updatePrice()">
                    <option value="">Select Product</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>" data-stock="<?= $p['sl'] ?>">
                            <?= htmlspecialchars($p['product_name']) ?> (Stock: <?= $p['sl'] ?>) - $<?= number_format($p['price'], 2) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" id="quantity" name="quantity" min="1" required onchange="updatePrice()">
            </div>

            <div class="form-group">
                <label for="customer_name">Customer Name</label>
                <input type="text" id="customer_name" name="customer_name">
            </div>

            <div class="form-group">
                <label>Total Price</label>
                <div id="total_display" style="font-size: 1.25rem; font-weight: 600; padding: 0.625rem; background: #f1f5f9; border-radius: 0.5rem;">$0.00</div>
            </div>
        </div>

        <div style="margin-top: 2rem; text-align: right;">
            <button type="submit" class="btn btn-primary">Record Sale</button>
        </div>
    </form>
</div>

<script>
function updatePrice() {
    const productSelect = document.getElementById('product_id');
    const quantityInput = document.getElementById('quantity');
    const totalDisplay = document.getElementById('total_display');
    
    const selectedOption = productSelect.options[productSelect.selectedIndex];
    const price = parseFloat(selectedOption.getAttribute('data-price')) || 0;
    const quantity = parseInt(quantityInput.value) || 0;
    
    const total = price * quantity;
    totalDisplay.textContent = '$' + total.toFixed(2);
}
</script>

<?php include 'includes/footer.php'; ?>
