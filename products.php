<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = 'Products';
$currentPage = 'products';
include 'header.php';
include 'sidebar.php';
?>
<main class="content">
    <h1 class="page-title">Products</h1>
    <p class="page-subtitle">Add, edit or delete food products.</p>

    <?php
    if (isset($_SESSION['msg'])) {
        echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['msg']) . '</div>';
        unset($_SESSION['msg']);
    }
    ?>

    <div class="panel no-print">
        <h2 class="panel-title">Add New Product</h2>
        <form method="post" action="add_product.php">
            <div class="form-row">
                <div class="form-group">
                    <label for="Product_Name">Product Name</label>
                    <input class="form-control" type="text" id="Product_Name" name="Product_Name" maxlength="100" required>
                </div>
                <div class="form-group" style="flex:0 0 auto; display:flex; align-items:flex-end;">
                    <button class="btn" type="submit">Add Product</button>
                </div>
            </div>
        </form>
    </div>

    <div class="panel">
        <h2 class="panel-title">All Products</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product Name</th>
                        <th class="text-center">Stock-In Rows</th>
                        <th class="text-center">Stock-Out Rows</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT p.ProductId, p.Product_Name,
                                   COALESCE(si.cnt,0) AS stock_in_count,
                                   COALESCE(so.cnt,0) AS stock_out_count
                              FROM products p
                              LEFT JOIN (SELECT Product_Id, COUNT(*) AS cnt FROM stock_in GROUP BY Product_Id) si ON si.Product_Id = p.ProductId
                              LEFT JOIN (SELECT Product_Id, COUNT(*) AS cnt FROM stock_out GROUP BY Product_Id) so ON so.Product_Id = p.ProductId
                             ORDER BY p.Product_Name";
                    $result = mysqli_query($conn, $sql);
                    $count = 0;
                    while ($row = mysqli_fetch_assoc($result)) {
                        $count++;
                        ?>
                        <tr>
                            <td><?php echo $row['ProductId']; ?></td>
                            <td><?php echo htmlspecialchars($row['Product_Name']); ?></td>
                            <td class="text-center"><?php echo $row['stock_in_count']; ?></td>
                            <td class="text-center"><?php echo $row['stock_out_count']; ?></td>
                            <td class="no-print">
                                <a class="btn btn-small btn-secondary" href="edit_product.php?id=<?php echo $row['ProductId']; ?>">Edit</a>
                                <form method="post" action="delete_product.php" style="display:inline;"
                                      onsubmit="return confirm('Delete this product?');">
                                    <input type="hidden" name="id" value="<?php echo $row['ProductId']; ?>">
                                    <button class="btn btn-small btn-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php
                    }
                    if ($count == 0) {
                        echo '<tr><td colspan="5" class="empty-state">No products yet.</td></tr>';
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