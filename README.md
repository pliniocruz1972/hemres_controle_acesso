# 🚪 Sistema de Controle de Acesso - Sala de Eventos

Sistema web móvel para controle automatizado de acesso às salas de eventos, com validação por QR Code e verificação de programação específica por atividade.

## 📋 Descrição

O **Sistema de Controle de Acesso** é uma aplicação web otimizada para dispositivos móveis que permite o controle eficiente do acesso às salas de eventos. O sistema utiliza leitura de QR Code via câmera do dispositivo ou entrada manual, verificando se o participante está inscrito na atividade específica em andamento.

Desenvolvido Full Stack por Plínio Cruz.

Desenvolvido especificamente para o **Salão do Turismo**, o sistema oferece interface intuitiva, liberação geral para completar salas, relatórios em tempo real e histórico completo de acessos.

## ✨ Funcionalidades

### 📱 **Interface Mobile-First**
- Design responsivo otimizado para smartphones
- Interface touch-friendly para operação rápida na porta do evento
- Funcionamento em tempo real com feedback visual imediato

### 🔍 **Leitura de QR Code**
- **Câmera integrada**: Leitura automática via câmera do dispositivo
- **Entrada manual**: Campo para digitação manual do código
- **Validação em tempo real**: Verificação instantânea da programação

### 🎯 **Controles de Acesso**
- **Verificação por atividade**: Controle específico por programação selecionada
- **Liberação geral**: Modo para permitir entrada livre de tipos 1 e 2
- **Múltiplos tipos de QR**: Suporte a diferentes formatos de códigos
- **Registro detalhado**: Log completo com data, hora e detalhes

### 📊 **Dashboard e Relatórios**
- **Estatísticas em tempo real**: Contadores ao vivo dos acessos
- **Separação por status**: Métricas detalhadas por tipo de acesso
- **Histórico de acessos**: Lista dos últimos acessos realizados
- **Relatórios por data**: Filtros e exportação de dados

### 🔒 **Segurança e Auditoria**
- **Registro de IP**: Rastreamento do dispositivo de origem
- **User Agent**: Identificação do navegador/dispositivo
- **Log de ações**: Histórico completo para auditoria
- **Validação dupla**: Controles robustos de integridade

## 🛠️ Tecnologias

- **Backend**: PHP 7.4+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Banco de Dados**: MySQL 5.7+ / MariaDB 10.3+
- **UI Framework**: Bootstrap 5.3
- **Ícones**: Font Awesome 6.4
- **QR Code Reader**: jsQR Library integrada
- **Câmera**: getUserMedia API para acesso nativo

## 📝 Tipos de QR Code Suportados

| Formato | Exemplo | Status | Descrição |
|---------|---------|--------|-----------|
| `10.CODIGO` | `10.3731452383` | ✅ **Pode entrar** | Código de inscrição - Tipo 1 (Visitantes) |
| `20.ID` | `20.12345678` | ✅ **Pode entrar** | ID do participante - Tipo 2 (Expositores) |
| `30.VALOR` | `30.1234567` | ❌ **Acesso negado** | Código de palestrante/organização |
| `40.VALOR` | `40.9876543` | ❌ **Acesso negado** | Código de patrocinador/VIP |

## 🚀 Instalação

### Pré-requisitos
```bash
- PHP 7.4 ou superior
- MySQL 5.7+ ou MariaDB 10.3+
- Extensões PHP: PDO, PDO_MySQL, JSON
- Navegador com suporte a getUserMedia() para câmera
- Tabelas do sistema principal: inscricoes, programa_grade, participante_selecoes
```

### Instalação Rápida

1. **Clone/Copie os arquivos**
```bash
# Copie todos os arquivos para a pasta controle_sala/
cp -r controle_sala/ /seu-servidor/path/
```

2. **Configure o banco de dados**
```bash
# O sistema usa o config.php principal da pasta pai
# Certifique-se que as credenciais estão corretas
```

3. **Execute a instalação automática**
```bash
# Acesse via navegador
http://seu-servidor/controle_sala/install.php
```

4. **Inicie o sistema**
```bash
# Acesse a interface principal
http://seu-servidor/controle_sala/
```

### Instalação Manual

1. **Criar as tabelas do banco**
```sql
-- Execute o script SQL incluído
mysql -u usuario -p database < database.sql
```

2. **Configurar permissões**
```bash
# Definir permissões adequadas para o diretório
chmod 755 controle_sala/
chmod 644 controle_sala/*.php
```

## 🗄️ Estrutura do Banco de Dados

