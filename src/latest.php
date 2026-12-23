<?php

declare(strict_types=1);

// every chart gets a new number at least once a day
const STALE_AFTER = 2 * 86400;

/**
 * the last number of each chart, and how much it changed in 7 days
 *
 * @return array<string, array{value: int, moment: string, change: ?int, stale: bool}>
 */
function latestValues(): array
{
    $rows = query(
        db(true),
        'SELECT last.name, last.moment, stats.value, (
            SELECT value FROM npp_stats AS before_that
            WHERE before_that.name = last.name AND before_that.moment <= last.moment - INTERVAL 7 DAY
                AND before_that.moment > last.moment - INTERVAL 8 DAY
            ORDER BY before_that.moment DESC LIMIT 1
        ) AS week_ago
        FROM (SELECT name, MAX(moment) AS moment FROM npp_stats WHERE value IS NOT NULL GROUP BY name) AS last
        JOIN npp_stats AS stats ON stats.name = last.name AND stats.moment = last.moment'
    )->fetchAll();

    $latest = [];
    foreach ($rows as $row) {
        $latest[$row['name']] = [
            'value' => (int)$row['value'],
            'moment' => $row['moment'],
            'change' => $row['week_ago'] === null ? null : $row['value'] - $row['week_ago'],
            'stale' => time() - strtotime($row['moment']) > STALE_AFTER,
        ];
    }

    return $latest;
}

/** pages should work without it too */
function latestValuesOrNone(): array
{
    try {
        return latestValues();
    } catch (PDOException $e) {
        error_log((string)$e);
        return [];
    }
}

function changeNumber(?int $change): string
{
    return $change === null ? '' : ['−', '', '+'][($change <=> 0) + 1] . number_format(abs($change));
}

function changeText(?int $change): string
{
    return $change === null ? '' : ($change === 0 ? 'Same as a week ago' : changeNumber($change) . ' in a week');
}

function changeClass(?int $change): string
{
    return ['npp-down', '', 'npp-up'][($change <=> 0) + 1];
}

function staleText(array $latest): string
{
    return $latest['stale'] ? 'Not updated since ' . date('j F Y', strtotime($latest['moment'])) : '';
}
