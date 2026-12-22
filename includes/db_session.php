<?php

/**
 * Custom PHP session handler berbasis PDO untuk environment serverless (Vercel)
 * sehingga state login dan daftar sewa tetap persisten antar instance.
 */
class DbSessionHandler implements SessionHandlerInterface {
    private PDO $pdo;
    private string $driver;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        $stmt = $this->pdo->prepare('SELECT data FROM sessions WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $data = $stmt->fetchColumn();
        return $data === false ? '' : (string)$data;
    }

    public function write(string $id, string $data): bool {
        $now = time();
        if ($this->driver === 'mysql') {
            $sql = 'INSERT INTO sessions (id, data, last_activity) VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE data = VALUES(data), last_activity = VALUES(last_activity)';
        } else {
            $sql = 'INSERT INTO sessions (id, data, last_activity) VALUES (?, ?, ?)
                    ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, last_activity = EXCLUDED.last_activity';
        }
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id, $data, $now]);
    }

    public function destroy(string $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false {
        $cutoff = time() - $max_lifetime;
        $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE last_activity < ?');
        $stmt->execute([$cutoff]);
        return $stmt->rowCount();
    }
}
