<?php
session_start();

$_SESSION = array();
session_destroy();

session_start();
$_SESSION['msg'] = 'You have been logged out.';
header('Location: login.php');
exit;