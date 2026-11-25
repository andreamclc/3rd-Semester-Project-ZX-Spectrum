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

document.addEventListener("DOMContentLoaded", function() {
    // 1. Fetch the shared navigation and background template
    fetch('page_design.html')
        .then(response => response.text())
        .then(templateHtml => {
            // Insert the template into the page
            document.getElementById('site-template').innerHTML = templateHtml;

            // 2. Grab the unique page content from the <template> tag on this specific page
            const uniqueTemplate = document.getElementById('unique-page-content');
            if (uniqueTemplate) {
                const pageContent = uniqueTemplate.content.cloneNode(true);
                // Drop it into the slot we left open in nav-bg.html
                document.getElementById('page-content-slot').appendChild(pageContent);
            }
        })
        .catch(error => console.error('Error loading template:', error));
});

function toggleNav() {
    const isOpen = document.body.classList.toggle("menu-open");

    document.querySelectorAll(".menu-trigger").forEach(button => {
        button.setAttribute("aria-expanded", String(isOpen));
        button.setAttribute("aria-label", isOpen ? "Close the menu" : "Open the menu");
    });
}
