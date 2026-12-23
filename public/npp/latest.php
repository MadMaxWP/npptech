<?php

declare(strict_types=1);

require __DIR__ . '/../../src/common.php';
require __DIR__ . '/../../src/charts.php';
require __DIR__ . '/../../src/latest.php';
require __DIR__ . '/../../src/layout.php';

$latest = latestValues();

pageStart('Latest values');
?>
<main class="npp-page">
<p class="npp-back"><a href="/">← All charts</a></p>
<h1>Latest values</h1>
<div class="cdx-table npp-table">
<div class="cdx-table__table-wrapper">
<table class="cdx-table__table">
<thead><tr><th>Name</th><th>Date (UTC)</th><th class="npp-number">Value</th><th class="npp-number">In a week</th></tr></thead>
<tbody>
<?php foreach (CHARTS as $name => $chart) : ?>
<?php if (isset($latest[$name])) : ?>
<tr>
<td><a href="chart.php?type=<?= $name ?>"><?= h($chart['label']) ?></a></td>
<td><span class="npp-date"><?= h(substr($latest[$name]['moment'], 0, 10)) ?></span> <span class="npp-time"><?= h(substr($latest[$name]['moment'], 11)) ?></span><?php if ($latest[$name]['stale']) : ?> <strong class="npp-old">Not updated</strong><?php endif; ?></td>
<td class="npp-number"><?= number_format($latest[$name]['value']) ?></td>
<td class="npp-number <?= changeClass($latest[$name]['change']) ?>"><?= h(changeNumber($latest[$name]['change'])) ?></td>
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
