<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class SettingRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT key, value FROM settings');
        $rows = $stmt->fetchAll();
        $result = [];
        foreach ($rows ?: [] as $row) {
            $result[(string) $row['key']] = (string) $row['value'];
        }
        return $result;
    }

    public function set(string $key, string $value): void
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO settings (key, value, updated_at)
            VALUES (:key, :value, NOW())
            ON CONFLICT (key) DO UPDATE SET
                value = EXCLUDED.value,
                updated_at = NOW()
        ');
        $stmt->execute([
            'key' => $key,
            'value' => $value,
        ]);
    }
}
