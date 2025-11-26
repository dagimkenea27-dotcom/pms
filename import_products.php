<?php
require_once 'config/db.php';
include 'includes/header.php';

$message = '';
$messageType = '';

// Price cleaning function
function cleanPrice($price) {
    // Remove "ETB", commas, and any non-numeric characters except decimal point
    $cleaned = preg_replace('/[^0-9.]/', '', $price);
    return floatval(trim($cleaned));
}

// Stock extraction function (since stock isn't directly in CSV)
function extractStockFromDescription($desc) {
    // You might need to adjust this based on how stock info is stored in your data
    // For now, return a default value
    return 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if ($file['type'] === 'text/csv' || $file['type'] === 'application/vnd.ms-excel') {
        $handle = fopen($file['tmp_name'], 'r');
        
        // Skip header row
        fgetcsv($handle, 0, ';'); // Use semicolon delimiter
        
        $successCount = 0;
        $errorCount = 0;
        $errors = [];
        
        while (($data = fgetcsv($handle, 0, ';')) !== FALSE) {
            // Map CSV columns according to your actual structure:
            // [0]SL, [1]Product Image, [2]Image URL, [3]Product Name, [4]Product SKU, 
            // [5]Description, [6]Category Name, [7]Sub Category Name, [8]Sub Sub Category Name,
            // [9]Brand, [10]Product Type, [11]Price, [12]Tax, [13]Discount, 
            // [14]Discount Type, [15]Rating, [16]Product Tags, [17]Status
            
            $sl = intval($data[0] ?? 0);
            $stock_quantity = 0;
            $product_image = $data[1] ?? '';
            $image_url = $data[2] ?? '';
            $name = $data[3] ?? '';
            $sku = $data[4] ?? '';
            $desc = $data[5] ?? '';
            $category = $data[6] ?? '';
            $sub_category = $data[7] ?? '';
            $sub_sub_category = $data[8] ?? '';
            $brand = $data[9] ?? '';
            $product_type = $data[10] ?? '';
            $price = cleanPrice($data[11] ?? 0);
            $tax = cleanPrice($data[12] ?? 0);
            $discount = cleanPrice($data[13] ?? 0);
            $discount_type = $data[14] ?? '';
            $rating = ($data[15] === 'N/A' || empty($data[15])) ? null : floatval($data[15]);
            $product_tags = $data[16] ?? '';
            $status = strtolower($data[17] ?? 'active');
            
            // Set stock (not in CSV - using SL or default)
            $stock = $sl; // Using SL as stock, or you can set a default
            
            if ($name && $sku) {
                try {
                    // Check if SKU exists
                    $check = $pdo->prepare("SELECT id FROM in_house_products WHERE product_sku = ?");
                    $check->execute([$sku]);
                    
                    if ($check->rowCount() > 0) {
                        // Update existing product with all fields
                        $stmt = $pdo->prepare("UPDATE in_house_products SET 
                            sl=?, product_image=?, image_url=?, product_name=?, 
                            description=?, category_name=?, sub_category_name=?, 
                            sub_sub_category_name=?, brand=?, product_type=?, 
                            price=?, tax=?, discount=?, discount_type=?, 
                            rating=?, product_tags=?, status=?, updated_at=CURRENT_TIMESTAMP 
                            WHERE product_sku=?");
                        
                        $stmt->execute([
                            $sl, $product_image, $image_url, $name, 
                            $desc, $category, $sub_category, $sub_sub_category, 
                            $brand, $product_type, $price, $tax, $discount, 
                            $discount_type, $rating, $product_tags, $status, 
                            $sku
                        ]);
                    } else {
                        // Insert new product with all fields
                        $stmt = $pdo->prepare("INSERT INTO in_house_products 
                            (sl, product_image, image_url, product_name, product_sku, 
                            description, category_name, sub_category_name, sub_sub_category_name, 
                            brand, product_type, price, tax, discount, discount_type, 
                            rating, product_tags, status) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        
                        $stmt->execute([
                            $sl, $product_image, $image_url, $name, $sku, 
                            $desc, $category, $sub_category, $sub_sub_category, 
                            $brand, $product_type, $price, $tax, $discount, 
                            $discount_type, $rating, $product_tags, $status
                        ]);
                    }
                    $successCount++;
                } catch (Exception $e) {
                    $errorCount++;
                    $errors[] = "Error with SKU {$sku}: " . $e->getMessage();
                }
            } else {
                $errorCount++;
                $errors[] = "Missing name or SKU for record: " . ($sku ?: 'Unknown');
            }
        }
        
        fclose($handle);
        
        $message = "Import completed. Success: $successCount, Errors: $errorCount.";
        $messageType = $errorCount > 0 ? 'warning' : 'success';
        
        // Show detailed errors if any
        if (!empty($errors)) {
            $message .= "<br><br>Detailed errors:<br>" . implode("<br>", array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $message .= "<br>... and " . (count($errors) - 10) . " more errors";
            }
        }
    } else {
        $message = "Invalid file type. Please upload a CSV file.";
        $messageType = 'danger';
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4" style="margin-bottom: 1.5rem;">
    <h1>Import Products</h1>
    <a href="products.php" class="btn btn-secondary">Back to Products</a>
</div>

<?php if ($message): ?>
    <div style="background: <?= $messageType === 'success' ? '#dcfce7' : ($messageType === 'warning' ? '#fef9c3' : '#fee2e2') ?>; 
                color: <?= $messageType === 'success' ? '#166534' : ($messageType === 'warning' ? '#854d0e' : '#991b1b') ?>; 
                padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem;">
        <?= nl2br(htmlspecialchars($message)) ?>
    </div>
<?php endif; ?>

<div class="card">
    <h3>Upload CSV File</h3>
    <p style="color: var(--secondary-color); margin-bottom: 1rem;">
        Please upload a CSV file with the following columns in this exact order:<br>
        <strong>SL, Product Image, Image URL, Product Name, Product SKU, Description, 
        Category Name, Sub Category Name, Sub Sub Category Name, Brand, Product Type, 
        Price, Tax, Discount, Discount Type, Rating, Product Tags, Status</strong>
        <br>
        <small>Note: The CSV must use semicolon (;) as delimiter and include the header row.</small>
        <br>
        <small>Tip: Export your current products to get a template.</small>
    </p>
    
    <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <input type="file" name="csv_file" accept=".csv" required>
        </div>
        <button type="submit" class="btn btn-primary">Import Products</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>