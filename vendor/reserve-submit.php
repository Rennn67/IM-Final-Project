<?php
require_once '../includes/stalls.php';
require_once '../includes/auth.php';
require_role('vendor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: available-stalls.php');
    exit;
}

$user = current_user();
$stallCode = isset($_POST['stall_id']) && is_string($_POST['stall_id']) ? $_POST['stall_id'] : null;
$selectedStall = $stallCode !== null ? get_stall($stallCode) : null;
$startValue = isset($_POST['start']) && is_string($_POST['start']) ? $_POST['start'] : null;
$endValue = isset($_POST['end']) && is_string($_POST['end']) ? $_POST['end'] : null;
$csrf = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null;

$redirectToForm = static function (
    string $error,
    ?string $stall = null,
    ?string $start = null,
    ?string $end = null
): void {
    $query = ['error' => $error];
    if ($stall !== null) $query['stall'] = $stall;
    if ($start !== null) $query['start'] = $start;
    if ($end !== null) $query['end'] = $end;
    header('Location: available-stalls.php?' . http_build_query($query));
    exit;
};

if (!csrf_valid($csrf)) {
    $redirectToForm('csrf', $selectedStall['id'] ?? null, $startValue, $endValue);
}
if (!$selectedStall) {
    $redirectToForm('stall');
}

$parseDate = static function (?string $value): ?DateTimeImmutable {
    if ($value === null || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $date : null;
};
$start = $parseDate($startValue);
$end = $parseDate($endValue);
$today = new DateTimeImmutable('today');

if (!$start || !$end || $end < $start || $start < $today) {
    $redirectToForm('dates', $selectedStall['id'], $startValue, $endValue);
}

$pdo = null;
try {
    $pdo = db();
    $pdo->beginTransaction();

    $vendorStatement = $pdo->prepare('SELECT vendor_id FROM vendors WHERE user_id = ?');
    $vendorStatement->execute([(int) $user['id']]);
    $vendorId = $vendorStatement->fetchColumn();
    if ($vendorId === false) {
        $pdo->rollBack();
        $redirectToForm('account', $selectedStall['id'], $startValue, $endValue);
    }

    $stallStatement = $pdo->prepare(
        'SELECT s.stall_id, COALESCE(s.daily_rate, t.daily_rate) AS daily_rate
           FROM stalls s
           JOIN stall_types t ON t.type_id = s.type_id
          WHERE s.stall_code = ? AND s.status = ? FOR UPDATE'
    );
    $stallStatement->execute([$selectedStall['id'], 'active']);
    $stall = $stallStatement->fetch();
    if (!$stall) {
        $pdo->rollBack();
        $redirectToForm('stall', $selectedStall['id'], $startValue, $endValue);
    }

    $existingBookingStatement = $pdo->prepare(
        "SELECT booking_id
           FROM bookings
          WHERE stall_id = ?
            AND status IN ('pending', 'approved')
            AND start_date <= ?
            AND end_date >= ?
          LIMIT 1 FOR UPDATE"
    );
    $existingBookingStatement->execute([
        (int) $stall['stall_id'],
        $end->format('Y-m-d'),
        $start->format('Y-m-d'),
    ]);
    if ($existingBookingStatement->fetchColumn() !== false) {
        $pdo->rollBack();
        $redirectToForm('unavailable', $selectedStall['id'], $startValue, $endValue);
    }

    $days = $start->diff($end)->days + 1;
    $dailyRate = (string) $stall['daily_rate'];
    $totalAmount = number_format((float) $dailyRate * $days, 2, '.', '');

    $bookingStatement = $pdo->prepare(
        'INSERT INTO bookings (vendor_id, stall_id, start_date, end_date, daily_rate, total_amount, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $bookingStatement->execute([
        (int) $vendorId,
        (int) $stall['stall_id'],
        $start->format('Y-m-d'),
        $end->format('Y-m-d'),
        $dailyRate,
        $totalAmount,
        'pending',
    ]);
    $bookingId = (int) $pdo->lastInsertId();

    $dayStatement = $pdo->prepare(
        'INSERT INTO booking_days (booking_id, stall_id, booking_date) VALUES (?, ?, ?)'
    );
    for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
        $dayStatement->execute([
            $bookingId,
            (int) $stall['stall_id'],
            $date->format('Y-m-d'),
        ]);
    }

    $pdo->commit();
    $_SESSION['booking_submitted_id'] = $bookingId;
    header('Location: my-bookings.php');
    exit;
} catch (PDOException $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        $redirectToForm('unavailable', $selectedStall['id'], $startValue, $endValue);
    }

    error_log('Booking submission DB error: ' . $e->getMessage());
    $redirectToForm('save', $selectedStall['id'], $startValue, $endValue);
}