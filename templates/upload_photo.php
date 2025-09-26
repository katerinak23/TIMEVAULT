<?php
global $conn;
require "../includes/session-check.php";
require "../includes/db-connect.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {
    $user_id = $_SESSION['user_id'];
    $file = $_FILES['photo'];

    // Validate and move the uploaded file
    if ($file['error'] === UPLOAD_ERR_OK && $file['size'] <= 5000000) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . "." . $ext;
        $upload_dir = "../uploads/photos/";
        move_uploaded_file($file['tmp_name'], $upload_dir . $file_name);


        $stmt = mysqli_prepare($conn, "INSERT INTO photos (user_id, file_path, uploaded_at) VALUES (?, ?, NOW())");
        mysqli_stmt_bind_param($stmt, "is", $user_id, $file_name);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        echo "Photo uploaded successfully!";
    } else {
        echo "Failed to upload photo.";
    }
}
?>
