<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: products.php');
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    $_SESSION['msg'] = 'Invalid product id.';
    header('Location: products.php');
    exit;
}

mysqli_query($conn, "DELETE FROM stock_out WHERE Product_Id = $id");
mysqli_query($conn, "DELETE FROM stock_in WHERE Product_Id = $id");

if (mysqli_query($conn, "DELETE FROM products WHERE ProductId = $id")) {
    $_SESSION['msg'] = 'Product deleted.';
} else {
    $_SESSION['msg'] = 'Could not delete the product.';
}

header('Location: products.php');
exit;