<?php
declare(strict_types=1);

// MySQL storage. Row 1 = website content, row 2 = visitor counter.
function ahs_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $c = require __DIR__ . '/db_config.php';
            $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->exec('CREATE TABLE IF NOT EXISTS ahs_database (
                id INT PRIMARY KEY, payload LONGTEXT NOT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        } catch (PDOException $e) {
            error_log('AHS database: ' . $e->getMessage());
            http_response_code(503);
            exit('Database connection failed. Check db_config.php.');
        }
    }
    return $pdo;
}

function ahs_db_read(int $id): ?string {
    $q = ahs_db()->prepare('SELECT payload FROM ahs_database WHERE id = ?');
    $q->execute([$id]);
    $v = $q->fetchColumn();
    return $v === false ? null : $v;
}

function ahs_db_write(int $id, string $payload): bool {
    return ahs_db()->prepare('INSERT INTO ahs_database (id, payload) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE payload = VALUES(payload)')->execute([$id, $payload]);
}
