document.addEventListener("DOMContentLoaded", () => {
    const doneBtn = document.getElementById("done-btn");
    const photoSlots = document.querySelectorAll(".photo-slot");

    doneBtn.addEventListener("click", () => {
        const selectedPhotos = [];
        photoSlots.forEach((slot, index) => {
            const img = slot.querySelector("img");
            if (img) {
                selectedPhotos.push(img.src);
            }
        });

        fetch("save_recap.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
            },
            body: JSON.stringify({ photos: selectedPhotos }),
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.success) {
                    alert("Recap created successfully!");
                } else {
                    alert("Error creating recap!");
                }
            });
    });

    photoSlots.forEach((slot) => {
        slot.addEventListener("click", () => {
            const imgInput = document.createElement("input");
            imgInput.type = "file";
            imgInput.accept = "image/*";
            imgInput.onchange = () => {
                const file = imgInput.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        slot.innerHTML = `<img src="${e.target.result}" alt="Selected Photo">`;
                    };
                    reader.readAsDataURL(file);
                }
            };
            imgInput.click();
        });
    });
});
