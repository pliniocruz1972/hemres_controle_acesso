<?php
require_once 'config.php';

$controleAcesso = new ControleAcesso();

// Log de debug em arquivo
function logDebug($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message\n";
    file_put_contents('debug_log.txt', $logMessage, FILE_APPEND | LOCK_EX);
}

echo "<h1>Monitor de Leitura QR - Debug em Tempo Real</h1>";

// Processar leitura QR se enviada
if (isset($_POST['action']) && $_POST['action'] === 'verificar_qr') {
    $qrcode = $_POST['qrcode'];
    $programaId = $_POST['programa_id'];
    
    logDebug("=== NOVA LEITURA QR ===");
    logDebug("QR Code: $qrcode");
    logDebug("Programa ID: $programaId");
    
    echo "<div style='border: 2px solid #007cba; padding: 10px; margin: 10px 0;'>";
    echo "<h2>🔍 Processando QR: $qrcode</h2>";
    
    try {
        // Passo 1: Validar formato
        echo "<h3>Passo 1: Validação de Formato</h3>";
        $validacao = $controleAcesso->validarFormatoQRCode($qrcode);
        echo "<pre>" . print_r($validacao, true) . "</pre>";
        logDebug("Validação formato: " . print_r($validacao, true));
        
        if (!$validacao['valido']) {
            echo "<div style='color: red;'>❌ Formato inválido</div>";
            logDebug("ERRO: Formato inválido");
            echo "</div>";
            return;
        }
        
        // Passo 2: Verificar acesso
        echo "<h3>Passo 2: Verificação de Acesso</h3>";
        $verificacao = $controleAcesso->verificarAcesso($qrcode, $programaId);
        echo "<pre>" . print_r($verificacao, true) . "</pre>";
        logDebug("Verificação acesso: " . print_r($verificacao, true));
        
        // Passo 3: Tentar registrar
        if ($verificacao['acesso']) {
            echo "<h3>Passo 3: Registro de Acesso</h3>";
            echo "<div style='color: green;'>✅ Acesso aprovado - Registrando...</div>";
            
            logDebug("Tentando registrar acesso...");
            logDebug("inscricao_id: " . $verificacao['inscricao_id']);
            logDebug("programa_id: $programaId");
            logDebug("tipo_qr: " . $verificacao['tipo_qr']);
            
            $registro = $controleAcesso->registrarAcesso(
                $verificacao['inscricao_id'],
                $programaId,
                $qrcode,
                'aprovado',
                'Debug - Teste de registro',
                $verificacao['tipo_qr']
            );
            
            if ($registro) {
                echo "<div style='color: green; font-weight: bold;'>✅ REGISTRO SALVO COM SUCESSO!</div>";
                logDebug("SUCESSO: Registro salvo na tabela acessos_aprovados");
                
                // Verificar se realmente foi salvo
                try {
                    $stmt = $controleAcesso->pdo->prepare("
                        SELECT COUNT(*) as total 
                        FROM acessos_aprovados 
                        WHERE qrcode_lido = ? 
                        AND DATE(data_acesso) = CURDATE()
                    ");
                    $stmt->execute([$qrcode]);
                    $count = $stmt->fetch()['total'];
                    echo "<div>📊 Registros encontrados na tabela: $count</div>";
                    logDebug("Registros encontrados na tabela para este QR hoje: $count");
                } catch (Exception $e) {
                    echo "<div style='color: red;'>❌ Erro ao verificar salvamento: " . $e->getMessage() . "</div>";
                    logDebug("ERRO ao verificar salvamento: " . $e->getMessage());
                }
            } else {
                echo "<div style='color: red; font-weight: bold;'>❌ FALHA AO SALVAR REGISTRO!</div>";
                logDebug("ERRO: Falha ao salvar registro");
            }
        } else {
            echo "<h3>Passo 3: Acesso Negado</h3>";
            echo "<div style='color: red;'>❌ " . $verificacao['motivo'] . "</div>";
            logDebug("ACESSO NEGADO: " . $verificacao['motivo']);
        }
        
    } catch (Exception $e) {
        echo "<div style='color: red;'>❌ Erro geral: " . $e->getMessage() . "</div>";
        logDebug("ERRO GERAL: " . $e->getMessage());
    }
    
    echo "</div>";
    logDebug("=== FIM DA LEITURA ===\n");
}

// Mostrar contadores atuais
echo "<h2>📊 Status Atual da Tabela</h2>";
try {
    $stmt = $controleAcesso->pdo->query("SELECT COUNT(*) as total FROM acessos_aprovados");
    $total = $stmt->fetch()['total'];
    echo "<p><strong>Total de registros:</strong> $total</p>";
    
    $stmt = $controleAcesso->pdo->query("SELECT COUNT(*) as hoje FROM acessos_aprovados WHERE DATE(data_acesso) = CURDATE()");
    $hoje = $stmt->fetch()['hoje'];
    echo "<p><strong>Registros de hoje:</strong> $hoje</p>";
    
    if ($hoje > 0) {
        echo "<h3>Últimos registros de hoje:</h3>";
        $stmt = $controleAcesso->pdo->query("
            SELECT qrcode_lido, data_acesso, status, tipo_qr, observacoes 
            FROM acessos_aprovados 
            WHERE DATE(data_acesso) = CURDATE() 
            ORDER BY data_acesso DESC 
            LIMIT 5
        ");
        echo "<table border='1'>";
        echo "<tr><th>QR Code</th><th>Data/Hora</th><th>Status</th><th>Tipo QR</th><th>Observações</th></tr>";
        while ($row = $stmt->fetch()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['qrcode_lido']) . "</td>";
            echo "<td>" . htmlspecialchars($row['data_acesso']) . "</td>";
            echo "<td>" . htmlspecialchars($row['status']) . "</td>";
            echo "<td>" . htmlspecialchars($row['tipo_qr']) . "</td>";
            echo "<td>" . htmlspecialchars($row['observacoes']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Erro ao consultar tabela: " . $e->getMessage() . "</p>";
}

// Formulário de teste
echo "<h2>🧪 Testar Leitura QR</h2>";
echo "<form method='post'>";
echo "<input type='hidden' name='action' value='verificar_qr'>";
echo "<table>";
echo "<tr><td>QR Code:</td><td><input type='text' name='qrcode' placeholder='10.123456' required style='width: 200px;'></td></tr>";
echo "<tr><td>Programa ID:</td><td><input type='number' name='programa_id' value='1' required style='width: 100px;'></td></tr>";
echo "<tr><td colspan='2'><input type='submit' value='🔍 Processar QR Code' style='padding: 10px; font-size: 16px;'></td></tr>";
echo "</table>";
echo "</form>";

// Mostrar log se existe
echo "<h2>📝 Log de Debug</h2>";
if (file_exists('debug_log.txt')) {
    $logContent = file_get_contents('debug_log.txt');
    $lines = explode("\n", $logContent);
    $lastLines = array_slice($lines, -20); // Últimas 20 linhas
    echo "<pre style='background: #f0f0f0; padding: 10px; max-height: 300px; overflow-y: scroll;'>";
    echo htmlspecialchars(implode("\n", $lastLines));
    echo "</pre>";
    
    echo "<form method='post'>";
    echo "<input type='submit' name='clear_log' value='Limpar Log'>";
    echo "</form>";
    
    if (isset($_POST['clear_log'])) {
        file_put_contents('debug_log.txt', '');
        echo "<script>location.reload();</script>";
    }
} else {
    echo "<p>Nenhum log encontrado ainda.</p>";
}

echo "<hr>";
echo "<h2>🔧 Instruções de Uso:</h2>";
echo "<ol>";
echo "<li><strong>Execute o debug_completo.php primeiro</strong> para verificar se a tabela existe</li>";
echo "<li><strong>Use este arquivo</strong> para testar QR codes específicos</li>";
echo "<li><strong>Monitore o log</strong> para ver exatamente onde está falhando</li>";
echo "<li><strong>Verifique os contadores</strong> para confirmar se os registros estão sendo salvos</li>";
echo "</ol>";
?>
