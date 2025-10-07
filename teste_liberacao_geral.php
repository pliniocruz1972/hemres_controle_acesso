<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Teste de Liberação Geral</h1>";

try {
    require_once 'config.php';
    $controleSala = new ControleSala();
    $pdo = $controleSala->getPdo();
    
    echo "<h2>1. Verificando tabela de configuração:</h2>";
    
    // Verificar se a tabela controle_sala_config existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'controle_sala_config'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Tabela controle_sala_config existe<br>";
        
        // Mostrar configuração atual
        $stmt = $pdo->query("SELECT * FROM controle_sala_config WHERE id = 1");
        $config = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($config) {
            echo "📊 Configuração atual:<br>";
            echo "- Liberação geral: " . ($config['liberacao_geral'] ? 'ATIVA' : 'INATIVA') . "<br>";
            echo "- Usuário responsável: " . ($config['usuario_responsavel'] ?? 'N/A') . "<br>";
            echo "- Última atualização: " . ($config['data_atualizacao'] ?? 'N/A') . "<br>";
        } else {
            echo "❌ Registro de configuração não encontrado. Criando...<br>";
            $stmt = $pdo->prepare("INSERT INTO controle_sala_config (id, liberacao_geral, data_atualizacao) VALUES (1, 0, NOW())");
            $stmt->execute();
            echo "✅ Registro criado com liberação geral INATIVA<br>";
        }
    } else {
        echo "❌ Tabela controle_sala_config NÃO existe! Criando...<br>";
        
        $sql = "
        CREATE TABLE controle_sala_config (
            id INT PRIMARY KEY,
            liberacao_geral TINYINT(1) DEFAULT 0,
            usuario_responsavel VARCHAR(255),
            data_atualizacao DATETIME DEFAULT CURRENT_TIMESTAMP
        )";
        
        $pdo->exec($sql);
        echo "✅ Tabela criada<br>";
        
        // Inserir registro inicial
        $stmt = $pdo->prepare("INSERT INTO controle_sala_config (id, liberacao_geral, data_atualizacao) VALUES (1, 0, NOW())");
        $stmt->execute();
        echo "✅ Configuração inicial criada<br>";
    }
    
    echo "<h2>2. Testando funções de liberação geral:</h2>";
    
    // Testar função isLiberacaoGeralAtiva
    $liberacaoAtual = $controleSala->isLiberacaoGeralAtiva();
    echo "Status atual: " . ($liberacaoAtual ? 'ATIVA' : 'INATIVA') . "<br>";
    
    // Botões de teste
    if (isset($_POST['ativar'])) {
        $resultado = $controleSala->alternarLiberacaoGeral(true, 'Teste Debug');
        echo "Resultado ativação: " . ($resultado ? 'SUCESSO' : 'FALHOU') . "<br>";
        echo "<script>location.reload();</script>";
    }
    
    if (isset($_POST['desativar'])) {
        $resultado = $controleSala->alternarLiberacaoGeral(false, 'Teste Debug');
        echo "Resultado desativação: " . ($resultado ? 'SUCESSO' : 'FALHOU') . "<br>";
        echo "<script>location.reload();</script>";
    }
    
    echo "<form method='post' style='margin: 10px 0;'>";
    if ($liberacaoAtual) {
        echo "<input type='submit' name='desativar' value='DESATIVAR LIBERAÇÃO GERAL' style='background: red; color: white; padding: 10px;'>";
    } else {
        echo "<input type='submit' name='ativar' value='ATIVAR LIBERAÇÃO GERAL' style='background: green; color: white; padding: 10px;'>";
    }
    echo "</form>";
    
    echo "<h2>3. Teste de QR Code com liberação geral:</h2>";
    
    if (isset($_POST['qr_teste'])) {
        $qr = $_POST['qr_teste'];
        $programa = $_POST['programa_teste'];
        
        echo "<h3>Testando QR: $qr</h3>";
        
        // Simular a lógica do index.php
        $liberacaoGeral = $controleSala->isLiberacaoGeralAtiva();
        
        if ($liberacaoGeral) {
            echo "✅ Liberação geral ATIVA - Processando QR...<br>";
            
            $validacao = $controleSala->validarFormatoQRCode($qr);
            echo "Validação formato: " . ($validacao['valido'] ? 'OK' : 'FALHOU') . "<br>";
            echo "Tipo detectado: " . ($validacao['tipo'] ?? 'N/A') . "<br>";
            
            if ($validacao['valido'] && in_array($validacao['tipo'], [10, 20])) {
                echo "✅ Tipo aceito para liberação geral<br>";
                
                // Testar registro
                $codigoInscricao = ($validacao['tipo'] == 10) ? $validacao['codigo_inscricao'] : $validacao['participante_id'];
                
                $registro = $controleSala->registrarAcesso(
                    $codigoInscricao,
                    $programa,
                    $qr,
                    'liberado_geral',
                    'Teste liberação geral - Tipo: ' . $validacao['tipo']
                );
                
                echo "Registro: " . ($registro ? 'SUCESSO' : 'FALHOU') . "<br>";
            } else {
                echo "❌ Tipo não aceito ou QR inválido<br>";
            }
        } else {
            echo "❌ Liberação geral INATIVA<br>";
        }
    }
    
    echo "<form method='post'>";
    echo "QR Code: <input type='text' name='qr_teste' placeholder='10.123456 ou 20.789' value='" . ($_POST['qr_teste'] ?? '') . "'><br>";
    echo "Programa ID: <input type='number' name='programa_teste' value='" . ($_POST['programa_teste'] ?? '1') . "'><br>";
    echo "<input type='submit' value='Testar QR com Liberação Geral'>";
    echo "</form>";
    
    echo "<h2>4. Últimos acessos registrados:</h2>";
    $stmt = $pdo->query("
        SELECT codigo_inscricao, qrcode_lido, data_acesso, status, observacoes 
        FROM acessos_aprovados 
        ORDER BY data_acesso DESC 
        LIMIT 5
    ");
    
    if ($stmt->rowCount() > 0) {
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
        echo "Nenhum acesso registrado ainda.";
    }
    
} catch (Exception $e) {
    echo "<h2>❌ ERRO:</h2>";
    echo "Mensagem: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "Arquivo: " . htmlspecialchars($e->getFile()) . "<br>";
    echo "Linha: " . $e->getLine() . "<br>";
}

echo "<hr>";
echo "<h2>📋 Como usar:</h2>";
echo "<ol>";
echo "<li>Primeiro ative a liberação geral usando o botão acima</li>";
echo "<li>Depois teste QR codes tipo 10 e 20</li>";
echo "<li>Verifique se são registrados na tabela acessos_aprovados</li>";
echo "<li>No sistema principal, qualquer QR tipo 10 ou 20 será aceito quando liberação geral estiver ativa</li>";
echo "</ol>";
?>
