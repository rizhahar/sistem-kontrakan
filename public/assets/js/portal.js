// [PEMWEB] Mengelola dialog foto, navigasi carousel unit, dan umpan balik saat scroll.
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

// [PEMWEB] Tombol carousel menggeser daftar per lebar track tanpa menghapus kartu.
document.querySelectorAll("[data-unit-carousel]").forEach((carousel) => {
    const track = carousel.querySelector("[data-unit-carousel-track]");
    const controls = carousel.querySelector("[data-unit-carousel-controls]");
    const previousButton = carousel.querySelector("[data-unit-carousel-prev]");
    const nextButton = carousel.querySelector("[data-unit-carousel-next]");

    if (
        !(track instanceof HTMLElement)
        || !(controls instanceof HTMLElement)
        || !(previousButton instanceof HTMLButtonElement)
        || !(nextButton instanceof HTMLButtonElement)
    ) {
        return;
    }

    const updateControls = () => {
        const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
        controls.hidden = maxScroll <= 1;
        previousButton.disabled = track.scrollLeft <= 1;
        nextButton.disabled = track.scrollLeft >= maxScroll - 1;
    };

    previousButton.addEventListener("click", () => {
        track.scrollBy({ left: -track.clientWidth, behavior: "smooth" });
    });
    nextButton.addEventListener("click", () => {
        track.scrollBy({ left: track.clientWidth, behavior: "smooth" });
    });
    track.addEventListener("scroll", updateControls, { passive: true });
    window.addEventListener("resize", updateControls);
    updateControls();
});

// [PEMWEB] Header mendapat bayangan tipis hanya setelah halaman mulai digulir.
const portalHeader = document.querySelector(".portal-header");
if (portalHeader instanceof HTMLElement) {
    const updateHeaderState = () => {
        portalHeader.classList.toggle("is-scrolled", window.scrollY > 8);
    };

    window.addEventListener("scroll", updateHeaderState, { passive: true });
    updateHeaderState();
}

// [PEMWEB] Kartu muncul saat masuk viewport dan menghormati preferensi reduced motion.
const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
const revealTargets = document.querySelectorAll(
    ".block-preview-card, .floorplan-card, .rental-step-card, .public-unit-card, .rental-location-card"
);

if (!prefersReducedMotion && "IntersectionObserver" in window && revealTargets.length > 0) {
    document.documentElement.classList.add("has-scroll-reveal");
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.classList.add("is-visible");
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.12, rootMargin: "0px 0px -32px 0px" });

    revealTargets.forEach((element) => {
        element.setAttribute("data-scroll-reveal", "");
        revealObserver.observe(element);
    });
}
