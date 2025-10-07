<?php
/**
 * Teste rápido da consulta corrigida
 */

require_once 'config.php';

echo "<h1>🧪 Teste da Consulta Corrigida</h1>";

try {
    $pdo = conectarBanco();
    
    echo "<h3>Verificando estrutura da tabela programa_local:</h3>";
    $stmt = $pdo->query("DESCRIBE programa_local");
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
    
    echo "<h3>Dados da tabela programa_local:</h3>";
    $stmt = $pdo->query("SELECT * FROM programa_local LIMIT 5");
    $locais = $stmt->fetchAll();
    if (count($locais) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        $first = true;
        foreach ($locais as $row) {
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
    
    echo "<h3>Testando consulta SQL diretamente:</h3>";
    
    $sql = "
        SELECT pg.Id, pg.tema, pg.data, 
               TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio,
               TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
               pg.sala
        FROM programa_grade pg
        ORDER BY pg.data ASC, pg.sala ASC, TIME(pg.inicio) ASC, pg.tema ASC
        LIMIT 5
    ";
    
    $stmt = $pdo->query($sql);
    $resultados = $stmt->fetchAll();
    
    echo "<p>Total encontrado: <strong>" . count($resultados) . "</strong></p>";
    
    if (count($resultados) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Data</th><th>Sala</th><th>Início</th><th>Fim</th><th>Tema</th></tr>";
        
        foreach ($resultados as $row) {
            echo "<tr>";
            echo "<td>{$row['Id']}</td>";
            echo "<td>" . date('d/m/Y', strtotime($row['data'])) . "</td>";
            echo "<td>Sala {$row['sala']}</td>";
            echo "<td>{$row['horario_inicio']}</td>";
            echo "<td>{$row['horario_fim']}</td>";
            echo "<td>" . htmlspecialchars(substr($row['tema'], 0, 50)) . "...</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<hr>";
        echo "<h3>✅ Agora testando com a classe ControleSala:</h3>";
        
        $controleSala = new ControleSala();
        $programacao = $controleSala->listarProgramacao();
        
        echo "<p>Total encontrado pela classe: <strong>" . count($programacao) . "</strong></p>";
        
        if (count($programacao) > 0) {
            echo "<p style='color: green;'>🎉 <strong>SUCESSO!</strong> A classe está funcionando corretamente.</p>";
            echo "<p>Primeira atividade: <strong>" . htmlspecialchars($programacao[0]['tema']) . "</strong></p>";
            echo "<p>Data/Hora: {$programacao[0]['data']} às {$programacao[0]['horario_inicio']}</p>";
        } else {
            echo "<p style='color: red;'>❌ A classe ainda não está retornando dados.</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Consulta direta não retornou dados.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Erro: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='debug_programacao.php'>Verificar debug completo</a> | <a href='index.php'>Voltar ao sistema</a></p>";
?>
