document.addEventListener("DOMContentLoaded", function () {
    var bootstrapScope = document.getElementById('bootstrap-container');

    var bootstrapLink = document.createElement('link');
    bootstrapLink.rel = 'stylesheet';
    bootstrapLink.href = 'https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css';
    bootstrapScope.appendChild(bootstrapLink);

    var bootstrapScript = document.createElement('script');
    bootstrapScript.src = 'https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js';
    bootstrapScope.appendChild(bootstrapScript);
});

if (typeof modalMessages !== "undefined" && modalMessages.length > 0) {
    const modalMessagesContainer = document.getElementById("modalMessages");
    modalMessages.forEach(message => {
        const messageElement = document.createElement("p");
        messageElement.textContent = message;
        modalMessagesContainer.appendChild(messageElement);
    });

    // Show the modal
    const achievementModal = new bootstrap.Modal(document.getElementById("achievementModal"));
    achievementModal.show();
    // Redirect to user.php when the modal is closed
    document.getElementById("achievementModal").addEventListener("hidden.bs.modal", function () {
        window.location.href = "user.php";
    });
}
