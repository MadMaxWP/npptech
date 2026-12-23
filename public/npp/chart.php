<?php

declare(strict_types=1);

require __DIR__ . '/../../src/common.php';
require __DIR__ . '/../../src/charts.php';
require __DIR__ . '/../../src/latest.php';
require __DIR__ . '/../../src/layout.php';

$name = chartName(param('type'));
$period = currentPeriod();
$chart = CHARTS[$name];
$view = currentView($name);
$comparable = comparable($name, $view);
$with = ALIASES[param('with')] ?? param('with');
$with = isset($comparable[$with]) ? $with : '';
$latest = latestValuesOrNone();
$dataUrl = "data.php?type=$name&period=$period" . ($view === 'month' ? '&by=month' : '');

$series = [];
foreach (array_filter([$name, $with]) as $type) {
    $series[] = [
        'label' => CHARTS[$type]['label'],
        'url' => "data.php?type=$type&period=$period" . ($view === 'month' ? '&by=month' : ''),
        'average' => $view === 'average' && isPerDay($type),
    ];
}

pageStart($chart['label']);
?>
<main class="npp-page npp-page--wide">
<p class="npp-back"><a href="/">← All charts</a></p>
<form class="npp-jump" action="/npp/chart.php">
<label for="type">Chart</label>
<select class="cdx-select" name="type" id="type">
<?php foreach (CHARTS as $type => $item) : ?>
<option value="<?= $type ?>"<?= $type === $name ? ' selected' : '' ?>><?= h($item['label']) ?></option>
<?php endforeach; ?>
</select>
<input type="hidden" name="period" value="<?= $period ?>">
<noscript><button class="cdx-button">Show</button></noscript>
</form>
<div class="npp-layout">

<nav class="cdx-menu npp-menu" aria-label="Charts">
<ul class="cdx-menu__listbox">
<?php foreach (CHARTS as $type => $item) : ?>
<li class="cdx-menu-item cdx-menu-item--enabled<?= $type === $name ? ' cdx-menu-item--selected' : '' ?>">
<a class="cdx-menu-item__content" href="<?= h(chartUrl($type, $period)) ?>"<?= $type === $name ? ' aria-current="page"' : '' ?>>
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
<?php foreach (array_filter([$name, $with]) as $type) : ?>
<?php if ($latest[$type]['stale'] ?? false) : ?>
<div class="cdx-message cdx-message--block cdx-message--warning npp-stale" role="status">
<span class="cdx-message__icon"></span>
<div class="cdx-message__content"><strong><?= h(CHARTS[$type]['label']) ?>:</strong> <?= h(staleText($latest[$type])) ?>.</div>
</div>
<?php endif; ?>
<?php endforeach; ?>
<div class="cdx-button-group npp-periods">
<?php foreach (PERIODS as $days => $label) : ?>
<a class="cdx-button cdx-button--fake-button cdx-button--fake-button--enabled<?= $days === $period ? ' npp-current' : '' ?>" href="<?= h(chartUrl($name, $days, $view, $with)) ?>"<?= $days === $period ? ' aria-current="true"' : '' ?>><?= $label ?></a>
<?php endforeach; ?>
</div>
<div class="npp-options">
<?php if (isPerDay($name)) : ?>
<div class="cdx-button-group">
<?php foreach (VIEWS as $key => $label) : ?>
<a class="cdx-button cdx-button--fake-button cdx-button--fake-button--enabled<?= $key === $view ? ' npp-current' : '' ?>" href="<?= h(chartUrl($name, $period, $key, $with)) ?>"<?= $key === $view ? ' aria-current="true"' : '' ?>><?= $label ?></a>
<?php endforeach; ?>
</div>
<?php endif; ?>
<form action="/npp/chart.php" id="compare">
<input type="hidden" name="type" value="<?= $name ?>">
<input type="hidden" name="period" value="<?= $period ?>">
<input type="hidden" name="view" value="<?= $view ?>">
<label for="with">Compare with</label>
<select class="cdx-select" name="with" id="with">
<option value="">None</option>
<?php foreach ($comparable as $type => $item) : ?>
<option value="<?= $type ?>"<?= $type === $with ? ' selected' : '' ?>><?= h($item['label']) ?></option>
<?php endforeach; ?>
</select>
<noscript><button class="cdx-button">Show</button></noscript>
</form>
</div>
<div id="chart" data-view="<?= $view ?>" data-series="<?= h(json_encode($series)) ?>">Loading...</div>
<p class="npp-note" id="note" hidden></p>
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
