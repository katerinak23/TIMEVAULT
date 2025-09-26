<?php
require "../includes/db-connect.php";
global $conn;

require realpath(__DIR__ . '/../includes/send-email.php');

$errorMessages = [
    'firstName' => '',
    'lastName' => '',
    'email' => '',
    'password' => ''
];

if (isset($_POST['submit'])) {

    $firstName = $_POST['firstName'];
    $lastName = $_POST['lastName'];
    $email = $_POST['signUpEmail'];
    $password = $_POST['signUpPassword'];
    $username = $firstName . $lastName;

    // Validate first name
    if (strlen($firstName) < 2) {
        $errorMessages['firstName'] = "First name must be at least 2 characters.";
    } elseif (strlen($firstName) > 10) {
        $errorMessages['firstName'] = "First name must not exceed 10 characters.";
    }

    // Validate last name
    if (strlen($lastName) < 2) {
        $errorMessages['lastName'] = "Last name must be at least 2 characters.";
    } elseif (strlen($lastName) > 10) {
        $errorMessages['lastName'] = "Last name must not exceed 10 characters.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessages['email'] = "Invalid email format.";
    }

    // Validate password
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\W)(?=.*\d)[A-Za-z\d\W]{8,}$/', $password)) {
        $errorMessages['password'] = "Password must be 8+ chars, include letters, numbers, and symbols.";
    }

    // Check if email already exists
    $query = "SELECT id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $errorMessages['email'] = "An account with this email already exists.";
    }
    mysqli_stmt_close($stmt);


    if (!array_filter($errorMessages)) {
        // Hash the password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // Generate a unique verification code
        $verificationCode = bin2hex(random_bytes(32));

        // Prepare the SQL statement
        $query = "INSERT INTO users (username, email, password, verification_code, activated) VALUES (?, ?, ?, ?, 0)";

        $stmt = mysqli_prepare($conn, $query);

        if (!$stmt) {
            $error = "Failed to prepare the SQL statement.";
        }

        // Bind parameters and execute statement
        mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $hashedPassword, $verificationCode);
        if (mysqli_stmt_execute($stmt)) {
            $user_id = mysqli_insert_id($conn);
            $insert_achievement_sql = "INSERT INTO achievements (user_id) VALUES ($user_id)";
            mysqli_query($conn, $insert_achievement_sql);
            $insert_subscription_type_sql = "INSERT INTO subscriptions (user_id, subscription_type, start_date, end_date, is_active) VALUES ($user_id, 'free', NOW(), DATE_ADD(NOW(), INTERVAL 10 YEAR), 1)";
            mysqli_query($conn, $insert_subscription_type_sql);
            $insert_logs_sql = "INSERT INTO activity_log (user_id, activity) VALUES ($user_id, 'Registration successful')";
            mysqli_query($conn, $insert_logs_sql);

            sendVerificationEmail($email, $verificationCode);

            header("location: ../signup-success.php");
        } else {
            $error = "Error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

// Function to send verification email
function sendVerificationEmail($email, $verificationCode): string
{
    $templatePath = realpath(__DIR__ . '/emails/confirm-email.html');
    $replacements = [
        'verificationCode' => urlencode($verificationCode),
    ];
    $subject = 'Email Verification';

    return sendEmail($email, $subject, $templatePath, $replacements, $attachments = []);
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up - Timevault</title>

    <style>
        /* General Page Styles */
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
            display: flex;
            /*justify-content: center;*/
            align-items: center;
            height: 100vh;
        }

        .container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            padding: 30px;
            box-sizing: border-box;
            margin-left: 550px;
            margin-top: 50px;
        }

        /* Title Styling */
        .title {
            font-size: 24px;
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

        /* Form Elements */
        .input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }

        /* Input Focus Styles */
        .input:focus {
            border-color: #b30000;
            outline: none;
        }

        /* Button Styles */
        .button {
            width: 100%;
            padding: 12px;
            background-color: #b30000;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .button:hover {
            background-color: #990000;
        }

        /* Error Message Styling */
        p {
            color: red;
            font-size: 14px;
            text-align: center;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .container {
                padding: 20px;
                width: 90%;
            }

            .title {
                font-size: 20px;
            }
        }


    </style>
</head>

<body>
<?php include 'navbar.php'; ?>

<main>
    <div class="container" id="signUpContainer">
        <h1 class="title">Sign Up</h1>

        <form id="signUpForm" method="POST" action="">
            <input type="text" name="firstName" class="input" placeholder="First Name"
                   value="<?= htmlspecialchars($firstName ?? '') ?>" required>
            <p class="error-message"><?= $errorMessages['firstName'] ?></p>

            <input type="text" name="lastName" class="input" placeholder="Last Name"
                   value="<?= htmlspecialchars($lastName ?? '') ?>" required>
            <p class="error-message"><?= $errorMessages['lastName'] ?></p>

            <input type="email" name="signUpEmail" class="input" placeholder="Email"
                   value="<?= htmlspecialchars($email ?? '') ?>" required>
            <p class="error-message"><?= $errorMessages['email'] ?></p>

            <input type="password" name="signUpPassword" class="input" placeholder="Password" required>
            <p class="error-message"><?= $errorMessages['password'] ?></p>

            <button type="submit" class="button" name="submit">Sign Up</button>
        </form>

        <!-- New Text Link for Already Registered Users -->
        <p style="text-align: center; margin-top: 15px; color: black">
            Already registered?
            <a href="login.php" style="color: #b30000; text-decoration: none;">Log in here</a>.
        </p>

    </div>
</main>

<script>
    document.getElementById("signUpForm").addEventListener("submit", function (e) {
        // Get form elements
        const firstNameInput = document.querySelector("[name='firstName']");
        const lastNameInput = document.querySelector("[name='lastName']");
        const emailInput = document.querySelector("[name='signUpEmail']");
        const passwordInput = document.querySelector("[name='signUpPassword']");

        // Clear previous error messages
        document.querySelectorAll(".error-message").forEach(msg => msg.textContent = "");

        let isValid = true;

        // Validate first name
        if (firstNameInput.value.trim().length < 2) {
            displayError(firstNameInput, "First name must be at least 2 characters.");
            isValid = false;
        } else if (firstNameInput.value.trim().length > 10) {
            displayError(firstNameInput, "First name must not exceed 10 characters.");
            isValid = false;
        }

        // Validate last name
        if (lastNameInput.value.trim().length < 2) {
            displayError(lastNameInput, "Last name must be at least 2 characters.");
            isValid = false;
        } else if (lastNameInput.value.trim().length > 10) {
            displayError(lastNameInput, "Last name must not exceed 10 characters.");
            isValid = false;
        }

        // Validate email
        const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        if (!emailRegex.test(emailInput.value.trim())) {
            displayError(emailInput, "Please enter a valid email address.");
            isValid = false;
        }

        // Validate password
        const passwordRegex = /^(?=.*[A-Za-z])(?=.*\W)(?=.*\d)[A-Za-z\d\W]{8,}$/;
        if (!passwordRegex.test(passwordInput.value)) {
            displayError(passwordInput, "Password must be 8+ chars, include letters, numbers, and symbols.");
            isValid = false;
        }

        // Prevent form submission if there are errors
        if (!isValid) {
            e.preventDefault();
        }
    });

    /**
     * Function to display an error message below an input element
     * @param {HTMLInputElement} input - The input field
     * @param {string} message - The error message to display
     */
    function displayError(input, message) {
        const errorElement = input.nextElementSibling;
        if (errorElement && errorElement.classList.contains("error-message")) {
            errorElement.textContent = message;
        }
    }
</script>


</body>
</html>
