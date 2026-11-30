<?php
/**
 * Database access (PDO + prepared statements everywhere).
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $c = config('db');
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);

    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Keep MySQL's NOW()/TIMESTAMP values in the same timezone PHP uses to format them.
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    } catch (PDOException $e) {
        http_response_code(500);
        $title = 'Database connection failed';
        $message = 'RaiseUp could not connect to MySQL. Make sure the server is running, the '
            . '<code>raiseupdb</code> database is imported from <code>database/raiseupdb.sql</code>, '
            . 'and the credentials in <code>config.local.php</code> are correct.';
        $detail = $e->getMessage();
        require APP_ROOT . '/includes/partials/fatal.php';
        exit;
    }

    return $pdo;
}

/** Run a query and return the statement. */
function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetch_one(string $sql, array $params = []): ?array
{
    $row = query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function fetch_all(string $sql, array $params = []): array
{
    return query($sql, $params)->fetchAll();
}

function fetch_value(string $sql, array $params = [])
{
    return query($sql, $params)->fetchColumn();
}

/* ------------------------------------------------------------- lookups */

function categories(): array
{
    static $cache = null;
    return $cache ??= fetch_all('SELECT categoryID, categoryName, slug, icon FROM category ORDER BY categoryID');
}

function statuses(): array
{
    static $cache = null;
    return $cache ??= fetch_all('SELECT statusID, status FROM status ORDER BY statusID');
}

/** Base SELECT for campaigns with owner, category, status and donor count. */
function campaign_select(string $extraColumns = ''): string
{
    return 'SELECT c.*, ' . ($extraColumns !== '' ? $extraColumns . ', ' : '') . 'cat.categoryName, cat.slug AS categorySlug, cat.icon AS categoryIcon, s.status,
                   u.name AS ownerName, u.username AS ownerUsername, u.image AS ownerImage,
                   (SELECT COUNT(*) FROM donation d WHERE d.campaignID = c.campaignID) AS donorCount
            FROM campaign c
            JOIN category cat ON cat.categoryID = c.categoryID
            JOIN status s     ON s.statusID = c.statusID
            JOIN user_info u  ON u.id = c.userID';
}

function find_campaign(int $id): ?array
{
    return fetch_one(campaign_select() . ' WHERE c.campaignID = ?', [$id]);
}

/** Platform-wide totals used on the landing page. */
function platform_stats(): array
{
    return fetch_one(
        "SELECT (SELECT COALESCE(SUM(amount), 0) FROM donation)            AS raised,
                (SELECT COUNT(*) FROM donation)                             AS donations,
                (SELECT COUNT(*) FROM campaign WHERE statusID IN (1, 2))    AS campaigns,
                (SELECT COUNT(DISTINCT userID) FROM donation)               AS donors"
    );
}
