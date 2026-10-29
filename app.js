// ==================== TV SHOW DIARY ====================
console.log("Diary Javascript Loaded");

/* Set the width of the side navigation to 250px and the left margin of the page content to 250px */
function openNav() {
  document.getElementById("mySidenav").style.width = "250px";
  document.getElementById("main").style.marginLeft = "250px";
}

/* Set the width of the side navigation to 0 and the left margin of the page content to 0 */
function closeNav() {
  document.getElementById("mySidenav").style.width = "0";
  document.getElementById("main").style.marginLeft = "0";
}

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

let isOpen = false;

function toggleNav() {
    const sidenav = document.getElementById("mySidenav");
    const main = document.getElementById("main");
    const menuTrigger = document.querySelector(".menu-trigger");

    if (!isOpen) {
        // Open the nav and shift content + menu button right
        sidenav.style.width = "250px";
        if (main) main.style.marginLeft = "250px";
        if (menuTrigger) menuTrigger.style.marginLeft = "250px";
        isOpen = true;
    } else {
        // Close the nav and reset positions
        sidenav.style.width = "0";
        if (main) main.style.marginLeft = "0";
        if (menuTrigger) menuTrigger.style.marginLeft = "0";
        isOpen = false;
    }
}