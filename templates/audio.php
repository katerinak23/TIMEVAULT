<?php
global $conn;
require "../includes/session-check.php";
require "../includes/db-connect.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['audio'])) {
    $user_id = $_SESSION['user_id'];
    $send_to = $_POST['email'];
    $send_at = $_POST['date'];
    $file = $_FILES['audio'];


    if ($file['error'] === UPLOAD_ERR_OK && $file['size'] <= 10000000) { // Max 10MB
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . "." . $ext;
        $upload_dir = "../uploads/audios/";
        $file_path = $upload_dir . $file_name;
        move_uploaded_file($file['tmp_name'], $file_path);

        // Save to database
        $stmt = mysqli_prepare($conn, "INSERT INTO audios (user_id, file_path, uploaded_at) VALUES (?, ?, NOW())");
        mysqli_stmt_bind_param($stmt, "is", $user_id, $file_name);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $audio_id = mysqli_insert_id($conn);
        $stmt = mysqli_prepare($conn, "INSERT INTO email_queue (user_id, audio_id, send_at, is_sent, send_to) VALUES (?, ?, ?, 0, ?)");
        mysqli_stmt_bind_param($stmt, "iiss", $user_id, $audio_id, $send_at, $send_to);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        echo "Audio uploaded and email scheduled successfully!";
        exit();
    } else {
        echo "Failed to upload audio.";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Audio and Save</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: white;
            color: #333;
            padding: 20px;
            text-align: center;
        }

        .audio-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        }

        h1 {
            color: #ff4757;
        }

        .form-row {
            margin-bottom: 20px;
            text-align: left;
        }

        input, select, button {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 5px;
            border: 1px solid #ddd;
            font-size: 16px;
        }

        button {
            background-color: #ff4757;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background-color: #e03e4f;
        }

        canvas {
            width: 100%;
            height: 150px;
            border: 1px solid #ddd;
            background: white;
        }
    </style>
</head>
<body>
<div class="audio-container">
    <h1>📣 Record and Share an Audio Message</h1>
    <p>Choose a recipient, record your voice, and send the message.</p>

    <form id="audio-form">
        <div class="form-row">
            <div class="form-row" id="email-row" style="display: block;">
                <label for="recipient-email">Recipient Email:</label>
                <input type="email" id="recipient-email" name="email" placeholder="Enter recipient's email">
            </div>

        </div>



        <div class="form-row">
            <label for="audio-date">Delivery Date:</label>
            <input type="date" id="audio-date" name="date" required>
        </div>

        <!-- Start Button -->
        <button type="button" id="start-btn" class="record-btn">●</button>

        <!-- Pause and Stop Buttons (Initially hidden) -->
        <button type="button" id="pause-btn" class="record-btn" style="display: none;">▲</button>
        <button type="button" id="end-btn" class="record-btn" style="display: none;">■</button>

        <!-- Save & Send Button -->
        <button type="submit" id="submit-btn" disabled>Save & Send</button>

        <!-- Audio Visualization -->
        <div id="audio-visualizer">
            <canvas id="visualizer-canvas"></canvas>
        </div>
    </form>

    <audio id="audio-player" controls style="display:none;"></audio>
</div>

<script>
    let mediaRecorder;
    let audioChunks = [];
    let audioBlob;
    let isRecording = false;
    let isPaused = false;

    let audioContext;
    let analyser;
    let canvas, canvasCtx;
    let dataArray, bufferLength;
    let drawVisual;

    // Initialize the canvas for visualization
    canvas = document.getElementById("visualizer-canvas");
    if (!canvas) {
        console.error("Visualizer canvas not found!");

    }

    canvasCtx = canvas.getContext("2d");
    canvas.width = 600;
    canvas.height = 150;

    document.getElementById("start-btn").addEventListener("click", async () => {
        try {
            if (!isRecording) {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                audioContext = new AudioContext();
                const source = audioContext.createMediaStreamSource(stream);

                analyser = audioContext.createAnalyser();
                analyser.fftSize = 256;
                bufferLength = analyser.frequencyBinCount;
                dataArray = new Uint8Array(bufferLength);

                source.connect(analyser);

                mediaRecorder = new MediaRecorder(stream);
                mediaRecorder.ondataavailable = (event) => {
                    audioChunks.push(event.data);
                };

                mediaRecorder.onstop = () => {
                    audioBlob = new Blob(audioChunks, { type: "audio/wav" });
                    const audioUrl = URL.createObjectURL(audioBlob);
                    document.getElementById("audio-player").src = audioUrl;
                    document.getElementById("audio-player").style.display = "block";
                    document.getElementById("submit-btn").disabled = false;
                };

                mediaRecorder.start();
                isRecording = true;

                document.getElementById("start-btn").style.display = "none";
                document.getElementById("pause-btn").style.display = "inline-block";
                document.getElementById("end-btn").style.display = "inline-block";

                drawVisualization();
            }
        } catch (error) {
            alert("Unable to access the microphone.");
        }
    });

    document.getElementById("pause-btn").addEventListener("click", () => {
        if (isRecording) {
            if (!isPaused) {
                mediaRecorder.pause();
                isPaused = true;
                document.getElementById("pause-btn").innerText = "▶";
                cancelAnimationFrame(drawVisual); // Stop the visualization
            } else {
                mediaRecorder.resume();
                isPaused = false;
                document.getElementById("pause-btn").innerText = "▲";
                drawVisualization(); // Resume the visualization
            }
        }
    });

    document.getElementById("end-btn").addEventListener("click", () => {
        if (isRecording) {
            mediaRecorder.stop();
            isRecording = false;
            cancelAnimationFrame(drawVisual); // Stop the visualization

            document.getElementById("start-btn").style.display = "inline-block";
            document.getElementById("pause-btn").style.display = "none";
            document.getElementById("end-btn").style.display = "none";
        }
    });

    function drawVisualization() {
        drawVisual = requestAnimationFrame(drawVisualization);

        analyser.getByteTimeDomainData(dataArray);

        canvasCtx.fillStyle = "white";
        canvasCtx.fillRect(0, 0, canvas.width, canvas.height);

        canvasCtx.lineWidth = 2;
        canvasCtx.strokeStyle = "#ff4757";

        canvasCtx.beginPath();

        const sliceWidth = canvas.width / bufferLength;
        let x = 0;

        for (let i = 0; i < bufferLength; i++) {
            const v = dataArray[i] / 128.0; // Normalize data
            const y = (v * canvas.height) / 2;

            if (i === 0) {
                canvasCtx.moveTo(x, y);
            } else {
                canvasCtx.lineTo(x, y);
            }

            x += sliceWidth;
        }

        canvasCtx.lineTo(canvas.width, canvas.height / 2);
        canvasCtx.stroke();
    }


    document.getElementById("submit-btn").addEventListener("click", async (e) => {
        e.preventDefault();

        if (!audioBlob) {
            alert("No audio recorded!");
            return;
        }

        const email = document.getElementById("recipient-email").value;
        const date = document.getElementById("audio-date").value;

        if (!email || !date) {
            alert("Please fill in both email and date fields.");
            return;
        }

        const formData = new FormData();
        formData.append("audio", audioBlob, "recorded-audio.wav");
        formData.append("email", email); // Add email to the form data
        formData.append("date", date); // Add date to the form data

        try {
            const response = await fetch("audio.php", {
                method: "POST",
                body: formData,
            });

            const result = await response.text();
            alert(result); // Display server response
        } catch (error) {
            console.error("Error uploading the audio:", error);
            alert("Failed to upload the audio. Please try again.");
        }
    });


</script>
</body>
</html>