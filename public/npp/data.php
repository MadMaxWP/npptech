<?php

// data for the charts: data.php?type=unreviewedArticles&period=182, add format=csv for csv
// and by=month for monthly totals

declare(strict_types=1);

require __DIR__ . '/../../src/common.php';
require __DIR__ . '/../../src/charts.php';

header('Access-Control-Allow-Origin: *');

$type = param('type', 'unreviewedRedirects');
$type = ALIASES[$type] ?? $type;
$byMonth = param('by') === 'month' && isset(CHARTS[$type]) && isPerDay($type);

try {
    $rows = query(
        db(true),
        $byMonth
            // from the first day of the month, half a month would look like a low one
            ? "SELECT DATE_FORMAT(x, '%Y-%m-01') AS x, CAST(SUM(y) AS SIGNED) AS y, COUNT(*) AS days FROM (
                SELECT DATE(moment) AS x, MAX(value) AS y FROM npp_stats
                WHERE name = ? AND moment >= DATE_FORMAT(CURDATE() - INTERVAL ? DAY, '%Y-%m-01') AND value IS NOT NULL
                GROUP BY DATE(moment)
            ) AS by_day GROUP BY DATE_FORMAT(x, '%Y-%m-01') ORDER BY 1"
            : 'SELECT DATE(moment) AS x, MAX(value) AS y FROM npp_stats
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
    echo $byMonth ? "month,value,days\n" : "date,value\n";
    foreach ($rows as $row) {
        echo implode(',', $row) . "\n";
    }
} else {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($rows);
}
