<?php
/**
 * Debug - Verificar estrutura das tabelas
 */

require_once 'config.php';

$controleSala = new ControleSala();

echo "<!DOCTYPE html>
<html lang='pt-BR'>
<head>
    <meta charset='UTF-8'>
    <title>Debug - Estrutura das Tabelas</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
</head>
<body>
<div class='container mt-4'>
    <h1>Debug - Estrutura das Tabelas</h1>
    
    <div class='row'>
        <div class='col-md-6'>
            <div class='card'>
                <div class='card-header'>
                    <h5>Estrutura da tabela 'participante_selecoes'</h5>
                </div>
                <div class='card-body'>
                    <pre>";

try {
    $pdo = conectarBanco();
    
    // Verificar estrutura da tabela participante_selecoes
    $stmt = $pdo->prepare("DESCRIBE participante_selecoes");
    $stmt->execute();
    $colunas = $stmt->fetchAll();
    
    echo "Colunas da tabela 'participante_selecoes':\n";
    foreach ($colunas as $coluna) {
        echo "- {$coluna['Field']} ({$coluna['Type']})\n";
    }
    
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

echo "</pre>
                </div>
            </div>
        </div>
        
        <div class='col-md-6'>
            <div class='card'>
                <div class='card-header'>
                    <h5>Estrutura da tabela 'inscricoes'</h5>
                </div>
                <div class='card-body'>
                    <pre>";

try {
    // Verificar estrutura da tabela inscricoes
    $stmt = $pdo->prepare("DESCRIBE inscricoes");
    $stmt->execute();
    $colunas = $stmt->fetchAll();
    
    echo "Colunas da tabela 'inscricoes':\n";
    foreach ($colunas as $coluna) {
        echo "- {$coluna['Field']} ({$coluna['Type']})\n";
    }
    
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

echo "</pre>
                </div>
            </div>
        </div>
    </div>
    
    <div class='row mt-4'>
        <div class='col-12'>
            <div class='card'>
                <div class='card-header'>
                    <h5>Exemplo de dados da tabela 'participante_selecoes' (5 primeiros registros)</h5>
                </div>
                <div class='card-body'>
                    <div class='table-responsive'>
                        <table class='table table-sm table-striped'>
                            <thead>";

try {
    // Buscar dados de exemplo
    $stmt = $pdo->prepare("SELECT * FROM participante_selecoes LIMIT 5");
    $stmt->execute();
    $dados = $stmt->fetchAll();
    
    if (!empty($dados)) {
        // Cabeçalhos
        echo "<tr>";
        foreach (array_keys($dados[0]) as $coluna) {
            if (!is_numeric($coluna)) {
                echo "<th>{$coluna}</th>";
            }
        }
        echo "</tr></thead><tbody>";
        
        // Dados
        foreach ($dados as $linha) {
            echo "<tr>";
            foreach ($linha as $key => $valor) {
                if (!is_numeric($key)) {
                    echo "<td>" . htmlspecialchars($valor) . "</td>";
                }
            }
            echo "</tr>";
        }
        echo "</tbody>";
    } else {
        echo "<tr><td colspan='100%'>Nenhum dado encontrado</td></tr>";
    }
    
} catch (Exception $e) {
    echo "<tr><td colspan='100%'>Erro: " . $e->getMessage() . "</td></tr>";
}

echo "                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class='mt-4 text-center'>
        <a href='index.php' class='btn btn-primary'>Voltar ao Sistema</a>
    </div>
</div>
</body>
</html>";
?>
