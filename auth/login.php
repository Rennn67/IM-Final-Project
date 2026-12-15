<?php
require_once __DIR__ . '/../includes/auth.php';

if ($u = current_user()) {
    header('Location: ' . authenticated_home($u));
    exit;
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] ==='POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!csrf_valid($_POST['csrf'] ?? null)){
        $error = "Your session expired. Please try again.";
    }elseif ($email === '' || $password === ''){
        $error = 'Please enter your email and password.';
    }else {
        try {
            $result = attempt_login($email, $password);
            if (is_array($result)) {
                start_user_session($result);
                header('Location: ' . authenticated_home($result));
                exit;
            }
            $error = $result;
        } catch (PDOException $e) {
            error_log('Login DB error: ' . $e->getMessage());
            $error = 'Cannot reach the database. Check config/secrets.php and that MySQL is running.';
        
        }
    }
}

?>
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
        <a class="brand" href="../index.php"><span class="brand-mark">←</span></a>
        <div class="auth-art-content">
            <span class="eyebrow">Market operations, simplified</span>
            <h1>Your stalls.<br>All in one place.</h1>
            <p>Reserve spaces, monitor approvals, and keep payments and documents organized from a single dashboard.</p>
            <div class="auth-visual"></div>
        </div>
    </aside>
    <main class="auth-panel">
        <form class="auth-card" id="loginForm" method="post" action="login.php">
            <h2>Welcome back</h2>
            <p>Sign in to manage your stalls and bookings.</p>
            <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <div class="field">
                <label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <div class="password-wrap">
                    <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                    <button class="password-toggle" type="button" aria-label="Show password">
                        <i data-lucide="eye"></i>
                    </button>
                </div>
            </div>
            <div class="auth-options">
                <label>
                    <input type="checkbox"> Remember me
                </label>
                <a href="forgot-password.php">Forgot password?</a>
            </div>
            <button class="btn btn-primary auth-submit" type="submit">Sign in <i data-lucide="arrow-right"></i></button>
            <p style="text-align:center;margin:16px 0;color:#667085">or</p>
            <div style="display:flex;justify-content:center">
                <div id="g_id_onload"
                    data-client_id="PASTE_YOUR_CLIENT_ID"
                    data-callback="onGoogleSignIn"
                    data-auto_prompt="false"></div>
                <div class="g_id_signin" data-type="standard" data-size="large" data-text="signin_with"></div>
            </div>
            <div class="demo-access"><strong>UI preview access</strong><br>
                <a href="#" data-demo-login data-email="admin@example.com">Admin</a> ·
                <a href="#" data-demo-login data-email="staff@example.com">Staff</a> ·
                <a href="#" data-demo-login data-email="carla@example.com">Vendor</a>
            </div>
            <p class="auth-switch">New to StallHub? <a href="register.php">Create a vendor account</a></p>

        </form>
    </main>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <script src="../assets/js/app.js"></script>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <script>
    function onGoogleSignIn(response) {
        fetch('google-login.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'credential=' + encodeURIComponent(response.credential)
        })
        .then(r => r.json())
        .then(data => {
            if (data.ok) { location.href = data.redirect; }
         else { alert(data.error); }
        });
    }
    </script>
</body>
</html>
