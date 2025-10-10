<?php
$dbPath = __DIR__ . '/var/data.sqlite';
$migrationFile = __DIR__ . '/migrations/001_init.sql';

if (!file_exists($migrationFile)) {
    exit("Arquivo de migração não encontrado.\n");
}

$sql = file_get_contents($migrationFile);

$db = new SQLite3($dbPath);
$db->exec($sql);

echo "Banco de dados criado em: $dbPath\n";