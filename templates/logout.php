<?php
require "../includes/db-connect.php";
global $conn;
session_start();


$query = "INSERT INTO activity_log (user_id, activity) VALUES (?, 'Logout successful')";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
// Destroy all session data
session_unset();
session_destroy();

setcookie('remember_me', '', time() - 3600, "/");

// Redirect to login page
header("Location: login.php");
exit();
?>
