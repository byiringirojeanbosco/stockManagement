<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$error = '';
$name = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['Product_Name']);

    if ($name == '') {
        $error = 'Product name is required.';
    } elseif (strlen($name) > 100) {
        $error = 'Product name must be at most 100 characters.';
    } else {
        $name = mysqli_real_escape_string($conn, $name);

        $sql = "SELECT ProductId FROM products WHERE Product_Name = '$name' LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) > 0) {
            $error = 'A product with that name already exists.';
        } else {
            $sql = "INSERT INTO products (Product_Name) VALUES ('$name')";
            if (mysqli_query($conn, $sql)) {
                $_SESSION['msg'] = 'Product "' . $name . '" added.';
                header('Location: products.php');
                exit;
            } else {
                $error = 'Could not add the product. Please try again.';
            }
        }
    }
}

$pageTitle = 'Add Product';
$currentPage = 'products';
include 'header.php';
include 'sidebar.php';
?>
<main class="content">
    <h1 class="page-title">Add Product</h1>
    <p class="page-subtitle">Create a new food product.</p>

    <?php if ($error != '') { ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <div class="panel" style="max-width:500px;">
        <form method="post" action="add_product.php">
            <div class="form-group">
                <label for="Product_Name">Product Name</label>
                <input class="form-control" type="text" id="Product_Name" name="Product_Name"
                       maxlength="100" value="<?php echo htmlspecialchars($name); ?>" required autofocus>
            </div>
            <p style="display:flex; gap:10px;">
                <button class="btn" type="submit">Save Product</button>
                <a class="btn btn-secondary" href="products.php">Cancel</a>
            </p>
        </form>
    </div>
</main>
</div>
</body>
</html>