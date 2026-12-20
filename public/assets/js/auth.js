// [PEMWEB] Ikon dan event toggle membantu pengguna menampilkan atau menyamarkan password.
const ikonMataTerbuka = `
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
        <circle cx="12" cy="12" r="3"></circle>
    </svg>`;

const ikonMataTertutup = `
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3 3l18 18"></path>
        <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
        <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3.1 3.8"></path>
        <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"></path>
    </svg>`;

document.querySelectorAll("[data-password-target]").forEach((button) => {
    button.innerHTML = ikonMataTerbuka;

    button.addEventListener("click", () => {
        const inputId = button.dataset.passwordTarget;
        const input = document.getElementById(inputId);

        if (!input) {
            return;
        }

        const passwordTerlihat = input.type === "password";
        input.type = passwordTerlihat ? "text" : "password";

        button.innerHTML = passwordTerlihat
            ? ikonMataTertutup
            : ikonMataTerbuka;

        button.setAttribute(
            "aria-label",
            passwordTerlihat ? "Sembunyikan password" : "Tampilkan password"
        );

        button.setAttribute(
            "title",
            passwordTerlihat ? "Sembunyikan password" : "Tampilkan password"
        );
    });
});

// [PEMWEB] Pemeriksaan langsung menyamakan konfirmasi dan mengatur validasi form browser.
const password = document.getElementById("pw");
const konfirmasi = document.getElementById("konfirmasi_pw");
const feedback = document.getElementById("password-feedback");

if (password && konfirmasi && feedback) {
    function cekKecocokanPassword() {
        if (konfirmasi.value === "") {
            feedback.textContent = "";
            feedback.className = "password-feedback";
            konfirmasi.setCustomValidity("");
            return;
        }

        if (password.value === konfirmasi.value) {
            feedback.textContent = "Password cocok.";
            feedback.className = "password-feedback match";
            konfirmasi.setCustomValidity("");
        } else {
            feedback.textContent = "Password belum sama.";
            feedback.className = "password-feedback no-match";
            konfirmasi.setCustomValidity("Konfirmasi password tidak sama.");
        }
    }

    password.addEventListener("input", cekKecocokanPassword);
    konfirmasi.addEventListener("input", cekKecocokanPassword);
}



