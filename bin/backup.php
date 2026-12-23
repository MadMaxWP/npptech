<?php

// saves all stats to ~/backups, keeps the last 12

declare(strict_types=1);

require __DIR__ . '/../src/common.php';

const KEEP = 12;

$home = getenv('TOOL_DATA_DIR') ?: throw new RuntimeException('TOOL_DATA_DIR is not set');
$folder = "$home/backups";
if (!is_dir($folder)) {
    mkdir($folder, 0750);
}

$file = "$folder/npp_stats-" . date('Y-m-d') . '.csv.gz';
$out = gzopen("$file.tmp", 'w9') ?: throw new RuntimeException("Could not write $file");
$rows = query(db(), 'SELECT name, moment, value, created_on, updated_on FROM npp_stats ORDER BY name, moment');
gzwrite($out, "name,moment,value,created_on,updated_on\n");
$count = 0;
foreach ($rows as $row) {
    gzwrite($out, implode(',', $row) . "\n");
    $count++;
}
gzclose($out);

if ($count === 0 || count(gzfile("$file.tmp")) !== $count + 1) {
    throw new RuntimeException('The backup is not complete');
}
rename("$file.tmp", $file);
echo "$count rows saved to $file\n";

$old = glob("$folder/npp_stats-*.csv.gz");
sort($old);
foreach (array_slice($old, 0, -KEEP) as $path) {
    unlink($path);
}
