<?php
$currentPage = isset($currentPage) ? $currentPage : '';
?>
<aside class="sidebar">
    <nav class="nav-menu">
        <a class="nav-link <?php if ($currentPage == 'dashboard') echo 'active'; ?>" href="dashboard.php">Dashboard</a>
        <a class="nav-link <?php if ($currentPage == 'products') echo 'active'; ?>" href="products.php">Products</a>
        <a class="nav-link <?php if ($currentPage == 'stock_in') echo 'active'; ?>" href="stock_in.php">Stock In</a>
        <a class="nav-link <?php if ($currentPage == 'stock_out') echo 'active'; ?>" href="stock_out.php">Stock Out</a>
        <a class="nav-link <?php if ($currentPage == 'reports') echo 'active'; ?>" href="reports.php">Reports</a>
        <?php if (isset($_SESSION['username']) && $_SESSION['username'] == '25rp00721') { ?>
            <a class="nav-link <?php if ($currentPage == 'users') echo 'active'; ?>" href="users.php">Users</a>
        <?php } ?>
    </nav>
</aside>