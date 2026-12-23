<?php

declare(strict_types=1);

ini_set('html_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('UTC');

const VERSION = '2.1.0';
const USER_AGENT = 'NPP-Tech/' . VERSION . ' (https://npptech.toolforge.org/)';
const SOURCE_URL = 'https://gitlab.wikimedia.org/toolforge-repos/npptech';
const ISSUES_URL = 'https://phabricator.wikimedia.org/tag/tool-npptech/';
const COMMIT_FILE = '/tmp/npptech-commit';

const DB_HOST = 'tools.db.svc.wikimedia.cloud';
const DB_HOST_READ_ONLY = 'tools-readonly.db.svc.wikimedia.cloud';
const REPLICA_HOST = 'enwiki.analytics.db.svc.wikimedia.cloud';

function connect(string $host, string $name, string $user, string $password): PDO
{
    return new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 10,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
    ]);
}

/** for local use set the DB_* variables, see README.md */
function db(bool $readOnly = false): PDO
{
    static $connections = [];

    $user = getenv('DB_USER') ?: (string)getenv('TOOL_TOOLSDB_USER');
    $password = getenv('DB_PASSWORD') ?: (string)getenv('TOOL_TOOLSDB_PASSWORD');
    $name = getenv('DB_NAME') ?: $user . '__nppstats_p';

    if (!isset($connections[$readOnly])) {
        $host = getenv('DB_HOST');
        if ($readOnly && !$host) {
            try {
                return $connections[$readOnly] = connect(DB_HOST_READ_ONLY, $name, $user, $password);
            } catch (PDOException $e) {
                error_log('Read-only database: ' . $e->getMessage());
            }
        }
        $connections[$readOnly] = connect($host ?: DB_HOST, $name, $user, $password);
    }

    return $connections[$readOnly];
}

function replica(): PDO
{
    static $db = null;

    return $db ??= connect(
        getenv('REPLICA_HOST') ?: REPLICA_HOST,
        'enwiki_p',
        (string)getenv('TOOL_REPLICA_USER'),
        (string)getenv('TOOL_REPLICA_PASSWORD')
    );
}

function query(PDO $db, string $sql, array $params = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($params);

    return $statement;
}

function h(mixed $text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function param(string $name, string $default = ''): string
{
    return is_string($_GET[$name] ?? null) ? $_GET[$name] : $default;
}
