<?php
// Assuming you have session started already
session_start();

// Check if the user is logged in
if (isset($_SESSION['user_id'])) {
    // Check if the user is an admin or normal user
    if ($_SESSION['role'] == 'admin') {
        // Include the admin navbar
        include 'adminnavbar.php';
    } else {
        // Include the normal user navbar
        include 'usernavbar.php';
    }
} else {
    // Include the navbar for not logged in users
    include 'navbar.php';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Timevault</title>
    <style>
        @import url('https://fonts.cdnfonts.com/css/inspiration');

        body {
            margin: 0;
            font-family: 'Arial', sans-serif;
            background-image: url("Images/bg.jpeg");
            background-size: cover;
            background-position: center;
            color: #333;
            line-height: 1.6;
        }

        .container {
            margin: 100px auto;
            padding: 20px;
            max-width: 900px;
            background-color: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            text-align: center;
        }

        h1 {
            font-family: 'Arial', cursive;
            font-size: 50px;
            color: #b30000;
            margin-bottom: 20px;
        }

        p {
            font-size: 18px;
            margin-bottom: 15px;
            color: #555;
        }

        .team {
            margin-top: 30px;
        }

        .team h2 {
            font-size: 30px;
            color: #b30000;
            margin-bottom: 20px;
        }

        .team-members {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .team-member {
            background-color: rgba(224, 224, 224, 0.8);
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            width: 200px;
            text-align: center;
        }

        .team-member img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin-bottom: 10px;
        }

        .team-member h3 {
            font-size: 20px;
            margin-bottom: 5px;
            color: #b30000;
        }

        .team-member p {
            font-size: 14px;
            color: #666;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>About Timevault</h1>
    <p>Welcome to <strong>Timevault</strong> — the perfect platform for organizing, managing, and cherishing your memories.
        Whether it’s your personal notes or collaborative work, Timevault helps you secure and revisit your precious moments.</p>
    <p>Our mission is to make time management and memory organization seamless and enjoyable for everyone.</p>

    <div class="team">
        <h2>Meet the Team</h2>
        <div class="team-members">
            <div class="team-member">
                <img src="Images/man1.png" alt="Team Member 1">
                <h3>Rei Gjuzi</h3>
                <p>Backend Developer</p>
            </div>
            <div class="team-member">
                <img src="Images/woman.png" alt="Team Member 2">
                <h3>Riona Fida</h3>
                <p>Frontend Developer</p>
            </div>
            <div class="team-member">
                <img src="Images/man.png" alt="Team Member 3">
                <h3>Fabian Zerka</h3>
                <p>Backend Developer</p>
            </div>
            <div class="team-member">
                <img src="Images/woman1.png" alt="Team Member 4">
                <h3>Katerina Kaloshi</h3>
                <p>Frontend Developer</p>
            </div>
            <div class="team-member">
                <img src="Images/woman2.png" alt="Team Member 5">
                <h3>Bora Rrena</h3>
                <p>Database Developer / Payment integration specialist</p>
            </div>
        </div>
    </div>
</div>
</body>
</html>


