<?php

// data for the charts: data.php?type=unreviewedArticles&period=182, add format=csv for csv

declare(strict_types=1);

require __DIR__ . '/../../src/common.php';
require __DIR__ . '/../../src/charts.php';

header('Access-Control-Allow-Origin: *');

$type = param('type', 'unreviewedRedirects');
$type = ALIASES[$type] ?? $type;

try {
    $rows = query(
        db(true),
        'SELECT DATE(moment) AS x, MAX(value) AS y FROM npp_stats
        WHERE name = ? AND moment > CURDATE() - INTERVAL ? DAY AND value IS NOT NULL GROUP BY x ORDER BY x',
        [$type, currentPeriod()]
    )->fetchAll();
} catch (PDOException $e) {
    error_log((string)$e);
    http_response_code(503);
    $rows = [];
}

if (param('format') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . (isset(CHARTS[$type]) ? $type : 'data') . '.csv"');
    echo "date,value\n";
    foreach ($rows as $row) {
        echo "{$row['x']},{$row['y']}\n";
    }
} else {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($rows);
}
