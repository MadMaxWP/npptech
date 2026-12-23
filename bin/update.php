<?php

// saves the stats: php bin/update.php hourly|daily|fill|recount

declare(strict_types=1);

require __DIR__ . '/../src/common.php';
require __DIR__ . '/../src/charts.php';
require __DIR__ . '/../src/stats.php';

// after an outage the daily run also gets the days before. older pages are gone from the pagetriage tables
const DAYS_BACK = 7;
const FIRST_REVIEW_DAY = '2021-01-01';
// from here until december 2026 most reviews were not counted, see REVIEW_LOG
const FIRST_WRONG_DAY = '2023-11-02';
const FIRST_WRONG_ACTIVE_DAY = '2026-12-16';

/** toolsdb is read-only sometimes, wait and try again */
function connectForWriting(): void
{
    for ($attempt = 1; ; $attempt++) {
        try {
            if (!query(db(), 'SELECT @@read_only')->fetchColumn()) {
                return;
            }
            $error = 'the database is read-only';
        } catch (PDOException $e) {
            $error = $e->getMessage();
        }
        if ($attempt === 10) {
            throw new RuntimeException($error);
        }
        echo "$error, trying again in a minute\n";
        sleep((int)(getenv('RETRY_SECONDS') ?: 60));
    }
}

/** if the replica is behind, the end of the day is missing and the numbers would be too low */
function waitForReplica(): void
{
    static $ready = null;

    for ($attempt = 1; $ready === null; $attempt++) {
        $latest = query(replica(), 'SELECT MAX(rc_timestamp) FROM recentchanges')->fetchColumn();
        if ($latest >= date('Ymd000000')) {
            $ready = true;
        } elseif ($attempt === 10) {
            $ready = false;
        } else {
            echo "the replica is behind ($latest), trying again in a minute\n";
            sleep((int)(getenv('RETRY_SECONDS') ?: 60));
        }
    }
    if (!$ready) {
        throw new RuntimeException('the replica is behind');
    }
}

function save(string $moment, array $stats): void
{
    // all or nothing, a day with only some of them would not be tried again
    db()->beginTransaction();
    foreach ($stats as $name => $value) {
        // moment changes on its own if it's not set here
        query(
            db(),
            'INSERT INTO npp_stats (name, moment, value) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE value = VALUES(value), moment = moment',
            [$name, $moment, $value]
        );
        echo "$moment $name: $value\n";
    }
    db()->commit();
}

function hasDay(string $name, string $day): bool
{
    return (bool)query(
        db(),
        'SELECT 1 FROM npp_stats WHERE name = ? AND moment >= ? AND moment < ? + INTERVAL 1 DAY LIMIT 1',
        [$name, $day, $day]
    )->fetchColumn();
}

/** one broken stat should not stop the others */
function run(string $name, callable $task): void
{
    global $failed;

    try {
        $task();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        fwrite(STDERR, "$name: failed, " . $e->getMessage() . "\n");
        $failed = true;
    }
}

function saveMissingDays(string $name, callable $stats, string $firstDay): void
{
    for ($day = $firstDay; $day < date('Y-m-d'); $day = date('Y-m-d', strtotime("$day +1 day"))) {
        if (!hasDay($name, $day)) {
            waitForReplica();
            save("$day 23:59:59", $stats($day));
        }
    }
}

function saveAllDays(callable $stats, string $firstDay): void
{
    for ($day = $firstDay; $day < date('Y-m-d'); $day = date('Y-m-d', strtotime("$day +1 day"))) {
        save("$day 23:59:59", $stats($day));
    }
}

$failed = false;
$mode = $argv[1] ?? '';
$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('yesterday'));

connectForWriting();
if (!query(db(), "SELECT GET_LOCK(CONCAT(DATABASE(), '.', ?), 0)", [$mode])->fetchColumn()) {
    throw new RuntimeException("Another $mode update is running");
}

if ($mode === 'hourly') {
    run('unreviewed', fn() => save($now, unreviewedStats()));
} elseif ($mode === 'daily') {
    $firstDay = date('Y-m-d', strtotime('-' . DAYS_BACK . ' days'));
    run('reviewed', fn() => saveMissingDays('reviewedArticles', reviewedStats(...), $firstDay));
    run('autoreviewed', fn() => saveMissingDays('autoreviewedArticles', autoreviewedStats(...), $firstDay));
    run('bot', fn() => saveMissingDays('pseudoAutoreviewedRedirects', botStats(...), $firstDay));
    run('active', fn() => saveMissingDays('activeReviewers', activeStats(...), $firstDay));

    // these are only known for now
    if (!hasDay('reviewers', $yesterday)) {
        run('reviewers', fn() => save("$yesterday 23:59:59", reviewerStats()));
    }
    if (!hasDay('permBacklog', $yesterday)) {
        run('permissions', fn() => save("$yesterday 23:59:59", permissionStats()));
    }
    if (!hasDay('unreviewedDrafts', $today)) {
        run('drafts', fn() => save($now, draftStats()));
    }
} elseif ($mode === 'fill') {
    // the log is kept forever, so missing days can be added later
    run('reviewed', fn() => saveMissingDays('reviewedArticles', reviewedStats(...), FIRST_REVIEW_DAY));
} elseif ($mode === 'recount') {
    run('reviewed', fn() => saveAllDays(reviewedStats(...), FIRST_WRONG_DAY));
    run('active', fn() => saveAllDays(activeStats(...), FIRST_WRONG_ACTIVE_DAY));
} else {
    fwrite(STDERR, "Usage: php bin/update.php hourly|daily|fill|recount\n");
    $failed = true;
}

exit($failed ? 1 : 0);
