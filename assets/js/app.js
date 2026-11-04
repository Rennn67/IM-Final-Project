window.addEventListener("DOMContentLoaded", function () {
    if (window.lucide) lucide.createIcons();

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

    document.querySelectorAll("[data-demo-login]").forEach(function (link) {
        link.addEventListener("click", function (event) {
            event.preventDefault();
            document.querySelector('[name="email"]').value = this.dataset.email;
            document.querySelector('[name="password"]').value = "DemoPassword123!";
        });
    });
});
