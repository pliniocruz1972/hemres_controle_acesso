<?php
// Ativar exibição de erros para debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once 'config.php';
    $controleAcesso = new ControleAcesso();
} catch (Exception $e) {
    die("Erro ao carregar config.php: " . $e->getMessage());
}

echo "<h1>Debug - Teste de Registro de Acesso</h1>";

// Verificar se a tabela existe
echo "<h2>1. Verificar se a tabela acessos_aprovados existe:</h2>";
try {
    // Verificar se a propriedade pdo existe
    if (!isset($controleAcesso->pdo) || !$controleAcesso->pdo) {
        throw new Exception("Conexão PDO não disponível");
    }
    
    $stmt = $controleAcesso->pdo->query("SHOW TABLES LIKE 'acessos_aprovados'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Tabela 'acessos_aprovados' existe<br>";
        
        // Mostrar estrutura
        echo "<h3>Estrutura da tabela:</h3>";
        $stmt = $controleAcesso->pdo->query("DESCRIBE acessos_aprovados");
        echo "<table border='1'><tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td><td>{$row['Default']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "❌ Tabela 'acessos_aprovados' NÃO existe!<br>";
        echo "<strong>PROBLEMA ENCONTRADO:</strong> A tabela precisa ser criada.<br>";
        
        // Script para criar a tabela
        echo "<h3>Script para criar a tabela:</h3>";
        echo "<textarea style='width:100%; height:200px;'>
CREATE TABLE acessos_aprovados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inscricao_id INT,
    programa_grade_id INT,
    qrcode_lido VARCHAR(255),
    data_acesso DATETIME DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(50) DEFAULT 'aprovado',
    observacoes TEXT,
    tipo_qr INT,
    ip_dispositivo VARCHAR(45),
    user_agent TEXT
);
        </textarea>";
    }
} catch (Exception $e) {
    echo "❌ Erro ao verificar tabela: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}

// Verificar conexão com banco
echo "<h2>2. Testar conexão com banco de dados:</h2>";
try {
    $stmt = $controleAcesso->pdo->query("SELECT DATABASE() as db_name, NOW() as current_time");
    $info = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "✅ Conexão OK<br>";
    echo "📊 Banco: " . htmlspecialchars($info['db_name']) . "<br>";
    echo "🕒 Hora do servidor: " . htmlspecialchars($info['current_time']) . "<br>";
} catch (Exception $e) {
    echo "❌ Erro de conexão: " . $e->getMessage() . "<br>";
}

// Contar registros atuais
echo "<h2>3. Verificar registros existentes:</h2>";
try {
    $stmt = $controleAcesso->pdo->query("SELECT COUNT(*) as total FROM acessos_aprovados");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "📊 Total de registros na tabela: <strong>$count</strong><br>";
    
    if ($count > 0) {
        echo "<h3>Últimos 5 registros:</h3>";
        $stmt = $controleAcesso->pdo->query("SELECT * FROM acessos_aprovados ORDER BY data_acesso DESC LIMIT 5");
        echo "<table border='1'>";
        $first = true;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($first) {
                echo "<tr>";
                foreach (array_keys($row) as $key) {
                    echo "<th>" . htmlspecialchars($key) . "</th>";
                }
                echo "</tr>";
                $first = false;
            }
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "❌ Erro ao contar registros: " . $e->getMessage() . "<br>";
}

// Teste de inserção manual
echo "<h2>4. Teste de inserção manual:</h2>";
if (isset($_POST['testar_insercao'])) {
    try {
        $resultado = $controleAcesso->registrarAcesso(
            999, // ID teste
            1,   // Programa teste
            "TESTE.123456",
            'teste',
            'Teste de inserção manual',
            10
        );
        
        if ($resultado) {
            echo "✅ Inserção manual funcionou!<br>";
            
            // Verificar se foi inserido
            $stmt = $controleAcesso->pdo->query("SELECT COUNT(*) as total FROM acessos_aprovados WHERE observacoes LIKE '%Teste de inserção manual%'");
            $count = $stmt->fetch()['total'];
            echo "📊 Registros de teste encontrados: $count<br>";
        } else {
            echo "❌ Falha na inserção manual<br>";
        }
    } catch (Exception $e) {
        echo "❌ Erro na inserção: " . $e->getMessage();
    }
}

echo "<form method='post'>";
echo "<input type='submit' name='testar_insercao' value='Testar Inserção Manual'>";
echo "</form>";

// Verificar logs de erro
echo "<h2>5. Verificar se há erros PHP:</h2>";
if (function_exists('error_get_last')) {
    $lastError = error_get_last();
    if ($lastError) {
        echo "⚠️ Último erro PHP: " . htmlspecialchars($lastError['message']) . "<br>";
        echo "📁 Arquivo: " . $lastError['file'] . " (linha " . $lastError['line'] . ")<br>";
    } else {
        echo "✅ Nenhum erro PHP recente<br>";
    }
}

// Testar função verificarAcesso
echo "<h2>6. Testar função verificarAcesso:</h2>";
if (isset($_POST['qr_teste'])) {
    $qr = $_POST['qr_teste'];
    $programa = $_POST['programa_teste'];
    
    echo "<h3>Testando QR: $qr com Programa: $programa</h3>";
    
    try {
        $resultado = $controleAcesso->verificarAcesso($qr, $programa);
        echo "<h4>Resultado da verificação:</h4>";
        echo "<pre>" . print_r($resultado, true) . "</pre>";
        
        if ($resultado['acesso']) {
            echo "<h4>✅ Acesso aprovado - Tentando registrar...</h4>";
            $registro = $controleAcesso->registrarAcesso(
                $resultado['inscricao_id'],
                $programa,
                $qr,
                'aprovado',
                'Teste via debug',
                $resultado['tipo_qr']
            );
            
            if ($registro) {
                echo "✅ Registro salvo com sucesso!<br>";
            } else {
                echo "❌ Falha ao salvar registro<br>";
            }
        } else {
            echo "<h4>❌ Acesso negado: " . $resultado['motivo'] . "</h4>";
        }
    } catch (Exception $e) {
        echo "❌ Erro no teste: " . $e->getMessage();
    }
}

echo "<form method='post'>";
echo "QR Code: <input type='text' name='qr_teste' placeholder='10.123456' value='" . ($_POST['qr_teste'] ?? '') . "'><br>";
echo "Programa ID: <input type='text' name='programa_teste' placeholder='1' value='" . ($_POST['programa_teste'] ?? '1') . "'><br>";
echo "<input type='submit' value='Testar Verificação + Registro'>";
echo "</form>";

echo "<hr>";
echo "<p><strong>Instruções:</strong></p>";
echo "<ol>";
echo "<li>Verifique se a tabela existe (seção 1)</li>";
echo "<li>Se não existir, execute o script CREATE TABLE no seu banco</li>";
echo "<li>Teste a inserção manual (seção 4)</li>";
echo "<li>Teste com um QR real (seção 6)</li>";
echo "</ol>";
?>
