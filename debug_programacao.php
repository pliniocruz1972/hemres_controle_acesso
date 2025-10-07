<?php
/**
 * Debug - Verificar dados da programação
 */

require_once 'config.php';

echo "<h1>🔍 Debug - Programação</h1>";
echo "<hr>";

try {
    $controleSala = new ControleSala();
    $programacao = $controleSala->listarProgramacao();
    
    echo "<h3>📊 Total de atividades encontradas: " . count($programacao) . "</h3>";
    
    if (empty($programacao)) {
        echo "<p style='color: red;'>❌ Nenhuma atividade encontrada!</p>";
        
        // Verificar tabelas diretamente
        echo "<h4>🔍 Verificação direta das tabelas:</h4>";
        $pdo = conectarBanco();
        
        // Verificar programa_grade
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM programa_grade");
        $totalPG = $stmt->fetch()['total'];
        echo "<p>📋 Total de registros em programa_grade: <strong>$totalPG</strong></p>";
        
        if ($totalPG > 0) {
            echo "<h5>Estrutura da tabela programa_grade:</h5>";
            $stmt = $pdo->query("DESCRIBE programa_grade");
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
            while ($row = $stmt->fetch()) {
                echo "<tr>";
                echo "<td>{$row['Field']}</td>";
                echo "<td>{$row['Type']}</td>";
                echo "<td>{$row['Null']}</td>";
                echo "<td>{$row['Key']}</td>";
                echo "<td>{$row['Default']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            echo "<h5>Primeiros 3 registros:</h5>";
            $stmt = $pdo->query("SELECT * FROM programa_grade LIMIT 3");
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            $first = true;
            while ($row = $stmt->fetch()) {
                if ($first) {
                    echo "<tr>";
                    foreach (array_keys($row) as $key) {
                        if (!is_numeric($key)) {
                            echo "<th>$key</th>";
                        }
                    }
                    echo "</tr>";
                    $first = false;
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
        }
        
        // Verificar programa_local
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM programa_local");
        $totalPL = $stmt->fetch()['total'];
        echo "<p>🏢 Total de registros em programa_local: <strong>$totalPL</strong></p>";
        
    } else {
        echo "<h4>✅ Atividades encontradas:</h4>";
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Data</th><th>Sala</th><th>Início</th><th>Fim</th><th>Tema</th><th>Inscritos</th></tr>";
        
        foreach ($programacao as $atividade) {
            echo "<tr>";
            echo "<td>{$atividade['Id']}</td>";
            echo "<td>" . date('d/m/Y', strtotime($atividade['data'])) . "</td>";
            echo "<td>Sala {$atividade['sala']}</td>";
            echo "<td>{$atividade['horario_inicio']}</td>";
            echo "<td>{$atividade['horario_fim']}</td>";
            echo "<td>" . htmlspecialchars(substr($atividade['tema'] ?? 'N/A', 0, 50)) . "...</td>";
            echo "<td>{$atividade['total_inscritos']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erro: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='index.php'>← Voltar ao sistema</a></p>";
?>
