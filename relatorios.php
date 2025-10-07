<?php
require_once 'config.php';

$controleSala = new ControleSala();

// Buscar relatórios de acesso
function buscarAcessos($filtroData = null, $filtroStatus = null, $limit = 50) {
    global $controleSala;
    $pdo = conectarBanco();
    
    $sql = "
        SELECT aa.*, i.nome, i.email, pg.tema as atividade,
               DATE_FORMAT(aa.data_acesso, '%d/%m/%Y %H:%i:%s') as data_formatada
        FROM acessos_aprovados aa
        LEFT JOIN inscricoes i ON i.codigo_inscricao = aa.codigo_inscricao
        LEFT JOIN programa_grade pg ON pg.Id = aa.programa_grade_id
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($filtroData) {
        $sql .= " AND DATE(aa.data_acesso) = ?";
        $params[] = $filtroData;
    }
    
    if ($filtroStatus) {
        $sql .= " AND aa.status = ?";
        $params[] = $filtroStatus;
    }
    
    $sql .= " ORDER BY aa.data_acesso DESC LIMIT ?";
    $params[] = $limit;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetchAll();
}

$filtroData = $_GET['data'] ?? date('Y-m-d');
$filtroStatus = $_GET['status'] ?? '';
$acessos = buscarAcessos($filtroData, $filtroStatus);

// Estatísticas do dia
$pdo = conectarBanco();
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'aprovado' THEN 1 ELSE 0 END) as aprovados,
        SUM(CASE WHEN status = 'liberado_geral' THEN 1 ELSE 0 END) as liberado_geral,
        SUM(CASE WHEN status = 'negado' THEN 1 ELSE 0 END) as negados
    FROM acessos_aprovados 
    WHERE DATE(data_acesso) = ?
");
$stmt->execute([$filtroData]);
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Acessos - Salão do Turismo</title>
    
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
        }
        
        .header {
            background: var(--primary-color);
            color: white;
            padding: 1rem 0;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .stat-card {
            text-align: center;
            padding: 1.5rem;
            border-radius: 15px;
            color: white;
            margin-bottom: 1rem;
        }
        
        .stat-total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-aprovado { background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); }
        .stat-liberado { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
        .stat-negado { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); }
        
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        
        .badge-aprovado { background: #28a745; }
        .badge-liberado { background: #ffc107; color: #212529; }
        .badge-negado { background: #dc3545; }
        
        .btn-back {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 1rem;
        }
        
        .btn-back:hover {
            background: #4c63d2;
            color: white;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 0.5rem;
            }
            
            .table {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-chart-bar me-2"></i>Relatório de Acessos</h1>
        <p class="mb-0">Controle de Sala - Salão do Turismo</p>
    </div>

    <div class="container">
        <a href="index.php" class="btn-back">
            <i class="fas fa-arrow-left me-2"></i>Voltar ao Controle
        </a>
        
        <!-- Filtros -->
        <div class="card">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="data" class="form-label">Data</label>
                        <input type="date" class="form-control" id="data" name="data" value="<?php echo $filtroData; ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Todos</option>
                            <option value="aprovado" <?php echo $filtroStatus === 'aprovado' ? 'selected' : ''; ?>>Aprovado</option>
                            <option value="liberado_geral" <?php echo $filtroStatus === 'liberado_geral' ? 'selected' : ''; ?>>Liberado Geral</option>
                            <option value="negado" <?php echo $filtroStatus === 'negado' ? 'selected' : ''; ?>>Negado</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter me-2"></i>Filtrar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Estatísticas -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card stat-total">
                    <h3><?php echo $stats['total'] ?? 0; ?></h3>
                    <p class="mb-0">Total de Acessos</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-aprovado">
                    <h3><?php echo $stats['aprovados'] ?? 0; ?></h3>
                    <p class="mb-0">Aprovados</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-liberado">
                    <h3><?php echo $stats['liberado_geral'] ?? 0; ?></h3>
                    <p class="mb-0">Liberação Geral</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-negado">
                    <h3><?php echo $stats['negados'] ?? 0; ?></h3>
                    <p class="mb-0">Negados</p>
                </div>
            </div>
        </div>

        <!-- Tabela de Acessos -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>Registro de Acessos - 
                    <?php echo date('d/m/Y', strtotime($filtroData)); ?>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Hora</th>
                                <th>Participante</th>
                                <th>QR Code</th>
                                <th>Atividade</th>
                                <th>Status</th>
                                <th>Observações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($acessos)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                        <p class="text-muted mb-0">Nenhum acesso registrado para os filtros selecionados</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($acessos as $acesso): ?>
                                    <tr>
                                        <td>
                                            <small><?php echo explode(' ', $acesso['data_formatada'])[1]; ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($acesso['nome'] ?? 'N/A'); ?></strong>
                                            <?php if ($acesso['email']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($acesso['email']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <code><?php echo htmlspecialchars($acesso['codigo_inscricao']); ?></code>
                                        </td>
                                        <td>
                                            <?php if ($acesso['atividade']): ?>
                                                <small><?php echo htmlspecialchars($acesso['atividade']); ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">Não especificada</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $badgeClass = '';
                                            $statusText = '';
                                            switch ($acesso['status']) {
                                                case 'aprovado':
                                                    $badgeClass = 'badge-aprovado';
                                                    $statusText = 'Aprovado';
                                                    break;
                                                case 'liberado_geral':
                                                    $badgeClass = 'badge-liberado';
                                                    $statusText = 'Liberado Geral';
                                                    break;
                                                case 'negado':
                                                    $badgeClass = 'badge-negado';
                                                    $statusText = 'Negado';
                                                    break;
                                                default:
                                                    $badgeClass = 'bg-secondary';
                                                    $statusText = ucfirst($acesso['status']);
                                            }
                                            ?>
                                            <span class="badge <?php echo $badgeClass; ?>"><?php echo $statusText; ?></span>
                                        </td>
                                        <td>
                                            <?php if ($acesso['observacoes']): ?>
                                                <small><?php echo htmlspecialchars($acesso['observacoes']); ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">-</small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
