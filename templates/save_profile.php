<?php

require "../includes/db-connect.php";
require "../includes/session-check.php";
global $conn;

$userId = $_SESSION['user_id']; // Replace with the logged-in user's ID

if (isset($_POST['saveProfile'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $bio = mysqli_real_escape_string($conn, $_POST['bio']);

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die(json_encode(["status" => "error", "message" => "Invalid email address."]));
    }

    // Handle the password logic
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    } else {
        $fetchUserSql = "SELECT password FROM users WHERE id = '$userId'";
        $result = mysqli_query($conn, $fetchUserSql);
        $currentUser = mysqli_fetch_assoc($result);
        $password = $currentUser['password']; // Retain the current password
    }
// Handle profile picture upload
    $profilePicPath = null; // Initialize variable

    if (isset($_FILES['profilePic']) && $_FILES['profilePic']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['profilePic']['tmp_name'];
        $fileName = uniqid() . "_" . $_FILES['profilePic']['name'];
        $fileDestPath = "../uploads/profile_pics/" . $fileName;

        // Validate file type
        $allowedMimeTypes = ["image/jpeg", "image/png", "image/gif"];
        if (in_array(mime_content_type($fileTmpPath), $allowedMimeTypes)) {
            // Fetch current profile picture from the database
            $fetchProfileSql = "SELECT profile_picture FROM profile WHERE user_id = '$userId'";
            $result = mysqli_query($conn, $fetchProfileSql);
            if ($result && mysqli_num_rows($result) > 0) {
                $currentProfile = mysqli_fetch_assoc($result);
                $currentProfilePic = $currentProfile['profile_picture'];

                // Delete old profile picture if it exists and is not the default
                if ($currentProfilePic && $currentProfilePic !== 'default.png') {
                    $oldFilePath = "../uploads/profile_pics/" . $currentProfilePic;
                    if (file_exists($oldFilePath)) {
                        unlink($oldFilePath); // Delete the file
                    }
                }
            }

            // Upload new profile picture
            if (move_uploaded_file($fileTmpPath, $fileDestPath)) {
                $profilePicPath = $fileName; // Set new profile picture path
            } else {
                die(json_encode(["status" => "error", "message" => "Failed to upload profile picture."]));
            }
        } else {
            die(json_encode(["status" => "error", "message" => "Invalid profile picture file type."]));
        }
    } else {
        // Retain the existing profile picture if no new one is uploaded
        $fetchProfileSql = "SELECT profile_picture FROM profile WHERE user_id = '$userId'";
        $result = mysqli_query($conn, $fetchProfileSql);
        if ($result && mysqli_num_rows($result) > 0) {
            $currentProfile = mysqli_fetch_assoc($result);
            $profilePicPath = $currentProfile['profile_picture'];
        }
    }

    // Check if profile exists
    $checkProfileSql = "SELECT * FROM profile WHERE user_id = '$userId'";
    $result = mysqli_query($conn, $checkProfileSql);

    if (mysqli_num_rows($result) > 0) {
        // Profile exists, update
        $sql1 = "UPDATE users SET username = '$username', email = '$email', password = '$password' WHERE id = '$userId'";
        $sql2 = "UPDATE profile SET profile_picture = '$profilePicPath', bio = '$bio' WHERE user_id = '$userId'";
    } else {
        // Profile doesn't exist, insert
        $sql1 = "UPDATE users SET username = '$username', email = '$email', password = '$password' WHERE id = '$userId'";
        $sql2 = "INSERT INTO profile (user_id, profile_picture, bio) VALUES ('$userId', '$profilePicPath', '$bio')";
    }

    if (mysqli_query($conn, $sql1) && mysqli_query($conn, $sql2)) {
        header('location: user.php');

        echo json_encode(["status" => "success", "message" => "Profile updated successfully."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Database error: " . mysqli_error($conn)]);
    }
}
?>
