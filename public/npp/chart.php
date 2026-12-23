<?php

declare(strict_types=1);

require __DIR__ . '/../../src/common.php';
require __DIR__ . '/../../src/charts.php';
require __DIR__ . '/../../src/layout.php';

$name = chartName(param('type'));
$period = currentPeriod();
$chart = CHARTS[$name];
$dataUrl = "data.php?type=$name&period=$period";

pageStart($chart['label']);
?>
<main class="npp-page npp-page--wide">
<p class="npp-back"><a href="/">← All charts</a></p>
<div class="npp-layout">

<nav class="cdx-menu npp-menu" aria-label="Charts">
<ul class="cdx-menu__listbox">
<?php foreach (CHARTS as $type => $item) : ?>
<li class="cdx-menu-item cdx-menu-item--enabled<?= $type === $name ? ' cdx-menu-item--selected' : '' ?>">
<a class="cdx-menu-item__content" href="chart.php?type=<?= $type ?><?= $period === DEFAULT_PERIOD ? '' : "&amp;period=$period" ?>"<?= $type === $name ? ' aria-current="page"' : '' ?>>
<span class="npp-badge"><img src="<?= ICONS . $item['icon'] ?>.svg" alt="" width="18" height="18"></span>
<span class="cdx-menu-item__text"><span class="cdx-menu-item__text__label"><?= h($item['label']) ?></span></span>
</a>
</li>
<?php endforeach; ?>
</ul>
</nav>

<div class="npp-chart">
<h1><?= h($chart['label']) ?></h1>
<p class="npp-lede"><?= h($chart['description']) ?></p>
<div class="cdx-button-group npp-periods">
<?php foreach (PERIODS as $days => $label) : ?>
<a class="cdx-button cdx-button--fake-button cdx-button--fake-button--enabled<?= $days === $period ? ' npp-current' : '' ?>" href="chart.php?type=<?= $name ?>&amp;period=<?= $days ?>"<?= $days === $period ? ' aria-current="true"' : '' ?>><?= $label ?></a>
<?php endforeach; ?>
</div>
<div id="chart" data-url="<?= h($dataUrl) ?>" data-label="<?= h($chart['label']) ?>">Loading...</div>
<p class="npp-links">
<a href="<?= h($dataUrl) ?>">JSON</a>
<a href="<?= h($dataUrl) ?>&amp;format=csv">CSV</a>
<?php if (isset($chart['link'])) : ?>
<a href="<?= h($chart['link'][1]) ?>"><?= h($chart['link'][0]) ?></a>
<?php endif; ?>
</p>
</div>

</div>
</main>
<script src="<?= CDNJS ?>apexcharts/3.37.0/apexcharts.min.js"></script>
<script src="/npp/chart.js?v=<?= VERSION ?>"></script>
<?php
pageEnd();
