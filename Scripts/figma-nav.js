/*
 * Behaviour for the Figma-generated pages (hand-written, not generated).
 * Figma to Code outputs plain <div>s, so everything here finds elements by their
 * Figma layer name (the data-layer attribute). The generated HTML/CSS is never edited.
 * There is no backend yet: "logged in" is only remembered for this browser tab.
 */
(function () {
  var page = location.pathname.split("/").pop() || "index.html";
  var KEY = "semester-project-logged-in";

  function isLoggedIn() {
    try { return sessionStorage.getItem(KEY) === "1"; } catch (e) { return false; }
  }
  function setLoggedIn(on) {
    try { if (on) { sessionStorage.setItem(KEY, "1"); } else { sessionStorage.removeItem(KEY); } } catch (e) { /* storage blocked */ }
  }

  // Pages that only make sense in one state.
  if (page === "home-logged-in.html" && !isLoggedIn()) { location.replace("login.html"); return; }
  if (page === "index.html" && isLoggedIn()) { location.replace("home-logged-in.html"); return; }

  var loggedIn = isLoggedIn();
  var homePage = loggedIn ? "home-logged-in.html" : "index.html";

  function layers(name, root) { return Array.prototype.slice.call((root || document).querySelectorAll('[data-layer="' + name + '"]')); }
  function go(href) { location.href = href; }
  function hide(el) { el.style.display = "none"; }

  // Make an element act like a button: click, Enter and Space.
  function action(el, fn) {
    el.setAttribute("data-link", "");
    el.setAttribute("role", "button");
    el.setAttribute("tabindex", "0");
    el.addEventListener("click", function (e) { e.stopPropagation(); fn(e); });
    el.addEventListener("keydown", function (e) {
      if (e.key === "Enter" || e.key === " ") { e.preventDefault(); fn(e); }
    });
  }
  function onLayer(name, fn) { layers(name).forEach(function (el) { action(el, fn); }); }
  function linkLayer(name, href) { onLayer(name, function () { go(typeof href === "function" ? href() : href); }); }

  /* ---------- Side menu ---------- */
  var panel = layers("menu-panel")[0];      // slide-in menu on most pages
  var sidenav = layers("sidenav")[0];       // always-open menu on the logged-out home page

  function setMenu(open) { document.body.classList.toggle("menu-open", open); }
  function menuOpen() { return document.body.classList.contains("menu-open"); }

  layers("menu-button").forEach(function (btn) {
    if (panel && panel.contains(btn)) {
      action(btn, function () { setMenu(false); });
    } else if (sidenav && sidenav.contains(btn)) {
      action(btn, function () { document.body.classList.toggle("sidenav-collapsed"); });
    } else {
      action(btn, function () { if (panel) { setMenu(!menuOpen()); } else { go(homePage); } });
    }
  });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") { setMenu(false); } });
  document.addEventListener("click", function (e) {
    if (menuOpen() && panel && !panel.contains(e.target)) { setMenu(false); }
  });

  var NAV = {
    "Home": homePage,
    "Desks": "desks.html",
    "Memberships": "memberships.html",
    "About Us": "aboutus.html",
    "FAQs": "faqs.html"
  };
  layers("nav-link").forEach(function (el) {
    var href = NAV[el.textContent.trim()];
    if (href) { action(el, function () { go(href); }); }
  });
  layers("logout-link").forEach(function (el) {
    if (!loggedIn) { hide(el); return; }
    action(el, function () { setLoggedIn(false); go("index.html"); });
  });

  /* ---------- Header: Login button or the user pill ---------- */
  layers("login-button").forEach(function (el) {
    if (loggedIn) { hide(el); } else { action(el, function () { go("login.html"); }); }
  });
  layers("user-pill").forEach(function (el) {
    if (!loggedIn) { hide(el); return; }
    action(el, function () { if (page === "home-logged-in.html") { setMenu(true); } else { go("home-logged-in.html"); } });
  });

  /* ---------- Buttons on the pages ---------- */
  linkLayer("login-cta", "login.html");
  linkLayer("desks-cta", "desks.html");
  linkLayer("Button / Book a desk", "desks.html");
  linkLayer("book-button", function () { return loggedIn ? "home-logged-in.html" : "login.html"; });
  linkLayer("choose-button", function () { return loggedIn ? "home-logged-in.html" : "register.html"; });
  linkLayer("cancel-button", homePage);
  linkLayer("footer-pill", homePage);
  linkLayer("signup-bar", page === "register.html" ? "login.html" : "register.html");

  /* ---------- Form fields: turn the Figma input boxes into real text fields ---------- */
  var fields = {};
  layers("placeholder").forEach(function (ph) {
    var box = ph.closest('[data-layer$="-input"]');
    var span = ph.querySelector("span");
    if (!box || !span) { return; }
    var name = box.getAttribute("data-layer").replace(/-input$/, "");
    var look = getComputedStyle(span);
    // Keep the box exactly as wide as in Figma and let the field use all of it.
    var boxWidth = box.getBoundingClientRect().width;
    var padLeft = parseFloat(getComputedStyle(box).paddingLeft) || 0;
    box.style.width = boxWidth + "px";
    box.style.paddingRight = padLeft + "px";
    var input = document.createElement("input");
    input.style.width = (boxWidth - 2 * padLeft) + "px";
    input.type = /password/.test(name) ? "password" : "text";
    input.name = name;
    input.placeholder = span.textContent.trim();
    input.autocomplete = name === "username" ? "username" : (page === "register.html" ? "new-password" : "current-password");
    input.setAttribute("aria-label", input.placeholder);
    ["fontFamily", "fontSize", "fontWeight", "letterSpacing"].forEach(function (p) { input.style[p] = look[p]; });
    input.addEventListener("input", function () { box.classList.remove("field-error"); });
    ph.replaceWith(input);
    fields[name] = { input: input, box: box };
  });

  // Marks empty fields (and different passwords on Register). Returns true when the form is fine.
  function check(names) {
    var ok = true;
    names.forEach(function (n) {
      var f = fields[n];
      if (f && !f.input.value.trim()) { f.box.classList.add("field-error"); if (ok) { f.input.focus(); } ok = false; }
    });
    var pw = fields["password"], again = fields["confirm-password"];
    if (ok && pw && again && pw.input.value !== again.input.value) {
      again.box.classList.add("field-error"); again.input.focus(); ok = false;
    }
    return ok;
  }

  function submitLogin() {
    if (!check(["username", "password"])) { return; }
    setLoggedIn(true);
    go("home-logged-in.html");
  }
  function submitRegister() {
    if (!check(["username", "password", "confirm-password"])) { return; }
    go("login.html");
  }
  onLayer("login-submit", submitLogin);
  onLayer("register-submit", submitRegister);
  Object.keys(fields).forEach(function (n) {
    fields[n].input.addEventListener("keydown", function (e) {
      if (e.key === "Enter") { (page === "register.html" ? submitRegister : submitLogin)(); }
    });
  });
})();
