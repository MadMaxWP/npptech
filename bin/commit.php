<?php

// saves which commit is running, runs when the site starts

declare(strict_types=1);

require __DIR__ . '/../src/common.php';
require __DIR__ . '/../src/http.php';

$git = __DIR__ . '/../.git/';
$commit = trim((string)@file_get_contents($git . 'HEAD'));
if (str_starts_with($commit, 'ref: ')) {
    $commit = trim((string)@file_get_contents($git . substr($commit, 5)));
}

// no .git in the image, main is what just got deployed
if ($commit === '') {
    $url = 'https://gitlab.wikimedia.org/api/v4/projects/toolforge-repos%2Fnpptech/repository/commits/main';
    $commit = fetchJson($url, 1)['id'] ?? '';
}

if (preg_match('/^[0-9a-f]{40}$/D', $commit)) {
    file_put_contents(COMMIT_FILE, $commit);
    echo "commit $commit\n";
}
