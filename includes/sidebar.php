<aside class="sidebar">
    <div class="sidebar-header">
        <h2>StockManager</h2>
    </div>
    <nav class="sidebar-nav">
        <a href="index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
            Dashboard
        </a>
        <a href="products.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : '' ?>">
            Products
        </a>
        <a href="sales.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'active' : '' ?>">
            Sales
        </a>
        <a href="manage_categories.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'manage_categories.php' ? 'active' : '' ?>">
            Categories
        </a>
        <a href="manage_brands.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'manage_brands.php' ? 'active' : '' ?>">
            Brands
        </a>
    </nav>
</aside>
