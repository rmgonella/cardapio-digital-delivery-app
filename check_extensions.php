<?php
echo "<h1>Verificação de Extensões PHP</h1>";
$extensions = get_loaded_extensions();
sort($extensions);

echo "<p>Versão do PHP: " . phpversion() . "</p>";

if (in_array('pdo_mysql', $extensions)) {
    echo "<p style='color: green;'>✅ PDO MySQL está instalado e ativo.</p>";
} else {
    echo "<p style='color: red;'>❌ PDO MySQL NÃO está ativo.</p>";
}

if (in_array('PDO', $extensions)) {
    echo "<p style='color: green;'>✅ PDO Base está instalado e ativo.</p>";
} else {
    echo "<p style='color: red;'>❌ PDO Base NÃO está ativo.</p>";
}

echo "<h3>Todas as extensões ativas:</h3>";
echo "<ul><li>" . implode("</li><li>", $extensions) . "</li></ul>";
?>
