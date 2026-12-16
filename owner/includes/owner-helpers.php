<?php

function owner_store_stall_image(array $upload): string
{
    $uploadError = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($uploadError !== UPLOAD_ERR_OK) {
        throw new RuntimeException(match ($uploadError) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The stall image must be 5 MB or smaller.',
            UPLOAD_ERR_NO_FILE => 'Choose an image to upload.',
            default => 'The stall image could not be uploaded. Please try again.',
        });
    }

    $temporaryPath = $upload['tmp_name'] ?? null;
    $fileSize = $upload['size'] ?? null;
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)
        || !is_int($fileSize) || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
        throw new RuntimeException('Choose a valid stall image no larger than 5 MB.');
    }

    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($fileInfo === false) {
        throw new RuntimeException('Image upload validation is unavailable. Please try again later.');
    }
    $mimeType = finfo_file($fileInfo, $temporaryPath);
    finfo_close($fileInfo);

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $imageInfo = getimagesize($temporaryPath);
    if (!is_string($mimeType) || !isset($extensions[$mimeType])
        || $imageInfo === false || ($imageInfo['mime'] ?? null) !== $mimeType) {
        throw new RuntimeException('Upload a valid JPG, PNG, or WebP image.');
    }

    $uploadDirectory = __DIR__ . '/../uploads/stalls';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('The stall image could not be stored. Please try again later.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($temporaryPath, $uploadDirectory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('The stall image could not be stored. Please try again later.');
    }

    return 'uploads/stalls/' . $filename;
}

