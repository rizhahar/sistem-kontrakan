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

