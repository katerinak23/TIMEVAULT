<?php
global $conn;
require "../includes/session-check.php";
require "../includes/db-connect.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uploadDir = '../uploads/media/';
    $filePaths = [];

    $userId = $_SESSION['user_id'];
    $email = $_POST['email'];
    $title = $_POST['title'];
    $date = $_POST['date'];

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    foreach ($_FILES['media']['tmp_name'] as $index => $tmpName) {
        $fileName = basename($_FILES['media']['name'][$index]); // Get the original file name
        $targetPath = $uploadDir . $fileName; // Full path to save the file

        // Move the uploaded file to the target directory
        if (move_uploaded_file($tmpName, $targetPath)) {
            $filePaths[] = $fileName; // Save the file path to the array
        } else {
            echo "Error uploading file: " . $fileName;
            exit;
        }
    }

    // Concatenate file paths into a single string
    $filePathsString = implode(",", $filePaths);

    // Insert into media table
    $stmt = $conn->prepare("INSERT INTO media (user_id, file_path) VALUES (?, ?)");
    $stmt->bind_param("is", $userId, $filePathsString);

    if ($stmt->execute()) {
        $mediaId = $stmt->insert_id;

        // Add to email_queue table
        $stmtEmailQueue = $conn->prepare("
            INSERT INTO email_queue (user_id, media_id, send_at, send_to)
            VALUES (?, ?, ?, ?)
        ");
        $stmtEmailQueue->bind_param("iiss", $userId, $mediaId, $date, $email);

        if ($stmtEmailQueue->execute()) {
            echo "Memories uploaded and email scheduled successfully!";
            // Redirect to user.php after successful operation
            header("Location: user.php");
            exit; // Ensure no further code executes after redirection
        } else {
            echo "Error scheduling email: " . $stmtEmailQueue->error;
        }

        $stmtEmailQueue->close();
    } else {
        echo "Error saving memories: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Memories</title>
    <link rel="stylesheet" href="uploadmemories.css">
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const fileInput = document.getElementById("fileInput");
            const fileListDiv = document.getElementById("fileList");

            fileInput.addEventListener("change", () => {
                fileListDiv.innerHTML = "";
                Array.from(fileInput.files).forEach((file, index) => {
                    const fileEntry = document.createElement("div");
                    fileEntry.textContent = `${index + 1}. ${file.name}`;
                    fileListDiv.appendChild(fileEntry);
                });
            });
        });
    </script>
</head>
<body>
<div class="container">
    <h1>📷 Upload Memories</h1>
    <p>Time flies, memories last forever! Sending some retro love your way <3</p>

    <form id="uploadMemoriesForm" enctype="multipart/form-data" method="POST" action="uploadmemories.php">
        <div class="upload-section">
            <input type="text" id="titleInput" name="title" placeholder="Enter memory title" required>
        </div>

        <div class="upload-section">
            <input type="email" id="emailInput" name="email" placeholder="Enter recipient's email" required>
        </div>

        <div class="upload-section">
            <input type="date" id="dateInput" name="date" required>
        </div>

        <div class="upload-section">
            <input type="file" id="fileInput" name="media[]" multiple accept="image/*,video/*">
            <div id="fileList"></div>
        </div>

        <div class="button-container">
            <button type="submit" id="sendButton">Send Memories</button>
        </div>
    </form>
</div>
</body>
</html>
