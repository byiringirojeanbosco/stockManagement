<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
} else {
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
}

if ($id <= 0) {
    $_SESSION['msg'] = 'Invalid product id.';
    header('Location: products.php');
    exit;
}

$sql = "SELECT ProductId, Product_Name FROM products WHERE ProductId = $id LIMIT 1";
$result = mysqli_query($conn, $sql);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    $_SESSION['msg'] = 'Product not found.';
    header('Location: products.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['Product_Name']);

    if ($name == '') {
        $error = 'Product name is required.';
    } elseif (strlen($name) > 100) {
        $error = 'Product name must be at most 100 characters.';
    } else {
        $name = mysqli_real_escape_string($conn, $name);

        $sql = "SELECT ProductId FROM products WHERE Product_Name = '$name' AND ProductId != $id LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) > 0) {
            $error = 'Another product already uses that name.';
        } else {
            $sql = "UPDATE products SET Product_Name = '$name' WHERE ProductId = $id";
            if (mysqli_query($conn, $sql)) {
                $_SESSION['msg'] = 'Product updated.';
                header('Location: products.php');
                exit;
            } else {
                $error = 'Could not update the product. Please try again.';
            }
        }
    }

    $sql = "SELECT ProductId, Product_Name FROM products WHERE ProductId = $id LIMIT 1";
    $result = mysqli_query($conn, $sql);
    $product = mysqli_fetch_assoc($result);
}

$pageTitle = 'Edit Product';
$currentPage = 'products';
include 'header.php';
include 'sidebar.php';
?>
<main class="content">
    <h1 class="page-title">Edit Product</h1>
    <p class="page-subtitle">Change the name of a product.</p>

    <?php if ($error != '') { ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <div class="panel" style="max-width:500px;">
        <form method="post" action="edit_product.php">
            <input type="hidden" name="id" value="<?php echo $product['ProductId']; ?>">
            <div class="form-group">
                <label for="Product_Name">Product Name</label>
                <input class="form-control" type="text" id="Product_Name" name="Product_Name"
                       maxlength="100" value="<?php echo htmlspecialchars($product['Product_Name']); ?>" required autofocus>
            </div>
            <p style="display:flex; gap:10px;">
                <button class="btn" type="submit">Update Product</button>
                <a class="btn btn-secondary" href="products.php">Cancel</a>
            </p>
        </form>
    </div>
</main>
</div>
</body>
</html>