<?php
require "../includes/db-connect.php";

global $conn;

// Pagination setup
$letters_per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$start = ($page - 1) * $letters_per_page;

// Fetch letters from the database, join with users to get the username
$sql = "SELECT letters.*, users.username AS user_name FROM letters 
        JOIN users ON letters.user_id = users.id 
        WHERE letters.visibility = 'public' 
        ORDER BY letters.created_at DESC LIMIT ?, ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $start, $letters_per_page);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Count total public letters for pagination
$count_sql = "SELECT COUNT(*) AS total FROM letters WHERE visibility = 'public'";
$count_result = $conn->query($count_sql);
$total_letters = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_letters / $letters_per_page);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TimeVault</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f9f9f9;
        }
        .blog-container {
            max-width: 800px;
            margin: 20px auto;
            margin-top: 60px; /* Adjust the value based on the height of your navbar */
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        h1 {
            text-align: center;
            font-family: 'Brush Script MT', cursive;
            color: #a01732;
        }
        .letters {
            margin-top: 20px;
        }
        .letter {
            background-color: #a01732;
            color: #fff;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .letter h3 {
            margin: 0 0 10px;
            font-size: 18px;
        }
        .letter p {
            margin: 0 0 10px;
        }
        .letter span {
            font-size: 12px;
            color: #f1f1f1;
        }
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        .pagination a {
            color: #a01732;
            padding: 10px 15px;
            margin: 0 5px;
            text-decoration: none;
            border: 1px solid #a01732;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        .pagination a:hover, .pagination a.active {
            background-color: #a01732;
            color: #fff;
        }
    </style>
</head>
<body>
<?php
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

<div class="blog-container">
    <h1>TimeVault</h1>

    <!-- Blog letters -->
    <div class="letters">
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="letter">
                <h3><?php echo htmlspecialchars($row['user_name']); ?></h3>
                <p><?php echo nl2br(htmlspecialchars($row['content'])); ?></p>
                <span><?php echo date("F j, Y, g:i a", strtotime($row['created_at'])); ?></span>
            </div>
        <?php endwhile; ?>
    </div>

    <!-- Pagination -->
    <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>" class="<?php echo $i === $page ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
    </div>
</div>
</body>
</html>

<?php
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
