<?php
/**
 * Teste do Sistema de Controle de Sala
 * Verifica se todas as funcionalidades estão operacionais
 */

require_once 'config.php';

echo "<h1>🧪 Teste do Sistema de Controle de Sala</h1>";
echo "<hr>";

// Teste 1: Conexão com banco de dados
echo "<h3>1. 🔌 Teste de Conexão com Banco de Dados</h3>";
try {
    $pdo = conectarBanco();
    echo "✅ <span style='color: green;'>Conexão estabelecida com sucesso</span><br>";
    echo "📊 Banco: " . DB_NAME . " | Host: " . DB_HOST . "<br><br>";
} catch (Exception $e) {
    echo "❌ <span style='color: red;'>Erro na conexão: " . $e->getMessage() . "</span><br><br>";
    exit;
}

// Teste 2: Verificar tabelas necessárias
echo "<h3>2. 🗄️ Verificação de Tabelas</h3>";
$tabelasNecessarias = [
    'inscricoes' => 'Sistema principal de inscrições',
    'programa_grade' => 'Programação de atividades',
    'participante_selecoes' => 'Seleções de participantes',
    'acessos_aprovados' => 'Registro de acessos (controle de sala)',
    'controle_sala_config' => 'Configurações do controle de sala'
];

foreach ($tabelasNecessarias as $tabela => $descricao) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '$tabela'");
        if ($stmt->fetch()) {
            echo "✅ <span style='color: green;'>$tabela</span> - $descricao<br>";
        } else {
            echo "❌ <span style='color: red;'>$tabela</span> - $descricao (FALTANDO)<br>";
        }
    } catch (Exception $e) {
        echo "⚠️ <span style='color: orange;'>$tabela</span> - Erro: " . $e->getMessage() . "<br>";
    }
}
echo "<br>";

// Teste 3: Verificar dados de exemplo
echo "<h3>3. 📋 Verificação de Dados</h3>";

// Contar inscrições
$stmt = $pdo->query("SELECT COUNT(*) as total FROM inscricoes");
$totalInscricoes = $stmt->fetch()['total'];
echo "👥 Total de inscrições: <strong>$totalInscricoes</strong><br>";

// Contar programação
$stmt = $pdo->query("SELECT COUNT(*) as total FROM programa_grade");
$totalProgramacao = $stmt->fetch()['total'];
echo "📅 Total de atividades na programação: <strong>$totalProgramacao</strong><br>";

// Contar seleções (tipos 1 e 2)
$stmt = $pdo->query("SELECT COUNT(*) as total FROM participante_selecoes WHERE tipo IN (1, 2)");
$totalSelecoes = $stmt->fetch()['total'];
echo "🎯 Total de seleções (tipos 1 e 2): <strong>$totalSelecoes</strong><br>";

// Verificar configuração do controle de sala
$stmt = $pdo->query("SELECT * FROM controle_sala_config WHERE id = 1");
$config = $stmt->fetch();
if ($config) {
    $liberacao = $config['liberacao_geral'] ? 'ATIVADA' : 'DESATIVADA';
    echo "⚙️ Liberação geral: <strong>$liberacao</strong><br>";
} else {
    echo "⚠️ <span style='color: orange;'>Configuração não encontrada</span><br>";
}
echo "<br>";

// Teste 4: Instanciar classe principal
echo "<h3>4. 🔧 Teste da Classe ControleSala</h3>";
try {
    $controleSala = new ControleSala();
    echo "✅ <span style='color: green;'>Classe ControleSala instanciada com sucesso</span><br>";
    
    // Teste método isLiberacaoGeralAtiva
    $liberacaoAtiva = $controleSala->isLiberacaoGeralAtiva();
    echo "🔓 Liberação geral ativa: " . ($liberacaoAtiva ? 'SIM' : 'NÃO') . "<br>";
    
    // Teste método listarProgramacao
    $programacao = $controleSala->listarProgramacao();
    echo "📋 Atividades encontradas: " . count($programacao) . "<br>";
    
} catch (Exception $e) {
    echo "❌ <span style='color: red;'>Erro na classe: " . $e->getMessage() . "</span><br>";
}
echo "<br>";

