let mediaRecorder;
let audioChunks = [];
let audioBlob;
let isRecording = false;

const recordButton = document.getElementById("record-audio-btn");
const stopButton = document.getElementById("stop-recording-btn");
const audioPreview = document.getElementById("audio-preview");

recordButton.addEventListener("click", startRecording);
stopButton.addEventListener("click", stopRecording);

async function startRecording() {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        mediaRecorder = new MediaRecorder(stream);
        mediaRecorder.ondataavailable = (event) => {
            audioChunks.push(event.data);
        };

        mediaRecorder.onstop = () => {
            audioBlob = new Blob(audioChunks, { type: "audio/wav" });
            const audioUrl = URL.createObjectURL(audioBlob);
            audioPreview.src = audioUrl;
            audioPreview.style.display = "block";
            document.getElementById("letter-form").audio = audioBlob;  // Attach audioBlob to form
        };

        mediaRecorder.start();
        isRecording = true;
        recordButton.style.display = "none";
        stopButton.style.display = "inline-block";
    } catch (error) {
        alert("Unable to access the microphone.");
    }
}

function stopRecording() {
    if (isRecording) {
        mediaRecorder.stop();
        isRecording = false;
        recordButton.style.display = "inline-block";
        stopButton.style.display = "none";
    }
}
