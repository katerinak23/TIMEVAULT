<?php
// Define logic to handle navigation if needed
if (!isset($_SESSION))
    session_start();

if (isset($_GET['page'])) {
    $page = $_GET['page'];
    // Perform any necessary actions for the page (like include specific content)
    // Example: include the content for the respective page
    switch ($page) {
        case 'home':
            header('Location: user.php');
            break;
        case 'logout':
            header('Location: logout.php');  // Redirect to the login page
            break;
        case 'about':
            header('Location: about.php');  // Redirect to the about page
            break;
        case 'blog':
            header('Location: blog.php');  // Redirect to the blog page
            break;
        case 'premium':
            header('Location: checkout.php');
            break;
        default:
            // Handle default or unknown pages
            echo "Page not found!";
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Timevault</title>
    <style>
        @import url('https://fonts.cdnfonts.com/css/inspiration');



        /* Navbar */
        .navbar {
            position: fixed; /* Keeps the navbar fixed at the top */
            top: 0;
            left: 0;
            width: 100%;
            background-color: rgba(224, 224, 224, 0.6);
            padding: 10px 20px;
            z-index: 1000; /* Ensures the navbar is above other content */
            display: flex;
            justify-content: flex-end;
            align-items: center;
            height: 40px;
        }

        .navbar .text {
            position: absolute;
            top: 50%;
            left: 10%;
            transform: translate(-50%, -50%);
            color: black;
            font-size: 30px;
            /*font-family: inspiration;*/
            font-family: Inspiration,cursive;
        }

        .navbar button {
            background-color: #b30000;
            color: white;
            border: none;
            padding: 10px 15px;
            margin: 0 5px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        .navbar button:hover {
            background-color: #990000;
        }
        .navbar form{
            position: absolute;  /* Enables precise positioning */
            top: 50%;            /* Position the buttons 50% from the top of the page */
            left: 75%;           /* Position the buttons 50% from the left of the page */
            transform: translate(-50%, -50%); /* Adjust the position to center the group */
            display: flex;       /* Align buttons horizontally */
            gap: 10px;
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="text">TIMEVAULT</div>
    <form method="get" action="">
        <button type="submit" name="page" value="home">Home</button>
        <button type="submit" name="page" value="about">About</button>
        <button type="submit" name="page" value="blog">Blog</button>

        <?php if (isset($_SESSION['sub_type']) && $_SESSION['sub_type'] == 'Free'): ?>
            <button type="submit" name="page" value="premium">Premium</button>
        <?php endif; ?>
        <button type="submit" name="page" value="logout">Logout</button>



    </form>
</div>

</body>
</html>