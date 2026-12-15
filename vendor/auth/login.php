<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | StallHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="auth-page">
    <aside class="auth-art">
        <a class="brand" href="../index.php"><span class="brand-mark">S</span><span>StallHub</span></a>
        <div class="auth-art-content">
            <span class="eyebrow">Market operations, simplified</span>
            <h1>Your stalls.<br>All in one place.</h1>
            <p>Reserve spaces, monitor approvals, and keep payments and documents organized from a single dashboard.</p>
            <div class="auth-visual"></div>
        </div>
    </aside>
    <main class="auth-panel">
        <form class="auth-card" id="loginForm" method="post">
            <h2>Welcome back</h2>
            <p>Sign in to manage your stalls and bookings.</p>
            <div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" required></div>
            <div class="field"><label for="password">Password</label><div class="password-wrap"><input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required><button class="password-toggle" type="button" aria-label="Show password"><i data-lucide="eye"></i></button></div></div>
            <div class="auth-options"><label><input type="checkbox"> Remember me</label><a href="forgot-password.php">Forgot password?</a></div>
            <button class="btn btn-primary auth-submit" type="submit">Sign in <i data-lucide="arrow-right"></i></button>
            <div class="demo-access"><strong>UI preview access</strong><br>
                <a href="#" data-demo-login data-email="admin@example.com">Administrator</a> ·
                <a href="#" data-demo-login data-email="staff@example.com">Staff</a> ·
                <a href="#" data-demo-login data-email="vendor@example.com">Vendor</a>
            </div>
            <p class="auth-switch">New to StallHub? <a href="register.php">Create a vendor account</a></p>
        </form>
    </main>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <script src="../assets/js/app.js"></script>
    <script>
    document.getElementById("loginForm").addEventListener("submit", function (event) {
        event.preventDefault();
        var email = document.querySelector('[name="email"]').value.toLowerCase().trim();
        var destination = email.indexOf("admin") === 0 ? "../admin/dashboard.php" :
            email.indexOf("staff") === 0 ? "../staff/dashboard.php" : "../vendor/dashboard.php";
        window.location.href = destination;
    });
    </script>
</body>
</html>
