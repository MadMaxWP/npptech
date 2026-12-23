<?php

declare(strict_types=1);

require __DIR__ . '/../src/common.php';
require __DIR__ . '/../src/charts.php';
require __DIR__ . '/../src/latest.php';
require __DIR__ . '/../src/layout.php';

$latest = latestValuesOrNone();
$charts = [];
foreach (CHARTS as $type => $chart) {
    $charts[] = [
        'type' => $type,
        'label' => $chart['label'],
        'description' => $chart['description'],
        'icon' => ICONS . $chart['icon'] . '.svg',
        'value' => isset($latest[$type]) ? number_format($latest[$type]['value']) : '',
        'change' => isset($latest[$type]) ? changeText($latest[$type]['change']) : '',
        'changeClass' => changeClass($latest[$type]['change'] ?? 0),
        'stale' => isset($latest[$type]) ? staleText($latest[$type]) : '',
    ];
}

pageStart();
?>
<script type="importmap">
{
    "imports": {
        "vue": "<?= CDNJS ?>vue/3.5.13/vue.esm-browser.prod.js",
        "@wikimedia/codex": "<?= CODEX ?>codex.js"
    }
}
</script>
<div id="app"></div>
<noscript>
<main class="npp-page">
<h1>NPP Tech charts</h1>
<ul>
<?php foreach ($charts as $chart) : ?>
<li><a href="/npp/chart.php?type=<?= $chart['type'] ?>"><?= h($chart['label']) ?></a></li>
<?php endforeach; ?>
</ul>
</main>
</noscript>
<script type="application/json" id="charts"><?= json_encode($charts, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<script type="module" src="/app.js?v=<?= VERSION ?>"></script>
<?php
pageEnd();
