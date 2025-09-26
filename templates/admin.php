<?php
require "../includes/db-connect.php";
global $conn;

require realpath(__DIR__ . '/../includes/send-email.php');

$errorMessages = [
    'name' => '',
    'surname' => '',
    'email' => '',
    'password' => ''
];

if (isset($_POST['submit'])) {
    $name = $_POST['name'];
    $surname = $_POST['surname'];
    $email = $_POST['signUpEmail'];
    $password = $_POST['signUpPassword'];
    $username = $name . $surname;

    // Validate first name
    if (strlen($name) < 2) {
        $errorMessages['name'] = "First name must be at least 2 characters.";
    } elseif (strlen($name) > 10) {
        $errorMessages['name'] = "First name must not exceed 10 characters.";
    }

    // Validate surname
    if (strlen($surname) < 2) {
        $errorMessages['surname'] = "Surname must be at least 2 characters.";
    } elseif (strlen($surname) > 10) {
        $errorMessages['surname'] = "Surname must not exceed 10 characters.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessages['email'] = "Invalid email format.";
    }

    // Validate password
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\W)(?=.*\d)[A-Za-z\d\W]{8,}$/', $password)) {
        $errorMessages['password'] = "Password must be 8+ chars, include letters, numbers, and symbols.";
    }

    // If no validation errors, check if email exists
    if (empty(array_filter($errorMessages))) {
        $query = "SELECT id FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errorMessages['email'] = "An account with this email already exists.";
        }
        mysqli_stmt_close($stmt);
    }

    // If there are no errors, insert the user into the database
    if (empty(array_filter($errorMessages))) {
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
            sendVerificationEmail($email, $verificationCode);
            header("location: ../signup-success.php");
            exit();
        } else {
            $error = "Error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

// Function to send verification email
function sendVerificationEmail($email, $verificationCode) : string {
    $templatePath = realpath(__DIR__ . '/emails/confirm-email.html');
    $replacements = [
        'verificationCode' => urlencode($verificationCode),
    ];
    $subject = 'Email Verification';

    return sendEmail($email, 'User', $subject, $templatePath, $replacements);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $deleteUserId = intval($_POST['delete_user_id']); // Get the user ID from the form

    $deleteQuery = "DELETE FROM letter_app.users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $deleteQuery);
    mysqli_stmt_bind_param($stmt, "i", $deleteUserId);

    if (mysqli_stmt_execute($stmt)) {
        // Redirect to the same page to refresh the user list
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } else {
        echo "Error deleting user: " . mysqli_error($conn);
    }

    mysqli_stmt_close($stmt);
}


function getUsers($conn, $searchQuery = ''): array
{
    $query = "SELECT id, username, email, password, role FROM letter_app.users";

    if (!empty($searchQuery)) {
        $searchQuery = mysqli_real_escape_string($conn, $searchQuery);
        $query .= " WHERE username LIKE '%$searchQuery%'";
    }

    $result = mysqli_query($conn, $query);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

$searchQuery = $_GET['username'] ?? '';
$users = getUsers($conn, $searchQuery);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save-changes'])) {
    // Initialize error messages array
    $errorMessages = [];

    // Ensure values are set
    $username = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $userId = $_POST['id'] ?? 0;
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    // Validate username
    if (strlen($username) < 4) {
        $errorMessages['username'] = "Username must be at least 4 characters.";
    } elseif (strlen($username) > 20) {
        $errorMessages['username'] = "Username must not exceed 20 characters.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessages['email'] = "Invalid email format.";
    }

    // Validate password if provided
     if (!empty($password) && !preg_match('/^(?=.*[A-Za-z])(?=.*\W)(?=.*\d)[A-Za-z\d\W]{8,}$/', $password)) {
         $errorMessages['password'] = "Password must be 8+ chars, include letters, numbers, and symbols.";
     }

    // Check if email already exists
    $query = "SELECT id FROM letter_app.users WHERE email = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "si", $email, $userId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $errorMessages['email'] = "An account with this email already exists.";
    }
    mysqli_stmt_close($stmt);

    // Check if username already exists
    $query = "SELECT id FROM letter_app.users WHERE username = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "si", $username, $userId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $errorMessages['username'] = "An account with this username already exists.";
    }
    mysqli_stmt_close($stmt);

    // If there are no errors, proceed with the update
    if (empty($errorMessages) && $userId) {

        if (!empty($password)) {
            // If password is provided, update all fields including password
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $updateQuery = "UPDATE letter_app.users SET username = ?, email = ?, password = ?, role = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($stmt, "ssssi", $username, $email, $hashedPassword, $role, $userId);
        } else {
            // If password is not provided, update fields except password
             $updateQuery = "UPDATE letter_app.users SET username = ?, email = ?, role = ? WHERE id = ?";
             $stmt = mysqli_prepare($conn, $updateQuery);
             mysqli_stmt_bind_param($stmt, "sssi", $username, $email, $role, $userId);
        }

        // Execute the query
        if (mysqli_stmt_execute($stmt)) {
            // Redirect to refresh the page and display updated information
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            echo "Error updating user: " . mysqli_error($conn);
        }

        mysqli_stmt_close($stmt);
    } else {
        // Display error messages
        foreach ($errorMessages as $field => $message) {
            echo "<p>$message</p>";
        }
    }
}

