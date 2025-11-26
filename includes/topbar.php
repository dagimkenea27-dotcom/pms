<header class="topbar">
    <div class="topbar-left">
        <!-- Toggle button for mobile could go here -->
    </div>
    <div class="topbar-right">
        <div class="user-profile">
            <span>Welcome, <strong><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></strong></span>
            <a href="logout.php" class="btn btn-sm btn-danger" style="margin-left: 1rem;">Logout</a>
        </div>
    </div>
</header>
