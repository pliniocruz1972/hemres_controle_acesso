<?php
require_once 'config.php';

$controleSala = new ControleSala();
$liberacaoGeral = $controleSala->isLiberacaoGeralAtiva();
$programacao = $controleSala->listarProgramacao();

// Processa ações
if ($_POST) {
    header('Content-Type: application/json');
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'toggle_liberacao':
                $novoStatus = !$liberacaoGeral;
                $sucesso = $controleSala->alternarLiberacaoGeral($novoStatus, 'Sistema Mobile');
                echo json_encode([
                    'success' => $sucesso,
                    'liberacao_geral' => $novoStatus,
                    'message' => $sucesso ? 
                        ($novoStatus ? 'Liberação geral ATIVADA' : 'Liberação geral DESATIVADA') :
                        'Erro ao alterar configuração'
                ]);
                break;
                
            case 'verificar_qr':
                $qrcode = trim($_POST['qrcode'] ?? '');
                $programaId = $_POST['programa_id'] ?? null;
                
                if (empty($qrcode)) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'QR Code não informado'
                    ]);
                    break;
                }
                
                // Usar sempre a função verificarAcesso que já inclui a lógica de liberação geral
                $verificacao = $controleSala->verificarAcesso($qrcode, $programaId);
                
                if ($verificacao['acesso']) {
                    // Determinar o status baseado se é liberação geral ou não
                    $status = isset($verificacao['liberacao_geral']) && $verificacao['liberacao_geral'] ? 'liberado_geral' : 'aprovado';
                    $observacoes = isset($verificacao['liberacao_geral']) && $verificacao['liberacao_geral'] ? 
                                   'Entrada liberada por liberação geral' : 'Acesso aprovado para atividade específica';
                    
                    // Verificar se já foi registrado (evitar duplicatas)
                    if (!isset($verificacao['ja_registrado']) || !$verificacao['ja_registrado']) {
                        $controleSala->registrarAcesso(
                            $verificacao['inscricao_id'], // ID da inscrição obtido após busca
                            $programaId,
                            $qrcode,
                            $status,
                            $observacoes,
                            $verificacao['tipo_qr']
                        );
                    }
                    
                    $nomeParticipante = $verificacao['dados']['nome'] ?? 'Participante';
                    
                    $detalhes = 'QR Code tipo ' . $verificacao['tipo_qr'];
                    if (isset($verificacao['ja_registrado']) && $verificacao['ja_registrado']) {
                        $detalhes .= ' - Já registrado hoje';
                    }
                    if (isset($verificacao['liberacao_geral']) && $verificacao['liberacao_geral']) {
                        $detalhes .= ' - Liberação geral ativa';
                    }
                    
                    $message = 'ACESSO APROVADO';
                    if (isset($verificacao['ja_registrado']) && $verificacao['ja_registrado']) {
                        $message = 'ACESSO JÁ REGISTRADO';
                    } elseif (isset($verificacao['liberacao_geral']) && $verificacao['liberacao_geral']) {
                        $message = 'ACESSO LIBERADO - Liberação Geral Ativa';
                    }
                    
                    echo json_encode([
                        'success' => true,
                        'acesso_liberado' => true,
                        'liberacao_geral' => isset($verificacao['liberacao_geral']) && $verificacao['liberacao_geral'],
                        'message' => $message,
                        'participante' => $nomeParticipante,
                        'atividade' => $verificacao['programacao']['tema'] ?? '',
                        'sala' => isset($verificacao['programacao']['sala']) ? 'Sala ' . $verificacao['programacao']['sala'] : '',
                        'horario' => $verificacao['programacao']['horario_inicio'] ?? '',
                        'tipo_qr' => $verificacao['tipo_qr'],
                        'detalhes' => $detalhes
                    ]);
                } else {
                    $nomeParticipante = null;
                    if ($verificacao['dados']) {
                        $nomeParticipante = $verificacao['dados']['nome'] ?? null;
                    }
                        
                    echo json_encode([
                        'success' => false,
                        'message' => $verificacao['motivo'],
                        'participante' => $nomeParticipante,
                        'tipo_qr' => $verificacao['tipo_qr'],
                        'detalhes' => $verificacao['tipo_qr'] ? 'QR Code tipo ' . $verificacao['tipo_qr'] : 'Formato inválido'
                    ]);
                }
                break;
        }
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controle de Acesso - Salão do Turismo</title>
    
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
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-size: 16px;
        }
        
        .header {
            background: var(--primary-color);
            color: white;
            padding: 1rem 0;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .main-container {
            max-width: 500px;
            margin: 0 auto;
            padding: 1rem;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
        }
        
        .btn-qr {
            background: var(--primary-color);
            border: none;
            color: white;
            padding: 1rem 2rem;
            font-size: 1.2rem;
            border-radius: 10px;
            width: 100%;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-qr:hover {
            background: #4c63d2;
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-liberacao {
            width: 100%;
            padding: 1rem;
            font-size: 1.1rem;
            border-radius: 10px;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-liberacao.ativo {
            background: var(--danger-color);
            color: white;
        }
        
        .btn-liberacao.inativo {
            background: var(--success-color);
            color: white;
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            text-align: center;
            margin-bottom: 1rem;
        }
        
        .status-liberado {
            background: var(--danger-color);
            color: white;
        }
        
        .status-controlado {
            background: var(--success-color);
            color: white;
        }
        
        .resultado {
            padding: 1rem;
            border-radius: 10px;
            margin: 1rem 0;
            text-align: center;
            font-weight: 600;
            display: none;
        }
        
        .resultado.sucesso {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .resultado.erro {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .programacao-select {
            margin-bottom: 1rem;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 0.75rem 1rem;
            font-size: 1rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(86, 108, 252, 0.25);
        }
        
        .loading {
            display: none;
            text-align: center;
            color: var(--primary-color);
        }
        
        @media (max-width: 576px) {
            body {
                font-size: 14px;
            }
            
            .btn-qr {
                padding: 0.8rem 1.5rem;
                font-size: 1.1rem;
            }
            
            .main-container {
                padding: 0.5rem;
            }
        }
        
        /* Estilo para o QR Code Reader */
        #qr-camera-container {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            border: 2px dashed #dee2e6;
        }
        
        #qr-reader {
            width: 100%;
            max-width: 350px;
            margin: 0 auto;
        }
        
        #qr-reader video {
            width: 100%;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .btn-qr.camera-ativa {
            background: var(--danger-color);
        }
        
        .btn-qr.camera-ativa:hover {
            background: #c82333;
            color: white;
        }
        
        .qr-status {
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .qr-status.ativo {
            background: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
            display: block;
        }
        
        .qr-status.inativo {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
            display: block;
        }
        
        /* Estilos específicos para o QR Reader */
        #qr-reader {
            border: 3px solid var(--primary-color);
            border-radius: 10px;
            overflow: hidden;
            background: #f8f9fa;
            min-height: 250px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        #qr-reader video {
            width: 100% !important;
            height: auto !important;
            border-radius: 7px;
            max-width: 350px;
        }
        
        #qr-reader canvas {
            width: 100% !important;
            height: auto !important;
            border-radius: 7px;
            max-width: 350px;
        }
        
        /* Forçar elementos da biblioteca QR a ficarem dentro do container */
        #qrr-overlay, #qrr-container {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            height: 100% !important;
            z-index: 9999 !important;
            background: rgba(0,0,0,0.8) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        
        #qrr-container {
            background: white !important;
            border-radius: 15px !important;
            max-width: 400px !important;
            max-height: 80vh !important;
            margin: 20px !important;
            padding: 20px !important;
            position: relative !important;
        }
        
        #qrr-close {
            position: absolute !important;
            top: 10px !important;
            right: 15px !important;
            font-size: 30px !important;
            cursor: pointer !important;
            color: #999 !important;
            z-index: 10000 !important;
        }
        
        #qrr-canvas {
            max-width: 100% !important;
            border-radius: 10px !important;
        }
        
        #qrr-loading-message {
            text-align: center !important;
            padding: 20px !important;
            color: var(--primary-color) !important;
        }
        
        #qrr-output {
            margin-top: 15px !important;
            text-align: center !important;
        }
        
        #qrr-ok {
            background: var(--primary-color) !important;
            color: white !important;
            padding: 10px 20px !important;
            border-radius: 5px !important;
            text-decoration: none !important;
            display: inline-block !important;
            margin-top: 15px !important;
        }
        
        .qr-error {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            margin: 1rem 0;
        }
        
        .qr-loading {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: var(--primary-color);
            z-index: 10;
        }
        
        .qr-status.ativo {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-qrcode me-2"></i>Controle de Acesso</h1>
        <p class="mb-0">Salão do Turismo - Sistema Mobile</p>
    </div>

    <div class="main-container">
        <!-- Status da Liberação -->
        <div class="card">
            <div class="card-body text-center">
                <div class="status-badge <?php echo $liberacaoGeral ? 'status-liberado' : 'status-controlado'; ?>">
                    <?php if ($liberacaoGeral): ?>
                        <i class="fas fa-unlock-alt me-2"></i>LIBERAÇÃO GERAL ATIVA
                    <?php else: ?>
                        <i class="fas fa-lock me-2"></i>CONTROLE INDIVIDUAL
                    <?php endif; ?>
                </div>
                
                <button type="button" class="btn btn-liberacao <?php echo $liberacaoGeral ? 'ativo' : 'inativo'; ?>" 
                        onclick="toggleLiberacao()">
                    <?php if ($liberacaoGeral): ?>
                        <i class="fas fa-times me-2"></i>DESATIVAR LIBERAÇÃO GERAL
                    <?php else: ?>
                        <i class="fas fa-check me-2"></i>ATIVAR LIBERAÇÃO GERAL
                    <?php endif; ?>
                </button>
                
                <small class="text-muted d-block mt-2">
                    <?php if ($liberacaoGeral): ?>
                        Qualquer QR Code dos grupos Visitantes e Expositores será aprovado
                    <?php else: ?>
                        Apenas participantes com programação confirmada poderão entrar
                    <?php endif; ?>
                </small>
            </div>
        </div>

        <!-- Seleção de Atividade -->
        <div class="card">
            <div class="card-body">
                <label for="programacao" class="form-label">
                    <i class="fas fa-calendar-alt me-2"></i>Atividade Atual
                    <?php if ($liberacaoGeral): ?>
                        <span class="badge bg-success text-white ms-2">Liberação Geral Ativa</span>
                    <?php endif; ?>
                </label>
                <select class="form-select" id="programacao" name="programacao" style="font-family: monospace; font-size: 0.9rem;" required>
                    <?php if ($liberacaoGeral): ?>
                        <option value="">Selecione a atividade para registro (obrigatório)</option>
                    <?php else: ?>
                        <option value="">Selecione a atividade em andamento</option>
                    <?php endif; ?>
                    <?php foreach ($programacao as $atividade): ?>
                        <option value="<?php echo $atividade['Id']; ?>">
                            <?php 
                            // Formato: Dia - Sala - Inicio - Tema
                            $dataFormatada = !empty($atividade['data']) ? date('d/m', strtotime($atividade['data'])) : '';
                            $salaInfo = 'S' . str_pad($atividade['sala'], 2, '0', STR_PAD_LEFT);
                            $horario = $atividade['horario_inicio'] ?? '';
                            $tema = htmlspecialchars($atividade['tema'] ?? '');
                            
                            // Limita o tema a 50 caracteres para não quebrar o layout
                            if (strlen($tema) > 50) {
                                $tema = substr($tema, 0, 50) . '...';
                            }
                            
                            echo "{$dataFormatada} | {$salaInfo} | {$horario} | {$tema}";
                            ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="<?php echo $liberacaoGeral ? 'text-success' : 'text-muted'; ?>">
                    <?php if ($liberacaoGeral): ?>
                        <i class="fas fa-info-circle me-1"></i>
                        <strong>Liberação geral ativa:</strong> QR codes tipo 10 e 20 são aceitos automaticamente, mas você deve selecionar uma atividade para fins de relatório.
                    <?php else: ?>
                        Selecione a atividade para verificar se o participante está inscrito
                    <?php endif; ?>
                </small>
            </div>
        </div>

        <!-- Leitor QR Code -->
        <div class="card">
            <div class="card-body text-center">
                <!-- Resultado da leitura (acima da câmera) -->
                <div class="loading" style="margin-bottom: 1rem;">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p class="mt-2">Verificando acesso...</p>
                </div>
                
                <div id="resultado" class="resultado" style="margin-bottom: 1rem;"></div>
                
                <!-- Container da câmera -->
                <div id="qr-camera-container" style="display: none; margin-bottom: 1rem;">
                    <div class="qr-status ativo" id="qr-status">
                        <i class="fas fa-video me-2"></i>Câmera ativa - Posicione o QR Code na frente da câmera
                    </div>
                    <div id="qr-reader" style="max-width: 350px; margin: 0 auto;">
                        <div class="qr-loading">
                            <i class="fas fa-camera fa-3x"></i>
                            <div class="mt-2">Iniciando câmera...</div>
                        </div>
                    </div>
                </div>
                
                <button type="button" class="btn btn-qr" id="btn-toggle-qr">
                    <i class="fas fa-camera me-2"></i><span id="btn-text">INICIAR LEITOR QR CODE</span>
                </button>
                
                <div class="text-center mb-2">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Problemas com a câmera? Use o campo manual abaixo
                    </small>
                </div>
                
                <div class="mb-3 mt-3">
                    <label for="qr-manual" class="form-label">Ou digite o código manualmente:</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="qr-manual" placeholder="Digite ou cole o código aqui">
                        <button class="btn btn-outline-primary" type="button" onclick="verificarQRManual()">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Instruções -->
        <div class="card">
            <div class="card-body">
                <h6><i class="fas fa-info-circle me-2"></i>Instruções</h6>
                <ul class="list-unstyled small">
                    <li><i class="fas fa-check text-success me-2"></i>Posicione o QR Code na frente da câmera</li>
                    <li><i class="fas fa-check text-success me-2"></i>Aguarde o resultado na tela</li>
                    <li><i class="fas fa-check text-success me-2"></i>Verde = Entrada Liberada</li>
                    <li><i class="fas fa-times text-danger me-2"></i>Vermelho = Acesso Negado</li>
                </ul>
                
                <div class="mt-3">
                    <h6><i class="fas fa-qrcode me-2"></i>Formato do QR Code</h6>
                    <ul class="list-unstyled small">
                        <li><span class="badge bg-success me-2">10</span>Tipo 10.CODIGO - <strong>Liberado</strong> (ex: 10.ABC1234567)</li>
                        <li><span class="badge bg-success me-2">20</span>Tipo 20.ID - <strong>Liberado</strong> (ex: 20.3731452383)</li>
                        <li><span class="badge bg-danger me-2">30</span>Tipo 30.VALOR - <strong>Bloqueado</strong></li>
                        <li><span class="badge bg-danger me-2">40</span>Tipo 40.VALOR - <strong>Bloqueado</strong></li>
                    </ul>
                    <small class="text-muted">
                        <i class="fas fa-lock me-1"></i>
                        Apenas QR Codes dos tipos 10 e 20 podem acessar o evento.<br>
                        <i class="fas fa-info-circle me-1"></i>
                        Tipo 10: Busca por código de inscrição | Tipo 20: Busca por ID direto.
                    </small>
                </div>
                
                <div class="mt-3 text-center">
                    <a href="relatorios.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-chart-bar me-2"></i>Ver Relatórios
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="qrcodereader/dist/js/jsQR/jsQR.min.js"></script>
    <script src="qrcodereader/dist/js/qrcode-reader.min.js?v=20240820" onerror="console.error('Falha ao carregar biblioteca QR')"></script>
    
    <script>
        let qrCodeReader = null;
        let cameraAtiva = false;
        let ultimoResultado = '';
        let stream = null;
        let bibliotecaDisponivel = false;
        
        $(function(){
            // Aguardar carregamento completo da biblioteca
            setTimeout(function() {
                inicializarSistema();
            }, 1000);
        });
        
        function inicializarSistema() {
            // Verificar se a biblioteca foi carregada
            if (typeof $.qrCodeReader !== 'undefined') {
                bibliotecaDisponivel = true;
                console.log('Biblioteca QR Code carregada com sucesso');
                
                try {
                    $.qrCodeReader.jsQRpath = "qrcodereader/dist/js/jsQR/jsQR.min.js";
                    $.qrCodeReader.beepPath = "qrcodereader/dist/audio/beep.mp3";
                } catch (error) {
                    console.error('Erro na configuração da biblioteca QR:', error);
                    bibliotecaDisponivel = false;
                }
            } else {
                console.warn('Biblioteca QR Code não disponível, usando modo manual apenas');
                bibliotecaDisponivel = false;
                $('#btn-toggle-qr').html('<i class="fas fa-keyboard me-2"></i>MODO MANUAL APENAS');
                $('#btn-toggle-qr').removeClass('btn-qr').addClass('btn-warning');
                mostrarAviso('Câmera indisponível. Use o campo manual para inserir códigos.');
            }

            // Configurar o botão toggle
            $("#btn-toggle-qr").on('click', function(){
                if (!bibliotecaDisponivel) {
                    $('#qr-manual').focus();
                    mostrarAviso('Use o campo manual abaixo para inserir o código QR');
                    return;
                }
                
                if (cameraAtiva) {
                    pararCamera();
                } else {
                    iniciarCamera();
                }
            });
            
            // Auto-focus no campo manual
            $('#qr-manual').focus();
        }
        
        // Função para mostrar aviso (não erro)
        function mostrarAviso(mensagem) {
            const resultado = $('#resultado');
            resultado.removeClass('sucesso erro').addClass('resultado');
            resultado.css('background', '#fff3cd');
            resultado.css('color', '#856404');
            resultado.css('border', '1px solid #ffeaa7');
            resultado.html('<i class="fas fa-info-circle fa-2x mb-2"></i><br><strong>Informação</strong><br><div class="mt-2">' + mensagem + '</div>');
            resultado.show();
            
            setTimeout(() => {
                resultado.fadeOut();
            }, 5000);
        }

        // Função para iniciar a câmera
        function iniciarCamera() {
            if (cameraAtiva || !bibliotecaDisponivel) return;
            
            console.log('Iniciando câmera...');
            
            // Mostrar o container da câmera
            $('#qr-camera-container').show();
            
            // Tentar usar HTML5 nativo primeiro (mais controlável)
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia && typeof jsQR !== 'undefined') {
                iniciarCameraNativa();
            } else {
                // Fallback para biblioteca QR
                iniciarCameraBiblioteca();
            }
        }
        
        // Função para câmera HTML5 nativa (fica dentro do container)
        async function iniciarCameraNativa() {
            try {
                $('#qr-reader').html(`
                    <div style="text-align: center;">
                        <div style="background: #e7f3ff; color: #0066cc; padding: 8px; border-radius: 5px; margin-bottom: 10px;">
                            📹 Câmera ativa - Aproxime um QR Code
                        </div>
                        <video id="qr-video" autoplay playsinline style="width: 100%; max-width: 350px; border-radius: 8px; background: #000;"></video>
                        <canvas id="qr-canvas" style="display: none;"></canvas>
                    </div>
                `);
                
                const video = document.getElementById('qr-video');
                const canvas = document.getElementById('qr-canvas');
                const context = canvas.getContext('2d');
                
                const stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { 
                        facingMode: 'environment',
                        width: { ideal: 350 },
                        height: { ideal: 250 }
                    } 
                });
                
                video.srcObject = stream;
                await video.play();
                
                cameraAtiva = true;
                atualizarBotao();
                
                // Função de escaneamento
                function scan() {
                    if (!cameraAtiva) return;
                    
                    if (video.readyState === video.HAVE_ENOUGH_DATA) {
                        canvas.height = video.videoHeight;
                        canvas.width = video.videoWidth;
                        context.drawImage(video, 0, 0, canvas.width, canvas.height);
                        
                        const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                        const code = jsQR(imageData.data, imageData.width, imageData.height, {
                            inversionAttempts: "dontInvert",
                        });
                        
                        if (code && code.data !== ultimoResultado) {
                            ultimoResultado = code.data;
                            verificarQRCode(code.data);
                            
                            // Limpar após 2 segundos
                            setTimeout(() => {
                                ultimoResultado = '';
                            }, 2000);
                        }
                    }
                    
                    requestAnimationFrame(scan);
                }
                
                requestAnimationFrame(scan);
                
            } catch (error) {
                console.error('Erro na câmera nativa:', error);
                iniciarCameraBiblioteca(); // Fallback
            }
        }
        
        // Função para biblioteca QR (modal)
        function iniciarCameraBiblioteca() {
            $('#qr-reader').html('<div class="qr-loading"><i class="fas fa-spinner fa-spin fa-2x"></i><div class="mt-2">Carregando câmera...</div></div>');
            
            try {
                setTimeout(() => {
                    try {
                        $('#qr-reader').qrCodeReader({
                            callback: function(code) {
                                console.log('QR detectado:', code);
                                if (code && code.trim() !== '' && code !== ultimoResultado) {
                                    ultimoResultado = code;
                                    verificarQRCode(code);
                                    
                                    setTimeout(() => {
                                        ultimoResultado = '';
                                    }, 2000);
                                }
                            },
                            target: null,
                            audioFeedback: false,
                            skipDuplicates: false,
                            repeatTimeout: 1500
                        });
                        
                        setTimeout(() => {
                            $('#qr-reader').trigger('click');
                            cameraAtiva = true;
                            atualizarBotao();
                        }, 500);
                        
                    } catch (error) {
                        console.error('Erro ao configurar QR reader:', error);
                        mostrarErroCamera('Não foi possível acessar a câmera. Use o campo manual.');
                        pararCamera();
                    }
                }, 800);
                
            } catch (error) {
                console.error('Erro geral:', error);
                mostrarErroCamera('Erro ao inicializar câmera. Use o campo manual para inserir códigos.');
                pararCamera();
            }
        }

        // Função para parar a câmera
        function pararCamera() {
            console.log('Parando câmera...');
            
            try {
                // Parar câmera HTML5 nativa
                const video = document.getElementById('qr-video');
                if (video && video.srcObject) {
                    video.srcObject.getTracks().forEach(track => track.stop());
                    video.srcObject = null;
                }
                
                // Parar biblioteca QR
                if ($.qrCodeReader && $.qrCodeReader.instance) {
                    if (typeof $.qrCodeReader.instance.close === 'function') {
                        $.qrCodeReader.instance.close();
                    }
                }
            } catch (error) {
                console.log('Erro ao fechar câmera (ignorado):', error);
            }
            
            // Limpar completamente o container
            $('#qr-reader').empty();
            $('#qr-camera-container').hide();
            
            // Resetar variáveis
            cameraAtiva = false;
            qrCodeReader = null;
            stream = null;
            
            atualizarBotao();
            console.log('Câmera parada');
        }

        // Função para mostrar erro da câmera (de forma mais suave)
        function mostrarErroCamera(mensagem) {
            console.log('Erro de câmera:', mensagem);
            
            // Mostrar no resultado principal (não criar elementos extras)
            const resultado = $('#resultado');
            resultado.removeClass('sucesso').addClass('erro');
            resultado.html('<i class="fas fa-camera-slash fa-2x mb-2"></i><br><strong>Câmera Indisponível</strong><br><div class="mt-2">' + mensagem + '</div><div class="mt-3"><small><i class="fas fa-keyboard me-1"></i>Use o campo manual abaixo</small></div>');
            resultado.show();
            
            // Auto-hide após 6 segundos
            setTimeout(() => {
                resultado.fadeOut();
            }, 6000);
            
            // Focar no campo manual
            setTimeout(() => {
                $('#qr-manual').focus();
            }, 1000);
        }

        // Função para atualizar o texto e estilo do botão
        function atualizarBotao() {
            const btn = $('#btn-toggle-qr');
            const btnText = $('#btn-text');
            const icon = btn.find('i');
            
            if (cameraAtiva) {
                btn.removeClass('btn-qr').addClass('btn-qr camera-ativa');
                icon.removeClass('fa-camera').addClass('fa-times');
                btnText.text('PARAR LEITOR QR CODE');
            } else {
                btn.removeClass('camera-ativa').addClass('btn-qr');
                icon.removeClass('fa-times').addClass('fa-camera');
                btnText.text('INICIAR LEITOR QR CODE');
            }
        }

        // Função para alternar liberação geral
        function toggleLiberacao() {
            $.ajax({
                url: '',
                method: 'POST',
                data: {
                    action: 'toggle_liberacao'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Erro: ' + response.message);
                    }
                },
                error: function() {
                    alert('Erro na comunicação com o servidor');
                }
            });
        }

        // Função para verificar QR Code manualmente
        function verificarQRManual() {
            const codigo = $('#qr-manual').val().trim();
            if (codigo) {
                verificarQRCode(codigo);
            } else {
                alert('Digite um código para verificar');
            }
        }

        // Função principal para verificar QR Code
        function verificarQRCode(qrcode) {
            $('.loading').show();
            $('#resultado').hide();
            
            // Verifica se uma atividade foi selecionada
            const selectProgramacao = $('#programacao');
            const programaId = selectProgramacao.val();
            
            // Se não há programa selecionado, exibe erro
            if (!programaId) {
                $('.loading').hide();
                const resultado = $('#resultado');
                resultado.removeClass('sucesso').addClass('erro');
                resultado.html('<i class="fas fa-exclamation-triangle fa-3x mb-2"></i><br><strong>Selecione uma atividade antes de escanear o QR Code</strong>');
                resultado.show();
                return;
            }
            
            $.ajax({
                url: '',
                method: 'POST',
                data: {
                    action: 'verificar_qr',
                    qrcode: qrcode,
                    programa_id: programaId
                },
                dataType: 'json',
                success: function(response) {
                    $('.loading').hide();
                    
                    const resultado = $('#resultado');
                    
                    if (response.success && response.acesso_liberado) {
                        resultado.removeClass('erro').addClass('sucesso');
                        let html = '<i class="fas fa-check-circle fa-3x mb-2"></i><br>';
                        html += '<strong style="font-size: 1.2em;">' + response.message + '</strong><br>';
                        
                        if (response.participante) {
                            html += '<div class="mt-2"><strong>👤 ' + response.participante + '</strong></div>';
                        }
                        
                        if (response.atividade) {
                            html += '<div class="mt-1"><strong>📅 ' + response.atividade + '</strong></div>';
                        }
                        
                        if (response.sala) {
                            html += '<div class="mt-1"><strong>🏢 ' + response.sala + '</strong></div>';
                        }
                        
                        if (response.horario) {
                            html += '<div class="mt-1"><strong>� ' + response.horario + '</strong></div>';
                        }
                        
                        // Informações técnicas do QRCode
                        if (response.tipo_qr) {
                            let tipoDesc = '';
                            switch(response.tipo_qr) {
                                case 10: tipoDesc = 'Código de Inscrição'; break;
                                case 20: tipoDesc = 'Participante Específico'; break;
                                case 30: tipoDesc = 'Tipo 30 (Bloqueado)'; break;
                                case 40: tipoDesc = 'Tipo 40 (Bloqueado)'; break;
                                default: tipoDesc = 'Tipo ' + response.tipo_qr;
                            }
                            html += '<div class="mt-2"><small style="background: rgba(255,255,255,0.3); padding: 4px 8px; border-radius: 12px;">📱 QR: ' + tipoDesc + '</small></div>';
                        }
                        
                        if (response.detalhes) {
                            html += '<div class="mt-1"><small style="opacity: 0.8;">' + response.detalhes + '</small></div>';
                        }
                        
                        resultado.html(html);
                        
                        // Som de sucesso (opcional)
                        if (typeof Audio !== 'undefined') {
                            try {
                                const audio = new Audio('qrcodereader/dist/audio/beep.mp3');
                                audio.play().catch(() => {});
                            } catch(e) {}
                        }
                        
                        // Piscar fundo verde por 2 segundos
                        $('body').css('background', 'linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%)');
                        setTimeout(() => {
                            $('body').css('background', 'linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%)');
                        }, 2000);
                        
                    } else {
                        resultado.removeClass('sucesso').addClass('erro');
                        let html = '<i class="fas fa-times-circle fa-3x mb-2"></i><br>';
                        html += '<strong style="font-size: 1.2em;">ACESSO NEGADO</strong><br>';
                        html += '<div class="mt-2">' + response.message + '</div>';
                        
                        if (response.participante) {
                            html += '<div class="mt-2"><strong>👤 ' + response.participante + '</strong></div>';
                        }
                        
                        // Informações técnicas do QRCode
                        if (response.tipo_qr) {
                            let tipoDesc = '';
                            switch(response.tipo_qr) {
                                case 10: tipoDesc = 'Código de Inscrição'; break;
                                case 20: tipoDesc = 'Participante Específico'; break;
                                case 30: tipoDesc = 'Tipo 30 (Bloqueado)'; break;
                                case 40: tipoDesc = 'Tipo 40 (Bloqueado)'; break;
                                default: tipoDesc = 'Tipo ' + response.tipo_qr;
                            }
                            html += '<div class="mt-2"><small style="background: rgba(255,255,255,0.3); padding: 4px 8px; border-radius: 12px;">📱 QR: ' + tipoDesc + '</small></div>';
                        }
                        
                        if (response.detalhes) {
                            html += '<div class="mt-1"><small style="opacity: 0.8;">' + response.detalhes + '</small></div>';
                        }
                        
                        resultado.html(html);
                        
                        // Piscar fundo vermelho por 2 segundos
                        $('body').css('background', 'linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%)');
                        setTimeout(() => {
                            $('body').css('background', 'linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%)');
                        }, 2000);
                    }
                    
                    resultado.show();
                    
                    // Limpar campo manual
                    $('#qr-manual').val('');
                    
                    // Auto-hide resultado após 8 segundos
                    setTimeout(() => {
                        resultado.fadeOut();
                    }, 8000);
                },
                error: function() {
                    $('.loading').hide();
                    $('#resultado').removeClass('sucesso').addClass('erro')
                        .html('<i class="fas fa-exclamation-triangle fa-2x mb-2"></i><br><strong>Erro de comunicação</strong><br><small>Verifique sua conexão</small>')
                        .show();
                }
            });
        }

        // Enter no campo manual
        $('#qr-manual').on('keypress', function(e) {
            if (e.which === 13) {
                verificarQRManual();
            }
        });

        // Auto-focus no campo manual quando não está usando câmera
        $('#qr-manual').focus();
    </script>
</body>
</html>
