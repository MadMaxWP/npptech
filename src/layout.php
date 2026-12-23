<?php

declare(strict_types=1);

// wikimedia mirror of cdnjs
const CDNJS = 'https://tools-static.wmflabs.org/cdnjs/ajax/libs/';
const TOKENS = CDNJS . 'codex-design-tokens/2.6.0/';
const CODEX = CDNJS . 'codex/2.5.1/';
const ICONS = CDNJS . 'codex-icons/2.6.2/images/';

function pageStart(string $title = ''): void
{
    header('Content-Type: text/html; charset=UTF-8');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title === '' ? '' : h($title) . ' - ' ?>NPP Tech</title>
<link rel="stylesheet" href="<?= TOKENS ?>theme-wikimedia-ui.css">
<link rel="stylesheet" href="<?= TOKENS ?>theme-wikimedia-ui-mode-dark.css" id="dark-css" media="not all">
<script src="/theme.js?v=<?= VERSION ?>"></script>
<link rel="stylesheet" href="<?= CODEX ?>codex.style.css">
<link rel="stylesheet" href="/style.css?v=<?= VERSION ?>">
</head>
<body>
<button type="button" class="cdx-button cdx-button--weight-quiet cdx-button--icon-only npp-theme" id="theme-toggle" title="Dark mode" aria-label="Dark mode">
<img src="<?= ICONS ?>moon.svg" alt="" width="20" height="20">
</button>
    <?php
}

function pageEnd(): void
{
    $commit = @file_get_contents(COMMIT_FILE);
    ?>
<footer class="npp-footer">
<p>Brought to you by
<a href="https://en.wikipedia.org/wiki/User:MPGuy2824">MPGuy2824</a> and
<a href="https://meta.wikimedia.org/wiki/User:Max">Max</a></p>
<p>
<a href="<?= SOURCE_URL ?>">Source code</a><?php if ($commit) : ?>
 (<a href="<?= SOURCE_URL ?>/-/commit/<?= h($commit) ?>"><?= h(substr($commit, 0, 8)) ?></a>)<?php endif; ?>

· <a href="<?= ISSUES_URL ?>">Report an issue</a>
· <span>Data: CC0</span>
</p>
</footer>
</body>
</html>
    <?php
}

/** show a short message, not the php error */
set_exception_handler(function (Throwable $e): void {
    error_log((string)$e);
    if (!headers_sent()) {
        http_response_code(503);
    }
    echo 'Something went wrong. Please try again in a few minutes.';
});
