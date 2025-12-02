<?php
require_once 'config/db.php';

// Fetch Categories and Brands
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$brands = $pdo->query("SELECT * FROM brands ORDER BY name")->fetchAll();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $product_image = null;
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/';
            $fileName = uniqid() . '_' . basename($_FILES['product_image']['name']);
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $targetPath)) {
                $product_image = $targetPath;
            }
        }

        $sql = "INSERT INTO in_house_products (
            product_name, stock_quantity, product_sku, category_name, brand, price, sl, description, image_url, product_image, status
        ) VALUES (
            :product_name, :stock_quantity, :product_sku, :category_name, :brand, :price, :sl, :description, :image_url, :product_image, :status
        )";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':product_name' => $_POST['product_name'],
            ':stock_quantity' => $_POST['stock_quantity'],
            ':product_sku' => $_POST['product_sku'],
            ':category_name' => $_POST['category_name'],
            ':brand' => $_POST['brand'],
            ':price' => $_POST['price'],
            ':sl' => $_POST['sl'],
            ':description' => $_POST['description'],
            ':image_url' => $_POST['image_url'],
            ':product_image' => $product_image,
            ':status' => $_POST['status']
        ]);

        header("Location: index.php");
        exit;
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4" style="margin-bottom: 1.5rem;">
    <h1>Add New Product</h1>
    <a href="index.php" class="btn btn-secondary">Back to List</a>
</div>

<?php if ($message): ?>
    <div style="background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem;">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="card">
    <form action="" method="POST" enctype="multipart/form-data">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div class="form-group">
                <label for="product_name">Product Name *</label>
                <input type="text" id="product_name" name="product_name" required>
            </div>

            <div class="form-group">
                <label for="product_sku">SKU *</label>
                <input type="text" id="product_sku" name="product_sku" required>
            </div>

            <div class="form-group">
                <label for="category_name">Category</label>
                <select id="category_name" name="category_name">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat['name']) ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="brand">Brand</label>
                <select id="brand" name="brand">
                    <option value="">Select Brand</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= htmlspecialchars($brand['name']) ?>"><?= htmlspecialchars($brand['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Price *</label>
                <input type="number" step="0.01" id="price" name="price" required>
            </div>

            <div class="form-group">
                <label for="sl">Stock Level (SL) *</label>
                <input type="number" id="sl" name="sl" required>
            </div>
            
            <div class="form-group">
                <label for="stock_quantity">Stock Quantity *</label>
                <input type="number" id="stock_quantity" name="stock_quantity" required>
            </div>
            
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <div class="form-group">
                <label for="image_url">Image URL (Optional)</label>
                <input type="url" id="image_url" name="image_url" placeholder="https://example.com/image.jpg">
            </div>

            <div class="form-group">
                <label for="product_image">Upload Image</label>
                <input type="file" id="product_image" name="product_image" accept="image/*">
            </div>
        </div>

        <div class="form-group" style="margin-top: 1rem;">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4"></textarea>
        </div>

        <div style="margin-top: 2rem; text-align: right;">
            <button type="submit" class="btn btn-primary">Save Product</button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
