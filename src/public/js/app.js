const page = location.pathname;

function logOut(event) {
    event.preventDefault();
    document.getElementById("logout-form").submit();
}

// menu
const current = page === "/my-desk" ? "/" : page;
document.querySelectorAll(".sidenav a:not(.only-logged-in)").forEach(link => {
    if (link.getAttribute("href") === current) { link.setAttribute("aria-current", "page"); }
});

function toggleNav() {
    const isOpen = document.body.classList.toggle("menu-open");

    document.querySelectorAll(".menu-trigger").forEach(button => {
        button.setAttribute("aria-expanded", String(isOpen));
        button.setAttribute("aria-label", isOpen ? "Close the menu" : "Open the menu");
    });
}
