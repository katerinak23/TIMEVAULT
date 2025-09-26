<?php
global $conn;
require "../includes/session-check.php";
require "../includes/db-connect.php";

$user_id = $_SESSION['user_id']; // Assuming the user is logged in

// Activate subscription
$stmt = mysqli_prepare($conn, "UPDATE subscriptions SET subscription_type = 'Premium', is_active = 1, start_date = CURDATE(), end_date = DATE_ADD(CURDATE(), INTERVAL 1 MONTH) WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$_SESSION["sub_type"] = 'Premium';

$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($conn, "INSERT INTO activity_log (user_id, activity) VALUES (?, 'Subscription Activated. Payment Successful.')");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// Redirect to user.php
header("Location: user.php");
exit();
?>
