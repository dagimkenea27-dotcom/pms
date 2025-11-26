<?php
require_once 'config/db.php';

// Fetch all products
$stmt = $pdo->query("SELECT * FROM in_house_products ORDER BY id ASC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set headers for download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="products_export_' . date('Y-m-d') . '.csv"');

// Open output stream
$output = fopen('php://output', 'w');

// Add CSV headers
fputcsv($output, ['ID', 'Name', 'SKU', 'Category', 'Brand', 'Price', 'Stock', 'Status', 'Description']);

// Add data rows
foreach ($products as $product) {
    fputcsv($output, [
        $product['id'],
        $product['product_name'],
        $product['product_sku'],
        $product['category_name'],
        $product['brand'],
        $product['price'],
        $product['sl'],
        $product['status'],
        $product['description']
    ]);
}

fclose($output);
exit;
