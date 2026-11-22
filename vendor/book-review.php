<?php
require_once '../includes/dashboard-shell.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Runs before any HTML: no booking in session means start over
if (empty($_SESSION['booking'])) {
    header('Location: available-stalls.php');
    exit;
}

function dashboard_content(): void {
    $b = $_SESSION['booking'];
?>
<section class="panel" style="max-width:900px;margin:auto">
    <div class="panel-header">
        <h3>Review your request · Step 3 of 6</h3>
    </div>
    <div style="height:5px;background:#edf1f4">
        <div style="height:5px;width:50%;background:#0f766e"></div>
    </div>

    <div style="padding:24px">
        <div class="form-grid">
            <div class="field"><label>Stall</label>
                <input value="<?= htmlspecialchars($b['stall_id'] . ' · ' . $b['stall_name']) ?>" readonly></div>
            <div class="field"><label>Rate</label>
                <input value="₱<?= number_format($b['price']) ?> / day" readonly></div>
            <div class="field"><label>Start date</label>
                <input value="<?= htmlspecialchars($b['start']) ?>" readonly></div>
            <div class="field"><label>End date</label>
                <input value="<?= htmlspecialchars($b['end']) ?>" readonly></div>
        </div>

        <article style="background:#f5f8fa;padding:16px;border-radius:10px;display:flex;justify-content:space-between">
            <div>
                <strong>Total</strong><br>
                <small><?= (int)$b['days'] ?> rental day<?= $b['days'] == 1 ? '' : 's' ?> × ₱<?= number_format($b['price']) ?></small>
            </div>
            <strong style="font-size:24px;color:#102a43">₱<?= number_format($b['total'], 2) ?></strong>
        </article>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:22px">
            <a class="btn btn-outline" href="available-stalls.php?stall=<?= urlencode($b['stall_id']) ?>&start=<?= urlencode($b['start']) ?>&end=<?= urlencode($b['end']) ?>">Back</a>
            <a class="btn btn-primary" href="my-bookings.php">Submit request</a>
        </div>
    </div>
</section>
<?php }

$links=[['Dashboard','layout-dashboard','dashboard.php'],['Browse Stalls','store','available-stalls.php'],['My Bookings','calendar-days','my-bookings.php'],['Calendar','calendar','calendar.php'],['Payments','wallet','payments.php'],['Receipts & Documents','file-text','documents.php'],['Notifications','bell','notifications.php'],['Messages / Support','messages-square','support.php'],['Business Profile','building-2','profile.php'],['Settings','settings','settings.php']];
dashboard_shell('Vendor','Browse Stalls','Reserve a Stall','Review your reservation before submitting',$links);