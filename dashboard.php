<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$productCount = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM products"))[0];
$stockInCount = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM stock_in"))[0];
$stockOutCount = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM stock_out"))[0];
$totalSpent = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(Total_Price),0) FROM stock_in"))[0];

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
include 'header.php';
include 'sidebar.php';
?>
<main class="content">
    <h1 class="page-title">Dashboard</h1>
    <p class="page-subtitle">Overview of products, stock and expenditure.</p>

    <?php
    if (isset($_SESSION['msg'])) {
        echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['msg']) . '</div>';
        unset($_SESSION['msg']);
    }
    ?>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-value"><?php echo $productCount; ?></div>
            <div class="stat-label">Products</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo $stockInCount; ?></div>
            <div class="stat-label">Stock-In Records</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo $stockOutCount; ?></div>
            <div class="stat-label">Stock-Out Records</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo number_format($totalSpent, 2); ?></div>
            <div class="stat-label">Total Expenditure (RWF)</div>
        </div>
    </div>

    <div class="panel">
        <h2 class="panel-title">Current Stock Status</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="text-right">Total In</th>
                        <th class="text-right">Total Out</th>
                        <th class="text-right">Available</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT p.Product_Name,
                                   COALESCE(si.total_in,0) AS total_in,
                                   COALESCE(so.total_out,0) AS total_out,
                                   COALESCE(si.total_in,0) - COALESCE(so.total_out,0) AS available
                              FROM products p
                              LEFT JOIN (SELECT Product_Id, SUM(Quantity) AS total_in FROM stock_in GROUP BY Product_Id) si ON si.Product_Id = p.ProductId
                              LEFT JOIN (SELECT Product_Id, SUM(Quantity) AS total_out FROM stock_out GROUP BY Product_Id) so ON so.Product_Id = p.ProductId
                             ORDER BY p.Product_Name";
                    $result = mysqli_query($conn, $sql);
                    $count = 0;
                    while ($row = mysqli_fetch_assoc($result)) {
                        $count++;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['Product_Name']); ?></td>
                            <td class="text-right"><?php echo number_format($row['total_in'], 2); ?></td>
                            <td class="text-right"><?php echo number_format($row['total_out'], 2); ?></td>
                            <td class="text-right"><?php echo number_format($row['available'], 2); ?></td>
                        </tr>
                        <?php
                    }
                    if ($count == 0) {
                        echo '<tr><td colspan="4" class="empty-state">No products yet.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</div>
</body>
</html>