<?php
require "../includes/db-connect.php";
global $conn;

function check_and_update_achievements($user_id, $conn): array
{
    // Fetch current achievements
    $stmt = mysqli_prepare($conn, "SELECT * FROM `achievements` WHERE `user_id` = ?;");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    $update_achievements = false;

    // Fetch membership and subscription info
    $membership_sql = "SELECT created_at FROM users WHERE id = ?";
    $membership_stmt = mysqli_prepare($conn, $membership_sql);
    mysqli_stmt_bind_param($membership_stmt, "i", $user_id);
    mysqli_stmt_execute($membership_stmt);
    $result = mysqli_stmt_get_result($membership_stmt);
    $user_row = mysqli_fetch_assoc($result);

    $created_at = $user_row['created_at'];
    $registration_date = new DateTime($created_at);
    $current_date = new DateTime();
    $membership_duration = $registration_date->diff($current_date)->y;

    $subscription_sql = "SELECT subscription_type FROM subscriptions WHERE user_id = ?";
    $subscription_stmt = mysqli_prepare($conn, $subscription_sql);
    mysqli_stmt_bind_param($subscription_stmt, "i", $user_id);
    mysqli_stmt_execute($subscription_stmt);
    $result = mysqli_stmt_get_result($subscription_stmt);
    $sub_row = mysqli_fetch_assoc($result);

    $sub_type = $sub_row['subscription_type'];


    $modal_messages = [];

    // Membership achievements
    if (!$row['memberOneYear'] && $membership_duration >= 1) {
        $row['memberOneYear'] = true;
        $modal_messages[] = "Wow! You have been a member for one year!";
        $update_achievements = true;
    }
    if (!$row['memberTwoYears'] && $membership_duration >= 2) {
        $row['memberTwoYears'] = true;
        $modal_messages[] = "Amazing! You have been a member for two years!";
        $update_achievements = true;
    }
    if (!$row['premiumMember'] && $sub_type == 'Premium') {
        $row['premiumMember'] = true;
        $modal_messages[] = "Congratulations! You are a premium member now! Enjoy the new experience!";
        $update_achievements = true;
    }

    // Letter-writing achievements
    $letter_count_sql = "SELECT COUNT(*) AS letter_count FROM letters WHERE user_id = ?";
    $letter_count_stmt = mysqli_prepare($conn, $letter_count_sql);
    mysqli_stmt_bind_param($letter_count_stmt, "i", $user_id);
    mysqli_stmt_execute($letter_count_stmt);
    $result = mysqli_stmt_get_result($letter_count_stmt);
    $letter_count_row = mysqli_fetch_assoc($result);

    $letter_count = $letter_count_row['letter_count'];

    if (!$row['firstLetter'] && $letter_count >= 1) {
        $row['firstLetter'] = true;
        $modal_messages[] = "Your first letter! Great job!";
        $update_achievements = true;
    }
    if (!$row['firstFiveLetters'] && $letter_count >= 5) {
        $row['firstFiveLetters'] = true;
        $modal_messages[] = "You've written five letters! Keep going!";
        $update_achievements = true;
    }
    if (!$row['firstTenLetters'] && $letter_count >= 10) {
        $row['firstTenLetters'] = true;
        $modal_messages[] = "Ten letters! You're on fire!";
        $update_achievements = true;
    }
    mysqli_stmt_close($letter_count_stmt);


    //First letter to blog achievement
    if (!$row['firstLetterToBlog']) {
        $first_public_letter_sql = "
            SELECT COUNT(*) AS public_count 
            FROM letters 
            WHERE user_id = ? AND visibility = 'public'
        ";
        $blog_stmt = mysqli_prepare($conn, $first_public_letter_sql);
        mysqli_stmt_bind_param($blog_stmt, "i", $user_id);
        mysqli_stmt_execute($blog_stmt);
        $result = mysqli_stmt_get_result($blog_stmt);
        $pub_row = mysqli_fetch_assoc($result);
        $public_count = $pub_row['public_count'];
        mysqli_stmt_close($blog_stmt);

        if ($public_count >= 1) {
            $row['firstLetterToBlog'] = true;
            $modal_messages[] = "Your first public letter! Welcome to the blog!";
            $update_achievements = true;
        }
    }


    //First record achievement
    if (!$row['firstRecord']) {
        $first_record_sql = "
            SELECT COUNT(*) AS record_count 
            FROM audios 
            WHERE user_id = ?
        ";
        $record_stmt = mysqli_prepare($conn, $first_record_sql);
        mysqli_stmt_bind_param($record_stmt, "i", $user_id);
        mysqli_stmt_execute($record_stmt);
        $result = mysqli_stmt_get_result($record_stmt);
        $record_row = mysqli_fetch_assoc($result);
        $record_count = $record_row['record_count'];
        mysqli_stmt_close($record_stmt);

        if ($record_count >= 1) {
            $row['firstRecord'] = true;
            $modal_messages[] = "Your first audio letter! Let's go!";
            $update_achievements = true;
        }
    }

    //First media achievement
    if (!$row['firstMedia']) {
        $first_media_sql = "
            SELECT COUNT(*) AS media_count 
            FROM media 
            WHERE user_id = ?
        ";
        $media_stmt = mysqli_prepare($conn, $first_media_sql);
        mysqli_stmt_bind_param($media_stmt, "i", $user_id);
        mysqli_stmt_execute($media_stmt);
        $result = mysqli_stmt_get_result($media_stmt);
        $media_row = mysqli_fetch_assoc($result);
        $media_count = $media_row['media_count'];
        mysqli_stmt_close($media_stmt);

        if ($media_count >= 1) {
            $row['firstMedia'] = true;
            $modal_messages[] = "Your first media letter! Let's go!";
            $update_achievements = true;
        }
    }


    // Update achievements if any changes
    if ($update_achievements) {
        $update_achievement_sql = "UPDATE achievements 
            SET memberOneYear = ?, 
                memberTwoYears = ?, 
                premiumMember = ?, 
                firstLetter = ?, 
                firstFiveLetters = ?, 
                firstTenLetters = ?, 
                firstLetterToBlog = ?,
                firstRecord = ?,
                firstMedia = ?
            WHERE user_id = ?";
        $update_stmt = mysqli_prepare($conn, $update_achievement_sql);
        mysqli_stmt_bind_param(
            $update_stmt,
            "iiiiiiiiii",
            $row['memberOneYear'],
            $row['memberTwoYears'],
            $row['premiumMember'],
            $row['firstLetter'],
            $row['firstFiveLetters'],
            $row['firstTenLetters'],
            $row['firstLetterToBlog'],
            $row['firstRecord'],
            $row['firstMedia'],
            $user_id
        );
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);
    }

    mysqli_stmt_close($subscription_stmt);
    mysqli_stmt_close($membership_stmt);
    mysqli_stmt_close($stmt);

    return $modal_messages;
}

function get_user_achievements($user_id, $conn): array
{
    $stmt = mysqli_prepare($conn, "SELECT * FROM `achievements` WHERE `user_id` = ?;");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    $userAchievements = [
        'firstLetter' => false,
        'firstRecord' => false,
        'firstMedia' => false,
        'firstLetterToBlog' => false,
        'firstFiveLetters' => false,
        'firstTenLetters' => false,
        'memberOneYear' => false,
        'memberTwoYears' => false,
        'premiumMember' => false,
    ];

    foreach ($userAchievements as $key => $value) {
        if (isset($row[$key])) {
            $userAchievements[$key] = $row[$key];
        }
    }

    return $userAchievements;
}