<?php

declare(strict_types=1);

require __DIR__ . '/../../src/common.php';
require __DIR__ . '/../../src/charts.php';
require __DIR__ . '/../../src/layout.php';

$latest = query(
    db(true),
    'SELECT name, moment, value FROM npp_stats JOIN (SELECT name, MAX(moment) AS moment FROM npp_stats GROUP BY name) AS last
    USING (name, moment)'
)->fetchAll(PDO::FETCH_UNIQUE);

pageStart('Latest values');
?>
<main class="npp-page">
<p class="npp-back"><a href="/">← All charts</a></p>
<h1>Latest values</h1>
<div class="cdx-table">
<div class="cdx-table__table-wrapper">
<table class="cdx-table__table">
<thead><tr><th>Name</th><th>Date (UTC)</th><th class="npp-number">Value</th></tr></thead>
<tbody>
<?php foreach (CHARTS as $name => $chart) : ?>
<?php if (isset($latest[$name])) : ?>
<tr>
<td><a href="chart.php?type=<?= $name ?>"><?= h($chart['label']) ?></a></td>
<td><?= h($latest[$name]['moment']) ?></td>
<td class="npp-number"><?= number_format((float)$latest[$name]['value']) ?></td>
</tr>
<?php endif; ?>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
</main>
<?php
pageEnd();
