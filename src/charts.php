<?php

declare(strict_types=1);

const ACTIVE_DAYS = 30;

// 'perDay' is for counts of one day, only these can have an average and monthly totals
const CHARTS = [
    'reviewers' => [
        'label' => 'Reviewers',
        'description' => 'Total number of registered New Page Reviewers over time.',
        'icon' => 'userGroup',
        'link' => ['Permission log', 'https://en.wikipedia.org/wiki/Special:Log?type=rights&subtype=rights'],
    ],
    'activeReviewers' => [
        'label' => 'Active Reviewers',
        'description' => 'Reviewers who did at least one review in the last ' . ACTIVE_DAYS . ' days, without admins. Counted in another way until August 2024.',
        'icon' => 'userActive',
    ],
    'activeAdminReviewers' => [
        'label' => 'Active Admin Reviewers',
        'description' => 'Admins who did at least one review in the last ' . ACTIVE_DAYS . ' days.',
        'icon' => 'userActive',
    ],
    'unreviewedArticles' => [
        'label' => 'Unreviewed Articles',
        'description' => 'Backlog of mainspace articles still waiting for review.',
        'icon' => 'article',
    ],
    'unreviewedRedirects' => [
        'label' => 'Unreviewed Redirects',
        'description' => 'Backlog of redirects still waiting for review.',
        'icon' => 'articleRedirect',
    ],
    'reviewedArticles' => [
        'label' => 'Reviewed Articles',
        'description' => 'Articles reviewed each day.',
        'icon' => 'articleCheck',
        'perDay' => true,
    ],
    'reviewedRedirects' => [
        'label' => 'Reviewed Redirects',
        'description' => 'Redirects reviewed each day.',
        'icon' => 'articleCheck',
        'perDay' => true,
    ],
    'autoreviewedArticles' => [
        'label' => 'Autoreviewed Articles',
        'description' => 'Articles marked as reviewed automatically through autopatrol rights.',
        'icon' => 'robot',
        'perDay' => true,
    ],
    'autoreviewedRedirects' => [
        'label' => 'Autoreviewed Redirects',
        'description' => 'Redirects marked as reviewed automatically through autopatrol rights.',
        'icon' => 'robot',
        'perDay' => true,
    ],
    'pseudoAutoreviewedRedirects' => [
        'label' => 'Redirects Reviewed by Bot',
        'description' => 'Redirects reviewed by DreamRimmer bot.',
        'icon' => 'robot',
        'perDay' => true,
    ],
    'unreviewedDrafts' => [
        'label' => 'Unreviewed Drafts',
        'description' => 'Drafts submitted to Articles for Creation and waiting for review.',
        'icon' => 'article',
        'link' => ['Pending submissions', 'https://en.wikipedia.org/wiki/Category:Pending_AfC_submissions'],
    ],
    'permBacklog' => [
        'label' => 'Permission Requests',
        'description' => 'Open requests for the New Page Reviewer right.',
        'icon' => 'userAdd',
        'link' => ['Requests', 'https://en.wikipedia.org/wiki/Wikipedia:Requests_for_permissions/New_page_reviewer'],
    ],
];

// other names used in old links
const ALIASES = [
    'reviewer' => 'reviewers',
    'activeReviewer' => 'activeReviewers',
    'article' => 'unreviewedArticles',
    'articles' => 'unreviewedArticles',
    'redirect' => 'unreviewedRedirects',
    'redirects' => 'unreviewedRedirects',
    'reviewedArticle' => 'reviewedArticles',
    'reviewedRedirect' => 'reviewedRedirects',
];

const PERIODS = [30 => '30 days', 90 => '90 days', 182 => '6 months', 365 => '1 year', 1095 => '3 years', 5000 => 'All'];
const VIEWS = ['day' => 'Daily', 'average' => '7-day average', 'month' => 'Monthly total'];
const DEFAULT_PERIOD = 182;
const MAX_PERIOD = 5000;

function chartName(string $type): string
{
    $type = ALIASES[$type] ?? $type;

    return isset(CHARTS[$type]) ? $type : 'unreviewedRedirects';
}

function currentPeriod(): int
{
    return min(MAX_PERIOD, max(1, (int)param('period', (string)DEFAULT_PERIOD)));
}

function isPerDay(string $name): bool
{
    return CHARTS[$name]['perDay'] ?? false;
}

function currentView(string $name): string
{
    $view = param('view');

    return isPerDay($name) && isset(VIEWS[$view]) ? $view : 'day';
}

/** charts that can be compared with this one */
function comparable(string $name, string $view): array
{
    return array_filter(
        CHARTS,
        fn(string $other) => $other !== $name && ($view !== 'month' || isPerDay($other)),
        ARRAY_FILTER_USE_KEY
    );
}

/** link to a chart, without the defaults */
function chartUrl(string $name, int $period, string $view = 'day', string $with = ''): string
{
    return '/npp/chart.php?' . http_build_query(['type' => $name]
        + ($period === DEFAULT_PERIOD ? [] : ['period' => $period])
        + ($view === 'day' ? [] : ['view' => $view])
        + ($with === '' ? [] : ['with' => $with]));
}
