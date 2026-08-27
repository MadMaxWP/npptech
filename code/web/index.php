<?php
$baseUrl = 'https://npptech.toolforge.org/npp';
$iconBase = 'https://tools-static.wmflabs.org/cdnjs/ajax/libs/codex-icons/2.6.2/images';

$charts = [
    ['type' => 'reviewers', 'label' => 'Reviewers', 'description' => 'Total number of registered New Page Reviewers over time.', 'icon' => 'userGroup'],
    ['type' => 'activeReviewers', 'label' => 'Active Reviewers', 'description' => 'Reviewers who performed at least one review in the period.', 'icon' => 'userActive'],
    ['type' => 'unreviewedArticles', 'label' => 'Unreviewed Articles', 'description' => 'Backlog of mainspace articles still waiting for review.', 'icon' => 'article'],
    ['type' => 'unreviewedRedirects', 'label' => 'Unreviewed Redirects', 'description' => 'Backlog of redirects still waiting for review.', 'icon' => 'articleRedirect'],
    ['type' => 'reviewedArticles', 'label' => 'Reviewed Articles', 'description' => 'Articles that have been cleared by patrollers.', 'icon' => 'articleCheck'],
    ['type' => 'reviewedRedirects', 'label' => 'Reviewed Redirects', 'description' => 'Redirects that have been cleared by patrollers.', 'icon' => 'articleCheck'],
    ['type' => 'autoreviewedRedirects', 'label' => 'Autoreviewed Redirects', 'description' => 'Redirects marked reviewed automatically through autopatrol rights.', 'icon' => 'robot'],
    ['type' => 'unreviewedDrafts', 'label' => 'Unreviewed Drafts', 'description' => 'Backlog of Draft namespace pages still waiting for review.', 'icon' => 'article'],
];

$config = [
    'baseUrl' => $baseUrl,
    'iconBase' => $iconBase,
    'charts' => $charts,
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NPP Tech</title>
<link rel="stylesheet" href="https://tools-static.wmflabs.org/cdnjs/ajax/libs/codex-design-tokens/2.6.0/theme-wikimedia-ui.css">
<link rel="stylesheet" href="https://tools-static.wmflabs.org/cdnjs/ajax/libs/codex/2.5.1/codex.style.css">
<link rel="stylesheet" href="style.css">
<script type="importmap">
{
    "imports": {
        "vue": "https://tools-static.wmflabs.org/cdnjs/ajax/libs/vue/3.5.13/vue.esm-browser.prod.js",
        "@wikimedia/codex": "https://tools-static.wmflabs.org/cdnjs/ajax/libs/codex/2.5.1/codex.js"
    }
}
</script>
</head>
<body>
<div id="app"></div>
<noscript>
<main class="npp-page">
<h1>NPP Tech charts</h1>
<ul>
<?php foreach ($charts as $chart): ?>
<li>
<a href="<?php echo htmlspecialchars($baseUrl . '/chart.php?type=' . $chart['type']); ?>">
<?php echo htmlspecialchars($chart['label']); ?>
</a>
</li>
<?php endforeach; ?>
</ul>
</main>
</noscript>
<script>
window.__NPP_CONFIG__ = <?php echo json_encode($config, JSON_UNESCAPED_SLASHES); ?>;
</script>
<script type="module" src="app.js"></script>
</body>
</html>
