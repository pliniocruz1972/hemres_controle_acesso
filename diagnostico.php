<?php
// Arquivo de teste para validar bibliotecas e dependências
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnóstico do Sistema QR</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; }
        .check { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        .info { background: #e7f3ff; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .code { background: #f4f4f4; padding: 10px; border-radius: 5px; font-family: monospace; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Diagnóstico do Sistema QR</h1>
        
        <h3>📁 Verificação de Arquivos</h3>
        <?php
        $arquivos = [
            'qrcodereader/dist/js/qrcode-reader.min.js' => 'Biblioteca principal QR',
            'qrcodereader/dist/js/jsQR/jsQR.min.js' => 'Parser QR (jsQR)',
            'qrcodereader/dist/audio/beep.mp3' => 'Som de notificação',
            'qrcodereader/dist/css/' => 'Estilos CSS (pasta)'
        ];
        
        foreach ($arquivos as $arquivo => $descricao) {
            if (file_exists($arquivo) || is_dir($arquivo)) {
                echo "<div class='check'>✅ {$descricao} - OK</div>";
            } else {
                echo "<div class='error'>❌ {$descricao} - FALTANDO: {$arquivo}</div>";
            }
        }
        ?>
        
        <h3>🌐 Verificação de URLs</h3>
        <div class="info">
            <strong>URLs importantes:</strong><br>
            • Sistema: <a href="index.php" target="_blank">index.php</a><br>
            • Teste: <a href="teste_camera.html" target="_blank">teste_camera.html</a><br>
            • Debug: <a href="debug_programacao.php" target="_blank">debug_programacao.php</a>
        </div>
        
        <h3>⚙️ Informações do Servidor</h3>
        <div class="code">
            <strong>PHP Version:</strong> <?php echo phpversion(); ?><br>
            <strong>Server:</strong> <?php echo $_SERVER['HTTP_HOST'] ?? 'localhost'; ?><br>
            <strong>Path:</strong> <?php echo __DIR__; ?><br>
            <strong>User Agent:</strong> <?php echo $_SERVER['HTTP_USER_AGENT'] ?? 'N/A'; ?>
        </div>
        
        <h3>🔧 Teste JavaScript</h3>
        <button onclick="testarJS()" style="padding: 10px 20px; font-size: 16px;">Testar JavaScript</button>
        <div id="js-result" style="margin-top: 10px;"></div>
        
        <h3>📝 Soluções Recomendadas</h3>
        <div class="info">
            <strong>Se a câmera não funcionar:</strong><br>
            1. Verificar se todos os arquivos da biblioteca estão presentes<br>
            2. Testar em navegador atualizado (Chrome/Firefox/Safari)<br>
            3. Verificar permissões de câmera no navegador<br>
            4. Usar HTTPS (cameras só funcionam em SSL)<br>
            5. Testar o campo manual como alternativa
        </div>
        
        <h3>🎯 Campo Manual de Teste</h3>
        <input type="text" id="codigo-teste" placeholder="Digite um código QR para testar" style="width: 70%; padding: 10px;">
        <button onclick="testarCodigo()" style="padding: 10px 15px;">Testar</button>
        <div id="teste-result" style="margin-top: 10px;"></div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function testarJS() {
            let result = document.getElementById('js-result');
            result.innerHTML = '';
            
            // Teste 1: jQuery
            if (typeof $ !== 'undefined') {
                result.innerHTML += '<div class="check">✅ jQuery carregado</div>';
            } else {
                result.innerHTML += '<div class="error">❌ jQuery não encontrado</div>';
            }
            
            // Teste 2: API de mídia
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                result.innerHTML += '<div class="check">✅ API MediaDevices disponível</div>';
            } else {
                result.innerHTML += '<div class="error">❌ API MediaDevices não suportada</div>';
            }
            
            // Teste 3: HTTPS
            if (location.protocol === 'https:') {
                result.innerHTML += '<div class="check">✅ HTTPS ativo (ideal para câmera)</div>';
            } else {
                result.innerHTML += '<div class="warning">⚠️ HTTP (pode causar problemas com câmera)</div>';
            }
            
            // Teste 4: Biblioteca QR
            setTimeout(() => {
                if (typeof $.qrCodeReader !== 'undefined') {
                    result.innerHTML += '<div class="check">✅ Biblioteca QR Code carregada</div>';
                } else {
                    result.innerHTML += '<div class="error">❌ Biblioteca QR Code não encontrada</div>';
                }
            }, 1000);
        }
        
        function testarCodigo() {
            const codigo = document.getElementById('codigo-teste').value;
            const result = document.getElementById('teste-result');
            
            if (codigo.trim() === '') {
                result.innerHTML = '<div class="warning">⚠️ Digite um código para testar</div>';
                return;
            }
            
            // Simular verificação
            result.innerHTML = '<div class="info">🔍 Código recebido: <strong>' + codigo + '</strong><br>Comprimento: ' + codigo.length + ' caracteres</div>';
            
            // Aqui você pode adicionar a verificação real se quiser
            $.ajax({
                url: 'index.php',
                method: 'POST',
                data: {
                    action: 'verificar_qr',
                    qrcode: codigo,
                    programa_id: null
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        result.innerHTML += '<div class="check">✅ Resposta do servidor: ' + response.message + '</div>';
                    } else {
                        result.innerHTML += '<div class="error">❌ Resposta do servidor: ' + response.message + '</div>';
                    }
                },
                error: function() {
                    result.innerHTML += '<div class="error">❌ Erro de comunicação com o servidor</div>';
                }
            });
        }
        
        // Auto-teste ao carregar
        setTimeout(testarJS, 500);
    </script>
</body>
</html>
