<?php
require_once 'config/db.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: products.php");
    exit;
}

$message = '';

// Fetch existing product
$stmt = $pdo->prepare("SELECT * FROM in_house_products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    die("Product not found");
}

// Fetch Categories and Brands
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$brands = $pdo->query("SELECT * FROM brands ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $product_image = $product['product_image']; // Default to existing
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/';
            $fileName = uniqid() . '_' . basename($_FILES['product_image']['name']);
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $targetPath)) {
                $product_image = $targetPath;
            }
        }

        $sql = "UPDATE in_house_products SET 
            product_name = :product_name,
            stock_quantity = :stock_quantity,
            product_sku = :product_sku,
            category_name = :category_name,
            brand = :brand,
            price = :price,
            sl = :sl,
            description = :description,
            image_url = :image_url,
            product_image = :product_image,
            status = :status,
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :id";
        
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
            ':status' => $_POST['status'],
            ':id' => $id
        ]);

        header("Location: products.php");
        exit;
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4" style="margin-bottom: 1.5rem;">
    <h1>Edit Product</h1>
    <a href="products.php" class="btn btn-secondary">Back to List</a>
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
                <input type="text" id="product_name" name="product_name" value="<?= htmlspecialchars($product['product_name']) ?>" required>
            </div>

            <div class="form-group">
                <label for="product_sku">SKU *</label>
                <input type="text" id="product_sku" name="product_sku" value="<?= htmlspecialchars($product['product_sku']) ?>" required>
            </div>

            <div class="form-group">
                <label for="category_name">Category</label>
                <select id="category_name" name="category_name">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat['name']) ?>" <?= $product['category_name'] === $cat['name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="brand">Brand</label>
                <select id="brand" name="brand">
                    <option value="">Select Brand</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= htmlspecialchars($brand['name']) ?>" <?= $product['brand'] === $brand['name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($brand['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Price *</label>
                <input type="number" step="0.01" id="price" name="price" value="<?= htmlspecialchars($product['price']) ?>" required>
            </div>

            <div class="form-group">
                <label for="sl">Stock Level (SL) *</label>
                <input type="number" id="sl" name="sl" value="<?= htmlspecialchars($product['sl']) ?>" required>
            </div>
            
            <div class="form-group">
                <label for="stock_quantity">Stock Quantity *</label>
                <input type="number" id="stock_quantity" name="stock_quantity" value="<?= htmlspecialchars($product['stock_quantity']) ?>" required>
            </div>
            
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active" <?= $product['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $product['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <div class="form-group">
                <label for="image_url">Image URL (Optional)</label>
                <input type="url" id="image_url" name="image_url" value="<?= htmlspecialchars($product['image_url']) ?>" placeholder="https://example.com/image.jpg">
            </div>

            <div class="form-group">
                <label for="product_image">Upload New Image</label>
                <input type="file" id="product_image" name="product_image" accept="image/*">
                <?php if ($product['product_image']): ?>
                    <div style="margin-top: 0.5rem;">
                        <small>Current Image:</small><br>
                        <img src="<?= htmlspecialchars($product['product_image']) ?>" alt="Current" style="width: 100px; height: 100px; object-fit: cover; border-radius: 4px; margin-top: 0.25rem;">
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group" style="margin-top: 1rem;">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4"><?= htmlspecialchars($product['description']) ?></textarea>
        </div>

        <div style="margin-top: 2rem; text-align: right;">
            <button type="submit" class="btn btn-primary">Update Product</button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
