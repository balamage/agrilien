<?php
declare(strict_types=1);

function database_backup_path(): string
{
    $directory = getenv('AGRILIEN_BACKUP_DIR') ?: dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups';

    return $directory . DIRECTORY_SEPARATOR . 'agrilien.sql';
}

function create_database_backup(): string
{
    $backupPath = database_backup_path();
    $directory = dirname($backupPath);
    if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Le dossier de sauvegarde ne peut pas être créé.');
    }

    $temporaryPath = $backupPath . '.tmp.' . bin2hex(random_bytes(8));
    $file = @fopen($temporaryPath, 'xb');
    if ($file === false) {
        throw new RuntimeException('Le fichier temporaire de sauvegarde ne peut pas être créé.');
    }

    $connection = db();
    $write = static function (string $contents) use ($file): void {
        $offset = 0;
        $length = strlen($contents);
        while ($offset < $length) {
            $written = fwrite($file, substr($contents, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('L’écriture de la sauvegarde a échoué. Vérifiez l’espace disponible.');
            }
            $offset += $written;
        }
    };

    try {
        $connection->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $connection->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        $databaseName = str_replace('`', '``', (string) $connection->query('SELECT DATABASE()')->fetchColumn());
        $write("-- Agrilien database backup generated on " . date(DATE_ATOM) . "\nSET NAMES utf8mb4;\nSET time_zone = '+02:00';\nUSE `{$databaseName}`;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tableRows = $connection->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
        if (!$tableRows) {
            throw new RuntimeException('Aucune table n’a été trouvée dans la base de données.');
        }

        $tableNames = array_map(static fn (array $tableRow): string => (string) $tableRow[0], $tableRows);
        $knownTables = array_fill_keys($tableNames, true);
        $dependencies = array_fill_keys($tableNames, []);
        $references = $connection->query('SELECT TABLE_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE CONSTRAINT_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($references as $reference) {
            $tableName = (string) $reference['TABLE_NAME'];
            $referencedTable = (string) $reference['REFERENCED_TABLE_NAME'];
            if (isset($knownTables[$tableName], $knownTables[$referencedTable]) && $tableName !== $referencedTable
                && !in_array($referencedTable, $dependencies[$tableName], true)) {
                $dependencies[$tableName][] = $referencedTable;
            }
        }

        $remainingTables = $knownTables;
        $orderedTables = [];
        while ($remainingTables) {
            $addedTable = false;
            foreach (array_keys($remainingTables) as $tableName) {
                $dependenciesCreated = true;
                foreach ($dependencies[$tableName] as $referencedTable) {
                    if (!in_array($referencedTable, $orderedTables, true)) {
                        $dependenciesCreated = false;
                        break;
                    }
                }
                if ($dependenciesCreated) {
                    $orderedTables[] = $tableName;
                    unset($remainingTables[$tableName]);
                    $addedTable = true;
                }
            }
            if (!$addedTable) {
                throw new RuntimeException('L’ordre de création des tables liées ne peut pas être déterminé.');
            }
        }

        $createStatements = [];
        foreach ($orderedTables as $tableName) {
            $quotedTable = '`' . str_replace('`', '``', $tableName) . '`';
            $createRow = $connection->query('SHOW CREATE TABLE ' . $quotedTable)->fetch(PDO::FETCH_NUM);
            $createSql = $createRow[1] ?? null;
            if (!is_string($createSql)) {
                throw new RuntimeException('La structure de la table ' . $tableName . ' ne peut pas être sauvegardée.');
            }
            $createStatements[$tableName] = $createSql;
        }

        foreach (array_reverse($orderedTables) as $tableName) {
            $quotedTable = '`' . str_replace('`', '``', $tableName) . '`';
            $write('DROP TABLE IF EXISTS ' . $quotedTable . ";\n");
        }
        $write("\n");
        foreach ($orderedTables as $tableName) {
            $write($createStatements[$tableName] . ";\n\n");
        }

        foreach ($orderedTables as $tableName) {
            $quotedTable = '`' . str_replace('`', '``', $tableName) . '`';
            $rows = $connection->query('SELECT * FROM ' . $quotedTable);
            while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                $quotedColumns = [];
                $quotedValues = [];
                foreach ($row as $columnName => $value) {
                    $quotedColumns[] = '`' . str_replace('`', '``', (string) $columnName) . '`';
                    if ($value === null) {
                        $quotedValues[] = 'NULL';
                    } else {
                        $quotedValue = $connection->quote((string) $value, PDO::PARAM_STR);
                        if ($quotedValue === false) {
                            throw new RuntimeException('Une valeur de la table ' . $tableName . ' ne peut pas être sauvegardée.');
                        }
                        $quotedValues[] = $quotedValue;
                    }
                }
                $write('INSERT INTO ' . $quotedTable . ' (' . implode(', ', $quotedColumns) . ') VALUES (' . implode(', ', $quotedValues) . ");\n");
            }
            $rows->closeCursor();
            $write("\n");
        }

        $write("SET FOREIGN_KEY_CHECKS=1;\n");
        $connection->commit();
        if (!fclose($file)) {
            $file = null;
            throw new RuntimeException('La sauvegarde temporaire n’a pas pu être finalisée.');
        }
        $file = null;
        if (!rename($temporaryPath, $backupPath)) {
            throw new RuntimeException('La sauvegarde terminée ne peut pas remplacer le fichier existant.');
        }
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        if (is_resource($file)) {
            fclose($file);
        }
        if (is_file($temporaryPath)) {
            @unlink($temporaryPath);
        }
        throw $exception;
    }

    return $backupPath;
}
