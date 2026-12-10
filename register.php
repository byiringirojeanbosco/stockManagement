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
    $confirm = $_POST['confirm'];

    if ($username == '' || $password == '' || $confirm == '') {
        $error = 'All fields are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password != $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $username = mysqli_real_escape_string($conn, $username);

        $sql = "SELECT id FROM users WHERE username = '$username' LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) > 0) {
            $error = 'That username is already taken. Please choose another.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $hash = mysqli_real_escape_string($conn, $hash);

            $sql = "INSERT INTO users (username, password) VALUES ('$username', '$hash')";

            if (mysqli_query($conn, $sql)) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = mysqli_insert_id($conn);
                $_SESSION['username'] = $username;
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Could not create the account. Please try again.';
            }
        }
    }
}

$pageTitle = 'Register';
include 'header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h1>Create Account</h1>

        <?php if ($error != '') { ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <form method="post" action="register.php">
            <div class="form-group">
                <label for="username">Username</label>
                <input class="form-control" type="text" id="username" name="username"
                       value="<?php echo htmlspecialchars($username); ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password (min 6 characters)</label>
                <input class="form-control" type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm">Confirm Password</label>
                <input class="form-control" type="password" id="confirm" name="confirm" required>
            </div>
            <button class="btn" type="submit" style="width:100%;">Register</button>
        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="login.php">Login here</a>
        </p>
    </div>
</div>
</div>
</body>
</html>