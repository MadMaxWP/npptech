<?php

declare(strict_types=1);

/**
 * get json from a wikimedia api, tries again if it's busy
 *
 * @return ?array null if not found
 */
function fetchJson(string $url, int $attempts = 5): ?array
{
    static $curl = null;
    $curl ??= curl_init();
    $retryAfter = 0;

    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_USERAGENT => USER_AGENT,
        CURLOPT_HEADERFUNCTION => function ($curl, string $header) use (&$retryAfter): int {
            if (preg_match('/^retry-after:\s*(\d+)/i', $header, $match)) {
                $retryAfter = (int)$match[1];
            }
            return strlen($header);
        },
    ]);

    for ($attempt = 1; ; $attempt++) {
        $retryAfter = 0;
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($status === 404) {
            return null;
        }

        $data = is_string($body) ? json_decode($body, true) : null;
        if ($status === 200 && is_array($data) && !isset($data['error'])) {
            return $data;
        }

        $error = curl_error($curl) ?: ($data['error']['info'] ?? "HTTP $status");
        if ($attempt >= $attempts) {
            throw new RuntimeException("$error for $url");
        }

        $wait = min(120, max($retryAfter, 5 * $attempt));
        echo "$error, trying again in $wait s\n";
        sleep($wait);
    }
}
