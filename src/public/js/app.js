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

function updateBookingCountdowns() {
    document.querySelectorAll("[data-booking-countdown]").forEach(countdown => {
        const endsAt = Number(countdown.dataset.bookingCountdown) * 1000;
        const secondsLeft = Math.max(0, Math.floor((endsAt - Date.now()) / 1000));
        const hours = Math.floor(secondsLeft / 3600);
        const minutes = Math.floor((secondsLeft % 3600) / 60);
        const seconds = secondsLeft % 60;

        if (secondsLeft === 0) {
            countdown.textContent = "Time is up";
        } else if (hours > 0) {
            countdown.textContent = `${hours}h ${String(minutes).padStart(2, "0")}m left`;
        } else {
            countdown.textContent = `${minutes}m ${String(seconds).padStart(2, "0")}s left`;
        }
    });
}

if (document.querySelector("[data-booking-countdown]")) {
    updateBookingCountdowns();
    setInterval(updateBookingCountdowns, 1000);
}
