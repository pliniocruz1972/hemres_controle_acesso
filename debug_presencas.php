<?php
require_once 'config.php';

$controleAcesso = new ControleAcesso();

echo "<h1>Debug - Registros de Presença</h1>";

// Mostrar estrutura da tabela acessos_aprovados
echo "<h2>Estrutura da tabela acessos_aprovados:</h2>";
try {
    $stmt = $controleAcesso->pdo->query("DESCRIBE acessos_aprovados");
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

// Mostrar últimos registros de presença
echo "<h2>Últimos 20 registros de presença:</h2>";
try {
    $stmt = $controleAcesso->pdo->query("
        SELECT aa.*, pg.tema, pg.data, pg.sala,
               TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio,
               TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim
        FROM acessos_aprovados aa
        LEFT JOIN programa_grade pg ON pg.Id = aa.programa_grade_id
        ORDER BY aa.data_acesso DESC
        LIMIT 20
    ");
    
    if ($stmt->rowCount() > 0) {
        echo "<table border='1' style='width:100%; font-size:12px;'>";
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
        echo "Nenhum registro encontrado";
    }
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

// Estatísticas por tipo de QR
echo "<h2>Estatísticas por Tipo de QR Code:</h2>";
try {
    $stmt = $controleAcesso->pdo->query("
        SELECT 
            tipo_qr,
            COUNT(*) as total_acessos,
            COUNT(DISTINCT inscricao_id) as participantes_unicos,
            DATE(MIN(data_acesso)) as primeiro_acesso,
            DATE(MAX(data_acesso)) as ultimo_acesso
        FROM acessos_aprovados 
        WHERE tipo_qr IS NOT NULL
        GROUP BY tipo_qr
        ORDER BY tipo_qr
    ");
    
    if ($stmt->rowCount() > 0) {
        echo "<table border='1'>";
        echo "<tr><th>Tipo QR</th><th>Total Acessos</th><th>Participantes Únicos</th><th>Primeiro Acesso</th><th>Último Acesso</th></tr>";
        while ($row = $stmt->fetch()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['tipo_qr']) . "</td>";
            echo "<td>" . htmlspecialchars($row['total_acessos']) . "</td>";
            echo "<td>" . htmlspecialchars($row['participantes_unicos']) . "</td>";
            echo "<td>" . htmlspecialchars($row['primeiro_acesso']) . "</td>";
            echo "<td>" . htmlspecialchars($row['ultimo_acesso']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "Nenhuma estatística encontrada";
    }
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

// Acessos por atividade (programa)
echo "<h2>Acessos por Atividade (Últimas 10):</h2>";
try {
    $stmt = $controleAcesso->pdo->query("
        SELECT 
            pg.tema,
            pg.data,
            TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio,
            TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
            pg.sala,
            COUNT(*) as total_presencas,
            COUNT(DISTINCT aa.inscricao_id) as participantes_unicos
        FROM acessos_aprovados aa
        INNER JOIN programa_grade pg ON pg.Id = aa.programa_grade_id
        GROUP BY aa.programa_grade_id, pg.tema, pg.data, pg.inicio, pg.fim, pg.sala
        ORDER BY pg.data DESC, pg.inicio DESC
        LIMIT 10
    ");
    
    if ($stmt->rowCount() > 0) {
        echo "<table border='1' style='width:100%;'>";
        echo "<tr><th>Atividade</th><th>Data</th><th>Horário</th><th>Sala</th><th>Total Presenças</th><th>Participantes Únicos</th></tr>";
        while ($row = $stmt->fetch()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['tema']) . "</td>";
            echo "<td>" . htmlspecialchars($row['data']) . "</td>";
            echo "<td>" . htmlspecialchars($row['horario_inicio']) . " - " . htmlspecialchars($row['horario_fim']) . "</td>";
            echo "<td>" . htmlspecialchars($row['sala']) . "</td>";
            echo "<td>" . htmlspecialchars($row['total_presencas']) . "</td>";
            echo "<td>" . htmlspecialchars($row['participantes_unicos']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "Nenhum acesso registrado ainda";
    }
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

// Filtro por data
echo "<h2>Filtrar Presenças por Data:</h2>";
echo "<form method='get'>";
echo "Data: <input type='date' name='data_filtro' value='" . ($_GET['data_filtro'] ?? date('Y-m-d')) . "'>";
echo " <input type='submit' value='Filtrar'>";
echo "</form>";

if (isset($_GET['data_filtro'])) {
    $dataFiltro = $_GET['data_filtro'];
    echo "<h3>Presenças do dia $dataFiltro:</h3>";
    
    try {
        $stmt = $controleAcesso->pdo->prepare("
            SELECT aa.*, pg.tema, pg.sala,
                   TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio,
                   TIME_FORMAT(aa.data_acesso, '%H:%i:%s') as hora_entrada
            FROM acessos_aprovados aa
            LEFT JOIN programa_grade pg ON pg.Id = aa.programa_grade_id
            WHERE DATE(aa.data_acesso) = ?
            ORDER BY aa.data_acesso DESC
        ");
        $stmt->execute([$dataFiltro]);
        
        if ($stmt->rowCount() > 0) {
            echo "<table border='1' style='width:100%; font-size:12px;'>";
            echo "<tr><th>Hora Entrada</th><th>Inscrição ID</th><th>QR Code</th><th>Tipo QR</th><th>Atividade</th><th>Sala</th><th>Status</th><th>Observações</th></tr>";
            while ($row = $stmt->fetch()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['hora_entrada']) . "</td>";
                echo "<td>" . htmlspecialchars($row['inscricao_id']) . "</td>";
                echo "<td>" . htmlspecialchars($row['qrcode_lido']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tipo_qr']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tema']) . "</td>";
                echo "<td>" . htmlspecialchars($row['sala']) . "</td>";
                echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                echo "<td>" . htmlspecialchars($row['observacoes']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Contagem do dia
            echo "<p><strong>Total de presenças no dia: " . $stmt->rowCount() . "</strong></p>";
        } else {
            echo "Nenhuma presença registrada nesta data.";
        }
    } catch (Exception $e) {
        echo "Erro: " . $e->getMessage();
    }
}
?>
