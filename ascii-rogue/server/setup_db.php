<?php
require __DIR__ . '/vendor/autoload.php';
//use PDO;

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbname = 'ascii_rogue';
$migrationFile = __DIR__ . '/migrations/001_init.sql';

if (!file_exists($migrationFile)) {
    exit("❌ Arquivo de migração não encontrado: $migrationFile\n");
}

$sql = file_get_contents($migrationFile);

try {
    // Conecta ao MySQL sem especificar o banco (pra poder criar)
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Cria o banco se não existir
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;");
    echo "✅ Banco '$dbname' verificado/criado.\n";

    // Conecta no banco recém-criado
    $pdo->exec("USE `$dbname`;");

    // Executa a migração SQL
    $pdo->exec($sql);

    echo "✅ Estrutura de tabelas criada com sucesso!\n";
} catch (PDOException $e) {
    exit("❌ Erro ao configurar banco: " . $e->getMessage() . "\n");
}
