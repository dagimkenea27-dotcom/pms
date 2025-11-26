<?php
require_once 'config/db.php';

$id = $_GET['id'] ?? null;

if ($id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM in_house_products WHERE id = ?");
        $stmt->execute([$id]);
    } catch(PDOException $e) {
        // Handle error (could redirect with error message)
    }
}

header("Location: products.php");
exit;
?>
