<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug Corrigido</h1>";

try {
    echo "<h2>1. Carregando config...</h2>";
    require_once 'config.php';
    echo "Config OK<br>";
    
    echo "<h2>2. Criando ControleSala...</h2>";
    $controleSala = new ControleSala();
    echo "ControleSala OK<br>";
    
    echo "<h2>3. Testando PDO...</h2>";
    $pdo = $controleSala->getPdo();
    if ($pdo instanceof PDO) {
        echo "PDO OK<br>";
    } else {
        die("PDO falhou");
    }
    
    echo "<h2>4. Verificando tabela...</h2>";
    $stmt = $pdo->query("SHOW TABLES LIKE 'acessos_aprovados'");
    if ($stmt->rowCount() > 0) {
        echo "Tabela existe<br>";
        
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM acessos_aprovados");
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        echo "Total registros: " . $total . "<br>";
        
        echo "<h3>Estrutura:</h3>";
        $stmt = $pdo->query("DESCRIBE acessos_aprovados");
        echo "<table border='1'>";
        echo "<tr><th>Campo</th><th>Tipo</th></tr>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td></tr>";
        }
        echo "</table>";
        
    } else {
        echo "Tabela NAO existe!<br>";
        echo "<h3>SQL para criar:</h3>";
        echo "<pre>";
        echo "CREATE TABLE acessos_aprovados (\n";
        echo "  id INT AUTO_INCREMENT PRIMARY KEY,\n";
        echo "  inscricao_id INT,\n";
        echo "  programa_grade_id INT,\n";
        echo "  qrcode_lido VARCHAR(255),\n";
        echo "  data_acesso DATETIME DEFAULT CURRENT_TIMESTAMP,\n";
        echo "  status VARCHAR(50) DEFAULT 'aprovado',\n";
        echo "  observacoes TEXT,\n";
        echo "  tipo_qr INT,\n";
        echo "  ip_dispositivo VARCHAR(45),\n";
        echo "  user_agent TEXT\n";
        echo ");";
        echo "</pre>";
    }
    
    echo "<h2>5. Teste de registro:</h2>";
    if (isset($_POST['testar'])) {
        $resultado = $controleSala->registrarAcesso(999, 1, "TESTE.999", 'teste', 'Debug teste', 10);
        
        if ($resultado) {
            echo "Registro OK<br>";
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM acessos_aprovados WHERE qrcode_lido = 'TESTE.999'");
            $count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            echo "Registros TESTE.999: " . $count . "<br>";
        } else {
            echo "Registro FALHOU<br>";
        }
    }
    
    echo "<form method='post'>";
    echo "<input type='submit' name='testar' value='Testar Registro'>";
    echo "</form>";
    
} catch (Exception $e) {
    echo "<h2>ERRO:</h2>";
    echo "Mensagem: " . $e->getMessage() . "<br>";
    echo "Arquivo: " . $e->getFile() . "<br>";
    echo "Linha: " . $e->getLine() . "<br>";
}
?>
