<?php

function update_booking_status(
    PDO $pdo,
    int $bookingId,
    string $nextStatus,
    int $actorId,
    ?int $ownerUserId = null
): void {
    $pdo->beginTransaction();

    try {
        $sql = 'SELECT b.status, b.stall_id, b.start_date, b.end_date
                  FROM bookings b
                  JOIN stalls s ON s.stall_id = b.stall_id
                  LEFT JOIN stall_owners so ON so.owner_id = s.owner_id
                 WHERE b.booking_id = ?';
        $params = [$bookingId];
        if ($ownerUserId !== null) {
            $sql .= ' AND so.user_id = ?';
            $params[] = $ownerUserId;
        }
        $sql .= ' FOR UPDATE';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $booking = $stmt->fetch();
        if (!$booking) {
            throw new RuntimeException('That booking could not be found for your account.');
        }

        $transitions = $ownerUserId === null
            ? [
                'pending' => ['approved', 'rejected', 'cancelled'],
                'approved' => ['cancelled', 'completed'],
            ]
            : ['pending' => ['approved', 'rejected']];
        if (!in_array($nextStatus, $transitions[$booking['status']] ?? [], true)) {
            throw new RuntimeException('That booking can no longer be changed to the selected status.');
        }
        if ($nextStatus === 'completed' && $booking['end_date'] >= date('Y-m-d')) {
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

        $stmt = $pdo->prepare(
            "UPDATE bookings
                SET status = ?,
                    approved_by = CASE WHEN ? = 'approved' THEN ? ELSE approved_by END,
                    approved_at = CASE WHEN ? = 'approved' THEN NOW() ELSE approved_at END
              WHERE booking_id = ?"
        );
        $stmt->execute([$nextStatus, $nextStatus, $actorId, $nextStatus, $bookingId]);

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
