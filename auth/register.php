<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create vendor account | StallHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="auth-page">
    <aside class="auth-art"><a class="brand" href="../index.php"><span class="brand-mark">←</a><div class="auth-art-content"><span class="eyebrow">Join the marketplace</span><h1>Grow your business<br>with better spaces.</h1><p>Create a business profile and submit your first stall request in minutes.</p><div class="auth-visual"></div></div></aside>
    <main class="auth-panel">
        <form class="auth-card" action="../vendor/dashboard.php" style="width:min(620px,100%)">
            <h2>Create your account</h2><p>Tell us about yourself and your business.</p>
            <div class="form-grid">
                <div class="field"><label for="first">First name</label><input id="first" required placeholder="Carla"></div>
                <div class="field"><label for="last">Last name</label><input id="last" required placeholder="Diaz"></div>
                <div class="field"><label for="email">Email address</label><input id="email" type="email" required placeholder="carla@example.com"></div>
                <div class="field"><label for="phone">Contact number</label><input id="phone" type="tel" required placeholder="0917 123 4567"></div>
                <div class="field full"><label for="business">Business name</label><input id="business" required placeholder="Carla's Kitchen"></div>
                <div class="field"><label for="category">Business category</label><select id="category" required><option value="">Select category</option><option>Food & Beverage</option><option>Retail</option><option>Clothing</option><option>Crafts</option><option>Services</option></select></div>
                <div class="field"><label for="password">Password</label><div class="password-wrap"><input id="password" type="password" required><button class="password-toggle" type="button"><i data-lucide="eye"></i></button></div></div>
                <div class="field full"><label><input type="checkbox" required> I agree to the Terms of Service and vendor policies.</label></div>
            </div>
            <button class="btn btn-primary auth-submit">Create vendor account <i data-lucide="arrow-right"></i></button>
            <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
        </form>
    </main>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script><script src="../assets/js/app.js"></script>
</body>
</html>
