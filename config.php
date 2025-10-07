<?php
/**
 * Configuração do Sistema de Controle de Sala
 * Salão do Turismo
 */

// Inclui a configuração principal
require_once '../config.php';

/**
 * Classe para gerenciar o controle de acesso
 */
class ControleSala {
    private $pdo;
    
    public function __construct() {
        $this->pdo = conectarBanco();
    }
    
    /**
     * Método público para acessar o PDO (para debug)
     */
    public function getPdo() {
        return $this->pdo;
    }
    
    /**
     * Valida o formato do QRCode conforme as regras definidas
     */
    public function validarFormatoQRCode($qrcode) {
        // Remove espaços em branco
        $qrcode = trim($qrcode);
        
        // Verifica se contém um ponto (formato esperado: XX.YYYYYYYY)
        if (strpos($qrcode, '.') === false) {
            return [
                'valido' => false,
                'motivo' => 'Formato de QR Code inválido (deve conter um ponto)',
                'tipo' => null,
                'inscricao_id' => null
            ];
        }
        
        // Divide o código pelo ponto
        $partes = explode('.', $qrcode, 2);
        
        if (count($partes) != 2 || empty($partes[1])) {
            return [
                'valido' => false,
                'motivo' => 'Formato de QR Code inválido (formato esperado: XX.YYYYYYYY - valor após ponto não pode ser vazio)',
                'tipo' => null,
                'inscricao_id' => null
            ];
        }
        
        $tipoQr = $partes[0];
        $inscricaoId = $partes[1];
        
        // Valida se o tipo é numérico e se a inscrição ID é válida
        if (!is_numeric($tipoQr) || !is_numeric($inscricaoId)) {
            return [
                'valido' => false,
                'motivo' => 'Tipo ou ID de inscrição não são numéricos',
                'tipo' => null,
                'inscricao_id' => null
            ];
        }
        
        $tipoQr = intval($tipoQr);
        $inscricaoId = intval($inscricaoId);
        
        // Determina se o acesso é permitido baseado no tipo
        switch ($tipoQr) {
            case 10:
                return [
                    'valido' => true,
                    'tipo' => 10,
                    'tipo_participante' => 1, // Corresponde ao tipo 1 na tabela participante_selecoes
                    'motivo' => 'QR Code tipo 10 - Acesso permitido',
                    'codigo_inscricao' => $inscricaoId, // Para tipo 10, é o código de inscrição
                    'inscricao_id' => null // Será obtido após busca no banco
                ];
                
            case 20:
                return [
                    'valido' => true,
                    'tipo' => 20,
                    'tipo_participante' => 2, // Corresponde ao tipo 2 na tabela participante_selecoes
                    'motivo' => 'QR Code tipo 20 - Acesso permitido',
                    'codigo_inscricao' => null,
                    'participante_id' => $inscricaoId // Para tipo 20, é o ID do participante
                ];
                
            case 30:
                return [
                    'valido' => false,
                    'tipo' => 30,
                    'tipo_participante' => 3, // Corresponde ao tipo 3 na tabela participante_selecoes
                    'motivo' => 'QR Code tipo 30 - Acesso negado por política',
                    'codigo_inscricao' => null,
                    'inscricao_id' => $inscricaoId
                ];
                
            case 40:
                return [
                    'valido' => false,
                    'tipo' => 40,
                    'tipo_participante' => 4, // Corresponde ao tipo 4 na tabela participante_selecoes
                    'motivo' => 'QR Code tipo 40 - Acesso negado por política',
                    'codigo_inscricao' => null,
                    'inscricao_id' => $inscricaoId
                ];
                
            default:
                return [
                    'valido' => false,
                    'tipo' => $tipoQr,
                    'tipo_participante' => null,
                    'motivo' => 'Tipo de QR Code não reconhecido: ' . $tipoQr,
                    'codigo_inscricao' => null,
                    'inscricao_id' => $inscricaoId
                ];
        }
    }
    
