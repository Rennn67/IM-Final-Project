<?php
require_once '../includes/dashboard-shell.php';

$user = require_role('vendor');
$categories = ['Food & Beverage', 'Retail', 'Clothing', 'Crafts', 'Services'];
$profile = null;
$error = '';
$profileLoadError = '';
$saved = !empty($_SESSION['profile_saved']);
unset($_SESSION['profile_saved']);

try {
    $stmt = db()->prepare(
        'SELECT business_name, contact_no, business_category, permit_no
           FROM vendors
          WHERE user_id = ?
          LIMIT 1'
    );
    $stmt->execute([(int) $user['id']]);
    $profile = $stmt->fetch() ?: null;
} catch (PDOException $e) {
    error_log('Vendor profile query error: ' . $e->getMessage());
    $profileLoadError = 'Your business profile could not be loaded. Please try again later.';
}

$businessName = $profile['business_name'] ?? '';
$phone = $profile['contact_no'] ?? '';
$category = $profile['business_category'] ?? '';
$permitNumber = $profile['permit_no'] ?? '';
$needsSetup = !$profile
    || trim((string) $businessName) === ''
    || trim((string) $phone) === ''
    || trim((string) $category) === '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $value = static fn(string $key): string =>
        isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';

    $businessName = $value('business_name');
    $phone = $value('contact_no');
    $category = $value('business_category');
    $permitNumber = $value('permit_no');
    $csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;

    if (!csrf_valid($csrf)) {
        $error = 'Your session expired. Please try again.';
    } elseif (
        $businessName === '' || strlen($businessName) > 100 ||
        $phone === '' || strlen($phone) > 20 ||
        strlen($permitNumber) > 50 ||
        (!in_array($category, $categories, true) &&
            (!$profile || $category !== $profile['business_category']))
    ) {
        $error = 'Please provide valid business details in all required fields.';
    } else {
        $pdo = null;
        try {
            $pdo = db();
            $pdo->beginTransaction();
            if ($profile) {
                $stmt = $pdo->prepare(
                    'UPDATE vendors
                        SET business_name = ?, contact_no = ?, business_category = ?, permit_no = ?
                      WHERE user_id = ?'
                );
                $stmt->execute([
                    $businessName,
                    $phone,
                    $category,
                    $permitNumber !== '' ? $permitNumber : null,
                    (int) $user['id'],
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO vendors (user_id, business_name, contact_no, business_category, permit_no)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    (int) $user['id'],
                    $businessName,
                    $phone,
                    $category,
                    $permitNumber !== '' ? $permitNumber : null,
                ]);
            }
            $pdo->commit();

            if ($needsSetup) {
                header('Location: dashboard.php');
            } else {
                $_SESSION['profile_saved'] = true;
                header('Location: profile.php');
            }
            exit;
        } catch (PDOException $e) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Vendor profile save error: ' . $e->getMessage());
            $error = 'Your business details could not be saved. Please try again later.';
        }
    }
}

function dashboard_content(): void {
    global $needsSetup, $profileLoadError, $saved, $error, $businessName, $phone, $category, $permitNumber, $categories;
?>
<section class="panel" style="max-width:760px;margin:auto">
    <div class="panel-header">
        <h3><?= $needsSetup ? 'Complete your vendor profile' : 'Business profile' ?></h3>
    </div>
    <div style="padding:24px">
        <?php if ($needsSetup): ?>
            <p>Fill in your business details to continue to your vendor account.</p>
        <?php endif; ?>
        <?php if ($profileLoadError !== ''): ?>
            <div class="badge badge-danger" role="alert"><?= htmlspecialchars($profileLoadError) ?></div>
        <?php endif; ?>
        <?php if ($saved): ?>
            <div class="badge badge-success" role="status">Your business profile was updated.</div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="badge badge-danger" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="profile.php">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="form-grid">
                <div class="field full">
                    <label for="business-name">Business name</label>
                    <input id="business-name" name="business_name" value="<?= htmlspecialchars($businessName) ?>" required maxlength="100">
                </div>
                <div class="field">
                    <label for="contact-no">Contact number</label>
                    <input id="contact-no" name="contact_no" type="tel" value="<?= htmlspecialchars($phone) ?>" required maxlength="20" autocomplete="tel">
                </div>
                <div class="field">
                    <label for="business-category">Business category</label>
                    <select id="business-category" name="business_category" required>
                        <option value="">Select category</option>
                        <?php foreach ($categories as $option): ?>
                            <option value="<?= htmlspecialchars($option) ?>"<?= $category === $option ? ' selected' : '' ?>>
                                <?= htmlspecialchars($option) ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if ($category !== '' && !in_array($category, $categories, true)): ?>
                            <option value="<?= htmlspecialchars($category) ?>" selected><?= htmlspecialchars($category) ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="field full">
                    <label for="permit-no">Permit number <small>(optional)</small></label>
                    <input id="permit-no" name="permit_no" value="<?= htmlspecialchars($permitNumber) ?>" maxlength="50">
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:22px">
                <?php if (!$needsSetup): ?>
                    <a class="btn btn-outline" href="dashboard.php">Cancel</a>
                <?php endif; ?>
                <button class="btn btn-primary" type="submit">
                    <?= $needsSetup ? 'Save and continue' : 'Save profile' ?>
                </button>
            </div>
        </form>
    </div>
</section>
<?php }

$links = [
    ['Dashboard', 'layout-dashboard', 'dashboard.php'],
    ['Browse Stalls', 'store', 'available-stalls.php'],
    ['My Bookings', 'calendar-days', 'my-bookings.php'],
    ['Calendar', 'calendar', 'calendar.php'],
    ['Payments', 'wallet', 'payments.php'],
    ['Receipts & Documents', 'file-text', 'documents.php'],
    ['Notifications', 'bell', 'notifications.php'],
    ['Messages / Support', 'messages-square', 'support.php'],
    ['Business Profile', 'building-2', 'profile.php'],
    ['Settings', 'settings', 'settings.php'],
];
$title = $needsSetup ? 'Complete your business profile' : 'Business Profile';
$subtitle = $needsSetup
    ? 'Add your business details before continuing to the vendor portal'
    : 'Maintain your business details and contact information';
dashboard_shell('Vendor', 'Business Profile', $title, $subtitle, $links);
