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
$unitPrice = isset($_POST['Unit_Price']) ? $_POST['Unit_Price'] : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pid = (int) $productId;
    $qty = (float) $quantity;
    $price = (float) $unitPrice;

    $dateCheck = DateTime::createFromFormat('Y-m-d', $date);
    $validDate = $dateCheck && $dateCheck->format('Y-m-d') === $date;

    if ($pid <= 0) {
        $error = 'Please select a product.';
    } elseif (!$validDate) {
        $error = 'Please provide a valid date.';
    } elseif ($qty <= 0) {
        $error = 'Quantity must be greater than zero.';
    } elseif ($price < 0) {
        $error = 'Unit price cannot be negative.';
    } else {
        $safeDate = mysqli_real_escape_string($conn, $date);

        $sql = "SELECT ProductId FROM products WHERE ProductId = $pid LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) == 0) {
            $error = 'The selected product does not exist.';
        } else {
            $totalPrice = round($qty * $price, 2);
            $totalPrice = mysqli_real_escape_string($conn, $totalPrice);
            $qty = mysqli_real_escape_string($conn, $qty);
            $price = mysqli_real_escape_string($conn, $price);

            $sql = "INSERT INTO stock_in (Product_Id, Date, Quantity, Unit_Price, Total_Price)
                    VALUES ($pid, '$safeDate', '$qty', '$price', '$totalPrice')";

            if (mysqli_query($conn, $sql)) {
                $_SESSION['msg'] = 'Stock-in recorded. Total price: ' . number_format($totalPrice, 2) . ' RWF.';
                header('Location: stock_in.php');
                exit;
            } else {
                $error = 'Could not save the stock-in record.';
            }
        }
    }
}

$pageTitle = 'Stock In';
$currentPage = 'stock_in';
include 'header.php';
include 'sidebar.php';
?>
<main class="content">
    <h1 class="page-title">Stock In</h1>
    <p class="page-subtitle">Record food products bought for the kitchen.</p>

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
        <h2 class="panel-title">New Stock-In</h2>
        <?php
        $result = mysqli_query($conn, "SELECT ProductId, Product_Name FROM products ORDER BY Product_Name");
        $productCount = mysqli_num_rows($result);
        if ($productCount == 0) {
            echo '<div class="alert alert-info">No products available. Add products first.</div>';
            echo '<a class="btn" href="products.php">Go to Products</a>';
        } else {
            ?>
            <form method="post" action="stock_in.php">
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
                        <label for="Date">Purchase Date *</label>
                        <input class="form-control" type="date" id="Date" name="Date"
                               value="<?php echo htmlspecialchars($date); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="Quantity">Quantity *</label>
                        <input class="form-control" type="number" step="0.01" min="0.01"
                               id="Quantity" name="Quantity" value="<?php echo htmlspecialchars($quantity); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="Unit_Price">Unit Price (RWF) *</label>
                        <input class="form-control" type="number" step="0.01" min="0"
                               id="Unit_Price" name="Unit_Price" value="<?php echo htmlspecialchars($unitPrice); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="Total_Price">Total Price (auto)</label>
                        <input class="form-control" type="text" id="Total_Price" readonly tabindex="-1"
                               value="0.00" style="background:#eef4f0;">
                    </div>
                </div>
                <button class="btn" type="submit">Save Stock-In</button>
            </form>
            <?php
        }
        ?>
    </div>

    <div class="panel">
        <h2 class="panel-title">Stock-In Records</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Product</th>
                        <th class="text-right">Quantity</th>
                        <th class="text-right">Unit Price</th>
                        <th class="text-right">Total Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT si.id, si.Date, si.Quantity, si.Unit_Price, si.Total_Price, p.Product_Name
                              FROM stock_in si
                              JOIN products p ON p.ProductId = si.Product_Id
                             ORDER BY si.Date DESC, si.id DESC";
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
                            <td class="text-right"><?php echo number_format($row['Unit_Price'], 2); ?></td>
                            <td class="text-right"><?php echo number_format($row['Total_Price'], 2); ?></td>
                        </tr>
                        <?php
                    }
                    if ($count == 0) {
                        echo '<tr><td colspan="6" class="empty-state">No stock-in records yet.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
(function () {
    var q = document.getElementById('Quantity');
    var u = document.getElementById('Unit_Price');
    var t = document.getElementById('Total_Price');
    if (!q || !u || !t) { return; }
    function recalc() {
        var qv = parseFloat(q.value);
        var uv = parseFloat(u.value);
        if (isNaN(qv) || isNaN(uv)) { t.value = '0.00'; return; }
        t.value = (qv * uv).toFixed(2);
    }
    q.addEventListener('input', recalc);
    u.addEventListener('input', recalc);
})();
</script>
</div>
</body>
</html>