    /**
     * Verifica se um QR Code pode ter acesso
     */
    public function verificarAcesso($qrcode, $programaGradeId = null) {
        try {
            // Primeira validação: formato do QRCode
            $validacao = $this->validarFormatoQRCode($qrcode);
            
            if (!$validacao['valido']) {
                return [
                    'acesso' => false,
                    'motivo' => $validacao['motivo'],
                    'dados' => null,
                    'tipo_qr' => $validacao['tipo']
                ];
            }
            
            // VERIFICA LIBERAÇÃO GERAL - Se ativa, aprova automaticamente tipos válidos
            if ($this->isLiberacaoGeralAtiva()) {
                // Para liberação geral, aprovamos todos os tipos válidos (10, 20, 30, 40)
                // mas ainda precisamos de alguns dados básicos para o registro
                
                $dadosBasicos = null;
                $inscricao_id = null;
                
                if ($validacao['tipo'] == 10) {
                    // Buscar dados básicos para registro
                    $stmt = $this->pdo->prepare("SELECT * FROM inscricoes WHERE codigo_inscricao = ?");
                    $stmt->execute([$validacao['codigo_inscricao']]);
                    $dadosBasicos = $stmt->fetch();
                    $inscricao_id = $dadosBasicos ? $dadosBasicos['id'] : null;
                } elseif ($validacao['tipo'] == 20) {
                    // Para tipo 20, criar dados básicos
                    $participante_id = $validacao['participante_id'];
                    $dadosBasicos = ['id' => $participante_id, 'nome' => 'Participante (ID: ' . $participante_id . ')'];
                    $inscricao_id = $participante_id;
                } else {
                    // Para tipos 30, 40
                    $stmt = $this->pdo->prepare("SELECT * FROM inscricoes WHERE id = ?");
                    $stmt->execute([$validacao['inscricao_id']]);
                    $dadosBasicos = $stmt->fetch();
                    $inscricao_id = $validacao['inscricao_id'];
                }
                
                // Buscar dados da programação se fornecido
                $programacao = null;
                if ($programaGradeId) {
                    $stmt = $this->pdo->prepare("
                        SELECT Id, tema, data, sala,
                               TIME_FORMAT(TIME(inicio), '%H:%i') as horario_inicio,
                               TIME_FORMAT(TIME(fim), '%H:%i') as horario_fim
                        FROM programa_grade 
                        WHERE Id = ?
                    ");
                    $stmt->execute([$programaGradeId]);
                    $programacao = $stmt->fetch();
                }
                
                return [
                    'acesso' => true,
                    'motivo' => 'Liberação geral ativa - Acesso aprovado automaticamente',
                    'dados' => $dadosBasicos,
                    'programacao' => $programacao,
                    'tipo_qr' => $validacao['tipo'],
                    'liberacao_geral' => true,
                    'inscricao_id' => $inscricao_id
                ];
            }
            
            // Segunda validação: buscar inscrição no banco
            if ($validacao['tipo'] == 10) {
                // Para tipo 10: buscar pelo código de inscrição na tabela inscricoes
                $stmt = $this->pdo->prepare("
                    SELECT i.* 
                    FROM inscricoes i 
                    WHERE i.codigo_inscricao = ?
                ");
                $stmt->execute([$validacao['codigo_inscricao']]);
                $inscricao = $stmt->fetch();
                
                if (!$inscricao) {
                    return [
                        'acesso' => false,
                        'motivo' => 'Código de inscrição ' . $validacao['codigo_inscricao'] . ' não encontrado no sistema',
                        'dados' => null,
                        'tipo_qr' => $validacao['tipo']
                    ];
                }
                
                // Atualizar o ID da inscrição para uso posterior
                $inscricao_id = $inscricao['id'];
                
            } elseif ($validacao['tipo'] == 20) {
                // Para tipo 20: usar o ID do participante diretamente
                // Não buscamos na tabela inscricoes, vamos direto para participante_selecoes
                $participante_id = $validacao['participante_id'];
                $inscricao = ['id' => $participante_id, 'nome' => 'Participante (ID: ' . $participante_id . ')'];
                $inscricao_id = $participante_id; // Para tipo 20, inscricao_id = participante_id
                
            } else {
                // Para tipos 30, 40: buscar pelo ID direto (se necessário)
                $stmt = $this->pdo->prepare("
                    SELECT i.* 
                    FROM inscricoes i 
                    WHERE i.id = ?
                ");
                $stmt->execute([$validacao['inscricao_id']]);
                $inscricao = $stmt->fetch();
                
                if (!$inscricao) {
                    return [
                        'acesso' => false,
                        'motivo' => 'ID de inscrição ' . $validacao['inscricao_id'] . ' não encontrado no sistema',
                        'dados' => null,
                        'tipo_qr' => $validacao['tipo']
                    ];
                }
                
                $inscricao_id = $validacao['inscricao_id'];
            }
            
            // Terceira validação: verificar se está na programação
            if ($programaGradeId) {
                if ($validacao['tipo'] == 20) {
                    // Para tipo 20: buscar diretamente na tabela participante_selecoes
                    // usando o participante_id como inscricao_id e tipo = 2
                    $participante_id = $validacao['participante_id'];
                    try {
                        $stmt = $this->pdo->prepare("
                            SELECT ps.*, pg.tema, pg.data, 
                                   TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio, 
                                   TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
                                   CONCAT(pg.data, ' ', TIME(pg.inicio)) as data_hora_inicio,
                                   CONCAT(pg.data, ' ', TIME(pg.fim)) as data_hora_fim,
                                   pg.sala
                            FROM participante_selecoes ps
                            INNER JOIN programa_grade pg ON pg.Id = ps.programa_grade_id
                            WHERE ps.inscricao_id = ? 
                            AND ps.programa_grade_id = ? 
                            AND ps.tipo = 2
                            AND ps.status = 'ativo'
                        ");
                        $stmt->execute([$participante_id, $programaGradeId]);
                    } catch (PDOException $e) {
                        // Se falhar com inscricao_id, tentar com outros nomes possíveis
                        if (strpos($e->getMessage(), 'inscricao_id') !== false) {
                            try {
                                $stmt = $this->pdo->prepare("
                                    SELECT ps.*, pg.tema, pg.data, 
                                           TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio, 
                                           TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
                                           CONCAT(pg.data, ' ', TIME(pg.inicio)) as data_hora_inicio,
                                           CONCAT(pg.data, ' ', TIME(pg.fim)) as data_hora_fim,
                                           pg.sala
                                    FROM participante_selecoes ps
                                    INNER JOIN programa_grade pg ON pg.Id = ps.programa_grade_id
                                    WHERE ps.inscricoes_id = ? 
                                    AND ps.programa_grade_id = ? 
                                    AND ps.tipo = 2
                                    AND ps.status = 'ativo'
                                ");
                                $stmt->execute([$participante_id, $programaGradeId]);
                            } catch (PDOException $e2) {
                                throw new Exception("Erro na estrutura da tabela participante_selecoes para tipo 20. Erro: " . $e2->getMessage());
                            }
                        } else {
                            throw $e;
                        }
                    }
                } else {
                    // Para tipos 10, 30, 40: buscar na tabela participante_selecoes com o tipo correto
                    try {
                        $stmt = $this->pdo->prepare("
                            SELECT ps.*, pg.tema, pg.data, 
                                   TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio, 
                                   TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
                                   CONCAT(pg.data, ' ', TIME(pg.inicio)) as data_hora_inicio,
                                   CONCAT(pg.data, ' ', TIME(pg.fim)) as data_hora_fim,
                                   pg.sala
                            FROM participante_selecoes ps
                            INNER JOIN programa_grade pg ON pg.Id = ps.programa_grade_id
                            WHERE ps.inscricao_id = ? 
                            AND ps.programa_grade_id = ? 
                            AND ps.tipo = ?
                            AND ps.status = 'ativo'
                        ");
                        $stmt->execute([$inscricao_id, $programaGradeId, $validacao['tipo_participante']]);
                    } catch (PDOException $e) {
                        // Se falhar com inscricao_id, tentar com outros nomes possíveis
                        if (strpos($e->getMessage(), 'inscricao_id') !== false) {
                            try {
                                $stmt = $this->pdo->prepare("
                                    SELECT ps.*, pg.tema, pg.data, 
                                           TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio, 
                                           TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
                                           CONCAT(pg.data, ' ', TIME(pg.inicio)) as data_hora_inicio,
                                           CONCAT(pg.data, ' ', TIME(pg.fim)) as data_hora_fim,
                                           pg.sala
                                    FROM participante_selecoes ps
                                    INNER JOIN programa_grade pg ON pg.Id = ps.programa_grade_id
                                    WHERE ps.inscricoes_id = ? 
                                    AND ps.programa_grade_id = ? 
                                    AND ps.tipo = ?
                                    AND ps.status = 'ativo'
                                ");
                                $stmt->execute([$inscricao_id, $programaGradeId, $validacao['tipo_participante']]);
                            } catch (PDOException $e2) {
                                // Tentar com id_inscricao
                                try {
                                    $stmt = $this->pdo->prepare("
                                        SELECT ps.*, pg.tema, pg.data, 
                                               TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio, 
                                               TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
                                               CONCAT(pg.data, ' ', TIME(pg.inicio)) as data_hora_inicio,
                                               CONCAT(pg.data, ' ', TIME(pg.fim)) as data_hora_fim,
                                               pg.sala
                                        FROM participante_selecoes ps
                                        INNER JOIN programa_grade pg ON pg.Id = ps.programa_grade_id
                                        WHERE ps.id_inscricao = ? 
                                        AND ps.programa_grade_id = ? 
                                        AND ps.tipo = ?
                                        AND ps.status = 'ativo'
                                    ");
                                    $stmt->execute([$inscricao_id, $programaGradeId, $validacao['tipo_participante']]);
                                } catch (PDOException $e3) {
                                    throw new Exception("Erro na estrutura da tabela participante_selecoes. Verifique o nome da coluna que referencia inscricoes. Erro: " . $e3->getMessage());
                                }
                            }
                        } else {
                            throw $e;
                        }
                    }
                }
                $programacao = $stmt->fetch();
                
                if (!$programacao) {
                    return [
                        'acesso' => false,
                        'motivo' => 'Participante não está inscrito nesta atividade específica (Tipo ' . $validacao['tipo'] . ' não encontrado)',
                        'dados' => $inscricao,
                        'tipo_qr' => $validacao['tipo'],
                        'programacao' => null
                    ];
                }
                
                // Verificar se já foi registrado acesso para esta atividade
                try {
                    $stmt = $this->pdo->prepare("
                        SELECT COUNT(*) as total 
                        FROM acessos_aprovados 
                        WHERE inscricao_id = ? 
                        AND programa_grade_id = ? 
                        AND status IN ('aprovado', 'liberado_geral')
                        AND DATE(data_acesso) = CURDATE()
                    ");
                    $stmt->execute([$inscricao_id, $programaGradeId]);
                } catch (PDOException $e) {
                    // Se a coluna inscricao_id não existe na tabela acessos_aprovados
                    // usar codigo_inscricao (compatibilidade com versão anterior)
                    $stmt = $this->pdo->prepare("
                        SELECT COUNT(*) as total 
                        FROM acessos_aprovados 
                        WHERE codigo_inscricao = ? 
                        AND programa_grade_id = ? 
                        AND status IN ('aprovado', 'liberado_geral')
                        AND DATE(data_acesso) = CURDATE()
                    ");
                    $stmt->execute([$inscricao['codigo_inscricao'] ?? $inscricao_id, $programaGradeId]);
                }
                $acesso_existente = $stmt->fetch();
                
                if ($acesso_existente && $acesso_existente['total'] > 0) {
                    return [
                        'acesso' => true,
                        'motivo' => 'Acesso já registrado anteriormente hoje para esta atividade',
                        'dados' => $inscricao,
                        'programacao' => $programacao,
                        'tipo_qr' => $validacao['tipo'],
                        'ja_registrado' => true
                    ];
                }
                
            } else {
                // Sem atividade específica - verifica se tem alguma programação válida para este tipo
                try {
                    $stmt = $this->pdo->prepare("
                        SELECT ps.*, pg.tema, pg.data, 
                               TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio, 
                               TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
                               CONCAT(pg.data, ' ', TIME(pg.inicio)) as data_hora_inicio,
                               CONCAT(pg.data, ' ', TIME(pg.fim)) as data_hora_fim,
                               pg.sala
                        FROM participante_selecoes ps
                        INNER JOIN programa_grade pg ON pg.Id = ps.programa_grade_id
                        WHERE ps.inscricao_id = ? 
                        AND ps.tipo = ?
                        AND ps.status = 'ativo'
                        ORDER BY pg.data ASC, pg.sala ASC, TIME(pg.inicio) ASC
                    ");
                    $stmt->execute([$inscricao_id, $validacao['tipo_participante']]);
                } catch (PDOException $e) {
                    // Tentar com outros nomes de coluna possíveis
                    if (strpos($e->getMessage(), 'inscricao_id') !== false) {
                        try {
                            $stmt = $this->pdo->prepare("
                                SELECT ps.*, pg.tema, pg.data, 
                                       TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio, 
                                       TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
                                       CONCAT(pg.data, ' ', TIME(pg.inicio)) as data_hora_inicio,
                                       CONCAT(pg.data, ' ', TIME(pg.fim)) as data_hora_fim,
                                       pg.sala
                                FROM participante_selecoes ps
                                INNER JOIN programa_grade pg ON pg.Id = ps.programa_grade_id
                                WHERE ps.id_inscricao = ? 
                                AND ps.tipo = ?
                                AND ps.status = 'ativo'
                                ORDER BY pg.data ASC, pg.sala ASC, TIME(pg.inicio) ASC
                            ");
                            $stmt->execute([$inscricao_id, $validacao['tipo_participante']]);
                        } catch (PDOException $e2) {
                            throw new Exception("Erro na estrutura da tabela participante_selecoes: " . $e2->getMessage());
                        }
                    } else {
                        throw $e;
                    }
                }
                $programacoes = $stmt->fetchAll();
                
                if (empty($programacoes)) {
                    return [
                        'acesso' => false,
                        'motivo' => 'Participante não possui programação ativa no sistema para o tipo ' . $validacao['tipo'],
                        'dados' => $inscricao,
                        'tipo_qr' => $validacao['tipo'],
                        'programacao' => null
                    ];
                }
                
                $programacao = $programacoes[0]; // Primeira programação encontrada
            }
            
            // Se chegou até aqui, o acesso é válido
            return [
                'acesso' => true,
                'motivo' => 'Acesso autorizado - Participante confirmado na programação',
                'dados' => $inscricao,
                'programacao' => $programacao,
                'tipo_qr' => $validacao['tipo'],
                'inscricao_id' => $inscricao_id,
                'ja_registrado' => false
            ];
            
        } catch (Exception $e) {
            return [
                'acesso' => false,
                'motivo' => 'Erro no sistema: ' . $e->getMessage(),
                'dados' => null,
                'tipo_qr' => null
            ];
        }
    }
    
    /**
     * Registra um acesso aprovado
     */
    public function registrarAcesso($inscricaoId, $programaGradeId, $qrcode, $status = 'aprovado', $observacoes = null, $tipoQr = null) {
        try {
            // Montar observações com informações do tipo de QRCode
            $observacoesCompletas = $observacoes;
            if ($tipoQr) {
                $observacoesCompletas .= ($observacoes ? ' | ' : '') . "Tipo QR: {$tipoQr}";
            }
            
            // A tabela real usa codigo_inscricao (varchar), não inscricao_id (int)
            // Vamos usar codigo_inscricao diretamente
            $stmt = $this->pdo->prepare("
                INSERT INTO acessos_aprovados 
                (codigo_inscricao, programa_grade_id, qrcode_lido, status, observacoes, ip_dispositivo, user_agent)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $inscricaoId, // Vai como string no campo codigo_inscricao
                $programaGradeId,
                $qrcode,
                $status,
                $observacoesCompletas,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
            return true;
        } catch (Exception $e) {
            error_log("Erro ao registrar acesso: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verifica se a liberação geral está ativada
     */
    public function isLiberacaoGeralAtiva() {
        try {
            $stmt = $this->pdo->prepare("SELECT liberacao_geral FROM controle_sala_config WHERE id = 1");
            $stmt->execute();
            $config = $stmt->fetch();
            
            return $config ? (bool)$config['liberacao_geral'] : false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Alterna o estado da liberação geral
     */
    public function alternarLiberacaoGeral($ativar, $usuarioResponsavel = null) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE controle_sala_config 
                SET liberacao_geral = ?, usuario_responsavel = ?, data_atualizacao = NOW()
                WHERE id = 1
            ");
            
            return $stmt->execute([$ativar ? 1 : 0, $usuarioResponsavel]);
        } catch (Exception $e) {
            error_log("Erro ao alterar liberação geral: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Lista as atividades da programação
     */
    public function listarProgramacao() {
        try {
            $stmt = $this->pdo->prepare("
                SELECT pg.*,
                       COUNT(ps.id) as total_inscritos,
                       TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio,
                       TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
                       CONCAT(pg.data, ' ', TIME(pg.inicio)) as data_hora_inicio
                FROM programa_grade pg
                LEFT JOIN participante_selecoes ps ON ps.programa_grade_id = pg.Id 
                    AND ps.tipo IN (1, 2) AND ps.status = 'ativo'
                GROUP BY pg.Id
                ORDER BY pg.data ASC, pg.sala ASC, TIME(pg.inicio) ASC, pg.tema ASC
            ");
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Erro ao listar programação: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Busca informações de uma atividade específica
     */
    public function buscarAtividade($programaGradeId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT pg.*,
                       TIME_FORMAT(TIME(pg.inicio), '%H:%i') as horario_inicio,
                       TIME_FORMAT(TIME(pg.fim), '%H:%i') as horario_fim,
                       CONCAT(pg.data, ' ', TIME(pg.inicio)) as data_hora_inicio
                FROM programa_grade pg
                WHERE pg.Id = ?
            ");
            $stmt->execute([$programaGradeId]);
            
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Erro ao buscar atividade: " . $e->getMessage());
            return null;
        }
    }
}
?>
