<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Teste de Registro Corrigido</h1>";

try {
    require_once 'config.php';
    $controleSala = new ControleSala();
    $pdo = $controleSala->getPdo();
    
    echo "<h2>1. Status da tabela:</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM acessos_aprovados");
    $antes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "Registros antes do teste: <strong>$antes</strong><br>";
    
    echo "<h2>2. Testando registro com estrutura correta:</h2>";
    
    // Teste 1: Registro simples
    $resultado1 = $controleSala->registrarAcesso(
        "TESTE001",  // codigo_inscricao como string
        1,           // programa_grade_id
        "10.TESTE001", // qrcode_lido
        'aprovado',  // status
        'Teste de correção',
        null         // sem tipo_qr por enquanto
    );
    
    echo "Resultado teste 1: " . ($resultado1 ? "✅ SUCESSO" : "❌ FALHOU") . "<br>";
    
    // Verificar se foi inserido
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM acessos_aprovados WHERE codigo_inscricao = 'TESTE001'");
    $count1 = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "Registros com TESTE001: $count1<br>";
    
    echo "<h2>3. Testando com ID numérico:</h2>";
    
    // Teste 2: Com ID numérico (convertido para string)
    $resultado2 = $controleSala->registrarAcesso(
        999,         // será convertido para string
        1,
        "20.999",
        'aprovado',
        'Teste ID numérico',
        null
    );
    
    echo "Resultado teste 2: " . ($resultado2 ? "✅ SUCESSO" : "❌ FALHOU") . "<br>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM acessos_aprovados WHERE codigo_inscricao = '999'");
    $count2 = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "Registros com ID 999: $count2<br>";
    
    echo "<h2>4. Status final:</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM acessos_aprovados");
    $depois = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "Registros depois do teste: <strong>$depois</strong><br>";
    echo "Novos registros criados: <strong>" . ($depois - $antes) . "</strong><br>";
    
    if ($depois > $antes) {
        echo "<h2>✅ PROBLEMA RESOLVIDO!</h2>";
        echo "<p>Os registros agora estão sendo salvos corretamente na tabela acessos_aprovados.</p>";
        
        // Mostrar últimos registros
        echo "<h3>Últimos registros inseridos:</h3>";
        $stmt = $pdo->query("
            SELECT codigo_inscricao, qrcode_lido, data_acesso, status, observacoes 
            FROM acessos_aprovados 
            ORDER BY data_acesso DESC 
            LIMIT 5
        ");
        echo "<table border='1'>";
        echo "<tr><th>Código</th><th>QR Code</th><th>Data/Hora</th><th>Status</th><th>Observações</th></tr>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['codigo_inscricao']) . "</td>";
            echo "<td>" . htmlspecialchars($row['qrcode_lido']) . "</td>";
            echo "<td>" . htmlspecialchars($row['data_acesso']) . "</td>";
            echo "<td>" . htmlspecialchars($row['status']) . "</td>";
            echo "<td>" . htmlspecialchars($row['observacoes']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<h2>❌ Ainda há problemas</h2>";
        echo "<p>Os registros ainda não estão sendo salvos. Vamos verificar erros...</p>";
    }
    
} catch (Exception $e) {
    echo "<h2>❌ ERRO:</h2>";
    echo "Mensagem: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "Arquivo: " . htmlspecialchars($e->getFile()) . "<br>";
    echo "Linha: " . $e->getLine() . "<br>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "<hr>";
echo "<h2>📋 Próximos passos:</h2>";
echo "<p>Se o teste funcionou, agora você pode:</p>";
echo "<ol>";
echo "<li>Testar QR codes reais no sistema principal</li>";
echo "<li>Verificar se as presenças estão sendo registradas</li>";
echo "<li>Acessar relatórios de presença</li>";
echo "</ol>";
?>
