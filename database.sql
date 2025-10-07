-- Script SQL para criar tabela de controle de acesso
-- Sistema de Controle de Sala - Salão do Turismo

-- Tabela para registrar os acessos aprovados
CREATE TABLE IF NOT EXISTS `acessos_aprovados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `inscricao_id` int(11) NOT NULL COMMENT 'ID da inscrição (extraído do QRCode após o ponto)',
  `programa_grade_id` int(11) NOT NULL,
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

-- Adicionar coluna tipo_qr se não existir (para bancos existentes)
ALTER TABLE `acessos_aprovados` 
ADD COLUMN IF NOT EXISTS `tipo_qr` int(2) NULL COMMENT 'Tipo do QRCode: 10=tipo1, 20=tipo2, 30/40=bloqueado' 
AFTER `status`;

-- Adicionar coluna inscricao_id se não existir e renomear se necessário
ALTER TABLE `acessos_aprovados` 
ADD COLUMN IF NOT EXISTS `inscricao_id` int(11) NULL COMMENT 'ID da inscrição (extraído do QRCode após o ponto)' 
AFTER `id`;

-- Caso exista codigo_inscricao, podemos manter as duas colunas para compatibilidade
-- ALTER TABLE `acessos_aprovados` DROP COLUMN IF EXISTS `codigo_inscricao`;

-- Tabela para configurações do sistema de controle
CREATE TABLE IF NOT EXISTS `controle_sala_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `liberacao_geral` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1=permite entrada livre para tipos 1 e 2',
  `programa_grade_ativo` int(11) NULL COMMENT 'ID da atividade em andamento',
  `data_atualizacao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `usuario_responsavel` varchar(100) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Configurações do sistema de controle de sala';

-- Inserir registro inicial de configuração
INSERT IGNORE INTO `controle_sala_config` (`id`, `liberacao_geral`) VALUES (1, 0);
