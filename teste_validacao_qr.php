<?php
/**
 * Teste das validações de QR Code
 * Sistema de Controle de Sala - Salão do Turismo
 */

require_once 'config.php';

$controleSala = new ControleSala();

// Códigos de teste
$codigosTeste = [
    // Tipo 10 - Busca por codigo_inscricao na tabela inscricoes
    '10.ABC1234567', // Exemplo de código de inscrição
    '10.XYZ9876543',
    '10.DEF5555666',
    
    // Tipo 20 - Busca por ID direto na tabela inscricoes
    '20.3731452383', // Exemplo de ID direto
    '20.1234567890',
    '20.5555666777',
    
    // Tipo 30 - Bloqueado (qualquer valor após o ponto)
    '30.ABC1234567',
    '30.1111222333',
    
    // Tipo 40 - Bloqueado (qualquer valor após o ponto)
    '40.XYZ9876543',
    '40.9999888777',
    
    // Códigos inválidos
    '123456789',      // Sem ponto
    '10',             // Muito curto
    '50.1234567890',  // Tipo não reconhecido
    'ABC.123456789',  // Tipo não numérico
    '10.ABC123456',   // OK - código de inscrição válido
];

echo "<!DOCTYPE html>
<html lang='pt-BR'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Teste de Validação QR Code</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        .badge-tipo-10 { background-color: #28a745; }
        .badge-tipo-20 { background-color: #17a2b8; }
        .badge-tipo-30, .badge-tipo-40 { background-color: #dc3545; }
        .badge-invalido { background-color: #6c757d; }
    </style>
</head>
<body>
<div class='container mt-4'>
    <h1><i class='fas fa-vial'></i> Teste de Validação QR Code</h1>
    <p class='text-muted'>Testando as regras de validação do sistema</p>
    
    <div class='row'>
        <div class='col-12'>
            <div class='card'>
                <div class='card-header'>
                    <h5>Resultados dos Testes</h5>
                </div>
                <div class='card-body'>
                    <div class='table-responsive'>
                        <table class='table table-sm'>
                            <thead>
                                <tr>
                                    <th>QR Code</th>
                                    <th>Tipo</th>
                                    <th>Status</th>
                                    <th>Motivo</th>
                                    <th>Valor Após Ponto</th>
                                    <th>Busca Por</th>
                                    <th>Tipo Participante</th>
                                </tr>
                            </thead>
                            <tbody>";

foreach ($codigosTeste as $codigo) {
    $resultado = $controleSala->validarFormatoQRCode($codigo);
    
    $badgeClass = 'badge-invalido';
    if ($resultado['valido']) {
        switch ($resultado['tipo']) {
            case 10: $badgeClass = 'badge-tipo-10'; break;
            case 20: $badgeClass = 'badge-tipo-20'; break;
            case 30:
            case 40: $badgeClass = 'badge-tipo-30'; break;
        }
    }
    
    $statusBadge = $resultado['valido'] ? 
        "<span class='badge bg-success'>Válido</span>" : 
        "<span class='badge bg-danger'>Inválido</span>";
    
    $valorAposPonto = $resultado['codigo_inscricao'] ?? $resultado['inscricao_id'] ?? 'N/A';
    $buscaPor = '';
    if ($resultado['tipo'] == 10) {
        $buscaPor = 'codigo_inscricao';
    } elseif (in_array($resultado['tipo'], [20, 30, 40])) {
        $buscaPor = 'id direto';
    }
    
    echo "<tr>
        <td><code>{$codigo}</code></td>
        <td><span class='badge {$badgeClass}'>" . ($resultado['tipo'] ?? 'N/A') . "</span></td>
        <td>{$statusBadge}</td>
        <td>{$resultado['motivo']}</td>
        <td><code>{$valorAposPonto}</code></td>
        <td><small>{$buscaPor}</small></td>
        <td>" . ($resultado['tipo_participante'] ?? 'N/A') . "</td>
    </tr>";
}

echo "                    </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class='row mt-4'>
        <div class='col-12'>
            <div class='card'>
                <div class='card-header'>
                    <h5>Regras de Validação</h5>
                </div>
                <div class='card-body'>
                    <h6>Formato dos QR Codes:</h6>
                    <ul>
                        <li><strong>Tipo 10:</strong> 10.CODIGO_INSCRICAO (ex: 10.ABC1234567) - Busca na tabela inscricoes pelo campo codigo_inscricao</li>
                        <li><strong>Tipo 20:</strong> 20.ID_INSCRICAO (ex: 20.3731452383) - Busca na tabela inscricoes pelo campo id</li>
                        <li><strong>Tipo 30:</strong> 30.QUALQUER_VALOR (ex: 30.ABC1234567) - BLOQUEADO</li>
                        <li><strong>Tipo 40:</strong> 40.QUALQUER_VALOR (ex: 40.XYZ9876543) - BLOQUEADO</li>
                    </ul>
                    
                    <h6 class='mt-3'>Lógica de Busca:</h6>
                    <ul>
                        <li><strong>Tipo 10:</strong> Busca inscricoes.codigo_inscricao = 'ABC1234567' → Obtém inscricoes.id</li>
                        <li><strong>Tipo 20:</strong> Busca inscricoes.id = 3731452383 diretamente</li>
                        <li><strong>Validação:</strong> participante_selecoes WHERE inscricao_id = [ID_OBTIDO] AND tipo = [1 ou 2]</li>
                    </ul>
                    
                    <h6 class='mt-3'>Acesso Permitido:</h6>
                    <ul>
                        <li>✅ <strong>Tipo 10:</strong> Tipo 1 na tabela participante_selecoes (Visitantes/Expositores)</li>
                        <li>✅ <strong>Tipo 20:</strong> Tipo 2 na tabela participante_selecoes (Participantes específicos)</li>
                        <li>❌ <strong>Tipo 30:</strong> Tipo 3 na tabela (Acesso negado por política)</li>
                        <li>❌ <strong>Tipo 40:</strong> Tipo 4 na tabela (Acesso negado por política)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <div class='mt-4 text-center'>
        <a href='index.php' class='btn btn-primary'>
            <i class='fas fa-arrow-left'></i> Voltar ao Sistema
        </a>
    </div>
</div>

<script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>
<link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css'>
</body>
</html>";
?>
