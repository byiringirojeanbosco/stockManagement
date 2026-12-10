<?php
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['username'] != '25rp00721') {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$editUser = null;

if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $result = mysqli_query($conn, "SELECT id, username FROM users WHERE id = $editId LIMIT 1");
    $editUser = mysqli_fetch_assoc($result);
    if (!$editUser) {
        $_SESSION['msg'] = 'User not found.';
        header('Location: users.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action == 'add') {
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
            $safeUser = mysqli_real_escape_string($conn, $username);
            $result = mysqli_query($conn, "SELECT id FROM users WHERE username = '$safeUser' LIMIT 1");

            if (mysqli_num_rows($result) > 0) {
                $error = 'That username is already taken.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $hash = mysqli_real_escape_string($conn, $hash);
                mysqli_query($conn, "INSERT INTO users (username, password) VALUES ('$safeUser', '$hash')");
                $_SESSION['msg'] = 'User added.';
                header('Location: users.php');
                exit;
            }
        }
    } elseif ($action == 'update') {
        $id = (int) $_POST['id'];
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        if ($id <= 0) {
            $error = 'Invalid user id.';
        } elseif ($username == '') {
            $error = 'Username is required.';
        } else {
            $safeUser = mysqli_real_escape_string($conn, $username);
            $result = mysqli_query($conn, "SELECT id FROM users WHERE username = '$safeUser' AND id != $id LIMIT 1");

            if (mysqli_num_rows($result) > 0) {
                $error = 'That username is already taken.';
            } elseif ($password != '' && strlen($password) < 6) {
                $error = 'Password must be at least 6 characters long.';
            } else {
                if ($id != $_SESSION['user_id']) {
                    mysqli_query($conn, "UPDATE users SET username = '$safeUser' WHERE id = $id");
                }
                if ($password != '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $hash = mysqli_real_escape_string($conn, $hash);
                    mysqli_query($conn, "UPDATE users SET password = '$hash' WHERE id = $id");
                }
                $_SESSION['msg'] = 'User updated.';
                header('Location: users.php');
                exit;
            }
        }
    } elseif ($action == 'delete') {
        $id = (int) $_POST['id'];

        if ($id == $_SESSION['user_id']) {
            $_SESSION['msg'] = 'You cannot delete your own account.';
        } else {
            mysqli_query($conn, "DELETE FROM users WHERE id = $id");
            $_SESSION['msg'] = 'User deleted.';
        }
        header('Location: users.php');
        exit;
    }
}

$pageTitle = 'Users';
$currentPage = 'users';
include 'header.php';
include 'sidebar.php';
?>
<main class="content">
    <h1 class="page-title">Users</h1>
    <p class="page-subtitle">Add, edit or delete user accounts.</p>

    <?php
    if (isset($_SESSION['msg'])) {
        echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['msg']) . '</div>';
        unset($_SESSION['msg']);
    }
    ?>

    <?php if ($error != '') { ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <div class="panel">
        <?php if ($editUser) { ?>
            <h2 class="panel-title">Edit User</h2>
            <form method="post" action="users.php">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?php echo $editUser['id']; ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input class="form-control" type="text" id="username" name="username"
                               value="<?php echo htmlspecialchars($editUser['username']); ?>"
                               <?php if ($editUser['id'] == $_SESSION['user_id']) echo 'readonly'; ?> required>
                    </div>
                    <div class="form-group">
                        <label for="password">New Password (leave blank to keep)</label>
                        <input class="form-control" type="password" id="password" name="password">
                    </div>
                </div>
                <p style="display:flex; gap:10px;">
                    <button class="btn" type="submit">Update User</button>
                    <a class="btn btn-secondary" href="users.php">Cancel</a>
                </p>
            </form>
        <?php } else { ?>
            <h2 class="panel-title">Add User</h2>
            <form method="post" action="users.php">
                <input type="hidden" name="action" value="add">
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input class="form-control" type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password (min 6 characters)</label>
                        <input class="form-control" type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm">Confirm Password</label>
                        <input class="form-control" type="password" id="confirm" name="confirm" required>
                    </div>
                </div>
                <button class="btn" type="submit">Add User</button>
            </form>
        <?php } ?>
    </div>

    <div class="panel">
        <h2 class="panel-title">All Users</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result = mysqli_query($conn, "SELECT id, username, created_at FROM users ORDER BY id");
                    $count = 0;
                    while ($row = mysqli_fetch_assoc($result)) {
                        $count++;
                        ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                            <td class="no-print">
                                <a class="btn btn-small btn-secondary" href="users.php?edit=<?php echo $row['id']; ?>">Edit</a>
                                <?php if ($row['id'] != $_SESSION['user_id']) { ?>
                                    <form method="post" action="users.php" style="display:inline;"
                                          onsubmit="return confirm('Delete this user?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                        <button class="btn btn-small btn-danger" type="submit">Delete</button>
                                    </form>
                                <?php } else { ?>
                                    <span class="page-subtitle" style="margin:0;">(you)</span>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php
                    }
                    if ($count == 0) {
                        echo '<tr><td colspan="4" class="empty-state">No users yet.</td></tr>';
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