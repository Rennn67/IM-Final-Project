window.addEventListener("DOMContentLoaded", function () {
    if (window.lucide) lucide.createIcons();

    document.addEventListener("submit", function (event) {
        var form = event.target;
        if (
            !form ||
            form.tagName !== "FORM" ||
            form.method.toLowerCase() !== "post" ||
            !form.closest(".app-shell")
        ) return;

        var submitter = event.submitter || document.activeElement;
        var action = submitter && submitter.form === form
            ? (submitter.textContent || submitter.value || "").replace(/\s+/g, " ").trim()
            : "";
        var message = action
            ? 'Are you sure you want to continue with "' + action + '"?'
            : "Are you sure you want to submit this form?";

        if (!window.confirm(message)) event.preventDefault();
    }, true);

    document.querySelectorAll(".password-toggle").forEach(function (button) {
        button.addEventListener("click", function () {
            var input = this.parentElement.querySelector("input");
            input.type = input.type === "password" ? "text" : "password";
            this.innerHTML = input.type === "password"
                ? '<i data-lucide="eye"></i>'
                : '<i data-lucide="eye-off"></i>';
            if (window.lucide) lucide.createIcons();
        });
    });

    var menu = document.querySelector(".mobile-sidebar");
    var sidebar = document.querySelector(".sidebar");
    if (menu && sidebar) menu.addEventListener("click", function () {
        sidebar.classList.toggle("open");
    });

    var dropdownTriggers = document.querySelectorAll("[data-dropdown-trigger]");
    function closeDropdowns() {
        dropdownTriggers.forEach(function (trigger) {
            var dropdown = document.getElementById(trigger.getAttribute("aria-controls"));
            if (dropdown) dropdown.hidden = true;
            trigger.setAttribute("aria-expanded", "false");
        });
    }

    dropdownTriggers.forEach(function (trigger) {
        trigger.addEventListener("click", function () {
            var dropdown = document.getElementById(this.getAttribute("aria-controls"));
            if (!dropdown) return;

            var shouldOpen = dropdown.hidden;
            closeDropdowns();
            dropdown.hidden = !shouldOpen;
            this.setAttribute("aria-expanded", String(shouldOpen));
        });
    });

    document.addEventListener("click", function (event) {
        if (!event.target.closest(".topbar-dropdown-wrap")) closeDropdowns();
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") closeDropdowns();
    });

    document.querySelectorAll("[data-demo-login]").forEach(function (link) {
        link.addEventListener("click", function (event) {
            event.preventDefault();
            document.querySelector('[name="email"]').value = this.dataset.email;
            document.querySelector('[name="password"]').value = "DemoPassword123!";
        });
    });
});
