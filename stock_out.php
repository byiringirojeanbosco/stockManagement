<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$error = '';
$productId = isset($_POST['Product_Id']) ? $_POST['Product_Id'] : '';
$date = isset($_POST['Date']) ? $_POST['Date'] : date('Y-m-d');
$quantity = isset($_POST['Quantity']) ? $_POST['Quantity'] : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pid = (int) $productId;
    $qty = (float) $quantity;

    $dateCheck = DateTime::createFromFormat('Y-m-d', $date);
    $validDate = $dateCheck && $dateCheck->format('Y-m-d') === $date;

    if ($pid <= 0) {
        $error = 'Please select a product.';
    } elseif (!$validDate) {
        $error = 'Please provide a valid date.';
    } elseif ($qty <= 0) {
        $error = 'Quantity used must be greater than zero.';
    } else {
        $safeDate = mysqli_real_escape_string($conn, $date);

        $sql = "SELECT ProductId FROM products WHERE ProductId = $pid LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) == 0) {
            $error = 'The selected product does not exist.';
        } else {
            $sql = "SELECT (SELECT COALESCE(SUM(Quantity),0) FROM stock_in WHERE Product_Id = $pid AND Date <= '$safeDate')
                          - (SELECT COALESCE(SUM(Quantity),0) FROM stock_out WHERE Product_Id = $pid AND Date <= '$safeDate') AS available";
            $result = mysqli_query($conn, $sql);
            $row = mysqli_fetch_assoc($result);
            $available = $row['available'];

            if ($qty > $available) {
                $error = 'Not enough stock. Available up to ' . $date . ' is '
                       . number_format($available, 2) . ', but you tried to use '
                       . number_format($qty, 2) . '.';
            } else {
                $qty = mysqli_real_escape_string($conn, $qty);
                $sql = "INSERT INTO stock_out (Product_Id, Date, Quantity)
                        VALUES ($pid, '$safeDate', '$qty')";

                if (mysqli_query($conn, $sql)) {
                    $_SESSION['msg'] = 'Stock-out recorded for ' . number_format($qty, 2) . ' unit(s).';
                    header('Location: stock_out.php');
                    exit;
                } else {
                    $error = 'Could not save the stock-out record.';
                }
            }
        }
    }
}

$pageTitle = 'Stock Out';
$currentPage = 'stock_out';
include 'header.php';
include 'sidebar.php';
?>
<main class="content">
    <h1 class="page-title">Stock Out</h1>
    <p class="page-subtitle">Record the products used by the kitchen.</p>

    <?php
    if (isset($_SESSION['msg'])) {
        echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['msg']) . '</div>';
        unset($_SESSION['msg']);
    }
    ?>

    <?php if ($error != '') { ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <div class="panel no-print">
        <h2 class="panel-title">New Stock-Out</h2>
        <?php
        $result = mysqli_query($conn, "SELECT ProductId, Product_Name FROM products ORDER BY Product_Name");
        $productCount = mysqli_num_rows($result);
        if ($productCount == 0) {
            echo '<div class="alert alert-info">No products available. Add products first.</div>';
            echo '<a class="btn" href="products.php">Go to Products</a>';
        } else {
            ?>
            <form method="post" action="stock_out.php">
                <div class="form-row">
                    <div class="form-group">
                        <label for="Product_Id">Product *</label>
                        <select class="form-control" id="Product_Id" name="Product_Id" required>
                            <option value="">-- Select product --</option>
                            <?php
                            mysqli_data_seek($result, 0);
                            while ($prod = mysqli_fetch_assoc($result)) {
                                $selected = ($prod['ProductId'] == $productId) ? 'selected' : '';
                                echo '<option value="' . $prod['ProductId'] . '" ' . $selected . '>'
                                   . htmlspecialchars($prod['Product_Name']) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="Date">Usage Date *</label>
                        <input class="form-control" type="date" id="Date" name="Date"
                               value="<?php echo htmlspecialchars($date); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="Quantity">Quantity Used *</label>
                        <input class="form-control" type="number" step="0.01" min="0.01"
                               id="Quantity" name="Quantity" value="<?php echo htmlspecialchars($quantity); ?>" required>
                    </div>
                </div>
                <button class="btn" type="submit">Save Stock-Out</button>
            </form>
            <?php
        }
        ?>
    </div>

    <div class="panel">
        <h2 class="panel-title">Available Stock by Product</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Product</th><th class="text-right">Available</th></tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT p.Product_Name,
                                   COALESCE(si.total_in,0) - COALESCE(sot.total_out,0) AS available
                              FROM products p
                              LEFT JOIN (SELECT Product_Id, SUM(Quantity) AS total_in FROM stock_in GROUP BY Product_Id) si ON si.Product_Id = p.ProductId
                              LEFT JOIN (SELECT Product_Id, SUM(Quantity) AS total_out FROM stock_out GROUP BY Product_Id) sot ON sot.Product_Id = p.ProductId
                             ORDER BY p.Product_Name";
                    $result = mysqli_query($conn, $sql);
                    while ($s = mysqli_fetch_assoc($result)) {
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($s['Product_Name']); ?></td>
                            <td class="text-right"><?php echo number_format($s['available'], 2); ?></td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2 class="panel-title">Stock-Out Records</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Product</th>
                        <th class="text-right">Quantity Used</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT so.id, so.Date, so.Quantity, p.Product_Name
                              FROM stock_out so
                              JOIN products p ON p.ProductId = so.Product_Id
                             ORDER BY so.Date DESC, so.id DESC";
                    $result = mysqli_query($conn, $sql);
                    $count = 0;
                    while ($row = mysqli_fetch_assoc($result)) {
                        $count++;
                        ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['Date']); ?></td>
                            <td><?php echo htmlspecialchars($row['Product_Name']); ?></td>
                            <td class="text-right"><?php echo number_format($row['Quantity'], 2); ?></td>
                        </tr>
                        <?php
                    }
                    if ($count == 0) {
                        echo '<tr><td colspan="4" class="empty-state">No stock-out records yet.</td></tr>';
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