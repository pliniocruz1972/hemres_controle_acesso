<?php
/**
 * Debug específico para QR Code tipo 10
 */

require_once 'config.php';

$controleSala = new ControleSala();

echo "<!DOCTYPE html>
<html lang='pt-BR'>
<head>
    <meta charset='UTF-8'>
    <title>Debug QR Code Tipo 10</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
</head>
<body>
<div class='container mt-4'>
    <h1>Debug QR Code Tipo 10</h1>
    
    <div class='row'>
        <div class='col-12'>
            <div class='card'>
                <div class='card-header'>
                    <h5>Teste de QR Codes</h5>
                </div>
                <div class='card-body'>
                    <form method='POST'>
                        <div class='mb-3'>
                            <label class='form-label'>QR Code para testar:</label>
                            <input type='text' name='qrcode' class='form-control' 
                                   value='" . ($_POST['qrcode'] ?? '10.') . "' 
                                   placeholder='Ex: 10.ABC123456'>
                        </div>
                        <button type='submit' class='btn btn-primary'>Testar</button>
                    </form>";

if ($_POST && isset($_POST['qrcode'])) {
    $qrcode = trim($_POST['qrcode']);
    
    echo "<hr><h6>Resultado do teste para: <code>{$qrcode}</code></h6>";
    
    // Teste da validação do formato
    echo "<div class='alert alert-info'><h6>1. Teste de Validação de Formato</h6>";
    $validacao = $controleSala->validarFormatoQRCode($qrcode);
    echo "<pre>" . print_r($validacao, true) . "</pre></div>";
    
    // Se o formato for válido, testar o acesso
    if ($validacao['valido']) {
        echo "<div class='alert alert-success'><h6>2. Teste de Verificação de Acesso</h6>";
        $verificacao = $controleSala->verificarAcesso($qrcode);
        echo "<pre>" . print_r($verificacao, true) . "</pre></div>";
    } else {
        echo "<div class='alert alert-danger'><h6>2. Formato inválido - não testando acesso</h6></div>";
    }
    
    // Verificar se há inscrições de exemplo
    echo "<div class='alert alert-warning'><h6>3. Códigos de Inscrição Disponíveis (primeiros 10)</h6>";
    try {
        $pdo = conectarBanco();
        $stmt = $pdo->prepare("SELECT id, codigo_inscricao, nome FROM inscricoes LIMIT 10");
        $stmt->execute();
        $inscricoes = $stmt->fetchAll();
        
        if (!empty($inscricoes)) {
            echo "<table class='table table-sm'>";
            echo "<tr><th>ID</th><th>Código</th><th>Nome</th><th>QR Teste</th></tr>";
            foreach ($inscricoes as $insc) {
                $qrTeste = "10." . $insc['codigo_inscricao'];
                echo "<tr>";
                echo "<td>{$insc['id']}</td>";
                echo "<td>{$insc['codigo_inscricao']}</td>";
                echo "<td>" . htmlspecialchars($insc['nome']) . "</td>";
                echo "<td><a href='?qrcode=" . urlencode($qrTeste) . "' class='btn btn-sm btn-outline-primary'>{$qrTeste}</a></td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "Nenhuma inscrição encontrada.";
        }
    } catch (Exception $e) {
        echo "Erro: " . $e->getMessage();
    }
    echo "</div>";
}

echo "                </div>
            </div>
        </div>
    </div>
    
    <div class='row mt-4'>
        <div class='col-12'>
            <div class='card'>
                <div class='card-header'>
                    <h5>Estrutura das Tabelas</h5>
                </div>
                <div class='card-body'>
                    <div class='row'>
                        <div class='col-md-6'>
                            <h6>participante_selecoes</h6>
                            <pre>";

try {
    $pdo = conectarBanco();
    $stmt = $pdo->prepare("DESCRIBE participante_selecoes");
    $stmt->execute();
    $colunas = $stmt->fetchAll();
    
    foreach ($colunas as $coluna) {
        echo "{$coluna['Field']} ({$coluna['Type']})\n";
    }
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

echo "</pre>
                        </div>
                        <div class='col-md-6'>
                            <h6>acessos_aprovados</h6>
                            <pre>";

try {
    $stmt = $pdo->prepare("DESCRIBE acessos_aprovados");
    $stmt->execute();
    $colunas = $stmt->fetchAll();
    
    foreach ($colunas as $coluna) {
        echo "{$coluna['Field']} ({$coluna['Type']})\n";
    }
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

echo "</pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class='mt-4 text-center'>
        <a href='index.php' class='btn btn-primary'>Voltar ao Sistema</a>
        <a href='debug_tabelas.php' class='btn btn-secondary'>Debug Completo</a>
    </div>
</div>
</body>
</html>";
?>
