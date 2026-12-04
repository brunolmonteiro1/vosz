# Bloco 2 — Edital, classificação, ofertas e matrícula

Base: VZ-13 (Edital de Bolsas Integrais), VZ-16 v1.4 §3 a §6, VZ-11 (Comunicado de Decisão), VZ-01/VZ-02 (continuidade).
Pontos de classificação = IVAV (0–100) + bônus (até 12) = máximo 112, já calculados no Bloco 1 (`avaliacao_ivav.pontos_classificacao`).

## Estado atual
- `candidatura`: tipo nova/renovação, turno matutino/vespertino/indiferente, ciclo, estados só `aguardando_entrevista`, `apta_classificacao`, `encerrada`. Nenhuma candidatura real ainda.
- `turma`: nome, cor, turno, ano, ativa — **sem capacidade**.
- Telas /ofertas e /matriculas são só aviso "em breve".

## Dados novos
- `turma.capacidade` (int, opcional; a Coordenação preenche).
- `edital`: número ("01/2027"), semestre ("2027.1"), estado (rascunho → inscrições → classificação → resultado publicado → encerrado), datas (inscrição, entrevistas, resultado, prazo de matrícula), criado_por.
- `edital_vaga`: edital, turno, faixa etária (mín./máx.), número de bolsas integrais, turma (opcional).
- `candidatura.edital_id` e estados novos: `classificada`, `ofertada`, `aceita`, `matriculada`, `lista_espera`, `nao_aprovada`, `desistiu`, `em_revisao`.
- `classificacao_item` (retrato da classificação): edital, vaga, candidatura, posição, pontos, IVAV, bônus, grupo de empate, motivo do desempate, quem desempatou, decisão, data do comunicado, prazo de revisão (comunicado + 10 dias).

## Regras
1. Entram na classificação só candidaturas **novas** do edital, com avaliação **concluída** e modalidade indicada **integral** (VZ-13 4.5: quem já frequenta segue por continuidade e não disputa).
2. Ordem por pontos de classificação, por turno e faixa etária. Turno "indiferente" aparece nas duas listas; ao aceitar uma vaga, sai da outra.
3. Empate de pontos: a tela destaca o grupo; **só a Direção** desempata, com motivo obrigatório. Sem desempate registrado, o resultado não pode ser publicado.
4. Publicação do resultado exige **revisão por uma segunda pessoa** (Direção ou Coordenação diferente de quem gerou a classificação).
5. Decisões (VZ-11): bolsa aprovada; lista de espera com posição; não aprovado com motivo. Prazo de revisão de 10 dias contado do comunicado. Lista de espera vale até o próximo edital.
6. Oferta da vaga com **reserva transacional** (bloqueio da linha da vaga; duas confirmações simultâneas → só uma vale). Prazo para concluir a matrícula; vencido sem justificativa → "chamar o próximo" (VZ-13 7.2).
7. Famílias fora do perfil integral (parcial/contribuição pela VZ-16) aparecem numa lista separada, **só depois** de fechadas as integrais e **só se sobrar vaga** (VZ-16 §5). Nunca passam à frente de perfil integral.
8. Matrícula: candidatura aceita → atalho para /documentos (CAD-01 com a modalidade); com o documento assinado, "Confirmar matrícula" escolhe a turma e cria o vínculo `crianca_turma`; candidatura vira `matriculada`.
9. Sigilo: educador e apoio não veem pontos, posição, bônus nem modalidade. Pontuação e motivos não vão para documento da família (o VZ-11 mostra só a decisão e a posição).

## Telas
- **/ofertas — Ofertas e classificação** (Coordenação cria; Serviço Social e Direção consultam): lista de editais → edital com abas Vagas · Classificação (por turno, empates destacados, desempate da Direção, enviar para revisão, publicar) · Resultado (decisões, VZ-11, prazos de revisão, chamar o próximo).
- **/matriculas — Matrículas e bolsas**: ocupação × capacidade por turma e turno; aceitos aguardando matrícula; lista de espera; termos de bolsa a vencer.
- Hoje (Coordenação/Direção): cartões "empates a decidir", "resultado aguardando revisão", "ofertas com prazo vencendo".

## Testes (dados fictícios)
- Duas confirmações simultâneas da última vaga → só uma vale.
- Empate sem motivo bloqueia a publicação.
- Quem gerou não pode revisar a própria classificação.
- Família com modalidade parcial nunca fica à frente de integral.
- Renovação não entra no edital.
- IVAV 56 com 0, 1 e 3 irmãos matriculados → 56, 57, 57 (bônus de irmão conta uma vez).
- Educador não lê `classificacao_item` nem `edital_vaga` com pontos.
