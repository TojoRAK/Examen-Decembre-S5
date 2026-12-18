<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

class Bungalow
{
    public static function trouver(PDO $db, int $id): ?array
    {
        $st = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function tous(PDO $db): array
    {
        return $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll();
    }
}
