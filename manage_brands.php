<?php
require_once 'config/db.php';
include 'includes/header.php';

$message = '';

// Handle Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_brand'])) {
    $name = trim($_POST['name']);
    if ($name) {
        try {
            $stmt = $pdo->prepare("INSERT INTO brands (name) VALUES (?)");
            $stmt->execute([$name]);
            $message = "Brand added successfully!";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM brands WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: manage_brands.php");
        exit;
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

// Fetch Brands
$brands = $pdo->query("SELECT * FROM brands ORDER BY name")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4" style="margin-bottom: 1.5rem;">
    <h1>Manage Brands</h1>
</div>

<?php if ($message): ?>
    <div style="background: #e0f2fe; color: #0369a1; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem;">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem;">
    <!-- Add Form -->
    <div class="card" style="height: fit-content;">
        <h3>Add Brand</h3>
        <form action="" method="POST" style="margin-top: 1rem;">
            <div class="form-group">
                <label for="name">Brand Name</label>
                <input type="text" id="name" name="name" required>
            </div>
            <button type="submit" name="add_brand" class="btn btn-primary" style="width: 100%;">Add</button>
        </form>
    </div>

    <!-- List -->
    <div class="card">
        <h3>Existing Brands</h3>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th style="width: 100px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($brands as $brand): ?>
                    <tr>
                        <td><?= htmlspecialchars($brand['name']) ?></td>
                        <td>
                            <a href="?delete=<?= $brand['id'] ?>" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.75rem;" onclick="return confirm('Are you sure?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
