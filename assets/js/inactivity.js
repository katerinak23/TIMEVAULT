let timeoutDuration = 15 * 60 *1000; 
    let timeout;

    function resetTimeout() {
        clearTimeout(timeout); // Clear the existing timeout
        timeout = setTimeout(() => {
            alert("Session timed out due to inactivity.");
            window.location.href = "login.php"; // Replace with the actual path to your login page
        }, timeoutDuration); // Set a new timeout
    }

    // Reset the timeout on user activity
    window.addEventListener("mousemove", resetTimeout);
    window.addEventListener("keydown", resetTimeout);
    window.addEventListener("click", resetTimeout);
    window.addEventListener("scroll", resetTimeout);

    // Initialize the timeout when the page loads
    resetTimeout();
