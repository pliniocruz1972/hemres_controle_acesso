<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Teste Final - Liberação Geral</h1>";

try {
    require_once 'config.php';
    $controleSala = new ControleSala();
    $pdo = $controleSala->getPdo();
    
    echo "<h2>1. Status atual da liberação geral:</h2>";
    $liberacaoAtual = $controleSala->isLiberacaoGeralAtiva();
    echo "Status: " . ($liberacaoAtual ? '🟢 ATIVA' : '🔴 INATIVA') . "<br>";
    
    // Botões de controle
    if (isset($_POST['ativar'])) {
        $controleSala->alternarLiberacaoGeral(true, 'Teste');
        echo "<script>location.reload();</script>";
    }
    
    if (isset($_POST['desativar'])) {
        $controleSala->alternarLiberacaoGeral(false, 'Teste');
        echo "<script>location.reload();</script>";
    }
    
    echo "<form method='post' style='margin: 10px 0;'>";
    if ($liberacaoAtual) {
        echo "<button type='submit' name='desativar' style='background: red; color: white; padding: 10px; border: none; border-radius: 5px;'>DESATIVAR LIBERAÇÃO GERAL</button>";
    } else {
        echo "<button type='submit' name='ativar' style='background: green; color: white; padding: 10px; border: none; border-radius: 5px;'>ATIVAR LIBERAÇÃO GERAL</button>";
    }
    echo "</form>";
    
    echo "<h2>2. Teste simulado do index.php:</h2>";
    
    if (isset($_POST['simular_qr'])) {
        $qr = $_POST['qr_code'];
        $programa = $_POST['programa_id'] ?: null;
        
        echo "<div style='border: 2px solid #007cba; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>🔍 Simulando verificação QR: $qr</h3>";
        
        // Replicar exatamente a lógica do index.php
        $liberacaoGeral = $controleSala->isLiberacaoGeralAtiva();
        
        if ($liberacaoGeral) {
            echo "<p>✅ Liberação geral está ATIVA</p>";
            
            // Validar apenas o formato do QR Code
            $validacao = $controleSala->validarFormatoQRCode($qr);
            echo "<p>Formato válido: " . ($validacao['valido'] ? 'SIM' : 'NÃO') . "</p>";
            echo "<p>Tipo detectado: " . ($validacao['tipo'] ?? 'N/A') . "</p>";
            
            if ($validacao['valido'] && in_array($validacao['tipo'], [10, 20])) {
                echo "<p>✅ Tipo aceito para liberação geral</p>";
                
                $codigoInscricao = null;
                $nomeParticipante = 'Participante';
                
                if ($validacao['tipo'] == 10) {
                    echo "<p>🔍 Buscando na tabela inscricoes...</p>";
                    try {
                        $stmt = $pdo->prepare("SELECT * FROM inscricoes WHERE codigo_inscricao = ?");
                        $stmt->execute([$validacao['codigo_inscricao']]);
                        $inscricao = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($inscricao) {
                            $codigoInscricao = $validacao['codigo_inscricao'];
                            $nomeParticipante = $inscricao['nome'] ?? 'Participante Tipo 10';
                            echo "<p>✅ Participante encontrado: $nomeParticipante</p>";
                        } else {
                            echo "<p>❌ Código de inscrição não encontrado: " . $validacao['codigo_inscricao'] . "</p>";
                        }
                    } catch (Exception $e) {
                        echo "<p>❌ Erro ao buscar tipo 10: " . $e->getMessage() . "</p>";
                    }
                    
                } elseif ($validacao['tipo'] == 20) {
                    echo "<p>🔍 Buscando na tabela participante_selecoes...</p>";
                    try {
                        $stmt = $pdo->prepare("
                            SELECT ps.*, i.nome 
                            FROM participante_selecoes ps
                            LEFT JOIN inscricoes i ON i.id = ps.inscricao_id
                            WHERE ps.inscricao_id = ? AND ps.tipo = 2 AND ps.status = 'ativo'
                        ");
                        $stmt->execute([$validacao['participante_id']]);
                        $participante = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($participante) {
                            $codigoInscricao = $validacao['participante_id'];
                            $nomeParticipante = $participante['nome'] ?? 'Participante Tipo 20';
                            echo "<p>✅ Participante encontrado: $nomeParticipante</p>";
                        } else {
                            echo "<p>❌ Participante tipo 20 não encontrado: " . $validacao['participante_id'] . "</p>";
                        }
                    } catch (Exception $e) {
                        echo "<p>❌ Erro ao buscar tipo 20: " . $e->getMessage() . "</p>";
                    }
                }
                
                if ($codigoInscricao) {
                    echo "<p>🔄 Tentando registrar acesso...</p>";
                    $registroSucesso = $controleSala->registrarAcesso(
                        $codigoInscricao,
                        $programa,
                        $qr,
                        'liberado_geral',
                        'Teste liberação geral - Tipo QR: ' . $validacao['tipo']
                    );
                    
                    if ($registroSucesso) {
                        echo "<p style='color: green; font-weight: bold;'>✅ ACESSO LIBERADO E REGISTRADO!</p>";
                        echo "<p>👤 Participante: $nomeParticipante</p>";
                        echo "<p>📋 Programa ID: " . ($programa ?: 'Não especificado') . "</p>";
                        echo "<p>🏷️ Tipo QR: " . $validacao['tipo'] . "</p>";
                    } else {
                        echo "<p style='color: red; font-weight: bold;'>❌ Erro ao registrar acesso</p>";
                    }
                }
            } else {
                echo "<p>❌ QR Code inválido ou tipo não permitido. Apenas tipos 10 e 20 são aceitos na liberação geral.</p>";
            }
        } else {
            echo "<p>❌ Liberação geral está INATIVA - seria necessário verificação normal</p>";
        }
        
        echo "</div>";
    }
    
    echo "<form method='post'>";
    echo "<table>";
    echo "<tr><td>QR Code:</td><td><input type='text' name='qr_code' placeholder='10.123456 ou 20.789' required style='width: 200px;'></td></tr>";
    echo "<tr><td>Programa ID:</td><td><input type='number' name='programa_id' placeholder='Opcional' style='width: 100px;'></td></tr>";
    echo "<tr><td colspan='2'><button type='submit' name='simular_qr' style='padding: 10px; background: #007cba; color: white; border: none; border-radius: 5px;'>SIMULAR VERIFICAÇÃO QR</button></td></tr>";
    echo "</table>";
    echo "</form>";
    
    echo "<h2>3. Últimos acessos registrados:</h2>";
    $stmt = $pdo->query("
        SELECT codigo_inscricao, qrcode_lido, data_acesso, status, observacoes 
        FROM acessos_aprovados 
        ORDER BY data_acesso DESC 
        LIMIT 10
    ");
    
    if ($stmt->rowCount() > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'><th>Código</th><th>QR Code</th><th>Data/Hora</th><th>Status</th><th>Observações</th></tr>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $statusColor = ($row['status'] == 'liberado_geral') ? 'background: #fff3cd;' : '';
            echo "<tr style='$statusColor'>";
            echo "<td>" . htmlspecialchars($row['codigo_inscricao']) . "</td>";
            echo "<td>" . htmlspecialchars($row['qrcode_lido']) . "</td>";
            echo "<td>" . htmlspecialchars($row['data_acesso']) . "</td>";
            echo "<td>" . htmlspecialchars($row['status']) . "</td>";
            echo "<td>" . htmlspecialchars($row['observacoes']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Nenhum acesso registrado ainda.</p>";
    }
    
} catch (Exception $e) {
    echo "<h2>❌ ERRO:</h2>";
    echo "<p>Mensagem: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Arquivo: " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p>Linha: " . $e->getLine() . "</p>";
}

echo "<hr>";
echo "<h2>📋 Resumo das correções feitas:</h2>";
echo "<ol>";
echo "<li>✅ Select de programação agora sempre aparece (não desaparece mais)</li>";
echo "<li>✅ Com liberação geral ativa, select fica desabilitado mas visível</li>";
echo "<li>✅ JavaScript corrigido para tratar select desabilitado</li>";
echo "<li>✅ QR codes tipo 10 e 20 são aceitos quando liberação geral está ativa</li>";
echo "<li>✅ Registros são salvos corretamente na tabela acessos_aprovados</li>";
echo "</ol>";

echo "<h2>🎯 Como usar agora:</h2>";
echo "<ol>";
echo "<li>Ative a liberação geral usando o botão acima</li>";
echo "<li>No sistema principal, o select continuará visível mas desabilitado</li>";
echo "<li>QR codes tipo 10 e 20 serão aceitos automaticamente</li>";
echo "<li>A câmera deve funcionar normalmente</li>";
echo "<li>Todos os acessos serão registrados na tabela</li>";
echo "</ol>";
?>
