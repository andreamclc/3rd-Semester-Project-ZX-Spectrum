const page = location.pathname;

// fake login for now
function isLoggedIn() {
    return sessionStorage.getItem("logged-in") === "yes";
}

function logIn() {
    sessionStorage.setItem("logged-in", "yes");
}

function logOut() {
    sessionStorage.removeItem("logged-in");
}

if (page === "/my-desk" && !isLoggedIn()) { location.replace("/login"); }
if (page === "/" && isLoggedIn()) { location.replace("/my-desk"); }

if (isLoggedIn()) { document.body.classList.add("logged-in"); }

const loginForm = document.getElementById("login-form");
if (loginForm) {
    loginForm.addEventListener("submit", event => {
        event.preventDefault();
        logIn();
        location.href = "/my-desk";
    });
}

const registerForm = document.getElementById("register-form");
if (registerForm) {
    registerForm.addEventListener("submit", event => {
        event.preventDefault();
        location.href = "/login";
    });
}

// menu
const current = page === "/my-desk" ? "/" : page;
document.querySelectorAll(".sidenav a:not(.only-logged-in)").forEach(link => {
    if (link.getAttribute("href") === current) { link.setAttribute("aria-current", "page"); }
});

function toggleNav() {
    document.body.classList.toggle("menu-open");
}