function owner_stall_image_url(?string $imagePath): ?string
{
    return $imagePath !== null
        && preg_match('/^uploads\/stalls\/[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $imagePath) === 1
        ? $imagePath
        : null;
}

function owner_delete_stall_image(?string $imagePath): void
{
    $safePath = owner_stall_image_url($imagePath);
    if ($safePath === null) {
        return;
    }

    $absolutePath = __DIR__ . '/../' . $safePath;
    if (is_file($absolutePath) && !unlink($absolutePath)) {
        error_log('Owner stall image cleanup failed for ' . basename($absolutePath));
    }
}

function owner_update_booking_status(
    PDO $pdo,
    int $bookingId,
    int $ownerId,
    int $ownerUserId,
    string $nextStatus,
    ?string $rejectionReason = null
): void {
    if (!in_array($nextStatus, ['approved', 'rejected', 'cancelled', 'completed'], true)) {
        throw new RuntimeException('Select a valid booking action.');
    }

    $rejectionReason = $rejectionReason === null ? null : trim($rejectionReason);
    if ($nextStatus === 'rejected') {
        if ($rejectionReason === null || $rejectionReason === '') {
            throw new RuntimeException('Enter a reason for rejecting this booking.');
        }
        $characterCount = preg_match_all('/./us', $rejectionReason, $matches);
        if ($characterCount === false || $characterCount > 500) {
            throw new RuntimeException('The rejection reason must be 500 characters or fewer.');
        }
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT b.status, b.stall_id, b.start_date, b.end_date, CURDATE() AS today
               FROM bookings b
               JOIN stalls s ON s.stall_id = b.stall_id
               JOIN stall_owners o ON o.owner_id = s.owner_id
              WHERE b.booking_id = ? AND s.owner_id = ? AND o.user_id = ?
              FOR UPDATE'
        );
        $stmt->execute([$bookingId, $ownerId, $ownerUserId]);
        $booking = $stmt->fetch();
        if (!$booking) {
            throw new RuntimeException('That booking could not be found for your stalls.');
        }

        $transitions = [
            'pending' => ['approved', 'rejected'],
            'approved' => ['cancelled', 'completed'],
        ];
        if (!in_array($nextStatus, $transitions[$booking['status']] ?? [], true)) {
            throw new RuntimeException('That booking can no longer be changed to the selected status.');
        }
        if ($nextStatus === 'cancelled' && $booking['start_date'] <= $booking['today']) {
            throw new RuntimeException('An approved booking can only be cancelled before its start date.');
        }
        if ($nextStatus === 'completed' && $booking['end_date'] >= $booking['today']) {
            throw new RuntimeException('A booking can only be completed after its end date.');
        }

        if ($nextStatus === 'approved') {
            $conflict = $pdo->prepare(
                "SELECT COUNT(*)
                   FROM bookings other_booking
                  WHERE other_booking.stall_id = ?
                    AND other_booking.booking_id <> ?
                    AND other_booking.status = 'approved'
                    AND other_booking.start_date <= ?
                    AND other_booking.end_date >= ?"
            );
            $conflict->execute([
                (int) $booking['stall_id'],
                $bookingId,
                $booking['end_date'],
                $booking['start_date'],
            ]);
            if ((int) $conflict->fetchColumn() > 0) {
                throw new RuntimeException('This booking overlaps another approved booking.');
            }
        }

        $update = $pdo->prepare(
            "UPDATE bookings
                SET status = ?,
                    rejection_reason = CASE WHEN ? = 'rejected' THEN ? ELSE rejection_reason END,
                    approved_by = CASE WHEN ? = 'approved' THEN ? ELSE approved_by END,
                    approved_at = CASE WHEN ? = 'approved' THEN NOW() ELSE approved_at END
              WHERE booking_id = ?"
        );
        $update->execute([
            $nextStatus,
            $nextStatus,
            $rejectionReason,
            $nextStatus,
            $ownerUserId,
            $nextStatus,
            $bookingId,
        ]);
        if ($update->rowCount() !== 1) {
            throw new RuntimeException('The booking could not be updated.');
        }

        if (in_array($nextStatus, ['rejected', 'cancelled', 'completed'], true)) {
            $pdo->prepare('DELETE FROM booking_days WHERE booking_id = ?')->execute([$bookingId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function owner_booking_status_class(string $status): string
{
    return [
        'pending' => 'badge-warning',
        'approved' => 'badge-success',
        'rejected' => 'badge-danger',
        'cancelled' => 'badge-info',
        'completed' => 'badge-success',
    ][$status] ?? 'badge-info';
}

function owner_require_profile(array $user): int
{
    $scriptName = basename(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')));
    $isProfilePage = $scriptName === 'profile.php';

    try {
        $stmt = db()->prepare('SELECT owner_id FROM stall_owners WHERE user_id = ? LIMIT 1');
        $stmt->execute([(int) ($user['id'] ?? 0)]);
        $ownerId = (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('Owner profile guard error: ' . $e->getMessage());
        if ($isProfilePage) {
            $GLOBALS['owner_id'] = 0;
            return 0;
        }
        $_SESSION['owner_profile_notice'] = 'Your owner profile could not be verified. Please try again.';
        header('Location: profile.php?setup=1');
        exit;
    }

    $GLOBALS['owner_id'] = $ownerId;
    if ($ownerId < 1 && !$isProfilePage) {
        $_SESSION['owner_profile_notice'] = 'Complete your owner profile first to access this page.';
        header('Location: profile.php?setup=1');
        exit;
    }
    return $ownerId;
}

function owner_notification_data(PDO $pdo, int $ownerId, int $pendingLimit = 5): array
{
    if ($pendingLimit < 0) {
        throw new InvalidArgumentException('Pending notification limit cannot be negative.');
    }

    $bookingCountStmt = $pdo->prepare(
        "SELECT COUNT(*)
           FROM bookings b
           JOIN stalls s ON s.stall_id = b.stall_id
          WHERE s.owner_id = ? AND b.status = 'pending'"
    );
    $bookingCountStmt->execute([$ownerId]);
    $pendingBookingCount = (int) $bookingCountStmt->fetchColumn();

    $paymentCountStmt = $pdo->prepare(
        "SELECT COUNT(*)
           FROM payments p
           JOIN bookings b ON b.booking_id = p.booking_id
           JOIN stalls s ON s.stall_id = b.stall_id
          WHERE s.owner_id = ? AND p.status = 'pending'"
    );
    $paymentCountStmt->execute([$ownerId]);
    $pendingPaymentCount = (int) $paymentCountStmt->fetchColumn();

    $limitClause = $pendingLimit > 0 ? ' LIMIT ?' : '';
    $pendingBookingsStmt = $pdo->prepare(
        "SELECT b.booking_id, b.start_date, b.end_date, b.created_at,
                s.stall_code, v.business_name
           FROM bookings b
           JOIN stalls s ON s.stall_id = b.stall_id
           JOIN vendors v ON v.vendor_id = b.vendor_id
          WHERE s.owner_id = ? AND b.status = 'pending'
          ORDER BY b.created_at DESC, b.booking_id DESC" . $limitClause
    );
    $pendingBookingsStmt->bindValue(1, $ownerId, PDO::PARAM_INT);
    if ($pendingLimit > 0) {
        $pendingBookingsStmt->bindValue(2, $pendingLimit, PDO::PARAM_INT);
    }
    $pendingBookingsStmt->execute();

    $pendingPaymentsStmt = $pdo->prepare(
        "SELECT p.payment_id, p.booking_id, p.amount, p.payment_method, p.created_at,
                s.stall_code, v.business_name
           FROM payments p
           JOIN bookings b ON b.booking_id = p.booking_id
           JOIN stalls s ON s.stall_id = b.stall_id
           JOIN vendors v ON v.vendor_id = b.vendor_id
          WHERE s.owner_id = ? AND p.status = 'pending'
          ORDER BY p.created_at DESC, p.payment_id DESC" . $limitClause
    );
    $pendingPaymentsStmt->bindValue(1, $ownerId, PDO::PARAM_INT);
    if ($pendingLimit > 0) {
        $pendingPaymentsStmt->bindValue(2, $pendingLimit, PDO::PARAM_INT);
    }
    $pendingPaymentsStmt->execute();

    $eventsStmt = $pdo->prepare(
        "SELECT event_type, record_id, event_status, event_at, stall_code, business_name, amount
           FROM (
                SELECT 'booking' AS event_type, b.booking_id AS record_id,
                       b.status AS event_status, b.created_at AS event_at,
                       s.stall_code, v.business_name, b.total_amount AS amount
                  FROM bookings b
                  JOIN stalls s ON s.stall_id = b.stall_id
                  JOIN vendors v ON v.vendor_id = b.vendor_id
                 WHERE s.owner_id = ?
                UNION ALL
                SELECT 'payment' AS event_type, p.payment_id AS record_id,
                       p.status AS event_status, p.created_at AS event_at,
                       s.stall_code, v.business_name, p.amount
                  FROM payments p
                  JOIN bookings b ON b.booking_id = p.booking_id
                  JOIN stalls s ON s.stall_id = b.stall_id
                  JOIN vendors v ON v.vendor_id = b.vendor_id
                 WHERE s.owner_id = ?
           ) AS owner_events
          ORDER BY event_at DESC, record_id DESC
          LIMIT 5"
    );
    $eventsStmt->execute([$ownerId, $ownerId]);

    return [
        'pending_booking_count' => $pendingBookingCount,
        'pending_payment_count' => $pendingPaymentCount,
        'pending_bookings' => $pendingBookingsStmt->fetchAll(),
        'pending_payments' => $pendingPaymentsStmt->fetchAll(),
        'recent_events' => $eventsStmt->fetchAll(),
    ];
}

function owner_send_payment_receipt(PDO $pdo, int $ownerId, int $paymentId): void
{
    $stmt = $pdo->prepare(
        "SELECT p.payment_id, p.booking_id, p.amount, p.payment_method, p.payment_type,
                p.reference_no, p.paid_at, p.created_at, s.stall_code,
                v.business_name, u.email
           FROM payments p
           JOIN bookings b ON b.booking_id = p.booking_id
           JOIN stalls s ON s.stall_id = b.stall_id
           JOIN vendors v ON v.vendor_id = b.vendor_id
           JOIN users u ON u.user_id = v.user_id
          WHERE p.payment_id = ? AND s.owner_id = ? AND p.status = 'paid'
          LIMIT 1"
    );
    $stmt->execute([$paymentId, $ownerId]);
    $payment = $stmt->fetch();
    if (!$payment) {
        throw new RuntimeException('A paid payment for your stalls could not be found.');
    }

    $recipient = filter_var($payment['email'], FILTER_VALIDATE_EMAIL);
    if ($recipient === false) {
        throw new RuntimeException('The vendor does not have a valid email address on file.');
    }
    $sender = getenv('STALLHUB_MAIL_FROM');
    if (!is_string($sender) || trim($sender) === '') {
        $sender = ini_get('sendmail_from');
    }
    $sender = filter_var($sender, FILTER_VALIDATE_EMAIL);
    if ($sender === false || !function_exists('mail')) {
        throw new RuntimeException('Receipt email is not configured. Set STALLHUB_MAIL_FROM and configure PHP mail transport.');
    }

    $receiptNumber = 'SH-RCPT-' . str_pad((string) $payment['payment_id'], 6, '0', STR_PAD_LEFT);
    $bookingReference = 'BK-' . str_pad((string) $payment['booking_id'], 4, '0', STR_PAD_LEFT);
    $paidAt = $payment['paid_at'] ?: $payment['created_at'];
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $body = implode("\n", [
        '<!doctype html>',
        '<html lang="en"><head><meta charset="utf-8"><title>StallHub Receipt</title></head>',
        '<body style="font-family:Arial,sans-serif;color:#1f2937;line-height:1.5">',
        '<h1>StallHub payment receipt</h1>',
        '<p><strong>Receipt:</strong> ' . $escape($receiptNumber) . '</p>',
        '<p><strong>Booking:</strong> ' . $escape($bookingReference) . '</p>',
        '<p><strong>Vendor:</strong> ' . $escape($payment['business_name']) . '</p>',
        '<p><strong>Stall:</strong> ' . $escape($payment['stall_code']) . '</p>',
        '<p><strong>Amount paid:</strong> ₱' . number_format((float) $payment['amount'], 2) . '</p>',
        '<p><strong>Payment type:</strong> ' . $escape(ucfirst($payment['payment_type'])) . '</p>',
        '<p><strong>Method:</strong> ' . $escape(ucfirst($payment['payment_method'])) . '</p>',
        '<p><strong>Reference:</strong> ' . $escape($payment['reference_no'] ?? 'Not provided') . '</p>',
        '<p><strong>Paid at:</strong> ' . $escape($paidAt) . '</p>',
        '</body></html>',
    ]);
    $subject = 'StallHub receipt ' . $receiptNumber . ' for ' . $bookingReference;
    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: StallHub <' . $sender . '>',
    ]);

    if (!mail($recipient, $subject, $body, $headers)) {
        error_log('Owner payment receipt mail transport rejected payment ID ' . (int) $payment['payment_id']);
        throw new RuntimeException('The receipt could not be handed to the configured mail transport.');
    }
}
