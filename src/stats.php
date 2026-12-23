<?php

declare(strict_types=1);

require_once __DIR__ . '/http.php';

const API = 'https://en.wikipedia.org/w/api.php?format=json&action=';
// DreamRimmer bot, reviews redirects
const REDIRECT_BOT_ID = 48535054;
// project pages that are always in the pending drafts category
const PENDING_PROJECT_PAGES = 4;
const REVIEW_LOG = "((log_type = 'patrol' AND log_action = 'patrol') OR (log_type = 'pagetriage-curation' AND log_action = 'reviewed'))";

/** a missing number means the api changed or broke, don't save it as 0 */
function number(mixed $value): int
{
    return is_numeric($value) ? (int)$value : throw new RuntimeException('No number in the response');
}

function unreviewedStats(): array
{
    $stats = fetchJson(API . 'pagetriagestats')['pagetriagestats']['stats'] ?? [];

    return [
        'unreviewedArticles' => number($stats['unreviewedarticle']['count'] ?? null),
        'unreviewedRedirects' => number($stats['unreviewedredirect']['count'] ?? null),
    ];
}

function draftStats(): array
{
    $pages = fetchJson(API . 'query&prop=categoryinfo&titles=Category%3APending_AfC_submissions')['query']['pages'] ?? [];

    return ['unreviewedDrafts' => number(reset($pages)['categoryinfo']['pages'] ?? null) - PENDING_PROJECT_PAGES];
}

function permissionStats(): array
{
    $page = fetchJson(API . 'parse&page=Wikipedia%3ARequests_for_permissions%2FNew_page_reviewer&prop=sections&section=1');
    if (!isset($page['parse']['sections'])) {
        throw new RuntimeException('No sections in the response');
    }

    // the first one is the heading
    return ['permBacklog' => max(0, count($page['parse']['sections']) - 1)];
}

function reviewerStats(): array
{
    return [
        'reviewers' => (int)query(replica(), "SELECT COUNT(*) FROM user_groups WHERE ug_group = 'patroller'")->fetchColumn(),
    ];
}

// the ones below can be made for a past day too

function dayRange(string $day): array
{
    return [date('Ymd000000', strtotime($day)), date('Ymd000000', strtotime("$day +1 day"))];
}

function reviewedStats(string $day): array
{
    $row = query(
        replica(),
        'SELECT COALESCE(SUM(page_is_redirect = 0), 0) AS articles, COALESCE(SUM(page_is_redirect = 1), 0) AS redirects
        FROM (
            SELECT DISTINCT page_id, page_is_redirect
            FROM logging_userindex JOIN page ON page_title = log_title AND page_namespace = log_namespace
            WHERE log_timestamp >= ? AND log_timestamp < ? AND log_namespace = 0 AND ' . REVIEW_LOG . '
        ) AS reviewed',
        dayRange($day)
    )->fetch();

    return ['reviewedArticles' => (int)$row['articles'], 'reviewedRedirects' => (int)$row['redirects']];
}

function autoreviewedStats(string $day): array
{
    $row = query(
        replica(),
        'SELECT COALESCE(SUM(page_is_redirect = 0), 0) AS articles, COALESCE(SUM(page_is_redirect = 1), 0) AS redirects
        FROM pagetriage_page JOIN page ON page_id = ptrp_page_id AND page_namespace = 0
        WHERE ptrp_reviewed = 3 AND ptrp_reviewed_updated >= ? AND ptrp_reviewed_updated < ?',
        dayRange($day)
    )->fetch();

    return ['autoreviewedArticles' => (int)$row['articles'], 'autoreviewedRedirects' => (int)$row['redirects']];
}

function botStats(string $day): array
{
    $count = query(
        replica(),
        'SELECT COUNT(*) FROM pagetriage_page JOIN page ON page_id = ptrp_page_id AND page_namespace = 0
        WHERE ptrp_reviewed = 1 AND page_is_redirect = 1 AND ptrp_last_reviewed_by = ' . REDIRECT_BOT_ID . '
            AND ptrp_reviewed_updated >= ? AND ptrp_reviewed_updated < ?',
        dayRange($day)
    )->fetchColumn();

    return ['pseudoAutoreviewedRedirects' => (int)$count];
}

function activeStats(string $day): array
{
    $row = query(
        replica(),
        "SELECT COALESCE(SUM(NOT admin), 0) AS reviewers, COALESCE(SUM(admin), 0) AS admins
        FROM (
            SELECT ug_user, MAX(ug_group = 'sysop') AS admin
            FROM (
                SELECT DISTINCT log_actor FROM logging_userindex
                WHERE log_timestamp >= ? AND log_timestamp < ? AND log_namespace = 0 AND " . REVIEW_LOG . "
            ) AS active
            JOIN actor ON actor_id = log_actor
            JOIN user_groups ON ug_user = actor_user AND ug_group IN ('patroller', 'sysop')
            GROUP BY ug_user
        ) AS users",
        [date('Ymd000000', strtotime("$day -" . (ACTIVE_DAYS - 1) . ' days')), dayRange($day)[1]]
    )->fetch();

    return ['activeReviewers' => (int)$row['reviewers'], 'activeAdminReviewers' => (int)$row['admins']];
}
