document.addEventListener("DOMContentLoaded", function() {
    // 1. Fetch the shared navigation and background template
    fetch('after_login_design.html')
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