<?php
session_start();
include 'database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($username == '' || $password == '') {
        $error = 'Please enter username and password.';
    } else {
        $username = mysqli_real_escape_string($conn, $username);
        $sql = "SELECT id, username, password FROM users WHERE username = '$username' LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if ($row = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                header('Location: dashboard.php');
                exit;
            }
        }

        $error = 'Invalid username or password.';
    }
}

$pageTitle = 'Login';
include 'header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1>Login</h1>

        <?php
        if (isset($_SESSION['msg'])) {
            echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['msg']) . '</div>';
            unset($_SESSION['msg']);
        }
        ?>

        <?php if ($error != '') { ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <form method="post" action="login.php">
            <div class="form-group">
                <label for="username">Username</label>
                <input class="form-control" type="text" id="username" name="username"
                       value="<?php echo htmlspecialchars($username); ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password" required>
            </div>
            <button class="btn" type="submit" style="width:100%;">Login</button>
        </form>

        <p class="auth-switch">
            No account?
            <a href="register.php">Register here</a>
        </p>
    </div>
</div>
</div>
</body>
</html>