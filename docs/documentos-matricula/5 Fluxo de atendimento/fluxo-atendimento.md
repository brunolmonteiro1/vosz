# Fluxo de Atendimento — matrícula com o Caderno da Família (kit v1.4)

Instituto Vosz · Vosz Acompanha · 04/12/2026

Este pacote define como o sistema gera os documentos de matrícula. Os textos jurídicos estão no kit v1.4 (VZ-01 a VZ-19). O Caderno da Família (CAD-01) é a montagem desses textos num documento único, com uma assinatura.

## 1. Arquivos deste pacote

| Arquivo | Para quê |
|---|---|
| CAD-01 Caderno da Familia (.pdf e .docx) | Modelo de referência do documento que o sistema deve gerar na matrícula inicial (versão bolsa integral) |
| ROT-01 Roteiro da Conversa de Matricula (.pdf e .docx) | Roteiro da Bruna: antes, conversa, escolhas, assinatura e via |
| d_fluxo.png | Diagrama das 5 etapas, para o tutorial e o deck |
| VZ-16 Politica Interna (.pdf) | Regras de modalidade e classificação (uso interno) |
| fluxo-atendimento.md | Esta especificação |

## 2. Etapas da matrícula

1. **Antes (sistema):** Bruna confere o cadastro e escolhe a situação. O sistema gera a "versão para leitura" (marca d'água "PARA LEITURA · NÃO ASSINAR") e a Bruna envia à família 2 ou 3 dias antes.
2. **Conversa (~20 min):** leitura dos temas do ROT-01.
3. **Escolhas (~10 min):** Bruna registra na tela, com a família, as escolhas do VZ-06, VZ-07, VZ-08 e VZ-09.
4. **Assinatura (~5 min):** o sistema gera a "versão final". Download → plataforma de assinatura (manual) → assinatura do responsável legal.
5. **Via (mesmo dia):** assinatura do Instituto (Bruno Lima Monteiro, Diretor) → upload do PDF assinado → status emitido / assinado / via entregue, com forma de entrega (online ou presencial; "impresso" opcional).

## 3. O que a Bruna escolhe e o que o sistema monta

A Bruna escolhe só a **situação**. O sistema monta o conteúdo.

| Situação | Documento gerado | Conteúdo |
|---|---|---|
| Matrícula inicial | CAD-01 | Abertura + Parte 1 (VZ-01, VZ-14) + Parte 2 (VZ-02, VZ-03, VZ-04 **ou** VZ-05, VZ-06, VZ-07, VZ-08, VZ-09) + Parte 3 (folha de assinaturas) |
| Rematrícula do semestre | Pacote curto | VZ-02 + VZ-03 (+ VZ-06 e VZ-09 se mudaram; + VZ-04/05 se vencer no semestre) + folha de assinatura |
| Renovação anual | Pacote de renovação | VZ-02 + VZ-03 + VZ-04/05 + VZ-06 + VZ-09 + folha de assinatura |
| Avulsos | Documento próprio | VZ-10, VZ-11, VZ-12, VZ-17, VZ-18, VZ-19 (fluxo aprovado no plano) |

Regras:
- VZ-04 se a modalidade for bolsa integral; VZ-05 se houve proposta de contribuição aprovada pela Coordenação (VZ-16 §8).
- VZ-07 entra sempre, com "autorizo" ou "não autorizo" por finalidade. Recusa não bloqueia a matrícula.
- VZ-17 é avulso, um por remédio, quando houver.
- VZ-13 (edital), VZ-15, VZ-16, ROT-01 e o manual nunca vão para a família.

## 4. Estrutura do CAD-01 (como montar)

1. **Capa:** símbolo oficial, "Caderno da Família", slogan "Nós ensinamos que é permitido sonhar." (exatamente assim).
2. **Abertura (fixa):** Palavra da Diretoria, três princípios, o que nos move, missão, visão, valores e jornada em 6 passos, como no modelo.
3. **Parte 1 — Para ler e guardar:** VZ-01 a partir do item 2 (sem a carta e sem o "Quem somos", que estão na abertura; sem a tabela do item 9) + VZ-14. Sem recibos individuais.
4. **Parte 2 — Para assinar** (fonte 12): VZ-02, VZ-03, VZ-04/05, VZ-06, VZ-07, VZ-08, VZ-09, em texto corrido, sem quebra de página entre eles e sem assinaturas individuais. A identificação completa fica só no VZ-02; os demais termos não repetem o bloco de identificação.
5. **Parte 3 — Assinaturas:** lista de aceite (VZ-02 com destaque da cláusula 3, VZ-03, VZ-04/05, VZ-06, VZ-07, VZ-08, VZ-09, e recebimento do VZ-01 e do VZ-14), local e data, assinatura do responsável legal e do Instituto.

## 5. Campos preenchidos pelo sistema

| Onde | Campos |
|---|---|
| VZ-02 | semestre, ano, nº da matrícula, data de emissão, versão do modelo; responsável legal (nome, CPF, RG, vínculo, documento de guarda, endereço, telefone, e-mail); criança (nome civil, nome social, nascimento, CPF ou certidão, código); escola, série, turno escolar; turma, turno, início e fim do semestre; cláusula 6.6 (modalidade, nº e vigência do termo, percentual e valor quando houver) |
| VZ-04 | nº do termo, edital de referência, vigência, data da análise e profissional |
| VZ-05 | nº, emissão, vigência, modalidade, percentual, valor de referência (R$ 300), contribuição, vencimento dia 10, data da análise |
| VZ-06 | autorizados (nome, documento, telefone, vínculo), opção de saída desacompanhada (só a partir de 12 anos) e trajeto |
| VZ-07 | autorizo / não autorizo em cada uma das 5 finalidades |
| VZ-08 | concordo / não concordo nos itens a, b e c |
| VZ-09 | dados de saúde, contatos de emergência, questionário de atividade física |

Nunca vão para os documentos: pontuação do IVAV, bônus, relato social, diagnóstico.

## 6. Layout

- A4, margens de 2 cm, cabeçalho com logo horizontal oficial e código do documento, filete rosa, rodapé institucional com número de página e versão do modelo.
- Títulos em Montserrat (roxo-profundo #25006D), texto em Arial (11 pt na abertura e na Parte 1; **12 pt na Parte 2**, por exigência do CDC nas modalidades com contribuição).
- Diagramas do modelo (jornada, princípios, valores, frequência, medidas de convivência, bolsa) podem ser imagens fixas.
- Versão para leitura com marca d'água; versão final sem.

## 7. Classificação (atualiza o VZ-16)

Pontos = IVAV (0–100) + bônus:

| Bônus | Pontos |
|---|---|
| Mãe solo (ou outro responsável único) | +5 (ou +3; não somam) |
| Território: Cambuci ou bairro vizinho (lista definida pela Diretoria) | +2 |
| Participação da família em reuniões, eventos ou programas do Vosz nos últimos 12 meses (não conta culto nem vínculo com igreja) | +2 |
| Despesas essenciais (aluguel, contas, transporte, saúde) acima de 50% da renda | +2 |
| Irmão matriculado | +1 (uma vez) |

Máximo: 112. A dimensão "moradia" do IVAV passa a avaliar só as condições da casa; o valor do aluguel entra no bônus de despesas. "Carga de cuidado" não pontua monoparentalidade. Empate: Diretoria, com motivo registrado. Religião e vínculo com igreja ficam fora de qualquer classificação.