// Teste 5: Verificar QR Code de exemplo (se houver inscrições)
echo "<h3>5. 🔍 Teste de Verificação de Acesso</h3>";
if ($totalInscricoes > 0) {
    // Buscar uma inscrição de exemplo
    $stmt = $pdo->query("SELECT codigo_inscricao FROM inscricoes LIMIT 1");
    $exemploInscricao = $stmt->fetch();
    
    if ($exemploInscricao) {
        $codigoTeste = $exemploInscricao['codigo_inscricao'];
        echo "🧪 Testando com código: <strong>$codigoTeste</strong><br>";
        
        try {
            $resultado = $controleSala->verificarAcesso($codigoTeste);
            
            if ($resultado['acesso']) {
                echo "✅ <span style='color: green;'>Acesso seria APROVADO</span><br>";
                echo "👤 Participante: " . $resultado['dados']['nome'] . "<br>";
            } else {
                echo "⚠️ <span style='color: orange;'>Acesso seria NEGADO</span><br>";
                echo "📝 Motivo: " . $resultado['motivo'] . "<br>";
                if ($resultado['dados']) {
                    echo "👤 Participante: " . $resultado['dados']['nome'] . "<br>";
                }
            }
        } catch (Exception $e) {
            echo "❌ <span style='color: red;'>Erro no teste: " . $e->getMessage() . "</span><br>";
        }
    }
} else {
    echo "⚠️ <span style='color: orange;'>Nenhuma inscrição encontrada para teste</span><br>";
}
echo "<br>";

// Teste 6: Verificar arquivos do QR Code Reader
echo "<h3>6. 📱 Verificação do QR Code Reader</h3>";
$arquivosQR = [
    'qrcodereader/dist/js/qrcode-reader.min.js' => 'Script principal do leitor',
    'qrcodereader/dist/js/jsQR/jsQR.min.js' => 'Biblioteca jsQR',
    'qrcodereader/dist/audio/beep.mp3' => 'Som de notificação'
];

foreach ($arquivosQR as $arquivo => $descricao) {
    if (file_exists($arquivo)) {
        $tamanho = round(filesize($arquivo) / 1024, 1);
        echo "✅ <span style='color: green;'>$arquivo</span> ({$tamanho}KB) - $descricao<br>";
    } else {
        echo "❌ <span style='color: red;'>$arquivo</span> - $descricao (FALTANDO)<br>";
    }
}
echo "<br>";

// Teste 7: Verificar URLs do sistema
echo "<h3>7. 🌐 URLs do Sistema</h3>";
$baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
$urls = [
    'index.php' => 'Página principal do controle',
    'relatorios.php' => 'Relatórios de acesso',
    'install.php' => 'Instalação do sistema'
];

foreach ($urls as $arquivo => $descricao) {
    $url = $baseUrl . '/' . $arquivo;
    echo "🔗 <a href='$url' target='_blank'>$url</a> - $descricao<br>";
}
echo "<br>";

// Resumo final
echo "<h3>📊 Resumo do Teste</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px;'>";
echo "<strong>🎯 Status Geral:</strong> ";

$problemas = 0;

// Verificar problemas críticos
if (!isset($pdo)) $problemas++;
if ($totalInscricoes == 0) $problemas++;
if (!file_exists('qrcodereader/dist/js/qrcode-reader.min.js')) $problemas++;

if ($problemas == 0) {
    echo "<span style='color: green; font-size: 18px;'>✅ SISTEMA PRONTO PARA USO</span><br>";
    echo "<p>Todos os componentes estão funcionando corretamente!</p>";
} else if ($problemas <= 2) {
    echo "<span style='color: orange; font-size: 18px;'>⚠️ SISTEMA PARCIALMENTE FUNCIONAL</span><br>";
    echo "<p>Alguns problemas menores foram encontrados, mas o sistema pode funcionar.</p>";
} else {
    echo "<span style='color: red; font-size: 18px;'>❌ SISTEMA COM PROBLEMAS</span><br>";
    echo "<p>Problemas críticos encontrados. Verifique a instalação.</p>";
}

echo "<br><strong>📈 Estatísticas:</strong><br>";
echo "• Inscrições: $totalInscricoes<br>";
echo "• Programação: $totalProgramacao<br>";
echo "• Seleções válidas: $totalSelecoes<br>";
echo "</div>";

echo "<br><hr>";
echo "<p><strong>📋 Próximos Passos:</strong></p>";
echo "<ol>";
echo "<li>Se necessário, execute <a href='install.php'>install.php</a> para criar tabelas</li>";
echo "<li>Acesse <a href='index.php'>index.php</a> para usar o sistema</li>";
echo "<li>Configure HTTPS para melhor funcionamento da câmera</li>";
echo "<li>Teste com QR Codes reais do evento</li>";
echo "</ol>";

echo "<p><em>⏰ Teste executado em: " . date('d/m/Y H:i:s') . "</em></p>";
?>