### Tabela: `acessos_aprovados`
```sql
CREATE TABLE IF NOT EXISTS `acessos_aprovados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `inscricao_id` int(11) NOT NULL COMMENT 'ID da inscrição (extraído do QRCode após o ponto)',
  `programa_grade_id` int(11) NOT NULL COMMENT 'ID da atividade/programação',
  `qrcode_lido` text NOT NULL COMMENT 'QRCode completo lido (ex: 10.3731452383)',
  `data_acesso` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('aprovado','negado','liberado_geral') DEFAULT 'aprovado',
  `tipo_qr` int(2) NULL COMMENT 'Tipo do QRCode: 10=tipo1, 20=tipo2, 30/40=bloqueado',
  `observacoes` text NULL,
  `ip_dispositivo` varchar(45) NULL,
  `user_agent` text NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_inscricao_id` (`inscricao_id`),
  INDEX `idx_programa_grade` (`programa_grade_id`),
  INDEX `idx_data_acesso` (`data_acesso`),
  INDEX `idx_status` (`status`),
  INDEX `idx_tipo_qr` (`tipo_qr`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Registra todos os acessos aprovados no controle de sala';
```

### Tabela: `controle_sala_config`
```sql
CREATE TABLE IF NOT EXISTS `controle_sala_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `liberacao_geral` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1=permite entrada livre para tipos 1 e 2',
  `programa_grade_ativo` int(11) NULL COMMENT 'ID da atividade em andamento',
  `data_atualizacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `usuario_responsavel` varchar(100) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Configurações do sistema de controle de sala';
```

## 📱 Uso do Sistema

### Para Operadores na Porta

1. **Selecionar Atividade**
   - Escolha a atividade/programação em andamento
   - Ou ative "Liberação Geral" se necessário

2. **Iniciar Leitura**
   - Clique em "INICIAR LEITOR QR CODE"
   - Aponte a câmera para o QR Code
   - Ou digite manualmente o código

3. **Verificar Resultado**
   - 🟢 **Verde**: Acesso liberado
   - 🔴 **Vermelho**: Acesso negado
   - 🟡 **Amarelo**: Liberação geral (qualquer tipo 1 ou 2)

4. **Acompanhar Registros**
   - Todos os acessos são registrados automaticamente
   - Visualize estatísticas em tempo real na tela

### Para Administradores

1. **Configurar Atividades**
   - Selecione a programação ativa no dropdown
   - Monitore os acessos por atividade específica

2. **Liberação Geral**
   - Ative quando necessário completar a sala
   - Permite entrada de qualquer participante tipo 1 ou 2
   - Todos os acessos continuam sendo registrados

3. **Relatórios**
   - Acesse `/relatorios.php` para dados consolidados
   - Filtre por data, status ou atividade
   - Exporte dados para análise

## 🔧 Configuração

### Modos de Operação
```php
// Controle por atividade específica
$programa_grade_id = 123;  // ID da atividade selecionada

// Liberação geral ativa
$liberacao_geral = true;   // Permite tipos 1 e 2 livremente
```

### Validações do Sistema
```php
// Tipos de QR aceitos
$tipos_permitidos = [10, 20];  // Apenas tipos 1 e 2

// Verificação de programação
$verifica_programacao = true;   // Se não liberação geral

// Registro obrigatório
$registrar_todos_acessos = true;
```

## 📊 API Endpoints

### POST `/`
**Verificar QR Code**
```json
{
  "action": "verificar_qr",
  "qrcode": "10.3731452383",
  "programa_id": 123
}
```

**Resposta de Sucesso (Aprovado):**
```json
{
  "success": true,
  "acesso": true,
  "status": "aprovado",
  "message": "ACESSO LIBERADO",
  "participante": "Nome do Participante",
  "tipo_qr": 10,
  "inscricao_id": 3731452383
}
```

**Resposta de Sucesso (Liberação Geral):**
```json
{
  "success": true,
  "acesso": true,
  "status": "liberado_geral",
  "message": "ENTRADA LIBERADA (Liberação Geral)",
  "participante": "Nome do Participante",
  "tipo_qr": 20,
  "liberacao_geral": true
}
```

**Resposta de Erro:**
```json
{
  "success": false,
  "acesso": false,
  "status": "negado",
  "message": "ACESSO NEGADO - Participante não inscrito nesta atividade",
  "tipo_qr": 10
}
```

### POST `/`
**Alternar Liberação Geral**
```json
{
  "action": "toggle_liberacao"
}
```

## 🔍 Validações do Sistema

### ✅ Acesso Liberado Quando:
- QR Code tipo **10** ou **20** válido
- Participante encontrado no sistema
- **Modo específico**: Inscrito na atividade selecionada
- **Liberação geral**: Qualquer participante tipo 1 ou 2

### ❌ Acesso Negado Quando:
- QR Code tipo **30** ou **40**
- Formato de QR inválido
- Participante não encontrado
- **Modo específico**: Não inscrito na atividade
- Participante com status inativo

### 📝 Tipos de Registro:
- **aprovado**: Acesso por verificação específica de programação
- **liberado_geral**: Acesso por liberação geral ativa
- **negado**: Tentativa de acesso negada

## 🎨 Interface e Usabilidade

