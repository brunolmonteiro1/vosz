# Plano de ajustes do Vosz Acompanha para o kit v1.3 e v1.4

> **Atualização v1.4 (04/12/2026):** o kit v1.4 e o pacote "Fluxo de Atendimento" mudam três coisas neste plano.
> 1. Classificação = IVAV + bônus, **máximo 112**: mãe solo +5 ou outro responsável único +3; território +2 (Cambuci ou bairro vizinho, lista parametrizável); participação +2 (reuniões, eventos ou programas do Vosz nos últimos 12 meses, registrados no sistema, nunca culto nem igreja); despesas essenciais +2 (acima de 50% da renda, conferidas na entrevista); irmão +1. Cada bônus aparece separado na memória de cálculo. "Moradia" passa a avaliar só as condições da casa.
> 2. A matrícula inicial gera o **CAD-01 Caderno da Família**, um PDF único com uma assinatura, em versão para leitura (marca d'água) e versão final, conforme `documentos-matricula/5 Fluxo de atendimento/fluxo-atendimento.md`. A Bruna escolhe só a situação (matrícula inicial, rematrícula, renovação ou avulso).
> 3. O fluxo de matrícula tem 5 etapas: antes, conversa (ROT-01), escolhas, assinatura e via.

Data: 04/12/2026. Base: os 20 documentos do kit v1.3 (VZ-01 a VZ-19 e MAN-01), as 7 decisões da Diretoria de 04/12/2026 e o estado atual do sistema (código em `main`, commit d0fe7fb, e banco consultado só para leitura).

## 1. Como o sistema está hoje

| Área | Hoje | O que o kit v1.3 pede |
|---|---|---|
| Política do IVAV (Índice de Vulnerabilidade e Assistência Vosz) | Uma versão, "minuta-blueprint-2026", no estado **simulada**. Pesos iguais aos do VZ-16. | Pesos **aprovados**. Versão nova ligada ao VZ-16 v1.3. |
| Mãe solo | A entrevista pergunta "É mãe solo?" (sim / não / não informado), mas **não soma ponto**. | Bônus de responsável único, território, participação, despesas e irmão. Máximo 112. |
| Carga de cuidado | Opções: sem sobrecarga, um fator, vários, intenso e sem apoio. Nenhuma fala em monoparental. | A ajuda e o roteiro precisam dizer que ser monoparental **não** pontua aqui. |
| Ofertas, classificação, edital | Páginas "Ofertas" e "Matrículas" são só um aviso de "em construção". | Edital só de bolsa integral, classificação, empate pela Diretoria, proposta de contribuição depois, VZ-11. |
| Modalidade (VZ-16) | Não existe. | Tabela interna: integral (até 1,5 SM ou IVAV ≥ 50), parcial 50% (R$ 150), contribuição (R$ 300), vencimento dia 10. Escondida de professores. |
| Documentos | Não há geração de PDF nem controle de emitido, assinado e via entregue. | Pacote de matrícula (VZ-01 a VZ-09), VZ-10, VZ-17, VZ-18, VZ-11, VZ-12, VZ-19, com texto idêntico ao modelo. |
| Saúde | Não há ficha de saúde no sistema. | VZ-09 e VZ-17 restritos à Coordenação e ao Serviço Social, com recorte para quem acompanha a criança. |
| Ocorrências | "Percebi algo hoje": registro pedagógico do professor, sem nível de gravidade. | Regimento VZ-14: ocorrência de conduta (VZ-15), nível leve, média, grave ou gravíssima, reincidência, medida e decisão (VZ-19). |
| Frequência | O sistema não tem chamada nem presença. | 75% ao mês, 3 faltas seguidas, justificativa em 48h, 2 participações dos responsáveis por semestre. |
| Papéis | admin técnico, direção, serviço social, coordenação, educador, apoio, revisor, master. | O manual cita também Secretaria e equipe de comunicação. |

## 2. Blocos de trabalho

A ordem segue o que destrava a matrícula primeiro. Cada bloco vai ao Lovable como uma entrega própria, com plano antes de escrever código, conferência do diff e do banco, e teste com cada perfil.

### Bloco 1. Política v1.3 e classificação (pequeno)
- Nova versão da política "vz16-v1.3-2026" no estado **aprovada**, com os mesmos pesos e o SM de 2026 (R$ 1.621). A minuta antiga fica no histórico.
- Pergunta "Quem cria a criança sozinho?": mãe solo / outro responsável único (pai, avó, avô etc.) / não. Substitui o "É mãe solo?" sem perder o que já foi respondido.
- Pontos de classificação = IVAV + bônus (máximo 112), calculados no servidor, com cada bônus separado na memória de cálculo.
- Novos dados na entrevista: bairro conferido (comparado com a lista de bairros da Diretoria, editável em Configurações), despesas essenciais do mês (aluguel, água, luz, gás, transporte, saúde) e o cálculo "acima de 50% da renda".
- Participação: registro de presença dos responsáveis em reuniões, eventos e programas do Vosz (também usado para os 2 por semestre do VZ-04). O tipo "culto" ou "celebração religiosa" não existe nesse registro.
- "Moradia": a ajuda e as opções deixam claro que só contam as condições da casa (cômodos, insalubridade, irregularidade, rua); o aluguel vai para o bônus de despesas.
- Ajuda da "carga de cuidado": dependentes, deficiência e sobrecarga; nunca o fato de ser monoparental.
- Tabela de modalidades guardada na política (faixas em fração do SM, valores e vencimento), para não ficar fixa no código.

### Bloco 2. Edital, classificação e proposta (grande; é a antiga entrega 6)
- Cadastro do edital: número, período, faixas etárias e número de bolsas por turma e turno, datas.
- Classificação só para bolsa integral, por turma e turno, com a pontuação do Bloco 1.
- Empate: a tela mostra o empate e só a Direção desempata, com motivo obrigatório.
- Proposta de contribuição só aparece **depois** de fechar a classificação das integrais e só se sobrar vaga. Família com perfil de integral nunca é passada para trás.
- Modalidade: o Serviço Social propõe, a Coordenação aprova, a Direção aprova exceções (VZ-16 3.1). Guarda motivo, data e quem decidiu.
- VZ-11 com as três decisões e o prazo de 10 dias para revisão. Lista de espera válida até o próximo edital.
- Reserva da última vaga de forma segura (duas confirmações ao mesmo tempo, só uma vale).

### Bloco 3. Acesso e sigilo (pequeno, mas antes do Bloco 4)
- VZ-16, tabela de modalidades, valor de contribuição e pontuação: só Direção, Coordenação e Serviço Social. Educador e apoio não veem a modalidade de nenhuma criança.
- Saúde (VZ-09, VZ-17): Coordenação e Serviço Social. Para quem acompanha a criança, só o recorte "o que precisa saber" (ver decisão D2).
- MAN-01 e VZ-16 nunca entram em pacote, link ou download para família.

### Bloco 4. Documentos e matrícula (grande; Entregas A e B)
- Modelos v1.4 com os campos de cada documento preenchidos a partir do cadastro.
- Matrícula inicial: **CAD-01 Caderno da Família** (abertura fixa, Parte 1 para ler, Parte 2 para assinar em fonte 12 e sem assinaturas individuais, Parte 3 com a folha de assinaturas), em versão para leitura com marca d'água e versão final. Tratado como restrito porque inclui o VZ-09.
- Tela "Escolhas" para registrar com a família o VZ-06, o VZ-07, o VZ-08 e o VZ-09 antes de gerar a versão final.
- Rematrícula e renovação geram os pacotes curtos da especificação.
- Estados por documento: emitido, assinado, via entregue (online ou papel), upload do PDF assinado, nova versão sem alterar o que foi assinado.
- Documentos avulsos: VZ-10 (por atividade), VZ-17 (por remédio, com registro de cada dose), VZ-18 (firma reconhecida), VZ-12, VZ-19.
- Continuidade semestral: o VZ-02 novo só cita o VZ-04 ou VZ-05 vigente. Alerta se o termo vence no meio do semestre.
- Conferência mensal do MAN-01 §6: termos a vencer, fichas desatualizadas, contratos sem assinatura, vias não entregues.

### Bloco 5. Convivência e medidas (médio)
- Ocorrência de conduta (VZ-15) separada do "Percebi algo hoje": autor (criança ou adulto da família), atingidos, testemunhas, medida imediata.
- Classificação em até 2 dias úteis, com as perguntas obrigatórias sobre deficiência e violência sofrida.
- Reincidência automática, contada separado para criança e adulto: 3 leves em 30 dias = média; 2 médias em 60 dias = grave; nova grave em 12 meses = gravíssima.
- Prazos de 5 dias úteis para manifestação e para revisão. Decisão sobre Medida (VZ-19) com motivo e assinaturas.

### Bloco 6. Compromissos da bolsa e renovação (médio; depende da decisão D1)
- Participação dos responsáveis em reuniões e eventos, com alerta quando não chegar a 2 no semestre.
- Fluxo de descumprimento: VZ-12, escuta do Serviço Social, plano de 30 dias, VZ-19 de não renovação. O sistema impede mudança de modalidade no semestre em curso e exige aviso de 30 dias.
- Alerta de renovação do VZ-04 com 30 dias de antecedência.

### Bloco 7. Textos e materiais (sem crédito do Lovable, exceto a ajuda do sistema)
- Playbook: páginas 2, 5, 8, 9, 11 e 12 com a nova regra (edital só integral, VZ-16, bônus, máximo 112, fluxo de 5 etapas e Caderno da Família).
- Tutorial do Serviço Social e deck: kit v1.3, VZ-14 a VZ-19, novas regras.
- Ajuda do sistema: atualizar junto com cada bloco.

### Bloco 8. Simulação (só leitura)
Refazer a simulação com os dados importados: quantas famílias ficam em bolsa integral pela renda, quantas pela regra do IVAV ≥ 50, quantas recebem proposta de parcial ou contribuição, e o efeito do bônus de mãe solo na ordem. Sem gravar nada.

## 3. Decisões que o Instituto precisa tomar

As recomendações abaixo são o que eu faria se nada for dito.

| # | Pergunta | Onde aparece | Recomendação |
|---|---|---|---|
| D1 (decidido: não, fica no Bússola) | O sistema vai controlar frequência (chamada diária)? Sem isso, as regras de 75%, 3 faltas e 48h ficam só no papel. | VZ-01 §5, VZ-02 cl. 7 | Sim, como entrega própria depois do Bloco 4. Até lá, o professor registra faltas relevantes no "Percebi algo hoje". |
| D2 | O que da saúde o professor vê? | MAN-01 §4: "Professores recebem apenas o que precisam saber (por exemplo, a alergia)" | Alergias, restrições alimentares, remédio de uso contínuo e contato de emergência. O resto fica com Coordenação e Serviço Social. |
| D3 | Secretaria e equipe de comunicação viram papéis no sistema? | MAN-01 é "Serviço Social e Secretaria"; VZ-07 lista para a comunicação | Por ora não. A Secretaria entra quando houver uma pessoa nessa função. |
| D4 | O VZ-01 §3 cita "residência no Cambuci e regiões próximas" e "participação da família" como prioridade, mas a fórmula do VZ-16 não tem esses itens. | VZ-01 §3 × VZ-16 §3 | Ajustar o VZ-01 para remeter ao edital, ou usar só como critério de desempate da Diretoria. |
| D5 | Quando a bolsa não é renovada no semestre seguinte, o VZ-04 se encerra antes dos 12 meses? | VZ-04 2.1 e 4.2, VZ-16 §7 | Sim: o VZ-19 encerra o VZ-04 no fim do semestre em curso. |
| D6 | Viagem: o VZ-10 exige firma reconhecida "fora da comarca de São Paulo"; o VZ-18 dispensa para comarca vizinha no mesmo Estado; o MAN-01 diz "fora da cidade". | VZ-10, VZ-18, MAN-01 §2 | Seguir o VZ-18 e alinhar os outros dois na próxima versão. |
| D7 | O VZ-11 não tem opção para a proposta de contribuição. Como a família fora do perfil recebe a oferta? | VZ-11, VZ-16 §8 | Conversa com o roteiro do VZ-16 §8 e, se aceitar, VZ-05. O VZ-11 diz "pedido não aprovado para bolsa integral". |
| D8 | O VZ-05 traz multa de 2% e juros de 1% ao mês. Fica? | VZ-05 2.3 | Decisão da Diretoria; o sistema só registra. |
| D9 | Desligamento por frequência: o VZ-14 §10 diz que só cabe em conduta gravíssima ou reincidência, mas o VZ-02 7.3 e o MAN-01 §3.I também permitem por frequência. | VZ-14 × VZ-02 | Ajustar o VZ-14 §10 para citar também as etapas de frequência. |
| D10 | Renda de exatamente ½ SM por pessoa: 10 ou 20 pontos? O VZ-16 escreve "½ a 1 = 10 · ¼ a ½ = 20". | VZ-16 §3 | 20 pontos ("até ½"), como o sistema já faz. |

Pequenos ajustes de texto para a próxima versão do kit (não bloqueiam o sistema): no VZ-16 os itens 3.1 e 3.2 estão dentro da seção 4; o VZ-03 tem campo de representante, mas a assinatura já vem preenchida; o MAN-01 §6 não lista o VZ-05 na pasta; o VZ-01 §9 não cita o VZ-17 e o VZ-18; o VZ-13 tem uma página 3 vazia; o prazo de revisão do VZ-11 não diz se são dias úteis.

## 4. Quais documentos cada família assina (proposta para o Bloco 4)

A Bruna não escolhe documento por documento na entrevista. A entrevista serve para a classificação. Depois da decisão (VZ-11), o sistema monta o pacote sozinho com as regras abaixo, e a Bruna só confere e, se precisar, acrescenta um documento opcional.

**Matrícula inicial, para cada criança:**

| Documento | Situação | Regra no sistema |
|---|---|---|
| VZ-01 Regulamento (recibo) e VZ-14 Regimento (recibo) | Obrigatório | Sempre. O VZ-01 §9 diz que o recibo do VZ-14 vai junto com o do VZ-01; o checklist do MAN-01 §3.B esqueceu o VZ-14. |
| VZ-04 Bolsa Integral **ou** VZ-05 Parcial/Contribuição | Obrigatório, um dos dois | Escolhido pela modalidade aprovada. Nunca os dois. |
| VZ-02 Contrato e VZ-03 Engajamento | Obrigatório | Sempre. |
| VZ-06 Retirada e Saída | Obrigatório | Sempre. A saída desacompanhada só aparece para criança com 12 anos ou mais. |
| VZ-07 Imagem e Voz | Facultativo | Sempre entra no pacote; a família marca autorizo ou não autorizo em cada finalidade. Recusar não afeta a vaga. |
| VZ-08 Privacidade | Obrigatório | Sempre. Os itens b e c são facultativos dentro dele. |
| VZ-09 Ficha de Saúde | Obrigatório, restrito | Sempre. Deixa o pacote inteiro restrito. |
| VZ-17 Medicamento | Condicional | Só se a VZ-09 indicar remédio a tomar no Instituto. Um por remédio. |

**Continuidade no semestre seguinte:** VZ-02 e VZ-03 sempre. VZ-06 e VZ-09 só se algo mudou (o sistema pergunta). VZ-04 ou VZ-05 só se o termo vigente vencer antes do fim do semestre.

**Irmão que entra depois:** pacote próprio da criança; aproveita a entrevista da família se ainda estiver válida.

**Avulsos, fora do pacote:** VZ-10 por atividade externa; VZ-18 por viagem fora da comarca; VZ-11, VZ-12 e VZ-19 conforme o caso; VZ-15 é registro interno.

**Nunca vão para a família:** VZ-13 é publicado, não assinado; VZ-16 e MAN-01 são internos.

## 5. Documentos avulsos: quando, quem e onde

Todos seguem o mesmo ciclo dos documentos do pacote: **gerar PDF → baixar → plataforma de assinatura → subir o PDF assinado → via entregue**. Cada criança tem uma aba "Documentos" no perfil com tudo o que foi gerado, e a tela Hoje mostra o que está pendente de assinatura.

| Documento | O que dispara | Quem gera | Onde no sistema | Regra |
|---|---|---|---|---|
| VZ-10 Atividade Externa | A Coordenação cadastra uma atividade (data, local, horários, transporte, educadores, custo, o que levar) e escolhe as turmas ou crianças | Sistema gera um VZ-10 por criança, com a parte 1 preenchida; Serviço Social ou Coordenação envia | Nova tela "Atividades externas", dentro da Agenda | No dia, a lista mostra quem está autorizado. Criança sem autorização assinada não sai. O professor vê só "autorizado / não autorizado". |
| VZ-18 Viagem Nacional | Mesma atividade, marcada como "fora da comarca de São Paulo" | Sistema troca o VZ-10 pelo VZ-18 | Mesma tela | Só fica "autorizado" com o PDF assinado com firma reconhecida. |
| VZ-17 Medicamento | A família informa um remédio para tomar no Instituto | Serviço Social ou Coordenação, a partir da ficha de saúde | Perfil da criança → Saúde → "Novo medicamento" (com upload da receita) | Depois de assinado, o remédio aparece no "Remédios de hoje" de quem administra, que registra cada dose (hora, dose, quem deu). |
| VZ-11 Comunicado de Decisão | Fechamento da classificação do edital | Serviço Social | Tela Ofertas, por pedido de vaga | Abre o prazo de 10 dias para revisão. |
| VZ-12 Notificação | Etapa de um fluxo: frequência, conduta (VZ-14), descumprimento de compromisso da bolsa | Serviço Social ou Coordenação | Botão "Notificar família" no caso, na ocorrência ou no acompanhamento da bolsa | Registra motivo, fatos e medida; abre prazo de 5 dias úteis quando for proposta de suspensão, restrição ou desligamento. |
| VZ-15 Registro de Ocorrência | Conduta da criança ou de adulto da família | Quem presenciou, no mesmo dia | Formulário no sistema (Ocorrências → Conduta); o PDF é só para arquivo | Coordenação e Serviço Social classificam em até 2 dias úteis. |
| VZ-19 Decisão sobre Medida | Fim do prazo de manifestação do VZ-12 | Coordenação e Serviço Social; Diretoria confirma desligamento | No mesmo caso ou ocorrência | Abre prazo de 5 dias úteis para revisão. A não renovação da bolsa encerra o VZ-04 no fim do semestre em curso. |

## 6. Decisões recebidas em 04/12/2026

- **Frequência:** já é controlada no Bússola Social. O Vosz Acompanha **não** terá chamada. Quando a frequência ficar abaixo de 75% ou houver 3 faltas seguidas, o Serviço Social abre o acompanhamento manualmente (e o VZ-12, se for o caso). A importação do Bússola hoje não traz frequência; se um dia trouxer, os alertas podem ser automáticos.
- **Saúde:** o professor vê só alergias, restrições alimentares, remédio de uso contínuo e contatos de emergência. A ficha completa (VZ-09) e o VZ-17 ficam com Coordenação e Serviço Social.
- **VZ-01 §3:** ajustar o texto do documento para seguir os critérios do VZ-16 (texto proposto abaixo).
- D5 (não renovação encerra o VZ-04 no fim do semestre) e D7 (proposta de contribuição pela conversa do VZ-16 §8 e depois VZ-05): seguem a recomendação, salvo nova orientação.

Texto proposto para o VZ-01 §3, "Critérios de prioridade" (substitui o parágrafo inteiro):

> A classificação considera a renda por pessoa, a alimentação, a moradia e o território, a carga de cuidado (por exemplo, pessoa com deficiência, idoso, gestante ou outros dependentes), o trabalho, a saúde, o acesso a direitos e a rede de apoio da família. Recebem pontuação adicional as famílias com responsável único, com peso maior para as chefiadas por mãe solo, e as crianças com irmão já matriculado. Os critérios e o número de bolsas constam do Edital de Bolsas Integrais de cada período.

Saem do texto: "residência no Cambuci e regiões próximas", "participação da família nas atividades do Instituto" e "peso das despesas essenciais na renda", que não estão no IVAV nem nos bônus.

## 7. Ordem proposta

1. Bloco 7 (playbook, tutorial, deck) e Bloco 8 (simulação): não gastam crédito.
2. Bloco 1 e Bloco 3: pequenos, destravam o resto.
3. Bloco 2: edital e classificação.
4. Bloco 4: documentos e matrícula.
5. Blocos 5 e 6.

Paro e mostro o resultado ao fim de cada bloco.
