<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug Ultra Simples</h1>";

try {
    require_once 'config.php';
    echo "1. Config carregado OK<br>";
    
    $controleSala = new ControleSala();
    echo "2. ControleSala criado OK<br>";
    
    $pdo = $controleSala->getPdo();
    echo "3. PDO obtido OK<br>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM acessos_aprovados");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "4. Total de registros: " . $total . "<br>";
    
    if (isset($_POST['testar'])) {
        $resultado = $controleSala->registrarAcesso(999, 1, "TESTE.123", 'teste', 'Debug', 10);
        echo "5. Teste registro: " . ($resultado ? 'OK' : 'FALHOU') . "<br>";
    }
    
    echo "<form method='post'><input type='submit' name='testar' value='Testar Registro'></form>";
    
} catch (Exception $e) {
    echo "ERRO: " . $e->getMessage() . "<br>";
    echo "Arquivo: " . $e->getFile() . " linha " . $e->getLine() . "<br>";
}
?>
