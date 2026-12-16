<?php
require_once '../includes/auth.php';
require_once __DIR__ . '/includes/owner-helpers.php';

$currentUser = current_user();
if ($currentUser === null) {
    require_role('owner');
}
$isVendor = ($currentUser['role'] ?? '') === 'vendor';
$user = require_role($isVendor ? 'vendor' : 'owner');
$principalId = $isVendor
    ? (int) $user['id']
    : owner_require_profile($user);
$ownershipColumn = $isVendor ? 'v.user_id' : 's.owner_id';
$paymentId = filter_var($_GET['payment_id'] ?? null, FILTER_VALIDATE_INT);
$download = isset($_GET['download']) && $_GET['download'] === '1';

if (!$paymentId || $paymentId < 1) {
    http_response_code(400);
    exit('A valid payment is required to view this receipt.');
}

try {
    $stmt = db()->prepare(
        "SELECT p.payment_id, p.booking_id, p.amount, p.payment_method, p.payment_type,
                p.reference_no, p.paid_at, p.created_at, s.stall_code, s.location,
                b.start_date, b.end_date,
                v.business_name, v.contact_no AS vendor_contact, vendor_user.email AS vendor_email,
                o.owner_name, o.contact_no AS owner_contact
           FROM payments p
           JOIN bookings b ON b.booking_id = p.booking_id
           JOIN stalls s ON s.stall_id = b.stall_id
           JOIN vendors v ON v.vendor_id = b.vendor_id
           JOIN users vendor_user ON vendor_user.user_id = v.user_id
           LEFT JOIN stall_owners o ON o.owner_id = s.owner_id
          WHERE p.payment_id = ? AND {$ownershipColumn} = ? AND p.status = 'paid'
          LIMIT 1"
    );
    $stmt->execute([$paymentId, $principalId]);
    $payment = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Payment receipt load error: ' . $e->getMessage());
    http_response_code(500);
    exit('The receipt could not be loaded. Please try again later.');
}

if (!$payment) {
    http_response_code(404);
    exit('A verified receipt for that payment could not be found.');
}

$receiptNumber = 'SH-RCPT-' . str_pad((string) $payment['payment_id'], 6, '0', STR_PAD_LEFT);
$bookingReference = 'BK-' . str_pad((string) $payment['booking_id'], 4, '0', STR_PAD_LEFT);
$paidAt = $payment['paid_at'] ?: $payment['created_at'];
$backUrl = $isVendor ? '../vendor/payments.php' : 'payments.php';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

if ($download) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="StallHub-Receipt-' . $receiptNumber . '.html"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment Receipt <?= $escape($receiptNumber) ?> | StallHub</title>
    <style>
        body{margin:0;padding:32px;background:#f4f7fa;color:#172b3a;font:16px Arial,sans-serif}
        .receipt{max-width:720px;margin:0 auto;padding:36px;background:#fff;border:1px solid #e4eaf0;border-radius:12px}
        header{display:flex;justify-content:space-between;gap:20px;align-items:start;border-bottom:2px solid #0f766e;padding-bottom:20px}
        h1{margin:0 0 6px;font-size:28px}.muted{color:#667085}.paid{color:#087443;font-weight:bold}
        dl{display:grid;grid-template-columns:1fr 1fr;gap:18px 28px;margin:28px 0}
        dt{margin-bottom:5px;color:#667085;font-size:13px}dd{margin:0;font-weight:bold;overflow-wrap:anywhere}
        .amount{margin:28px 0;padding:20px;background:#e6f4f2;border-radius:8px}.amount span{display:block;color:#667085}.amount strong{display:block;margin-top:8px;font-size:30px}
        .controls{max-width:720px;margin:0 auto 16px;display:flex;gap:10px;justify-content:flex-end}
        .controls a,.controls button{padding:10px 14px;border:1px solid #d0d5dd;border-radius:7px;background:#fff;color:#172b3a;text-decoration:none;font:inherit;cursor:pointer}
        footer{margin-top:30px;padding-top:16px;border-top:1px solid #e4eaf0;color:#667085;font-size:13px}
        @media(max-width:600px){body{padding:12px}.receipt{padding:22px}header{display:block}dl{grid-template-columns:1fr}}
        @media print{body{padding:0;background:#fff}.receipt{max-width:none;border:0;border-radius:0}.controls{display:none}}
    </style>
</head>
<body>
    <?php if (!$download): ?>
        <nav class="controls" aria-label="Receipt actions">
            <a href="<?= $backUrl ?>">Back to payments</a>
            <a href="payment-receipt.php?payment_id=<?= (int) $payment['payment_id'] ?>&amp;download=1">Download receipt</a>
            <button type="button" onclick="window.print()">Print / Save as PDF</button>
        </nav>
    <?php endif; ?>
    <main class="receipt">
        <header>
            <div>
                <h1>StallHub payment receipt</h1>
                <div class="muted">Receipt <?= $escape($receiptNumber) ?></div>
            </div>
            <div class="paid">Payment verified</div>
        </header>
        <div class="amount">
            <span>Amount paid</span>
            <strong>₱<?= number_format((float) $payment['amount'], 2) ?></strong>
        </div>
        <dl>
            <div><dt>Booking reference</dt><dd><?= $escape($bookingReference) ?></dd></div>
            <div><dt>Payment reference</dt><dd>PAY-<?= str_pad((string) $payment['payment_id'], 4, '0', STR_PAD_LEFT) ?></dd></div>
            <div><dt>Vendor</dt><dd><?= $escape($payment['business_name']) ?></dd></div>
            <div><dt>Vendor contact</dt><dd><?= $escape($payment['vendor_contact'] ?? 'Not provided') ?></dd></div>
            <div><dt>Stall</dt><dd><?= $escape($payment['stall_code']) ?><?= $payment['location'] ? ' · ' . $escape($payment['location']) : '' ?></dd></div>
            <div><dt>Rental period</dt><dd><?= $escape($payment['start_date'] . ' to ' . $payment['end_date']) ?></dd></div>
            <div><dt>Payment method</dt><dd><?= $escape(ucfirst($payment['payment_method'])) ?></dd></div>
            <div><dt>Payment type</dt><dd><?= $escape(ucfirst($payment['payment_type'])) ?></dd></div>
            <div><dt>Transaction reference</dt><dd><?= $escape($payment['reference_no'] ?? 'Not provided') ?></dd></div>
            <div><dt>Paid at</dt><dd><?= $escape($paidAt) ?></dd></div>
            <div><dt>Stall owner</dt><dd><?= $escape($payment['owner_name'] ?? 'StallHub owner') ?></dd></div>
        </dl>
        <footer>This receipt confirms the payment recorded and verified by the stall owner in StallHub.</footer>
    </main>
</body>
</html>
