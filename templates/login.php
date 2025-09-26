<?php
session_start();
require "../includes/db-connect.php";
require "../includes/token-management.php";
require "../includes/send-email.php";
require "password_reset.php";

global $conn;
global $tooManyAttempts;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['loginEmail'])) {
        $email = $_POST['loginEmail'];
        $userIdQuery = "SELECT id, activated, role FROM users WHERE email = '$email'";  // Add role to the query
        $result = mysqli_query($conn, $userIdQuery);
        $user = mysqli_fetch_assoc($result);

        $userId = $user['id'] ?? 0;
        $isActivated = $user['activated'] ?? 0;
        $userRole = $user['role'] ?? '';  // Store the role

        $tooManyAttempts = false;
        $query = "SELECT COUNT(*) AS attempts, MAX(created_at) AS last_failed_login FROM activity_log 
              WHERE user_id = $userId AND activity = 'Failed to login. Wrong password.' 
              AND created_at > (NOW() - INTERVAL 30 MINUTE)";
        $result = mysqli_query($conn, $query);
        $activityRow = mysqli_fetch_assoc($result);
        $attempts = $activityRow['attempts'];

        $last_failed_login = $activityRow['last_failed_login'];

        if ((int)$attempts >= 7) {
            $tooManyAttempts = true;
        }
    } else {
        $email = '';
    }
    $password = $_POST['loginPassword'] ?? '';
    $error = '';

    if (!$tooManyAttempts) {
        if (empty($email) || empty($password)) {
            $error = "All fields are required.";
        } else {
            $query = "SELECT users.id, users.password, users.activated, users.role, users.username, subscriptions.subscription_type 
                FROM users LEFT JOIN subscriptions ON users.id = subscriptions.user_id
                WHERE users.email = ?";
            $stmt = mysqli_prepare($conn, $query);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if ($row = mysqli_fetch_assoc($result)) {
                    if ($row['activated'] == 0) {
                        $error = "Account is not activated. Please check your email for the verification link.";
                    } elseif (password_verify($password, $row['password'])) {
                        $_SESSION['user_id'] = $row['id'];
                        $_SESSION['role'] = $row['role'];
                        $_SESSION['email'] = $email;
                        $_SESSION['username'] = $row['username'];
                        $_SESSION['sub_type'] = $row['subscription_type'];

                        if (isset($_POST['rememberMe'])) {
                            $token = generateToken();
                            setToken($conn, $row['id'], $token);
                        }

                        $query = "INSERT INTO activity_log (user_id, activity) VALUES (?, 'Login successful')";
                        $stmt = mysqli_prepare($conn, $query);
                        mysqli_stmt_bind_param($stmt, "i", $row['id']);
                        mysqli_stmt_execute($stmt);

                        // Redirect based on role
                        if ($row['role'] == 'admin') {
                            header("Location: admin.php");
                        } else {
                            header("Location: user.php");
                        }
                        exit();
                    } else {
                        $query = "INSERT INTO activity_log (user_id, activity) VALUES (?, 'Failed to login. Wrong password.')";
                        $stmt = mysqli_prepare($conn, $query);
                        mysqli_stmt_bind_param($stmt, "i", $row['id']);
                        mysqli_stmt_execute($stmt);
                        $error = "Incorrect username or password.";
                    }
                } else {
                    $error = "Incorrect username or password.";
                }

                mysqli_stmt_close($stmt);
            } else {
                $error = "Database query failed.";
            }
        }
    }
}


