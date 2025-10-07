<?php
/**
 * Script de Instalação do Sistema de Controle de Sala
 * Salão do Turismo
 */

require_once '../config.php';

// Executar o script SQL de criação das tabelas
function instalarSistema() {
    try {
        $pdo = conectarBanco();
        
        // Ler o arquivo SQL de instalação
        $sqlContent = file_get_contents(__DIR__ . '/database.sql');
        
        if (!$sqlContent) {
            throw new Exception('Não foi possível ler o arquivo database.sql');
        }
        
        // Dividir por queries (separadas por ;)
        $queries = array_filter(array_map('trim', explode(';', $sqlContent)));
        
        $executadas = 0;
        foreach ($queries as $query) {
            if (!empty($query) && !preg_match('/^--/', $query)) {
                try {
                    $pdo->exec($query);
                    $executadas++;
                } catch (PDOException $e) {
                    // Ignora erros de tabela já existente
                    if (strpos($e->getMessage(), 'already exists') === false) {
                        throw $e;
                    }
                }
            }
        }
        
        return [
            'success' => true,
            'message' => "Sistema instalado com sucesso! {$executadas} queries executadas.",
            'queries_executadas' => $executadas
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Erro na instalação: ' . $e->getMessage()
        ];
    }
}

// Verificar se as tabelas existem
function verificarInstalacao() {
    try {
        $pdo = conectarBanco();
        
        $tabelas = ['acessos_aprovados', 'controle_sala_config'];
        $tabelasExistentes = [];
        
        foreach ($tabelas as $tabela) {
            $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$tabela]);
            if ($stmt->fetch()) {
                $tabelasExistentes[] = $tabela;
            }
        }
        
        return [
            'instalado' => count($tabelasExistentes) === count($tabelas),
            'tabelas_existentes' => $tabelasExistentes,
            'tabelas_necessarias' => $tabelas
        ];
        
    } catch (Exception $e) {
        return [
            'instalado' => false,
            'erro' => $e->getMessage()
        ];
    }
}

// Processar ações
$acao = $_GET['acao'] ?? 'verificar';
$resultado = null;

if ($acao === 'instalar') {
    $resultado = instalarSistema();
} else {
    $resultado = verificarInstalacao();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação - Sistema de Controle de Sala</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #566cfc;
            --secondary-color: #fbd74b;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 2rem 0;
        }
        
        .container {
            max-width: 600px;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .header {
            background: var(--primary-color);
            color: white;
            padding: 2rem;
            text-align: center;
            border-radius: 15px 15px 0 0;
        }
        
        .status-ok {
            color: #28a745;
        }
        
        .status-error {
            color: #dc3545;
        }
        
        .status-warning {
            color: #ffc107;
        }
        
        .btn-install {
            background: var(--primary-color);
            border: none;
            color: white;
            padding: 1rem 2rem;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-install:hover {
            background: #4c63d2;
            color: white;
            transform: translateY(-2px);
        }
        
        .btn-access {
            background: #28a745;
            border: none;
            color: white;
            padding: 1rem 2rem;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .btn-access:hover {
            background: #218838;
            color: white;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <h1><i class="fas fa-cogs me-2"></i>Sistema de Controle de Sala</h1>
                <p class="mb-0">Instalação e Configuração - Salão do Turismo</p>
            </div>
            
            <div class="card-body p-4">
                <?php if ($acao === 'instalar'): ?>
                    <!-- Resultado da Instalação -->
                    <div class="text-center">
                        <?php if ($resultado['success']): ?>
                            <i class="fas fa-check-circle fa-4x status-ok mb-3"></i>
                            <h3 class="status-ok">Instalação Concluída!</h3>
                            <p class="mb-4"><?php echo htmlspecialchars($resultado['message']); ?></p>
                            
                            <a href="index.php" class="btn-access">
                                <i class="fas fa-arrow-right me-2"></i>Acessar Sistema
                            </a>
                        <?php else: ?>
                            <i class="fas fa-times-circle fa-4x status-error mb-3"></i>
                            <h3 class="status-error">Erro na Instalação</h3>
                            <div class="alert alert-danger">
                                <?php echo htmlspecialchars($resultado['message']); ?>
                            </div>
                            
                            <a href="install.php" class="btn btn-secondary">
                                <i class="fas fa-redo me-2"></i>Tentar Novamente
                            </a>
                        <?php endif; ?>
                    </div>
                
                <?php else: ?>
                    <!-- Verificação da Instalação -->
                    <div class="text-center">
                        <?php if ($resultado['instalado']): ?>
                            <i class="fas fa-check-circle fa-4x status-ok mb-3"></i>
                            <h3 class="status-ok">Sistema Já Instalado</h3>
                            <p class="mb-4">Todas as tabelas necessárias estão disponíveis no banco de dados.</p>
                            
                            <div class="mb-4">
                                <h6>Tabelas Encontradas:</h6>
                                <ul class="list-unstyled">
                                    <?php foreach ($resultado['tabelas_existentes'] as $tabela): ?>
                                        <li><i class="fas fa-check status-ok me-2"></i><?php echo $tabela; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            
                            <a href="index.php" class="btn-access">
                                <i class="fas fa-arrow-right me-2"></i>Acessar Sistema
                            </a>
                            
                        <?php else: ?>
                            <i class="fas fa-exclamation-triangle fa-4x status-warning mb-3"></i>
                            <h3 class="status-warning">Sistema Não Instalado</h3>
                            <p class="mb-4">É necessário criar as tabelas no banco de dados antes de usar o sistema.</p>
                            
                            <?php if (isset($resultado['erro'])): ?>
                                <div class="alert alert-danger">
                                    <strong>Erro:</strong> <?php echo htmlspecialchars($resultado['erro']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mb-4">
                                <h6>Tabelas Necessárias:</h6>
                                <ul class="list-unstyled">
                                    <?php foreach ($resultado['tabelas_necessarias'] as $tabela): ?>
                                        <li>
                                            <?php if (in_array($tabela, $resultado['tabelas_existentes'] ?? [])): ?>
                                                <i class="fas fa-check status-ok me-2"></i>
                                            <?php else: ?>
                                                <i class="fas fa-times status-error me-2"></i>
                                            <?php endif; ?>
                                            <?php echo $tabela; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            
                            <a href="install.php?acao=instalar" class="btn-install">
                                <i class="fas fa-download me-2"></i>Instalar Sistema
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <hr class="my-4">
                
                <!-- Informações do Sistema -->
                <div class="row text-center">
                    <div class="col-md-6">
                        <h6><i class="fas fa-database me-2"></i>Banco de Dados</h6>
                        <small class="text-muted"><?php echo DB_NAME; ?></small>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="fas fa-server me-2"></i>Servidor</h6>
                        <small class="text-muted"><?php echo DB_HOST; ?></small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Instruções -->
        <div class="card mt-3">
            <div class="card-body">
                <h6><i class="fas fa-info-circle me-2"></i>Sobre o Sistema</h6>
                <ul class="list-unstyled small">
                    <li><i class="fas fa-check text-success me-2"></i>Controle de acesso por QR Code</li>
                    <li><i class="fas fa-check text-success me-2"></i>Verificação automática da programação</li>
                    <li><i class="fas fa-check text-success me-2"></i>Modo de liberação geral</li>
                    <li><i class="fas fa-check text-success me-2"></i>Relatórios de acesso em tempo real</li>
                    <li><i class="fas fa-check text-success me-2"></i>Interface otimizada para dispositivos móveis</li>
                </ul>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
