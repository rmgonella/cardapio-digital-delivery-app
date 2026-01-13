<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Teste de Conexão</h1>";

$host = 'localhost';
$db   = 'u591057133_delivery';
$user = 'u591057133_delivery';
$pass = '*v30A2Q>c!5F';

echo "<p>Tentando conectar ao host: $host</p>";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERR_MODE, PDO::ERR_MODE_EXCEPTION);
    echo "<p style='color: green;'>Conexão realizada com sucesso!</p>";
    
    $query = $pdo->query("SHOW TABLES");
    $tables = $query->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($tables)) {
        echo "<p style='color: orange;'>Conectado, mas nenhuma tabela encontrada no banco de dados.</p>";
    } else {
        echo "<p>Tabelas encontradas: " . implode(", ", $tables) . "</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Erro de Conexão: " . $e->getMessage() . "</p>";
    echo "<p>Código do erro: " . $e->getCode() . "</p>";
}

echo "<hr><p>Versão do PHP: " . phpversion() . "</p>";
?>