if (isset($_COOKIE['remember_me'])) {
    $token = $_COOKIE['remember_me'];
    $userId = validateToken($conn, $token);

    if ($userId) {
        $_SESSION['user_id'] = $userId;
        $_SESSION['role'] = $userRole;  // Set the role in session

        echo "<script>
            const confirmation = confirm('Would you like to resume your previous session?');
            if (confirmation) {
                if ('{$_SESSION['role']}' === 'admin') {
                    window.location.href = 'admin.php';  // Redirect to admin page if the role is admin
                } else {
                    window.location.href = 'user.php';  // Redirect to user page otherwise
                }
            } else {
                alert('Session not resumed. Please log in manually.');
            }
        </script>";
    } else {
        setcookie('remember_me', '', time() - 3600, "/");
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Timevault</title>
    <style>
        /* General Page Styles */
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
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
        }

        .title {
            font-size: 24px;
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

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

        .input:focus {
            border-color: #b30000;
            outline: none;
        }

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

        .button.disabled {
            background-color: #ddd;
            cursor: not-allowed;
        }

        p {
            color: red;
            font-size: 14px;
            text-align: center;
        }

        .countdown {
            color: red;
            text-align: center;
            font-size: 16px;
        }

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
        <h1 class="title">Log in</h1>

        <?php if (isset($error)) {
            echo "<p style='color: red;'>$error</p>";
        } ?>

        <form id="logInForm" method="POST">
            <input type="email" name="loginEmail" class="input" placeholder="Email" required>
            <input type="password" name="loginPassword" class="input" placeholder="Password" required>
            <div class="countdown" id="countdown"></div>
            <div style="margin: 10px 0;">
                <input type="checkbox" name="rememberMe" id="rememberMe">
                <label for="rememberMe" style="font-size: 14px; color: #333;">Remember me</label>
            </div>

            <button type="submit" class="button" name="submit" id="submit">Log in</button>
        </form>

        <!-- New Forgot Password Section -->
        <div id="forgotPasswordSection" style="display: <?= isset($_GET['forgot_password']) ? 'block' : 'none'; ?>;">
            <form method="POST" action="login.php?forgot_password=1">
                <input type="email" name="forgotPasswordEmail" class="input" placeholder="Enter your email" required>
                <button type="submit" class="button">Send Code</button>
            </form>
        </div>


        <!-- New Verification Section -->
        <div id="verificationSection" style="display: <?= isset($_GET['verification']) ? 'block' : 'none'; ?>;">
            <form method="POST">
                <input type="text" name="verificationCode" class="input" placeholder="Enter verification code" required>
                <button type="submit" class="button">Verify Code</button>
            </form>
        </div>

        <!-- New Reset Password Section -->
        <div id="resetPasswordSection" style="display: <?= isset($_GET['reset_password']) ? 'block' : 'none'; ?>;">
            <form method="POST">
                <input type="password" name="newPassword" class="input" placeholder="Enter new password" required>
                <button type="submit" class="button">Reset Password</button>
            </form>
        </div>

        <?php if (isset($_SESSION['forgot_password_message'])): ?>
            <p style="color: green;"><?= $_SESSION['forgot_password_message']; ?></p>
            <?php unset($_SESSION['forgot_password_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['forgot_password_error'])): ?>
            <p style="color: red;"><?= $_SESSION['forgot_password_error']; ?></p>
            <?php unset($_SESSION['forgot_password_error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['verification_error'])): ?>
            <p style="color: red;"><?= $_SESSION['verification_error']; ?></p>
            <?php unset($_SESSION['verification_error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['verification_message'])): ?>
            <p style="color: green;"><?= $_SESSION['verification_message']; ?></p>
            <?php unset($_SESSION['verification_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['reset_password_message'])): ?>
            <p style="color: green;"><?= $_SESSION['reset_password_message']; ?></p>
            <?php unset($_SESSION['reset_password_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['reset_password_error'])): ?>
            <p style="color: red;"><?= $_SESSION['reset_password_error']; ?></p>
            <?php unset($_SESSION['reset_password_error']); ?>
        <?php endif; ?>

        <!-- New Text Link -->
        <p style="text-align: center; margin-top: 15px; color: black">
            Don't have an account?
            <a href="register.php" style="color: #b30000; text-decoration: none;">Sign up here</a>.
        </p>

        <p style="text-align: center; margin-top: 15px; color: black">
            <a href="#" id="forgotPasswordLink" style="color: #b30000; text-decoration: none;">Forgot Password?</a>
        </p>


    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const submitButton = document.getElementById("submit");
        submitButton.addEventListener('click', function (event) {
            const email = document.getElementsByName('loginEmail')[0].value.trim();
            const password = document.getElementsByName('loginPassword')[0].value.trim();

            if (!email || !password) {
                <?php $error = 'Please fill in all fields.'; ?>
                document.querySelector("#signUpContainer p").innerText = '<?php echo $error; ?>';
                event.preventDefault();
            }
        });


        // Limited attempts logic
        <?php if (isset($tooManyAttempts) && $tooManyAttempts): ?>
        submitButton.classList.add("disabled");
        submitButton.disabled = true;

        const countdownElement = document.getElementById("countdown");
        const lastFailedLogin = new Date("<?php echo $last_failed_login; ?>");
        const now = new Date();
        const remainingTime = 30 * 60 * 1000 - (now.getTime() - lastFailedLogin.getTime());

        let countdown = remainingTime / 1000;
        const interval = setInterval(() => {
            const minutes = Math.floor(countdown / 60);
            const seconds = Math.floor(countdown % 60);

            countdownElement.textContent = `Too many attempts. Please wait ${minutes}m ${seconds}s.`;
            countdown--;

            if (countdown <= 0) {
                clearInterval(interval);
                countdownElement.textContent = "";
                submitButton.classList.remove("disabled");
                submitButton.disabled = false;
            }
        }, 1000);
        <?php endif; ?>

        // Forgot Password Logic
        const forgotPasswordLink = document.getElementById('forgotPasswordLink');
        const forgotPasswordSection = document.getElementById('forgotPasswordSection');
        const verificationSection = document.getElementById('verificationSection');
        const resetPasswordSection = document.getElementById('resetPasswordSection');


        forgotPasswordLink.addEventListener('click', function () {
            forgotPasswordSection.style.display = 'block';
        });

        // Event listeners for form transitions
        forgotPasswordSection.querySelector('form').addEventListener('submit', function () {
            forgotPasswordSection.style.display = 'none';
            verificationSection.style.display = 'block';
        });

        verificationSection.querySelector('form').addEventListener('submit', function () {
            verificationSection.style.display = 'none';
            resetPasswordSection.style.display = 'block';
        });

        resetPasswordSection.querySelector('form').addEventListener('submit', function () {

            resetPasswordSection.style.display = 'none';
        });
    });
</script>

</body>
</html>
