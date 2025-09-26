<?php
require "../includes/db-connect.php";
require "../includes/session-check.php";
global $conn;

$errorMessages = [
    'title' => '',
    'content' => '',
    'delivery_date' => '',
    'email' => ''
];

$previousValues = [
    'title' => '',
    'content' => '',
    'delivery_date' => '',
    'send_to' => ''
];

$modalMessages = []; // Array to store modal messages

if (isset($_POST['submit'])) {
    $userId = $_SESSION['user_id'];
    $title = htmlspecialchars($_POST['title']);
    $content = htmlspecialchars($_POST['content']);
    $delivery_date = $_POST['delivery_date'];
    $send_to = htmlspecialchars($_POST['send_to']);
    $visibility = isset($_POST['send_to_blog']) ? 'public' : 'private';

    if (strlen($title) < 3 || strlen($title) > 100) {
        $errorMessages['title'] = "Title must be between 3 and 100 characters.";
    }

    if (strlen($content) < 3 || strlen($content) > 1000) {
        $errorMessages['content'] = "Content must be between 3 and 1000 characters.";
    }

    if (!strtotime($delivery_date) || strtotime($delivery_date) < time()) {
        $errorMessages['delivery_date'] = "Delivery date must be a valid future date.";
    }

    if (!filter_var($send_to, FILTER_VALIDATE_EMAIL)) {
        $errorMessages['email'] = "Invalid email address.";
    }
    if (empty(array_filter($errorMessages))) {
        // Insert data into letters table
        $insert_letter_sql = "INSERT INTO letters (user_id, title, content, delivery_date, visibility, is_sent) VALUES (?, ?, ?, ?, ?, 0)";
        $stmt = mysqli_prepare($conn, $insert_letter_sql);

        if ($stmt === false) {
            die("Failed to prepare statement: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "issss", $userId, $title, $content, $delivery_date, $visibility);

        if (mysqli_stmt_execute($stmt)) {
            $letterId = mysqli_insert_id($conn);

            // Insert record into email_queue table
            $insert_queue_sql = "INSERT INTO email_queue (user_id, letter_id, send_at, is_sent, send_to) VALUES (?, ?, ?, 0, ?)";
            $queue_stmt = mysqli_prepare($conn, $insert_queue_sql);

            if ($queue_stmt === false) {
                die("Failed to prepare statement for email queue: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param($queue_stmt, "iiss", $userId, $letterId, $delivery_date, $send_to);

            if (mysqli_stmt_execute($queue_stmt)) {
                $modalMessages[] = "Letter and email queue entry saved successfully!";
            } else {
                $modalMessages[] = "Letter saved, but failed to insert into email queue: " . mysqli_stmt_error($queue_stmt);
            }

            mysqli_stmt_close($queue_stmt);
        } else {
            $modalMessages[] = "Failed to save the letter: " . mysqli_stmt_error($stmt);
        }

        mysqli_stmt_close($stmt);
    }
}

mysqli_close($conn);

// Pass modal messages to JavaScript
echo "<script>var modalMessages = " . json_encode($modalMessages) . ";</script>";
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Write a Letter</title>
    <link rel="stylesheet" href="write-letter.css">
</head>
<style>
    p.error-message {
        color: red;
        font-size: 14px;
        text-align: center;
        margin: 0px;
    }
    .form-row {
        display: block;
        margin-bottom: 10px;
    }
</style>
<body>
<div class="letter-container">
    <h1>Write a Letter</h1>
    <p>Share your words with someone special! Write a heartfelt letter, send it directly to their inbox, or even publish it for everyone to see. Make your message unforgettable.</p>
    <form action="write-letter.php" method="POST" id="writeLetterForm" style="margin-right: 20px">
        <input type="text" name="title" placeholder="Letter title" value="<?= htmlspecialchars($previousValues['title']) ?>" required>
        <p class="error-message"><?= $errorMessages['title'] ?></p>
        <textarea name="content" placeholder="Start writing your letter..." required><?= htmlspecialchars($previousValues['content']) ?></textarea>
        <p class="error-message"><?= $errorMessages['content'] ?></p>
        <div class="form-row">
            <input type="date" name="delivery_date" value="<?= htmlspecialchars($previousValues['delivery_date']) ?>" required>
            <p class="error-message"><?= $errorMessages['delivery_date'] ?></p>
        </div>
        <div class="form-row">
            <input type="email" name="send_to" placeholder="Enter recipient's email..." value="<?= htmlspecialchars($previousValues['send_to']) ?>" required>
            <p class="error-message"><?= $errorMessages['email'] ?></p>
        </div>
        <div class="form-row">
            <label>
                <input type="checkbox" name="send_to_blog" <?= isset($_POST['send_to_blog']) ? 'checked' : '' ?>> Also send to Blog
            </label>
        </div>
        <button type="submit" name="submit">Send</button>
    </form>
</div>


<div id="bootstrap-container">
<div class="modal fade" id="achievementModal" tabindex="-1" aria-labelledby="achievementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="achievementModalLabel">Letter Saved!</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modalMessages">
                <!-- Messages will be inserted here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>

<script>
    document.getElementById("writeLetterForm").addEventListener("submit", function (e) {
        let isValid = true;

        // Clear previous error messages
        document.querySelectorAll(".error-message").forEach(msg => msg.textContent = "");

        // Validate title
        const titleInput = document.querySelector("[name='title']");
        if (titleInput.value.trim().length < 3) {
            displayError(titleInput, "Title must be at least 3 characters.");
            isValid = false;
        }
        if (titleInput.value.trim().length > 100) {
            displayError(titleInput, "Title must not exceed 100 characters.");
            isValid = false;
        }

        // Validate content
        const contentInput = document.querySelector("[name='content']");
        if (contentInput.value.trim().length < 3) {
            displayError(contentInput, "Content must be at least 3 characters.");
            isValid = false;
        }
        if (contentInput.value.trim().length > 1000) {
            displayError(contentInput, "Content must not exceed 1000 characters.");
            isValid = false;
        }

        // Validate email
        const emailInput = document.querySelector("[name='send_to']");
        const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        if (!emailRegex.test(emailInput.value.trim())) {
            displayError(emailInput, "Please enter a valid email address.");
            isValid = false;
        }

        // Validate delivery date
        const deliveryDateInput = document.querySelector("[name='delivery_date']");
        const today = new Date();
        const deliveryDate = new Date(deliveryDateInput.value);
        if (!deliveryDateInput.value || deliveryDate < today) {
            displayError(deliveryDateInput, "Delivery date must be in the future.");
            isValid = false;
        }

        // Prevent form submission if invalid
        if (!isValid) {
            e.preventDefault();
        }
    });

    function displayError(input, message) {
        const errorElement = input.nextElementSibling;
        if (errorElement && errorElement.classList.contains("error-message")) {
            errorElement.textContent = message;
        }
    }

</script>
<script src="../assets/js/modal.js"></script>




</body>
</html>
