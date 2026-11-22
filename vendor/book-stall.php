<?php
require_once '../includes/stalls.php';

$query = [];
$stallCode = isset($_GET['stall']) && is_string($_GET['stall']) ? $_GET['stall'] : null;
if ($stallCode !== null && get_stall($stallCode)) {
    $query['stall'] = $stallCode;
}

foreach (['start', 'end'] as $dateKey) {
    $dateValue = $_GET[$dateKey] ?? null;
    if (is_string($dateValue) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $dateValue) === 1) {
        $query[$dateKey] = $dateValue;
    }
}

header('Location: available-stalls.php' . ($query === [] ? '' : '?' . http_build_query($query)));
exit;
