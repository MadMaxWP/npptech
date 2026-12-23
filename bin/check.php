<?php

// checks php, extensions and the databases

declare(strict_types=1);

require __DIR__ . '/../src/common.php';

$failed = false;

function report(string $name, callable $test): void
{
    global $failed;

    try {
        echo "OK    $name - " . $test() . "\n";
    } catch (Throwable $e) {
        echo "FAIL  $name - " . $e->getMessage() . "\n";
        $failed = true;
    }
}

report('php', fn() => PHP_VERSION);
foreach (['curl', 'pdo_mysql', 'zlib'] as $extension) {
    report($extension, fn() => extension_loaded($extension) ? 'loaded' : throw new RuntimeException('missing'));
}
report('toolsdb', fn() => query(db(), 'SELECT COUNT(*) FROM npp_stats')->fetchColumn() . ' rows');
report('toolsdb read-only', fn() => query(db(true), 'SELECT MAX(moment) FROM npp_stats')->fetchColumn());
report('enwiki replica', fn() => query(replica(), 'SELECT MAX(ptrp_created) FROM pagetriage_page')->fetchColumn());

exit($failed ? 1 : 0);
