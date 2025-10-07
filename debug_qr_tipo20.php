<?php
require_once 'config.php';

$controleAcesso = new ControleAcesso();

// Testar QR tipo 20
echo "<h1>Debug QR Tipo 20 - Participantes</h1>";

// Mostrar estrutura da tabela participante_selecoes
echo "<h2>Estrutura da tabela participante_selecoes:</h2>";
try {
    $stmt = $controleAcesso->pdo->query("DESCRIBE participante_selecoes");
    echo "<table border='1'><tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $stmt->fetch()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

// Mostrar alguns registros da tabela participante_selecoes com tipo = 2
echo "<h2>Registros da tabela participante_selecoes com tipo = 2:</h2>";
try {
    $stmt = $controleAcesso->pdo->query("
        SELECT ps.*, pg.tema, pg.data 
        FROM participante_selecoes ps 
        LEFT JOIN programa_grade pg ON pg.Id = ps.programa_grade_id 
        WHERE ps.tipo = 2 
        LIMIT 10
    ");
    
    if ($stmt->rowCount() > 0) {
        echo "<table border='1'>";
        $headers = true;
        while ($row = $stmt->fetch()) {
            if ($headers) {
                echo "<tr>";
                foreach (array_keys($row) as $header) {
                    if (!is_numeric($header)) {
                        echo "<th>" . htmlspecialchars($header) . "</th>";
                    }
                }
                echo "</tr>";
                $headers = false;
            }
            echo "<tr>";
            foreach ($row as $key => $value) {
                if (!is_numeric($key)) {
                    echo "<td>" . htmlspecialchars($value) . "</td>";
                }
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "Nenhum registro encontrado com tipo = 2";
    }
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

// Teste de validação de QR tipo 20
echo "<h2>Teste de Validação QR Tipo 20:</h2>";

// Buscar um participante para teste
try {
    $stmt = $controleAcesso->pdo->query("
        SELECT ps.inscricao_id, ps.programa_grade_id 
        FROM participante_selecoes ps 
        WHERE ps.tipo = 2 
        AND ps.status = 'ativo'
        LIMIT 1
    ");
    
    $teste = $stmt->fetch();
    if ($teste) {
        $qr_teste = "20." . $teste['inscricao_id'];
        echo "<p><strong>QR de teste:</strong> $qr_teste</p>";
        echo "<p><strong>Programa ID:</strong> " . $teste['programa_grade_id'] . "</p>";
        
        // Testar validação de formato
        $formato = $controleAcesso->validarFormatoQRCode($qr_teste);
        echo "<h3>Resultado da validação de formato:</h3>";
        echo "<pre>" . print_r($formato, true) . "</pre>";
        
        // Testar verificação de acesso
        if ($formato['valido']) {
            $acesso = $controleAcesso->verificarAcesso($qr_teste, $teste['programa_grade_id']);
            echo "<h3>Resultado da verificação de acesso:</h3>";
            echo "<pre>" . print_r($acesso, true) . "</pre>";
        }
    } else {
        echo "Nenhum participante tipo 2 encontrado para teste";
    }
} catch (Exception $e) {
    echo "Erro no teste: " . $e->getMessage();
}

// Formulário para teste manual
echo "<h2>Teste Manual:</h2>";
echo "<form method='post'>";
echo "QR Code: <input type='text' name='qr_teste' placeholder='20.123456' value='" . ($_POST['qr_teste'] ?? '') . "'><br><br>";
echo "Programa Grade ID: <input type='text' name='programa_id' placeholder='1' value='" . ($_POST['programa_id'] ?? '') . "'><br><br>";
echo "<input type='submit' value='Testar'>";
echo "</form>";

if ($_POST['qr_teste'] && $_POST['programa_id']) {
    echo "<h3>Resultado do teste manual:</h3>";
    try {
        $formato = $controleAcesso->validarFormatoQRCode($_POST['qr_teste']);
        echo "<h4>Formato:</h4><pre>" . print_r($formato, true) . "</pre>";
        
        if ($formato['valido']) {
            $acesso = $controleAcesso->verificarAcesso($_POST['qr_teste'], $_POST['programa_id']);
            echo "<h4>Acesso:</h4><pre>" . print_r($acesso, true) . "</pre>";
        }
    } catch (Exception $e) {
        echo "Erro: " . $e->getMessage();
    }
}
?>
