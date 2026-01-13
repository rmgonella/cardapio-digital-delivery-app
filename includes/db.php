<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!class_exists('PDO')) {
    die("<h2>Erro Crítico de Configuração</h2>
         <p>A extensão <b>PDO</b> não está ativada no seu servidor PHP. 
         Este sistema requer PDO e pdo_mysql para funcionar.</p>
         <p><b>Como resolver:</b> Acesse o painel da sua hospedagem (Hostinger/cPanel), vá em 'Configurações PHP' ou 'Selecionar Versão do PHP' e marque as opções <b>pdo</b> e <b>pdo_mysql</b>.</p>");
}

$host = 'localhost';
$db   = 'u591057133_delivery';
$user = 'u591057133_delivery';
$pass = '!Hv6?Yzv@';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    // Usando constantes numéricas caso as constantes da classe falhem por algum motivo bizarro
    $pdo->setAttribute(100, 0); // PDO::ATTR_TIMEOUT
    $pdo->setAttribute(3, 2);   // PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
} catch (PDOException $e) {
    die("Falha na conexão com o banco de dados: " . $e->getMessage());
}
?>
