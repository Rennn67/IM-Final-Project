<?php
require_once __DIR__ . '/../config/db.php';

function get_stalls(): array
{
    $stmt = db()->query(
        "SELECT s.stall_code, s.location, s.size, s.image_path,
                t.type_name, COALESCE(s.daily_rate, t.daily_rate) AS daily_rate
           FROM stalls s
           JOIN stall_types t ON t.type_id = s.type_id
          WHERE s.status = 'active'
          ORDER BY s.stall_code"
    );

    $stalls = [];
    foreach ($stmt->fetchAll() as $stall) {
        $type = strtolower($stall['type_name']);
        $image = match (true) {
            str_contains($type, 'small') => 'market-one',
            str_contains($type, 'large') => 'market-three',
            default => 'market-two',
        };
        $stalls[$stall['stall_code']] = [
            'id' => $stall['stall_code'],
            'name' => 'Stall ' . $stall['stall_code'],
            'zone' => $stall['location'] ?: $stall['type_name'],
            'details' => trim(($stall['size'] ?: 'Size not specified') . ' · ' . $stall['type_name']),
            'price' => (float) $stall['daily_rate'],
            'image' => $image,
            'image_path' => is_string($stall['image_path'])
                && preg_match('/^uploads\/stalls\/[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $stall['image_path']) === 1
                    ? $stall['image_path']
                    : null,
        ];
    }

    return $stalls;
}

function get_stall(?string $id): ?array
{
    return $id !== null ? (get_stalls()[$id] ?? null) : null;
}
