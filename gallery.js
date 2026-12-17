
document.addEventListener("DOMContentLoaded", function () {

    const images = document.querySelectorAll(".gallery-image");
    const modal = document.getElementById("image-modal");
    const modalImage = document.getElementById("modal-image");
    const closeButton = document.getElementById("close-modal");

    if (!modal || !modalImage || !closeButton) {
        return;
    }

    let previousElement = null;

    // OTWIERANIE ZDJĘCIA

    function openGallery(image) {

        previousElement = document.activeElement;

        modalImage.src = image.currentSrc || image.src;
        modalImage.alt = image.alt || "Powiększone zdjęcie samochodu";

        modal.style.display = "flex";
        modal.setAttribute("aria-hidden", "false");

        closeButton.focus();

    }


    // ZAMYKANIE GALERII

    function closeGallery() {

        modal.style.display = "none";
        modal.setAttribute("aria-hidden", "true");

        modalImage.src = "";
        modalImage.alt = "";

        if (previousElement) {
            previousElement.focus();
            previousElement = null;
        }

    }


    // OBSŁUGA ZDJĘĆ

    images.forEach(function (image) {

        image.addEventListener("click", function () {
            openGallery(image);
        });

        image.addEventListener("keydown", function (event) {

            if (event.key === "Enter" || event.key === " ") {

                event.preventDefault();
                openGallery(image);

            }

        });

    });


    // ZAMYKANIE PRZYCISKIEM

    closeButton.addEventListener("click", closeGallery);


    // ZAMYKANIE POZA ZDJĘCIEM

    modal.addEventListener("click", function (event) {

        if (event.target === modal) {
            closeGallery();
        }

    });


    // ZAMYKANIE KLAWISZEM ESC

    document.addEventListener("keydown", function (event) {

        if (
            event.key === "Escape" &&
            modal.style.display === "flex"
        ) {
            closeGallery();
        }

    });

});
