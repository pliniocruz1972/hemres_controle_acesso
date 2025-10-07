# 🔧 Solução de Problemas - Câmera QR Code

## 🚨 Problemas Comuns e Soluções

### 1. **"Unable to access video stream"**
**Causa:** Permissões de câmera negadas ou câmera indisponível

**Soluções:**
- ✅ Permitir acesso à câmera quando solicitado pelo navegador
- ✅ Verificar se há uma webcam conectada
- ✅ Atualizar o navegador (Chrome, Firefox, Safari)
- ✅ Usar HTTPS (câmeras só funcionam em SSL)

### 2. **Erro de biblioteca QR não carregada**
**Causa:** Arquivos da biblioteca QR Code ausentes

**Verificar arquivos:**
```
qrcodereader/
├── dist/
│   ├── js/
│   │   ├── qrcode-reader.min.js  ✅
│   │   └── jsQR/
│   │       └── jsQR.min.js       ✅
│   └── audio/
│       └── beep.mp3              ✅
```

### 3. **Campo manual como alternativa**
Se a câmera não funcionar, o sistema permite:
- 📝 **Digitação manual** do código QR
- ⌨️ **Colar** código copiado
- 🔍 **Enter** para processar rapidamente

### 4. **Teste e diagnóstico**

**Arquivos de teste criados:**
- `teste_camera.html` - Teste isolado da câmera
- `diagnostico.php` - Verificação completa do sistema

**URLs para testar:**
- 🔧 Diagnóstico: `/controle_sala/diagnostico.php`
- 📷 Teste Câmera: `/controle_sala/teste_camera.html`
- 🏠 Sistema Principal: `/controle_sala/index.php`

### 5. **Melhorias implementadas**

**✅ Sistema mais robusto:**
- Detecção automática de biblioteca indisponível
- Fallback para modo manual
- Melhor tratamento de erros
- Mensagens informativas (não alarmantes)

**✅ Interface aprimorada:**
- Indicadores visuais de status
- Loading durante inicialização
- Auto-focus no campo manual
- Mensagens de orientação

### 6. **Configuração HTTPS**

**Para produção (recomendado):**
```nginx
server {
    listen 443 ssl;
    server_name inscricaoeletronica.app.br;
    
    ssl_certificate /path/to/certificate.crt;
    ssl_certificate_key /path/to/private.key;
    
    location /salaodoturismo/controle_sala/ {
        # Configuração para o controle de sala
    }
}
```

### 7. **Permissões de navegador**

**Chrome:**
1. Clicar no ícone de câmera na barra de endereços
2. Selecionar "Sempre permitir"
3. Recarregar a página

**Firefox:**
1. Permitir quando solicitado
2. Verificar configurações em about:preferences#privacy

**Safari:**
1. Permitir acesso em preferências
2. Verificar configurações de privacidade

### 8. **Fallbacks implementados**

1. **Biblioteca QR não carrega** → Modo manual ativado
2. **Câmera negada** → Instruções e campo manual
3. **Erro de vídeo** → Fechamento automático + manual
4. **JavaScript desabilitado** → Formulário ainda funciona

### 9. **Monitoramento**

**Console do navegador mostra:**
- ✅ Status de carregamento das bibliotecas
- 📷 Tentativas de acesso à câmera
- 🎯 QR codes detectados
- ❌ Erros detalhados para diagnóstico

### 10. **Suporte técnico**

**Para mais diagnósticos:**
1. Abrir console do navegador (F12)
2. Acessar `diagnostico.php`
3. Verificar logs em tempo real
4. Testar campo manual sempre funciona

---

## 🎯 **RESUMO**: O sistema agora funciona mesmo se a câmera falhar!

- **Modo Câmera**: Para leitura rápida e contínua
- **Modo Manual**: Para inserção direta dos códigos
- **Modo Híbrido**: Alterna entre os dois conforme necessário

**Status atual**: ✅ Sistema robusto e funcional em qualquer situação
