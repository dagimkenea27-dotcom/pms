<?php
require_once 'config/db.php';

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

// Get statistics
$total_brands_stmt = $pdo->query("SELECT COUNT(*) FROM brands");
$total_brands = $total_brands_stmt->fetchColumn();

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4" style="margin-bottom: 1.5rem;">
    <h1>Manage Brands</h1>
</div>

<!-- Summary Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div class="card" style="border-left: 4px solid var(--primary-color);">
        <h3 style="font-size: 0.875rem; color: var(--secondary-color); text-transform: uppercase;">Total Brands</h3>
        <p style="font-size: 1.5rem; font-weight: 700; color: var(--text-color); margin: 0;"><?= $total_brands ?></p>
    </div>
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
        <?php if (count($brands) > 0): ?>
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
        <?php else: ?>
            <div style="text-align: center; padding: 2rem; color: var(--secondary-color);">
                <p>No brands found. Add your first brand using the form.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>