<?php
require_once __DIR__ . '/../includes/auth.php';

if ($user = current_user()) {
    header('Location: ' . authenticated_home($user));
    exit;
}

$error = '';
$firstName = '';
$middleName = '';
$lastName = '';
$email = '';
$phone = '';
$businessName = '';
$category = '';
$accountType = 'vendor';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $value = static fn(string $key): string =>
        isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';

    $firstName = $value('first_name');
    $middleName = $value('middle_name');
    $lastName = $value('last_name');
    $email = strtolower($value('email'));
    $phone = $value('phone');
    $businessName = $value('business_name');
    $category = $value('category');
    $accountType = $value('account_type');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm-password']) && is_string($_POST['confirm-password']) ? $_POST['confirm-password'] : '';
    $categories = ['Food & Beverage', 'Retail', 'Clothing', 'Crafts', 'Services'];
    $accountTypes = ['vendor', 'owner'];

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif (
        $firstName === '' || strlen($firstName) > 50 ||
        $lastName === '' || strlen($lastName) > 50 ||
        strlen($middleName) > 50 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 ||
        $phone === '' || strlen($phone) > 20 ||
        $businessName === '' || strlen($businessName) > 100 ||
        !in_array($accountType, $accountTypes, true) ||
        ($accountType === 'vendor' && !in_array($category, $categories, true))
    ) {
        $error = 'Please provide valid information in all fields.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Your password must be between 8 and 72 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!isset($_POST['terms'])) {
        $error = 'You must agree to the terms of service to create an account.';
    } else {
        $pdo = null;
        try {
            $pdo = db();
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO users (first_name, middle_name, last_name, email, password_hash, role)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $firstName,
                $middleName !== '' ? $middleName : null,
                $lastName,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $accountType,
            ]);
            $userId = (int) $pdo->lastInsertId();

            if ($accountType === 'owner') {
                $stmt = $pdo->prepare(
                    'INSERT INTO stall_owners (user_id, owner_name, contact_no)
                     VALUES (?, ?, ?)'
                );
                $stmt->execute([$userId, $businessName, $phone]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO vendors (user_id, business_name, contact_no, business_category)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$userId, $businessName, $phone, $category]);
            }
            $pdo->commit();

            start_user_session([
                'user_id' => $userId,
                'role' => $accountType,
                'email' => $email,
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);
            header('Location: ' . authenticated_home(['role' => $accountType, 'id' => $userId]));
            exit;
        } catch (PDOException $e) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() === '23000' && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                $error = 'An account with that email already exists. Please sign in instead.';
            } else {
                error_log('Registration DB error: ' . $e->getMessage());
                $error = 'We could not create your account. Please try again later.';
            }
        }
    }
}

function register_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account | StallHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/app.css">
    <style>
        .auth-card .form-grid{gap:18px 20px;margin-bottom:22px}
        .auth-card .form-grid .field{margin-bottom:0}
        .name-row{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,1fr);gap:18px 20px}
        @media(max-width:760px){.name-row{grid-template-columns:1fr}}
    </style>
</head>
<body class="auth-page">
    <aside class="auth-art"><a class="brand" href="../index.php"><span class="brand-mark">←</span></a><div class="auth-art-content"><span class="eyebrow">Join the marketplace</span><h1>Grow your business<br>with better spaces.</h1><p>Create a business profile and submit your first stall request in minutes.</p><div class="auth-visual"></div></div></aside>
    <main class="auth-panel">
        <form class="auth-card" method="post" action="register.php" style="width:min(620px,100%)">
            <h2>Create your account</h2><p>Choose how you want to use StallHub.</p>
            <?php if ($error !== ''): ?><div class="badge badge-danger" role="alert"><?php echo register_escape($error); ?></div><?php endif; ?>
            <input type="hidden" name="csrf" value="<?php echo register_escape(csrf_token()); ?>">

            <div class="form-grid">
                <div class="field full">
                    <label for="account-type">Account type</label>
                    <select id="account-type" name="account_type" required>
                        <option value="vendor"<?php echo $accountType === 'vendor' ? ' selected' : ''; ?>>Vendor / Renter</option>
                        <option value="owner"<?php echo $accountType === 'owner' ? ' selected' : ''; ?>>Stall Owner</option>
                    </select>
                </div>

                <div class="name-row">
                    <div class="field">
                        <label for="last">Last name</label>
                        <input id="last" name="last_name" value="<?php echo register_escape($lastName); ?>" autocomplete="family-name" required maxlength="50" placeholder="Diaz">
                    </div>
                    <div class="field">
                        <label for="first">First name</label>
                        <input id="first" name="first_name" value="<?php echo register_escape($firstName); ?>" autocomplete="given-name" required maxlength="50" placeholder="Carla">
                    </div>
                    <div class="field">
                        <label for="middle">Middle name <small>(optional)</small></label>
                        <input id="middle" name="middle_name" value="<?php echo register_escape($middleName); ?>" autocomplete="additional-name" maxlength="50" placeholder="Cortes">
                    </div>
                </div>

                <div class="field">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" value="<?php echo register_escape($email); ?>" autocomplete="email" required maxlength="100" placeholder="carla@example.com">
                </div>
                <div class="field">
                    <label for="phone">Contact number</label>
                    <input id="phone" name="phone" type="tel" value="<?php echo register_escape($phone); ?>" autocomplete="tel" required maxlength="20" placeholder="0917 123 4567">
                </div>

                <div class="field">
                    <label for="business"><span id="business-label"><?php echo $accountType === 'owner' ? 'Owner or organization name' : 'Business name'; ?></span></label>
                    <input id="business" name="business_name" value="<?php echo register_escape($businessName); ?>" required maxlength="100" placeholder="Carla's Kitchen">
                </div>
                <div class="field" id="category-field"<?php echo $accountType === 'owner' ? ' style="display:none"' : ''; ?>>
                    <label for="category">Business category</label>
                    <select id="category" name="category"<?php echo $accountType === 'vendor' ? ' required' : ''; ?>>
                        <option value="">Select category</option>
                        <?php foreach (['Food & Beverage', 'Retail', 'Clothing', 'Crafts', 'Services'] as $option): ?>
                            <option value="<?php echo register_escape($option); ?>"<?php echo $category === $option ? ' selected' : ''; ?>><?php echo register_escape($option); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="72" placeholder="At least 8 characters">
                        <button class="password-toggle" type="button" aria-label="Show password"><i data-lucide="eye"></i></button>
                    </div>
                </div>
                <div class="field">
                    <label for="confirm-password">Confirm password</label>
                    <div class="password-wrap">
                        <input id="confirm-password" name="confirm-password" type="password" autocomplete="new-password" required minlength="8" maxlength="72" placeholder="Re-enter your password">
                        <button class="password-toggle" type="button" aria-label="Show password"><i data-lucide="eye"></i></button>
                    </div>
                </div>

                <div class="field full">
                    <label><input type="checkbox" name="terms" value="1" required> I agree to the Terms of Service and account policies.</label>
                </div>
            </div>

            <button class="btn btn-primary auth-submit" type="submit">Create account <i data-lucide="arrow-right"></i></button>
            <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
        </form>
    </main>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script><script src="../assets/js/app.js"></script>
    <script>
    document.getElementById('account-type').addEventListener('change', function () {
        const owner = this.value === 'owner';
        document.getElementById('category-field').style.display = owner ? 'none' : '';
        document.getElementById('category').required = !owner;
        document.getElementById('business-label').textContent = owner ? 'Owner or organization name' : 'Business name';
    });
    </script>
</body>
</html>