<?php
require "../includes/session-check.php";
require "../includes/db-connect.php";
require "save_profile.php";
require "../includes/achievements.php";
global $conn;

$user_id = $_SESSION['user_id']; // Assuming user_id is stored in the session

// Call the function to check and update achievements
$modal_messages = check_and_update_achievements($user_id, $conn);

// Call the function to get user achievements
$userAchievements = get_user_achievements($user_id, $conn);


$stmt = mysqli_prepare($conn, '
    SELECT 
        DATE(email_queue.send_at) AS scheduled_date, 
        CASE 
            WHEN email_queue.letter_id IS NOT NULL THEN email_queue.letter_id
            WHEN email_queue.audio_id IS NOT NULL THEN email_queue.audio_id
            WHEN email_queue.media_id IS NOT NULL THEN email_queue.media_id
        END AS id,
        CASE 
            WHEN email_queue.audio_id IS NOT NULL THEN "audio"
            WHEN email_queue.media_id IS NOT NULL THEN "media"
            ELSE letters.title
        END AS title
    FROM 
        email_queue
    LEFT JOIN 
        letters ON email_queue.letter_id = letters.id
    LEFT JOIN 
        media ON email_queue.media_id = media.id
    LEFT JOIN 
        audios ON email_queue.audio_id = audios.id
    WHERE 
        email_queue.is_sent = 0 
        AND email_queue.user_id = ?
');
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$letters = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Pass the letter data to JavaScript
echo "<script>var letters = " . json_encode($letters) . ";</script>";


$sub_type = $_SESSION['sub_type'];
echo "<script>var subscription = " . json_encode($sub_type) . ";</script>";

// Fetch user and profile data
$userSql = "SELECT u.username, u.email, p.profile_picture, p.bio 
            FROM users u 
            LEFT JOIN profile p ON u.id = p.user_id 
            WHERE u.id = ?";
$stmt = mysqli_prepare($conn, $userSql);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$userData = mysqli_fetch_assoc($result);

// Set default values if data is not found
$username = $userData['username'] ?? '';
$email = $userData['email'] ?? '';
$profilePicture = $userData['profile_picture'] ?? 'default.jpg';
$bio = $userData['bio'] ?? '';

include "usernavbar.php";
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - Time Vault</title>
    <link rel="stylesheet" href="../assets/css/modal.css">
    <style>

        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f6f6;
        }

        .text {
            position: relative;
            width: 100%;
            height: 50px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: default; /* Removes button-like behavior */
            color: darkred;

        }


        .profile-settings {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .profile-settings button {
            padding: 10px 20px;
            background-color: #f9c6d2;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 10px;
        }

        .profile-settings #closeProfileModal {
            background-color: #d9d9d9;
            color: #333;
        }

        .profile-settings #closeProfileModal:hover {
            background-color: #b0b0b0;
        }

        #saveMessage {
            color: green;
            font-size: 14px;
            margin-top: 10px;
            display: none;
        }

        #errorMessage {
            color: red;
            font-size: 14px;
            margin-top: 10px;
            display: none;
        }


        .profile-settings label {
            margin-top: 10px;
        }

        .profile-settings input {
            margin-bottom: 10px;
        }

        .profile-settings #password {
            margin-bottom: 10px;
        }


        .main-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-top: 20px;
        }

        .wrap {
            display: flex;
            justify-content: space-between;
            gap: 0;
            width: 50%;
            background-color: white;
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border: 1px solid #ccc;

        }

        .content-wrapper {
            display: flex;
            justify-content: space-between;
            gap: 0;
            width: 80%;
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }


        .calendar-section {
            width: 48%;
            padding: 20px;
            border: 1px solid #ccc;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            margin-right: 20px;
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .calendar-header button {
            background-color: #f9c6d2;
            border: none;
            padding: 5px 10px;
            cursor: pointer;
            font-size: 18px;
        }


        #calendarTable {
            width: 100%;
            border-collapse: collapse;
        }

        #calendarTable th, #calendarTable td {
            padding: 10px;
            text-align: center;
            width: 14.2%;
        }

        .calendar-day {
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .calendar-day:hover {
            background-color: #f9c6d2;
        }

        .achievements {
            width: 100%;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;

        }


        .achievement {
            position: relative; /* Needed for positioning the description */
            width: 30%;
            height: 50px;
            background-color: #f9c6d2;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            cursor: default; /* Removes button-like behavior */
        }

        .achievement:hover {
            background-color: #f3aab5; /* Optional: Highlight on hover */
        }

        .description {
            display: none; /* Initially hidden */
            position: absolute; /* Positioned relative to the achievement */
            bottom: -40px; /* Adjust as needed */
            left: 50%;
            transform: translateX(-50%);
            background-color: rgba(102, 7, 39, 0.8); /* Semi-transparent background */
            color: #fff; /* White text */
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 14px;
            white-space: nowrap; /* Prevent text wrapping */
        }

        .achievement:hover .description {
            display: block; /* Show on hover */
        }

        .achievement.gray {
            background-color: #ddd; /* Gray for unachieved */
        }

        .achievement.pink {
            background-color: #f9c6d2; /* Pink for completed */
        }


        .action-buttons {
            margin-top: 20px;
            display: flex;
            gap: 20px;
        }

        button {
            padding: 10px 20px;
            background-color: #f9c6d2;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background-color: #f7a0a8;
        }

        .profile-pic-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin-top: 10px;
            object-fit: cover;
            display: none;
        }


        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            width: 400px;
            max-width: 100%;
        }

        .close {
            position: absolute;
            top: 10px;
            right: 20px;
            font-size: 25px;
            cursor: pointer;
        }

        header {
            grid-column: span 2;
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
            background-image: url("Images/user.jpg");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: white;
            position: relative;
            border-radius: 10px 10px 0 0;
        }

        header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: -1;
        }


        .user-info {
            display: flex;
            flex-direction: column;
            align-items: center;
            color: #8b0000;
        }

        .user-info .avatar {
            width: 80px;
            height: 80px;
            background-color: #ddd;
            border-radius: 50%;
            margin-bottom: 10px;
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

        .logout {
            position: absolute;
            top: 10px;
            right: 20px;
        }

        .logout button {
            background-color: #721c24;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 10px 15px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .logout button:hover {
            background-color: #8b0000;
        }


        .highlight {
            background-color: palevioletred /* Highlight color */
        }

        .modalw {
            display: none; /* Hidden by default */
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-contentw {
            position: relative;
            background-color: #fff;
            margin: 15% auto;
            padding: 20px;
            border-radius: 10px;
            width: 60%;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .close-btnw {
            position: absolute;
            top: 10px;
            right: 15px;
            color: #aaa;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
        }

        .close-btnw:hover,
        .close-btnw:focus {
            color: #000;
        }


    </style>
</head>
<body>

<header>

    <br>
    <br>
    <br>
    <br>
    <div class="user-info">
        <img alt="Profile Picture" class="avatar" src="<?php
        echo htmlspecialchars('../uploads/profile_pics/' .
            (!empty($profilePicture) && file_exists('../uploads/profile_pics/' . $profilePicture) ? $profilePicture : 'default.png'));
        ?>">

        <h2><?php
            echo $username; ?></h2>
        <p><?php
            echo $bio;?></p>
        <!-- Open Profile Modal Button -->
        <button id="openProfileModal" class="edit-account-btn">Edit Account</button>
    </div>

</header>

<div class="main-content">
    <!-- Calendar and Achievements -->

    <div class="action-buttons">
        <button id="writeLetterBtn">Write Letter</button>
        <button id="recordMemoriesBtn">Record Audio</button>
        <button id="uploadPhotosBtn">Upload Photos/Videos</button>

    </div>

    <!-- Modal for letters -->
    <div id="writeLetterModal" class="modalw">
        <div class="modal-contentw">
            <span class="close-btnw" id="closeModalw">&times;</span>
            <div id="modal-body">
                <!-- The PHP page content will be loaded here dynamically -->
            </div>
        </div>
    </div>

    <!-- Modal for audio -->
    <div id="audioModal" class="modalw">
        <div class="modal-contentw">
            <span class="close-btnw" id="closeModalw2">&times;</span>
            <div id="modal-body2">
                <!-- The PHP page content will be loaded here dynamically -->
            </div>
        </div>
    </div>

    <!-- Modal media -->
    <div id="mediaModal" class="modalw">
        <div class="modal-contentw">
            <span class="close-btnw" id="closeModalw3">&times;</span>
            <div id="modal-body3">
                <!-- The PHP page content will be loaded here dynamically -->
            </div>
        </div>
    </div>

    <br>


    <div class="content-wrapper">

        <div class="calendar-section">
            <h1>Sent letters/media/audio</h1>
            <div id="calendar">
                <div class="calendar-header">
                    <button id="prevMonth">&lt;</button>
                    <span id="monthYear"></span>
                    <button id="nextMonth">&gt;</button>
                </div>
                <table id="calendarTable">
                    <thead>
                    <tr>
                        <th>Mo</th>
                        <th>Tu</th>
                        <th>We</th>
                        <th>Th</th>
                        <th>Fr</th>
                        <th>Sa</th>
                        <th>Su</th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                </table>
                <div id="selectedDateDisplay"></div>
                <div id="letterTitleDisplay"></div> <!-- This will display the letter title -->
            </div>
            <div class="selected-date" id="selectedDateDisplay"></div>
        </div>

        <div class="wrap">
            <br>

            <div class="achievements">
                <div class="text">
                    <h1>Achievements</h1>
                </div>

                <div class="achievement <?= $userAchievements['firstLetter'] ? 'pink' : 'gray' ?>">
                    ⭐
                    <div class="description">My first letter</div>
                </div>
                <div class="achievement <?= $userAchievements['firstRecord'] ? 'pink' : 'gray' ?>">
                    ⭐
                    <div class="description">My first record.</div>
                </div>
                <div class="achievement <?= $userAchievements['firstMedia'] ? 'pink' : 'gray' ?>">
                    ⭐
                    <div class="description">My first media</div>
                </div>
                <div class="achievement <?= $userAchievements['firstFiveLetters'] ? 'pink' : 'gray' ?>">
                    ⭐
                    <div class="description">My first 5 letters</div>
                </div>
                <div class="achievement <?= $userAchievements['firstTenLetters'] ? 'pink' : 'gray' ?>">
                    ⭐
                    <div class="description">My first 10 letters</div>
                </div>
                <div class="achievement <?= $userAchievements['firstLetterToBlog'] ? 'pink' : 'gray' ?>">
                    ⭐
                    <div class="description">First letter to blog</div>
                </div>
                <div class="achievement <?= $userAchievements['memberOneYear'] ? 'pink' : 'gray' ?>">
                    ⭐
                    <div class="description">Member since 1 year</div>
                </div>
                <div class="achievement <?= $userAchievements['memberTwoYears'] ? 'pink' : 'gray' ?>">
                    ⭐
                    <div class="description">Member since 2 years</div>
                </div>
                <div class="achievement <?= $userAchievements['premiumMember'] ? 'pink' : 'gray' ?>">
                    ⭐
                    <div class="description">Premium member</div>
                </div>
            </div>
        </div>
    </div>

</div>


<br>
<br>
<!-- Profile Modal -->
<<!-- Profile Modal -->
<div id="profileModal" class="modal">
    <div class="modal-content">
        <span class="close" id="closeModal">&times;</span>
        <h2 style="text-align: center; margin-bottom: 20px;">Edit Profile</h2>
        <div class="profile-settings">
            <form method="POST" action="save_profile.php" enctype="multipart/form-data" id="profileForm">
                <!-- Profile Picture -->
                <div style="text-align: center; margin-bottom: 20px;">
                    <label for="profilePic" style="display: block; margin-bottom: 10px;">Profile Picture:</label>
                    <input type="file" id="profilePic" name="profilePic" accept="image/*" style="display: block; margin: 0 auto;">
                    <img
                            id="profilePicPreview"
                            src="../uploads/profile_pics/<?php
                            echo htmlspecialchars((!empty($profilePicture) && file_exists('../uploads/profile_pics/' . $profilePicture) ? $profilePicture : 'default.png'));
                            ?>"
                            class="profile-pic-preview"
                            alt="Profile Picture Preview"
                            style="display: block; margin: 15px auto; border: 2px solid #ddd; padding: 5px;"
                    />
                </div>

                <!-- Username -->
                <div>
                    <label for="username">Name:</label>
                    <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?php echo htmlspecialchars($username ?? ''); ?>"
                            placeholder="Enter your name"
                            required
                            style="width: 100%; padding: 10px;"
                    >
                </div>

                <!-- Email -->
                <div>
                    <label for="email">Email:</label>
                    <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?php echo htmlspecialchars($email ?? ''); ?>"
                            placeholder="Enter your email"
                            required
                            style="width: 100%; padding: 10px;"
                    >
                </div>

                <!-- Bio -->
                <div>
                    <label for="bio">Bio:</label>
                    <textarea
                            id="bio"
                            name="bio"
                            placeholder="Tell us about yourself..."
                            maxlength="250"
                            style="width: 100%; height: 100px; padding: 10px;"
                    ><?php echo htmlspecialchars($bio ?? ''); ?></textarea>
                </div>

                <!-- Password -->
                <div>
                    <label for="password">Password:</label>
                    <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter a new password (leave blank to keep current)"
                            style="width: 100%; padding: 10px;"
                    >
                </div>

                <!-- Buttons -->
                <div style="display: flex; justify-content: space-between; margin-top: 20px;">
                    <button type="submit" name="saveProfile" id="saveProfile" style="flex: 1; margin-right: 10px;">Save</button>
                    <button type="button" id="closeProfileModal" style="flex: 1;">Close</button>
                </div>
            </form>
        </div>

        <!-- Messages -->
        <div id="saveMessage" style="display: none; color: green; margin-top: 10px; text-align: center;">
            <p>Your profile settings have been saved!</p>
        </div>
        <div id="errorMessage" style="display: none; color: red; margin-top: 10px; text-align: center;">
            <p>Please fill in all fields correctly!</p>
        </div>
    </div>
</div>



<!-- Modal Structure -->
<div class="modal fade" id="achievementModal" tabindex="-1" aria-labelledby="achievementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="achievementModalLabel">Achievement Unlocked!</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modalMessages">
                <!-- Messages will be inserted here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>


<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>

<script src="/assets/js/inactivity.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", () => {
        const profilePicInput = document.getElementById("profilePic");
        const profilePicPreview = document.getElementById("profilePicPreview");

        profilePicInput.addEventListener("change", (e) => {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    profilePicPreview.src = event.target.result;
                    profilePicPreview.style.display = "block";
                };
                reader.readAsDataURL(file);
            }
        });

        const profileModal = document.getElementById("profileModal");
        const openProfileModal = document.getElementById("openProfileModal");
        const closeModal = document.getElementById("closeModal");
        const closeProfileModal = document.getElementById("closeProfileModal");
        const saveMessage = document.getElementById("saveMessage");
        const errorMessage = document.getElementById("errorMessage");

        openProfileModal.addEventListener("click", () => {
            profileModal.style.display = "flex";
        });

        closeModal.addEventListener("click", () => {
            profileModal.style.display = "none";
        });

        closeProfileModal.addEventListener("click", () => {
            profileModal.style.display = "none";
        });

        //Usage of Write /audio/media Button

        const mediaBtn = document.getElementById("uploadPhotosBtn");
        const audioBtn = document.getElementById("recordMemoriesBtn");
        const writeLetterBtn = document.getElementById("writeLetterBtn");
        const writeLetterModal = document.getElementById("writeLetterModal");
        const audioModal = document.getElementById("audioModal");
        const mediaModal = document.getElementById("mediaModal");

        const closeModalw = document.getElementById("closeModalw");
        const closeModalw2 = document.getElementById("closeModalw2");
        const closeModalw3 = document.getElementById("closeModalw3");
        const modalBody = document.getElementById("modal-body");
        const modalBody2 = document.getElementById("modal-body2");
        const modalBody3 = document.getElementById("modal-body3");


        // Modal for achievements
        var modalMessages = <?php echo json_encode($modal_messages); ?>;
        if (modalMessages.length > 0) {
            var modalBodyboot = document.getElementById('modalMessages');
            modalMessages.forEach(message => {
                var p = document.createElement('p');
                p.textContent = message;
                modalBodyboot.appendChild(p);
            });

            var achievementModal = new bootstrap.Modal(document.getElementById('achievementModal'));
            achievementModal.show();
        }


        // Open modal and load the PHP page
        writeLetterBtn.addEventListener("click", () => {
            // Fetch the PHP page content
            fetch("write-letter.php")
                .then(response => {
                    if (!response.ok) {
                        throw new Error("Failed to load the Write Letter page.");
                    }
                    return response.text();
                })
                .then(html => {
                    modalBody.innerHTML = html;
                    writeLetterModal.style.display = "block";
                })
                .catch(error => {
                    modalBody.innerHTML = `<p style="color: red;">${error.message}</p>`;
                });
        });


        // Open modal and load the PHP page
        audioBtn.addEventListener("click", () => {
            if (subscription === "Premium") {
                fetch("audio.php")
                    .then(response => {
                        if (!response.ok) {
                            throw new Error("Failed to load the Record Audio page.");
                        }
                        return response.text();
                    })
                    .then(html => {
                        modalBody2.innerHTML = html;
                        audioModal.style.display = "block";

                        // Extract and execute inline scripts
                        const scripts = modalBody2.querySelectorAll("script");
                        scripts.forEach(script => {
                            eval(script.textContent);
                        });

                        // Delay initialization to ensure DOM updates
                        setTimeout(() => {
                            initializeAudioRecording();
                        }, 50);
                    })
                    .catch(error => {
                        modalBody2.innerHTML = `<p style="color: red;">${error.message}</p>`;
                    });
            } else {
                alert("Go premium to open this feature");
            }
        });


        //Helper functions for the upload media feature
        function handleFileUpload(event) {
            const files = event.target.files;

            for (let file of files) {
                const reader = new FileReader();

                reader.onload = function (e) {
                    const fileUrl = e.target.result;

                    const gallery = document.getElementById('gallery');
                    const galleryItem = document.createElement('div');
                    galleryItem.className = 'gallery-item';

                    if (file.type.startsWith('image/')) {
                        const img = document.createElement('img');
                        img.src = fileUrl;
                        img.alt = "Uploaded image";
                        galleryItem.appendChild(img);
                    } else if (file.type.startsWith('video/')) {
                        const video = document.createElement('video');
                        video.src = fileUrl;
                        video.controls = true;
                        video.width = 150;
                        video.height = 100;
                        galleryItem.appendChild(video);
                    } else {
                        alert('Invalid file type! Only images and videos are allowed.');
                    }

                    gallery.appendChild(galleryItem);
                };

                reader.readAsDataURL(file);
            }
        }


        function initializeUploadMemoriesEvents() {
            const fileInput = document.getElementById('fileInput');
            const gallery = document.getElementById('gallery');
            const form = document.querySelector('form'); // Ensure the form is correctly selected

            // Reattach file upload handler
            if (fileInput) {
                fileInput.addEventListener('change', handleFileUpload);
            }

            // Reattach form submission handler
            if (form) {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();

                    const formData = new FormData(form);
                    fetch("uploadmemories.php", {
                        method: "POST",
                        body: formData,
                    })
                        .then((response) => response.json())
                        .then((data) => {
                            if (data.status === "success") {
                                alert("Memories sent successfully!");
                            } else {
                                alert(data.message);
                            }
                        })
                        .catch((error) => {
                            console.error("Error:", error);
                            alert("An error occurred. Please try again.");
                        });
                });
            }
        }


        // Open modal and load the PHP page
        mediaBtn.addEventListener("click", () => {
            if (subscription === "Premium") {
                fetch("uploadmemories.php")
                    .then(response => {
                        if (!response.ok) {
                            throw new Error("Failed to load the Upload Memories page.");
                        }
                        return response.text();
                    })
                    .then(html => {
                        modalBody3.innerHTML = html; // Insert the fetched HTML into the modal
                        mediaModal.style.display = "block"; // Show the modal

                        // Re-initialize event listeners for dynamically loaded content
                        initializeUploadMemoriesEvents(); // New function to handle this
                    })
                    .catch(error => {
                        modalBody3.innerHTML = `<p style="color: red;">${error.message}</p>`;
                    });
            } else {
                alert("Go premium to open this feature");
            }
        });

        // Close modal on clicking close button
        closeModalw.addEventListener("click", () => {
            writeLetterModal.style.display = "none";
            modalBody.innerHTML = ""; // Clear modal content
        });
        closeModalw2.addEventListener("click", () => {
            audioModal.style.display = "none";
            modalBody2.innerHTML = ""; // Clear modal content
        });
        closeModalw3.addEventListener("click", () => {
            mediaModal.style.display = "none";
            modalBody2.innerHTML = ""; // Clear modal content
        });


        // Close modal when clicking outside the content
        window.addEventListener("click", (event) => {
            if (event.target === writeLetterModal) {
                writeLetterModal.style.display = "none";
                modalBody.innerHTML = ""; // Clear modal content
            } else if (event.target === audioModal) {
                audioModal.style.display = "none";
                modalBody2.innerHTML = ""; // Clear modal content
            } else if (event.target === mediaModal) {
                mediaModal.style.display = "none";
                modalBody3.innerHTML = ""; // Clear modal content
            }
        });

        const calendarTable = document.getElementById("calendarTable").querySelector("tbody");
        const monthYearDisplay = document.getElementById("monthYear");
        const selectedDateDisplay = document.getElementById("selectedDateDisplay");
        const letterTitleDisplay = document.getElementById("letterTitleDisplay"); // A div to display the letter title


        let currentDate = new Date();

        /
        // Create a map of dates to letter titles (from PHP)
        const letterDatesMap = {};
        letters.forEach(letter => {
            letterDatesMap[letter.scheduled_date] = letter.title;
        });


        function renderCalendar(date) {
            const currentMonth = date.getMonth();
            const currentYear = date.getFullYear();
            monthYearDisplay.textContent = `${date.toLocaleString("default", {month: "long"})} ${currentYear}`;

            const firstDayOfMonth = new Date(currentYear, currentMonth, 1);
            const lastDayOfMonth = new Date(currentYear, currentMonth + 1, 0);
            const firstDayOfWeek = firstDayOfMonth.getDay();
            const totalDaysInMonth = lastDayOfMonth.getDate();

            let calendarHTML = "";
            let dayCount = 1;

            for (let row = 0; row < 6; row++) {
                calendarHTML += "<tr>";
                for (let col = 0; col < 7; col++) {
                    if (row === 0 && col < firstDayOfWeek || dayCount > totalDaysInMonth) {
                        calendarHTML += "<td></td>";
                    } else {
                        // Create the date string (e.g., "2025-01-10")
                        const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, "0")}-${String(dayCount).padStart(2, "0")}`;
                        const isHighlighted = letterDatesMap[dateStr] ? "highlight" : "";
                        calendarHTML += `<td class="calendar-day ${isHighlighted}" data-day="${dayCount}" data-date="${dateStr}">${dayCount}</td>`;
                        dayCount++;
                    }
                }
                calendarHTML += "</tr>";
            }

            calendarTable.innerHTML = calendarHTML;

            document.querySelectorAll(".calendar-day").forEach(dayElement => {
                dayElement.addEventListener("click", () => {
                    const day = dayElement.getAttribute("data-day");
                    const date = dayElement.getAttribute("data-date");
                    selectedDateDisplay.textContent = `Selected Date: ${currentMonth + 1}/${day}/${currentYear}`;
                    // Show the letter title for the clicked date
                    if (letterDatesMap[date]) {
                        letterTitleDisplay.textContent = `Letter Title: ${letterDatesMap[date]}`;
                    } else {
                        letterTitleDisplay.textContent = "No letter scheduled for this day.";
                    }

                });
            });
        }

        renderCalendar(currentDate);

        document.getElementById("prevMonth").addEventListener("click", () => {
            currentDate.setMonth(currentDate.getMonth() - 1);
            renderCalendar(currentDate);
        });

        document.getElementById("nextMonth").addEventListener("click", () => {
            currentDate.setMonth(currentDate.getMonth() + 1);
            renderCalendar(currentDate);
        });
    });

    const achievementModal = document.getElementById('achievementModal');
    const achievementDetails = document.getElementById('achievementDetails');

    // Function to show Achievement Modal with the specific info
    window.showAchievementInfo = (info) => {
        achievementDetails.textContent = info;
        achievementModal.style.display = 'flex';
    };

    // Close Achievement Modal when clicking outside the modal content
    achievementModal.addEventListener('click', (event) => {
        if (event.target === achievementModal) {
            achievementModal.style.display = 'none';
        }
    });

</script>
</body>
</html>