$letters = [];
$letter_users = [];

$recordings = [];
$recording_users = [];

$medias = [];
$media_users = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['done'])) {
    // Get the values from POST
    $specificDate = $_POST['specific-date'] ?? '';
    $monthSelection = $_POST['month-selection'] ?? ''; // For month-year input
    $specificYear = $_POST['specific-year'] ?? '';

    // Function to construct query for letters, recordings, and medias
    function getQueryData($type, $specificDate, $monthSelection, $specificYear) {
        switch ($type) {
            case 'letters':
                return [
                    "SELECT delivery_date, user_id, title FROM letter_app.letters",
                    "delivery_date",
                    "user_id",
                    "title"
                ];
            case 'recordings':
                return [
                    "SELECT audios.file_path, users.username, email_queue.send_at FROM letter_app.email_queue INNER JOIN letter_app.audios ON email_queue.audio_id = audios.id INNER JOIN letter_app.users ON email_queue.user_id = users.id",
                    "send_at",
                    "file_path",
                    "username"
                ];
            case 'medias':
                return [
                    "SELECT media.file_path, users.username, email_queue.send_at FROM letter_app.email_queue INNER JOIN letter_app.media ON email_queue.media_id = media.id INNER JOIN letter_app.users ON email_queue.user_id = users.id",
                    "send_at",
                    "file_path",
                    "username"
                ];
        }
    }

    // Function to get the data from DB based on type
    function fetchData($conn, $type, $specificDate, $monthSelection, $specificYear) {
        list($query, $dateColumn, $fileColumn, $userColumn) = getQueryData($type, $specificDate, $monthSelection, $specificYear);
        $conditions = [];
        $params = [];

        // If specific date is provided
        if (!empty($specificDate)) {
            $conditions[] = "$dateColumn = ?";
            $params[] = $specificDate;
        }

        // If month and year selection is provided
        if (!empty($monthSelection)) {
            list($year, $month) = explode('-', $monthSelection);
            $conditions[] = "DATE_FORMAT($dateColumn, '%Y-%m') = ?";
            $params[] = sprintf('%04d-%02d', $year, $month);
        }

        // If only specific year is provided
        if (!empty($specificYear) && empty($monthSelection)) {
            $conditions[] = "YEAR($dateColumn) = ?";
            $params[] = $specificYear;
        }

        // Append conditions to query if any are set
        if (!empty($conditions)) {
            $query .= " WHERE " . implode(' AND ', $conditions);
        }

        // Prepare and execute the query
        $stmt = mysqli_prepare($conn, $query);
        if ($stmt === false) {
            die('MySQL Error: ' . mysqli_error($conn));
        }

        // Bind parameters dynamically
        if (!empty($params)) {
            $types = str_repeat('s', count($params)); // Assuming all parameters are strings
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }

        // Execute the query
        $result = mysqli_stmt_execute($stmt);
        if ($result) {
            $result = mysqli_stmt_get_result($stmt);
            return mysqli_fetch_all($result, MYSQLI_ASSOC);
        } else {
            die('Error executing query: ' . mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);
    }

    // Fetch data for letters, recordings, and medias
    $letters = fetchData($conn, 'letters', $specificDate, $monthSelection, $specificYear);
    $recordings = fetchData($conn, 'recordings', $specificDate, $monthSelection, $specificYear);
    $medias = fetchData($conn, 'medias', $specificDate, $monthSelection, $specificYear);

    // Fetch all users for mapping
    $allUsers = getUsers($conn);
    foreach ($allUsers as $user) {
        $letter_users[$user['id']] = $user['username'];
        $recording_users[$user['id']] = $user['username'];
        $media_users[$user['id']] = $user['username'];
    }
}


include "adminnavbar.php"
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #fefefe;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .admin-dashboard {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
            width: 90%;
            max-width: 1200px;
            background: #f9f9f9;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        header {
            grid-column: span 2;
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
            background-image: url("Images/bg3.jpeg"); /* Replace with your image URL */
            background-size: cover; /* Ensures the image covers the header area */
            background-position: center;
            background-repeat: no-repeat; /* Prevents tiling of the image */
            color: white; /* Makes text more readable if needed */
            position: relative; /* Allows z-index control */
            border-radius: 10px 10px 0 0; /* Optional rounded corners */
        }

        header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5); /* Adjust opacity for darker overlay */
            z-index: -1; /* Keeps the overlay behind the content */
        }


        .admin-info {
            display: flex;
            flex-direction: column;
            align-items: center;
            color: #8b0000;
        }

        .admin-info .avatar {
            width: 80px;
            height: 80px;
            background-color: #ddd;
            border-radius: 50%;
            margin-bottom: 10px;
        }

        .calendar, .actions, .user-management, .add-user {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .calendar {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            gap: 5px;
        }

        .date-selection {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .done{
            background-color: #721c24 ;
            border: 1px solid #f5c6cb;
            color: #f8d7da;
            padding: 10px 20px;
            border-radius: 20px;
            cursor: pointer;
            margin: 0 5px;
        }
        .calendar .date-controls button {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 10px 20px;
            border-radius: 20px;
            cursor: pointer;
            margin: 0 5px;
        }

        .calendar .date-display {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            font-size: 18px;
            color: #333;
        }

        .calendar .date-display h1 {
            font-size: 50px;
            margin: 10px 0;
        }

        .actions button {
            display: block;
            width: 100%;
            margin-bottom: 10px;
            padding: 15px;
            font-size: 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            background-color: #f8d7da;
            color: #721c24;
            text-align: left;
            transition: background-color 0.3s;
        }

        .actions button:hover {
            background-color: #f5c6cb;
        }

        .user-management {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .user-management .search-user input {
            min-width: 350px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }

        .user-management .user-list ul {
            list-style: none;
            padding: 0;
            margin: 0;
            height: 270px;
            overflow: hidden;
            overflow-y: scroll;
        }

        .user-management .user-list ul li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        .user-management .user-list ul li:last-child {
            border-bottom: none;
        }

        .user-management .user-list button {
            background-color: #6c757d;
            color: #fff;
            border: none;
            border-radius: 5px;
            padding: 5px 10px;
            cursor: pointer;
        }

        .add-user form {
            display: flex;
            flex-direction: column;
        }

        .add-user form input,
        .add-user form button {
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
            font-size: 16px;
        }

        .add-user form button {
            background-color: #721c24;
            color: white;
            cursor: pointer;
            border: none;
        }

        .add-user form button:hover {
            background-color: #8b0000;
        }
        .edit-account-btn {
            margin-top: 10px;
            padding: 10px 20px;
            border-radius: 5px;
            background-color: #721c24;
            color: white;
            cursor: pointer;
            border: none;
            font-size: 16px;
        }

        .edit-account-btn:hover {
            background-color: #8b0000;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            width: 90%;
            max-width: 400px;
        }

        .modal-content h3 {
            margin-top: 0;
        }

        .modal-content form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .modal-content form input,
        .modal-content form button {
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }

        .modal-content form button {
            background-color: #721c24;
            color: white;
            cursor: pointer;
            border: none;
        }

        .modal-content form button:hover {
            background-color: #8b0000;
        }

        p.error-message {
            color: red;
            font-size: 14px;
            text-align: center;
        }

        .user-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        #user-count {
            margin: 0;
            font-size: 16px;
            font-weight: bold;
            color: #8b0000;
            padding-left: 10px;
        }

    </style>
</head>
<body>


<div class="admin-dashboard">
    <header>
        <br>
        <br>
        <br>
        <div class="admin-info">
            <div class="avatar"></div>
            <h2>Admin</h2>
            <button id="edit-account" class="edit-account-btn">Edit Account</button>
        </div>
    </header>

    <form method="POST" action="" id="date-form">
        <div class="calendar">
            <div id="selected-data-type">
                <p>Currently viewing: <span id="data-type-label">Letters</span></p>
            </div>
            <div class="date-controls">
                <button id="day">Day</button>
                <button id="month1">Month</button>
                <button id="year1">Year</button>
            </div>
            <div class="date-selection">
                <input type="date" id="specific-date" name="specific-date" style="display: none; margin: 15px 0px; width: 150px;" />
                <input type="month" id="month-selection" name="month-selection" style="display: none; margin: 15px 0px; width: 150px;" />
                <input type="number" id="specific-year" name="specific-year" style="display: none; margin: 15px 0px; width: 150px;" min="1900" max="2100" placeholder="Enter Year" />
                <button type="submit" name="done" class="done" id="done" style="display: none; width: 240px;"> Done</button>
            </div>
            <div class="date-display">
                <?php
                // Initialize the filter message and count
                $filterMessage = "";
                $lettersCount = count($letters);
                $recordingsCount = count($recordings);
                $mediasCount = count($medias);

                // Determine which filter was applied
                if (!empty($specificDate)) {
                    $filterMessage = "Selected Date: " . htmlspecialchars($specificDate);
                } elseif (!empty($monthSelection)) {
                    $filterMessage = "Selected Month: " . htmlspecialchars($monthSelection);
                } elseif (!empty($specificYear)) {
                    $filterMessage = "Selected Year: " . htmlspecialchars($specificYear);
                } else {
                    $filterMessage = "No filter applied.";
                }
                ?>

                <!-- Display the filter and letter count -->
                <p><?= $filterMessage ?></p>
                <p>Number of Letters Found: <?= $lettersCount ?></p>
                <p>Number of Recordings Found: <?= $recordingsCount ?></p>
                <p>Number of Medias Found: <?= $mediasCount ?></p>


            </div>

        </div>
    </form>

    <div class="actions">
        <button id="show-letters">Show letters</button>
        <div id="showing-letters" style="display: none;">
            <h1 style="margin: 0px 5px;">Filtered Letters</h1>
            <?php if (empty($letters)): ?>
                <p>No letters found for the selected date.</p>
            <?php else: ?>

            <div style="width: 100%; height: 200px; overflow-y: scroll;">
                <table style="width: 100%; border-collapse: collapse; margin: 20px 5px; ">
                    <tr>
                        <th style="border: 1px solid #ddd; padding: 8px;">User</th>
                        <th style="border: 1px solid #ddd; padding: 8px;">Title</th>
                        <th style="border: 1px solid #ddd; padding: 8px;">Delivery Date</th>
                    </tr>
                    <?php foreach ($letters as $letter): ?>
                        <tr style="text-align: center">
                            <td style="border: 1px solid #ddd; padding: 8px;"><?= htmlspecialchars($letter_users[$letter['user_id']] ?? 'Unknown User') ?></td>
                            <td style="border: 1px solid #ddd; padding: 8px;"><?= htmlspecialchars($letter['title']) ?></td>
                            <td style="border: 1px solid #ddd; padding: 8px;"><?= htmlspecialchars($letter['delivery_date']) ?></td>
                        </tr>
                    <?php endforeach; ?>

                </table>
            </div>
            <?php endif; ?>
        </div>

        <button id="show-recordings">Show recordings</button>
        <div id="showing-recordings" style="display: none;">
            <h1 style="margin: 0px 5px;">Filtered Recordings</h1>
            <?php if (empty($recordings)): ?>
                <p>No recordings found for the selected date.</p>
            <?php else: ?>

                <div style="width: 100%; height: 200px; overflow-y: scroll;">
                    <table style="width: 100%; border-collapse: collapse; margin: 20px 5px; ">
                        <tr>
                            <th style="border: 1px solid #ddd; padding: 8px;">User</th>
                            <th style="border: 1px solid #ddd; padding: 8px;">Title</th>
                            <th style="border: 1px solid #ddd; padding: 8px;">Delivery Date</th>
                        </tr>
                        <?php foreach ($recordings as $record): ?>
                            <tr style="text-align: center">
                                <td style="border: 1px solid #ddd; padding: 8px;"><?= htmlspecialchars($record['username'] ?? 'Unknown User') ?></td>
                                <td style="border: 1px solid #ddd; padding: 8px;"><?= htmlspecialchars($record['file_path']) ?></td>
                                <td style="border: 1px solid #ddd; padding: 8px;"><?= htmlspecialchars($record['send_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                    </table>
                </div>
            <?php endif; ?>
        </div>



        <button id="show-media">Show photos/videos</button>
        <div id="showing-media" style="display: none;">
            <h1 style="margin: 0px 5px;">Filtered Medias</h1>
            <?php if (empty($medias)): ?>
                <p>No medias found for the selected date.</p>
            <?php else: ?>

                <div style="width: 100%; height: 200px; overflow-y: scroll;">
                    <table style="width: 100%; border-collapse: collapse; margin: 20px 5px; ">
                        <tr>
                            <th style="border: 1px solid #ddd; padding: 8px;">User</th>
                            <th style="border: 1px solid #ddd; padding: 8px;">Title</th>
                            <th style="border: 1px solid #ddd; padding: 8px;">Delivery Date</th>
                        </tr>
                        <?php foreach ($medias as $media): ?>
                            <tr style="text-align: center">
                                <td style="border: 1px solid #ddd; padding: 8px;"><?= htmlspecialchars($media['username'] ?? 'Unknown User') ?></td>
                                <td style="border: 1px solid #ddd; padding: 8px;"><?= htmlspecialchars($media['file_path']) ?></td>
                                <td style="border: 1px solid #ddd; padding: 8px;"><?= htmlspecialchars($media['send_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                    </table>
                </div>
            <?php endif; ?>
        </div>



        <button id="show-all">Show all</button>
        <div id="showing-all" style="display: none;"> </div>

    </div>

    <div class="user-management">
        <div class="search-user">
            <!-- Form will reload the page with search query -->
            <form method="GET" action="">
                <input type="text" id="searchUserInput" name="username" placeholder="Search user"
                       value="<?php echo htmlspecialchars($searchQuery); ?>" size="25" />
            </form>
        </div>

        <div class="user-list">
            <?php
            // Display user count
            echo '<p id="user-count">' . count($users) . ' Users</p>';
            echo '<ul>';

            // Display the list of users
            foreach ($users as $user) {
                echo '<li>' . htmlspecialchars($user['username']) .
                        ' <form method="POST" action="" style="display:inline;">
                            <input type="hidden" name="delete_user_id" value="' . $user['id'] . '">
                            
                            <button type="button" class="edit-user-account-btn"
                                data-user-id="' . $user['id'] . '"
                                data-username="' . htmlspecialchars($user['username']) . '"
                                data-email="' . htmlspecialchars($user['email']) . '" 
                                data-role="' . htmlspecialchars($user['role']) . '">
                                Edit Account
                            </button>
            
                            <button type="submit" name="delete_user">Delete</button>
                        </form>
                    </li>';
            }
            echo '</ul>';
            ?>
        </div>
    </div>


    <div class="add-user">
        <h3>Add User</h3>
        <form id="signUpForm" method="POST" action="">
            <input type="text" name="name" class="input" placeholder="Name" value="<?= htmlspecialchars($name ?? '') ?>" required>
            <p class="error-message"><?= $errorMessages['name'] ?></p>

            <input type="text" name="surname" class="input" placeholder="Surname" value="<?= htmlspecialchars($surname ?? '') ?>" required>
            <p class="error-message"><?= $errorMessages['surname'] ?></p>

            <input type="email" name="signUpEmail" class="input" placeholder="Email" value="<?= htmlspecialchars($email ?? '') ?>" required>
            <p class="error-message"><?= $errorMessages['email'] ?></p>

            <input type="password" name="signUpPassword" class="input" placeholder="Password" required>
            <p class="error-message"><?= $errorMessages['password'] ?></p>

            <button type="submit" class="button" name="submit">Add</button>
        </form>
    </div>

</div>


<script src="/assets/js/inactivity.js"></script>

<script>
    document.getElementById("signUpForm").addEventListener("submit", async function (e) {
        // Get form elements
        const nameInput = document.querySelector("[name='name']");
        const surnameInput = document.querySelector("[name='surname']");
        const emailInput = document.querySelector("[name='signUpEmail']");
        const passwordInput = document.querySelector("[name='signUpPassword']");

        // Clear previous error messages
        document.querySelectorAll(".error-message").forEach(msg => msg.textContent = "");

        let isValid = true;

        // Validate first name
        if (nameInput.value.trim().length < 2) {
            displayError(nameInput, "First name must be at least 2 characters.");
            isValid = false;
        } else if (nameInput.value.trim().length > 10) {
            displayError(nameInput, "First name must not exceed 10 characters.");
            isValid = false;
        }

        // Validate last name
        if (surnameInput.value.trim().length < 2) {
            displayError(surnameInput, "Last name must be at least 2 characters.");
            isValid = false;
        } else if (surnameInput.value.trim().length > 10) {
            displayError(surnameInput, "Last name must not exceed 10 characters.");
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

        // If form is valid, submit it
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


    const dayButton = document.getElementById("day");
    const monthButton = document.getElementById("month1");
    const yearButton = document.getElementById("year1");
    const specificDateInput = document.getElementById("specific-date");
    const specificMonth = document.getElementById("month-selection");
    const specificYearInput = document.getElementById("specific-year");
    const dataTypeLabel = document.getElementById("data-type-label");
    const dayNumber = document.getElementById("day-number");
    const doneButton=document.getElementById("done");

    dayButton.addEventListener("click", (e) => {
        e.preventDefault();
        if (specificDateInput.style.display === "none") {
            specificDateInput.style.display = "block";
            specificMonth.style.display = "none";
            specificYearInput.style.display = "none";
            doneButton.style.display = "block";
        }
        else {
            specificDateInput.style.display = "none";
            specificMonth.style.display = "none";
            specificYearInput.style.display = "none";
            doneButton.style.display = "none";
        }
        e.stopPropagation();
    });

    monthButton.addEventListener("click", (e) => {
        e.preventDefault();
        if (specificMonth.style.display === "none") {
            specificDateInput.style.display = "none";
            specificMonth.style.display = "block";
            specificYearInput.style.display = "none";
            doneButton.style.display = "block";
        }
        else {
            specificDateInput.style.display = "none";
            specificMonth.style.display = "none";
            specificYearInput.style.display = "none";
            doneButton.style.display = "none";
        }
        e.stopPropagation();
    });

    yearButton.addEventListener("click", (e) => {
        e.preventDefault();
        if (specificYearInput.style.display === "none") {
            specificDateInput.style.display = "none";
            specificMonth.style.display = "none";
            specificYearInput.style.display = "block";
            doneButton.style.display = "block";
        }
        else {
            specificDateInput.style.display = "none";
            specificMonth.style.display = "none";
            specificYearInput.style.display = "none";
            doneButton.style.display = "none";
        }
        e.stopPropagation();
    });


    document.getElementById("edit-account").addEventListener("click", () => {
        const modal = document.createElement("div");
        modal.innerHTML = `
        <div class="modal-overlay">
            <div class="modal-content">
                <h3>Edit Account</h3>
                <form id="edit-account-form">
                    <label for="name">Name:</label>
                    <input type="text" id="name" placeholder="Enter your name" required>

                    <label for="email">Email:</label>
                    <input type="email" id="email" placeholder="Enter your email" required>

                    <label for="profile-photo">Profile Photo:</label>
                    <input type="file" id="profile-photo">

                    <button type="submit">Save Changes</button>
                    <button type="button" id="close-modal">Cancel</button>
                </form>
            </div>
        </div>
    `;

        document.body.appendChild(modal);

        // Close modal logic
        document.getElementById("close-modal").addEventListener("click", () => {
            document.body.removeChild(modal);
        });

        // Form submission logic
        document.getElementById("edit-account-form").addEventListener("submit", (e) => {
            e.preventDefault();

            const name = document.getElementById("name").value;
            const email = document.getElementById("email").value;
            const profilePhoto = document.getElementById("profile-photo").files[0];

            console.log({ name, email, profilePhoto });

            // Handle form submission logic here (e.g., send data to server)
            alert("Account details updated!");

            // Close modal
            document.body.removeChild(modal);
        });
    });



    document.querySelectorAll(".edit-user-account-btn").forEach(button => {
        button.addEventListener("click", (event) => {
            event.preventDefault();

            // Get user data from the button's data attributes
            const userId = event.target.getAttribute("data-user-id");
            const username = event.target.getAttribute("data-username");
            const email = event.target.getAttribute("data-email");
            const role = event.target.getAttribute("data-role");


            // Create the modal content and pre-fill the form with user data
            const modal = document.createElement("div");
            modal.innerHTML = `
        <div class="modal-overlay">
            <div class="modal-content">
                <h3>Edit Account</h3>
                <form id="edit-account-form" method="POST">
                    <input type="hidden" name="id" value="${userId}">
                    <label for="name">Username:</label>
                    <input type="text" id="name" name="name" value="${username}" required>
                    <p class="error-message" style="margin: 0; padding: 0" ></p>

                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="${email}" required>
                    <p class="error-message" style="margin: 0; padding: 0"></p>

                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password">
                    <p class="error-message" style="margin: 0; padding: 0"></p>

                    <div>
                        <label for="role">Role:</label>
                            <select name="role" style="    width: 100px;
                                                            height: 30px;
                                                            font-size: 15px;
                                                            padding: 4px;
                                                            margin-left: 4px;">
                                <option name="user" value="user" ${role === 'user' ? 'selected' : ''}> User </option>
                                <option name="admin" value="admin" ${role === 'admin' ? 'selected' : ''}> Admin </option>
                            </select>
                    </div>

                    <button type="submit" name="save-changes">Save Changes</button>
                    <button type="button" id="close-modal">Cancel</button>
                </form>
            </div>
        </div>
    `;

            // Append the modal to the body
            document.body.appendChild(modal);

            // Close modal logic
            document.getElementById("close-modal").addEventListener("click", () => {
                document.body.removeChild(modal);
            });

            // Form submission validation
            document.getElementById("edit-account-form").addEventListener("submit", (e) => {

                const nameInput = document.getElementById("name");
                const emailInput = document.getElementById("email");
                const passwordInput = document.getElementById("password");

                // Clear previous error messages
                document.querySelectorAll(".error-message").forEach(msg => msg.textContent = "");

                let isValid = true;

                // Validate username
                if (nameInput.value.trim().length < 4) {
                    displayError(nameInput, "Username must be at least 4 characters.");
                    isValid = false;
                } else if (nameInput.value.trim().length > 20) {
                    displayError(nameInput, "Username must not exceed 20 characters.");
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
                if (passwordInput.value.trim() && !passwordRegex.test(passwordInput.value)) {
                    displayError(passwordInput, "Password must be 8+ chars, include letters, numbers, and symbols.");
                    isValid = false;
                }

                if (!isValid) {
                    e.preventDefault()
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
        });
    });


    document.getElementById("done").addEventListener("click", () => {
        document.getElementById("showing-letters").style.display = "block";
    })

    document.getElementById("show-letters").addEventListener("click", function () {
        if (document.getElementById("showing-letters").style.display === "none") {
            document.getElementById("showing-letters").style.display = "block";
        } else {
            document.getElementById("showing-letters").style.display = "none";
        }
    });

    document.getElementById("show-recordings").addEventListener("click", function () {
        if (document.getElementById("showing-recordings").style.display === "none") {
            document.getElementById("showing-recordings").style.display = "block";
        } else {
            document.getElementById("showing-recordings").style.display = "none";
        }
    });

    document.getElementById("show-media").addEventListener("click", function () {
        if (document.getElementById("showing-media").style.display === "none") {
            document.getElementById("showing-media").style.display = "block";
        } else {
            document.getElementById("showing-media").style.display = "none";
        }
    });

    document.getElementById("show-all").addEventListener("click", function () {
        if (document.getElementById("showing-all").style.display === "none") {
            document.getElementById("showing-all").style.display = "block";
            document.getElementById("showing-letters").style.display = "block";
            document.getElementById("showing-recordings").style.display = "block";
            document.getElementById("showing-media").style.display = "block";
        } else {
            document.getElementById("showing-all").style.display = "none";
            document.getElementById("showing-letters").style.display = "none";
            document.getElementById("showing-recordings").style.display = "none";
            document.getElementById("showing-media").style.display = "none";
        }
    });

</script>

</body>
</html>




