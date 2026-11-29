<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class DatabaseTestModel
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function getDatabaseName(): ?string
    {
        $statement = $this->connection->prepare('SELECT DATABASE() AS database_name');
        $statement->execute();
        $result = $statement->fetch();

        if ($result === false || $result['database_name'] === null) {
            return null;
        }

        return (string) $result['database_name'];
    }
}
