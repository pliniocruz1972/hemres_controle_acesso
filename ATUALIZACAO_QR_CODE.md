# Atualização do Sistema de Controle de Sala
## Salão do Turismo - Validação de QR Code

### Resumo das Alterações Implementadas

#### 1. **Novo Formato de QR Code**
- **Formato anterior**: Baseado em tamanho de string e caracteres específicos
- **Formato atual**: `TIPO.VALOR` onde:
  - **Tipo 10**: `10.CODIGO_INSCRICAO` (ex: `10.ABC1234567`)
  - **Tipo 20**: `20.ID_INSCRICAO` (ex: `20.3731452383`)

#### 2. **Lógica de Busca Inteligente**
| Tipo QR | Busca Por | Exemplo | Descrição |
|---------|-----------|---------|-----------|
| 10 | `codigo_inscricao` | `10.ABC1234567` | Busca na tabela `inscricoes` pelo campo `codigo_inscricao` |
| 20 | `id` direto | `20.3731452383` | Busca na tabela `inscricoes` pelo campo `id` |
| 30 | N/A | `30.QUALQUER` | Bloqueado - não faz busca |
| 40 | N/A | `40.QUALQUER` | Bloqueado - não faz busca |

#### 3. **Mapeamento dos Tipos na Tabela**
| Tipo QR | Tipo na Tabela | Status | 
|---------|----------------|---------|
| 10 | 1 | ✅ LIBERADO |
| 20 | 2 | ✅ LIBERADO |
| 30 | 3 | ❌ BLOQUEADO |
| 40 | 4 | ❌ BLOQUEADO |

#### 3. **Validação Implementada**

1. **Formato**: Verifica se contém ponto separador
2. **Tipo**: Extrai e valida o tipo (10, 20, 30, 40)
3. **ID**: Extrai o ID da inscrição após o ponto
4. **Banco**: Busca a inscrição pelo ID na tabela `inscricoes`
5. **Programação**: Verifica na tabela `participante_selecoes` se:
   - `inscricao_id` = ID extraído do QR
   - `programa_grade_id` = Atividade selecionada
   - `tipo` = Tipo correspondente (1 para QR 10, 2 para QR 20)
   - `status` = 'ativo'

#### 4. **Exemplo de Funcionamento**

**Para o QR Code `10.ABC1234567`:**
- **Tipo**: 10 (permitido)
- **Valor**: ABC1234567 (código de inscrição)
- **Busca**: `SELECT * FROM inscricoes WHERE codigo_inscricao = 'ABC1234567'`
- **Resultado**: Obtém o `id` da inscrição (ex: 3731452383)
- **Validação**: `SELECT * FROM participante_selecoes WHERE inscricao_id = 3731452383 AND programa_grade_id = [ATIVIDADE] AND tipo = 1`

**Para o QR Code `20.3731452383`:**
- **Tipo**: 20 (permitido)
- **Valor**: 3731452383 (ID direto da inscrição)
- **Busca**: `SELECT * FROM inscricoes WHERE id = 3731452383`
- **Validação**: `SELECT * FROM participante_selecoes WHERE inscricao_id = 3731452383 AND programa_grade_id = [ATIVIDADE] AND tipo = 2`

#### 5. **Alterações no Banco de Dados**

```sql
-- Nova estrutura da tabela acessos_aprovados
ALTER TABLE acessos_aprovados 
ADD COLUMN inscricao_id int(11) NULL COMMENT 'ID da inscrição extraído do QRCode';

ALTER TABLE acessos_aprovados 
ADD COLUMN tipo_qr int(2) NULL COMMENT 'Tipo do QRCode: 10, 20, 30, 40';
```

#### 6. **Arquivos Modificados**

- ✅ **config.php**: Nova lógica de validação
- ✅ **index.php**: Atualização da interface e chamadas
- ✅ **database.sql**: Estrutura atualizada
- ✅ **teste_validacao_qr.php**: Testes com novo formato

#### 7. **Melhorias na Interface**

- Exibição detalhada do tipo de QR Code
- Informações sobre sala, horário e atividade
- Mensagens mais claras sobre o motivo de bloqueio
- Instruções atualizadas com novo formato

#### 8. **Controle de Duplicatas**

- Verifica se já foi registrado acesso no mesmo dia
- Evita registros duplicados na tabela `acessos_aprovados`
- Exibe mensagem "ACESSO JÁ REGISTRADO" quando apropriado

#### 9. **Testes Disponíveis**

Execute `teste_validacao_qr.php` para verificar:
- Validação de diferentes tipos de QR Code
- Formatação correta das mensagens
- Extração correta de IDs e tipos

### Como Testar

1. Acesse o sistema principal: `index.php`
2. Para testes: `teste_validacao_qr.php`
3. Use QR Codes no formato: 
   - **Tipo 10**: `10.ABC1234567` (código de inscrição)
   - **Tipo 20**: `20.3731452383` (ID direto)
4. Verifique se a validação funciona conforme esperado

**Agora o sistema busca corretamente:**
- **QR tipo 10**: Busca por `codigo_inscricao` na tabela `inscricoes` 
- **QR tipo 20**: Busca por `id` direto na tabela `inscricoes`
- **Ambos**: Validam na tabela `participante_selecoes` com o tipo correto (1 ou 2)
