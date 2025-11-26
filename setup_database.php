<?php
require_once 'config/db.php';

try {
    // Read schema files
    $products_schema = file_get_contents('products_schema.sql');
    $sales_schema = file_get_contents('sales_schema.sql');
    $users_schema = file_get_contents('users_schema.sql');
    $cat_brand_schema = file_get_contents('categories_brands_schema.sql');

    // Execute schemas
    $pdo->exec($products_schema);
    echo "Products table created successfully.<br>";
    
    $pdo->exec($sales_schema);
    echo "Sales table created successfully.<br>";

    $pdo->exec($users_schema);
    echo "Users table created successfully.<br>";

    $pdo->exec($cat_brand_schema);
    echo "Categories and Brands tables created successfully.<br>";

} catch(PDOException $e) {
    echo "Error creating tables: " . $e->getMessage();
}
?>