### 🖥️ Design Responsivo
- **Cores**: Sistema de cores intuitivo (verde/vermelho/amarelo)
- **Layout**: Otimizado para uso em smartphones na porta
- **Botões**: Grandes e acessíveis para operação rápida
- **Feedback**: Visual e sonoro para confirmações

### 📱 Compatibilidade
- **iOS**: Safari 13+, Chrome iOS
- **Android**: Chrome 70+, Firefox 68+, Samsung Internet
- **Tablets**: iPad, Android tablets
- **Recursos**: Câmera obrigatória, conexão de internet

## 📈 Relatórios e Monitoramento

### 📊 Dashboard Principal
- Contador de acessos em tempo real
- Últimos acessos realizados
- Status da liberação geral
- Atividade atualmente selecionada

### 📋 Relatórios Detalhados
- **Por data**: Filtro de período específico
- **Por status**: Aprovados, negados, liberação geral
- **Por atividade**: Dados por programação
- **Exportação**: Dados tabulares para análise

### 🔍 Auditoria
- Registro completo de todos os acessos
- IP e navegador de cada operação
- Histórico imutável para verificações
- Logs de alterações de configuração

## 🔧 Arquivos de Configuração

### Estrutura Principal
```
controle_sala/
├── index.php                    # Interface principal
├── config.php                   # Classe ControleSala e lógica
├── relatorios.php               # Relatórios e estatísticas
├── install.php                 # Instalação automática
├── database.sql                # Script de criação de tabelas
├── diagnostico.php             # Verificações do sistema
├── qrcodereader/               # Biblioteca QR Code
│   └── dist/
│       ├── js/
│       ├── css/
│       └── audio/
├── debug_*.php                 # Scripts de debug/teste
├── teste_*.php                 # Scripts de teste
├── *.md                        # Documentação técnica
└── README.md                   # Esta documentação
```

## 🐛 Diagnóstico e Troubleshooting

### 🔍 Ferramentas de Debug
- **diagnostico.php**: Verificação completa do sistema
- **debug_*.php**: Scripts específicos para testes
- **teste_*.php**: Testes de funcionalidades

### ❌ Problemas Comuns

#### 1. **Câmera não funciona**
```bash
# Soluções:
- Verificar permissões do navegador
- Usar HTTPS (obrigatório para câmera)
- Testar entrada manual como alternativa
- Verificar se o dispositivo tem câmera
```

#### 2. **QR Code não reconhecido**
```bash
# Soluções:
- Verificar iluminação adequada
- Limpar lente da câmera
- Testar com entrada manual
- Verificar formato do QR (XX.YYYYYYYY)
```

#### 3. **Participante não encontrado**
```bash
# Verificações:
- Confirmar cadastro no sistema principal
- Verificar inscrição na atividade (se modo específico)
- Testar liberação geral se apropriado
- Consultar logs de debug
```

### 📊 Logs do Sistema
- **Banco de dados**: Tabela `acessos_aprovados`
- **PHP**: Logs do servidor web
- **JavaScript**: Console do navegador
- **Auditoria**: Registros completos com IP/User-Agent

## 🔒 Segurança

### 🛡️ Medidas Implementadas
- **Validação servidor**: Todas as regras no backend
- **Prepared Statements**: Proteção contra SQL Injection
- **Sanitização**: Limpeza de dados de entrada
- **Log de auditoria**: Rastreamento completo de ações
- **Controle de acesso**: Validação de tipos permitidos

### 🔐 Recomendações de Segurança
- **HTTPS obrigatório**: Para acesso à câmera
- **Firewall**: Configuração adequada do servidor
- **Backup**: Dados críticos regularmente
- **Monitoramento**: Logs de acesso e atividade
- **Atualizações**: Sistema e dependências sempre atualizados

## 🤝 Contribuição

1. **Fork o projeto**
2. **Crie uma branch** (`git checkout -b feature/nova-funcionalidade`)
3. **Commit suas mudanças** (`git commit -am 'Adiciona nova funcionalidade'`)
4. **Push para a branch** (`git push origin feature/nova-funcionalidade`)
5. **Abra um Pull Request**

## 📄 Licença

Este projeto está sob a licença MIT. Veja o arquivo `LICENSE` para mais detalhes.

## 👨‍💻 Desenvolvimento

**Sistema de Controle de Acesso v2.0**  
Desenvolvido para otimizar o controle de acesso em eventos.

### Roadmap
- [ ] PWA completa com funcionamento offline
- [ ] Notificações push para administradores
- [ ] Dashboard administrativo expandido
- [ ] Relatórios em PDF/Excel
- [ ] Integração com sistema de badges
- [ ] Suporte a múltiplos eventos simultâneos
- [ ] API REST completa para integrações

---

💡 **Dica**: Para melhor experiência, utilize dispositivos com boa qualidade de câmera e conexão estável à internet. Configure HTTPS para acesso total à câmera do dispositivo.

