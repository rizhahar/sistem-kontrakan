// [PEMWEB] Mengatur sidebar responsif, akses keyboard, dan tampilan pilihan pembayaran.
const dashboardShell = document.querySelector(".dashboard-shell");
const dashboardSidebar = document.querySelector("#dashboard-sidebar");
const sidebarToggle = document.querySelector("[data-sidebar-toggle]");
const sidebarBackdrop = document.querySelector("[data-sidebar-close]");
const compactViewport = window.matchMedia("(max-width: 900px)");

if (dashboardShell && dashboardSidebar && sidebarToggle && sidebarBackdrop) {
    let sidebarIsOpen = !compactViewport.matches;

    function renderSidebar() {
        const isMobile = compactViewport.matches;

        dashboardShell.classList.toggle("sidebar-is-open", isMobile && sidebarIsOpen);
        dashboardShell.classList.toggle("sidebar-is-collapsed", !isMobile && !sidebarIsOpen);
        sidebarBackdrop.hidden = !isMobile || !sidebarIsOpen;
        document.body.classList.toggle("sidebar-menu-open", isMobile && sidebarIsOpen);
        sidebarToggle.setAttribute("aria-expanded", String(sidebarIsOpen));
        sidebarToggle.setAttribute(
            "aria-label",
            sidebarIsOpen ? "Tutup navigasi" : "Buka navigasi"
        );
    }

    function closeSidebar() {
        sidebarIsOpen = false;
        renderSidebar();
        sidebarToggle.focus();
    }

    sidebarToggle.addEventListener("click", () => {
        sidebarIsOpen = !sidebarIsOpen;
        renderSidebar();

        if (compactViewport.matches && sidebarIsOpen) {
            dashboardSidebar.querySelector(".side-nav a")?.focus();
        } else if (!sidebarIsOpen) {
            sidebarToggle.focus();
        }
    });

    sidebarBackdrop.addEventListener("click", closeSidebar);

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && compactViewport.matches && sidebarIsOpen) {
            closeSidebar();
        }
    });

    compactViewport.addEventListener("change", () => {
        sidebarIsOpen = !compactViewport.matches;
        renderSidebar();
        sidebarToggle.focus();
    });

    renderSidebar();
}

// [PEMWEB] Panel mengikuti metode bayar; unggahan bukti diwajibkan hanya untuk QRIS.
document.querySelectorAll("[data-payment-form]").forEach((form) => {
    const methodField = form.querySelector("[data-payment-method]");
    const qrisPanel = form.querySelector("[data-qris-panel]");
    const cashPanel = form.querySelector("[data-cash-panel]");
    const qrisFields = form.querySelector("[data-qris-only]");
    const qrisSubmit = form.querySelector("[data-qris-submit]");
    const paymentFields = form.querySelectorAll("[data-payment-field]");
    const remainingButton = form.querySelector("[data-fill-remaining]");
    const nominalField = form.querySelector('input[name="nominal"]');

    if (!methodField || !qrisPanel || !cashPanel || !qrisFields || !qrisSubmit) {
        return;
    }

    // [PEMWEB] Pintasan mengisi nominal sebesar sisa tagihan yang dipilih.
    if (remainingButton && nominalField) {
        remainingButton.addEventListener("click", () => {
            nominalField.value = remainingButton.dataset.remaining || "";
            nominalField.focus();
        });
    }

    // QRIS menampilkan gambar dan mewajibkan bukti; tunai hanya memberi instruksi.
    function updatePaymentMethod() {
        const isQris = methodField.value === "qris";
        qrisPanel.hidden = !isQris;
        cashPanel.hidden = isQris;
        qrisFields.hidden = !isQris;
        qrisSubmit.hidden = !isQris;

        paymentFields.forEach((field) => {
            field.disabled = !isQris;
            field.required = isQris;
        });
    }

    methodField.addEventListener("change", updatePaymentMethod);
    form.addEventListener("submit", (event) => {
        if (methodField.value !== "qris") {
            event.preventDefault();
        }
    });

    updatePaymentMethod();
});

// [PEMWEB] Tinggi textarea alasan mengikuti isi agar ruang bertambah saat pengguna mengetik.
document.querySelectorAll("[data-auto-resize]").forEach((textarea) => {
    const fitTextarea = () => {
        textarea.style.height = "auto";
        textarea.style.height = `${textarea.scrollHeight + 2}px`;
    };

    textarea.addEventListener("input", fitTextarea);
    fitTextarea();
});

