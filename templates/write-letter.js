document.getElementById("visibility").addEventListener("change", () => {
    const visibility = document.getElementById("visibility").value;
    const emailRow = document.getElementById("private-email-row");

    if (visibility === "private") {
        emailRow.style.display = "block";
        document.getElementById("friend-email").required = true;
    } else {
        emailRow.style.display = "none";
        document.getElementById("friend-email").required = false;
    }
});

document.getElementById("letter-form").addEventListener("submit", async (event) => {
    event.preventDefault();

    const title = document.getElementById("letter-title").value.trim();
    const content = document.getElementById("letter-content").value.trim();
    const sendDate = document.getElementById("letter-date").value;
    const visibility = document.getElementById("visibility").value;
    const friendEmail = document.getElementById("friend-email").value.trim();
    const attachments = document.getElementById("attachments").files;

    if (!title || !content || !sendDate || !visibility || (visibility === "private" && !friendEmail)) {
        alert("Please fill in all required fields!");
        return;
    }

    const formData = new FormData();
    formData.append('title', title);
    formData.append('content', content);
    formData.append('sendDate', sendDate);
    formData.append('visibility', visibility);
    formData.append('friendEmail', visibility === "private" ? friendEmail : '');


    for (const file of attachments) {
        formData.append('attachments[]', file);
    }

    try {
        const response = await fetch("write-letter.php", {
            method: "POST",
            body: formData,
        });

        const result = await response.json();

        if (result.success) {
            alert(result.message);
            document.getElementById("letter-form").reset();
            document.getElementById("private-email-row").style.display = "none";
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error("Error sending letter:", error);
        alert("An error occurred. Please try again later.");
    }
});
