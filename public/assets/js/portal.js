const lightbox = document.querySelector(".photo-lightbox");

if (lightbox instanceof HTMLDialogElement) {
    const lightboxImage = lightbox.querySelector("img");
    const lightboxCaption = lightbox.querySelector(".photo-lightbox-caption");
    const closeButton = lightbox.querySelector(".photo-lightbox-close");
    let lastTrigger = null;

    document.querySelectorAll("[data-photo-zoom]").forEach((button) => {
        button.addEventListener("click", () => {
            const image = button.querySelector("img");

            if (!image) {
                return;
            }

            const caption = button.closest("figure")?.querySelector("figcaption");
            const captionText = caption?.innerText
                .trim()
                .replace(/\s+/g, " · ");

            lastTrigger = button;
            lightboxImage.src = image.currentSrc || image.src;
            lightboxImage.alt = image.alt;
            lightboxCaption.textContent = captionText || image.alt;
            lightbox.showModal();
        });
    });

    closeButton?.addEventListener("click", () => lightbox.close());

    lightbox.addEventListener("click", (event) => {
        if (event.target === lightbox) {
            lightbox.close();
        }
    });

    lightbox.addEventListener("close", () => {
        lightboxImage.removeAttribute("src");
        lightboxImage.alt = "";
        lastTrigger?.focus();
    });
}
