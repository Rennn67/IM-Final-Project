<?php
require_once '../includes/dashboard-shell.php';
require_once __DIR__ . '/includes/owner-helpers.php';

$user = require_role('owner');
$ownerId = owner_require_profile($user);
$error = '';
$profileLoadError = '';
$saved = !empty($_SESSION['owner_profile_saved']);
unset($_SESSION['owner_profile_saved']);
$profileSetupNotice = $_SESSION['owner_profile_notice'] ?? '';
unset($_SESSION['owner_profile_notice']);
if ($profileSetupNotice === '' && isset($_GET['setup'])) {
    $profileSetupNotice = 'Complete your owner profile first to access owner features.';
}
$profile = null;

try {
    $stmt = db()->prepare('SELECT owner_name, contact_no FROM stall_owners WHERE user_id = ? LIMIT 1');
    $stmt->execute([(int) $user['id']]);
    $profile = $stmt->fetch() ?: null;
} catch (PDOException $e) {
    error_log('Owner profile load error: ' . $e->getMessage());
    $profileLoadError = 'Your owner profile could not be loaded.';
}

$ownerName = $profile['owner_name'] ?? '';
$phone = $profile['contact_no'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ownerName = trim((string) ($_POST['owner_name'] ?? ''));
    $phone = trim((string) ($_POST['contact_no'] ?? ''));
    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($ownerName === '' || strlen($ownerName) > 100 || $phone === '' || strlen($phone) > 20) {
        $error = 'Please provide a valid owner name and contact number.';
    } else {
        try {
            if ($profile) {
                $stmt = db()->prepare('UPDATE stall_owners SET owner_name = ?, contact_no = ? WHERE user_id = ?');
                $stmt->execute([$ownerName, $phone, (int) $user['id']]);
            } else {
                $stmt = db()->prepare('INSERT INTO stall_owners (user_id, owner_name, contact_no) VALUES (?, ?, ?)');
                $stmt->execute([(int) $user['id'], $ownerName, $phone]);
            }
            $_SESSION['owner_profile_saved'] = true;
            header('Location: profile.php');
            exit;
        } catch (PDOException $e) {
            error_log('Owner profile save error: ' . $e->getMessage());
            $error = 'Your owner profile could not be saved.';
        }
    }
}

function dashboard_content(): void
{
    global $ownerName, $phone, $error, $profileLoadError, $profileSetupNotice, $saved;
    ?>
    <section class="panel" style="max-width:760px;margin:auto"><div class="panel-header"><h3>Owner profile</h3></div><div style="padding:24px">
        <?php if ($profileLoadError): ?><div class="badge badge-danger"><?= htmlspecialchars($profileLoadError) ?></div><?php endif; ?>
        <?php if ($profileSetupNotice): ?><div class="badge badge-info" role="status"><?= htmlspecialchars($profileSetupNotice) ?></div><?php endif; ?>
        <?php if ($saved): ?><div class="badge badge-success">Your owner profile was updated.</div><?php endif; ?>
        <?php if ($error): ?><div class="badge badge-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" action="profile.php"><input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="form-grid"><div class="field full"><label for="owner-name">Owner or organization name</label><input id="owner-name" name="owner_name" value="<?= htmlspecialchars($ownerName) ?>" maxlength="100" required></div><div class="field full"><label for="contact-no">Contact number</label><input id="contact-no" name="contact_no" value="<?= htmlspecialchars($phone) ?>" maxlength="20" required></div></div>
            <div style="display:flex;justify-content:flex-end;margin-top:22px"><button class="btn btn-primary" type="submit">Save profile</button></div>
        </form>
    </div></section>
<?php }
$links = [['Dashboard','layout-dashboard','dashboard.php'],['My Stalls','store','stalls.php'],['Add Stall','plus','add-stall.php'],['Booking Requests','calendar-days','bookings.php'],['Payments','wallet','payments.php'],['Booking Details','file-text','booking-view.php'],['Notifications','bell','notifications.php'],['Owner Profile','building-2','profile.php']];
dashboard_shell('Owner', 'Owner Profile', 'Owner Profile', 'Maintain your stall owner account details.', $links);
