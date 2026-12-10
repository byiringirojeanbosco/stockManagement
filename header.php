<?php
$pageTitle = isset($pageTitle) ? $pageTitle : 'Saint Marc';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> | Saint Marc</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-brand">
        <span class="brand-name">Saint Marc</span>
    </div>
    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="topbar-user">
        <span class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
        <a class="btn btn-logout" href="logout.php">Logout</a>
    </div>
    <?php endif; ?>
</header>
<div class="layout">
</body>
</html>