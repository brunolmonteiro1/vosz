const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const SRC = '/home/user/vosz/docs/tutoriais/fonte/tutorial.html';
const OUT = '/home/user/vosz/docs/tutoriais/Tutorial_Servico_Social_Vosz_Acompanha.pdf';
const TMP = '/tmp/claude-0/-home-user/e0aa716c-4806-510f-889e-cab2fb8ca1a8/scratchpad/tut/pass1.pdf';
async function render(b, pages, out) {
  const p = await b.newPage();
  await p.goto('file://' + SRC, { waitUntil: 'networkidle' });
  await p.evaluate(() => document.fonts.ready);
  if (pages) await p.evaluate((pg) => document.querySelectorAll('[data-pg]').forEach((e) => { e.textContent = pg[e.dataset.pg] ?? '–'; }), pages);
  await p.pdf({ path: out, format: 'A4', printBackground: true, preferCSSPageSize: true, outline: true, tagged: true });
  await p.close();
}
(async () => {
  const b = await chromium.launch();
  await render(b, null, TMP);
  const txt = execFileSync('pdftotext', ['-layout', TMP, '-']).toString().split('\f');
  const alvo = {
    s0: /^\s*0\s+Antes de começar/m, s1: /^\s*1\s+Entrar no sistema/m, s2: /^\s*2\s+Tela Hoje/m, s3: /^\s*3\s+Pessoas e famílias/m,
    s4: /^\s*4\s+Triagem e entrevistas/m, s5: /^\s*5\s+Ocorrências e pauta de quinta/m, s6: /^\s*6\s+Agenda e visitas/m,
    s7: /^\s*7\s+Lançamentos no Bússola/m, s8: /^\s*8\s+Importação do Bússola/m, s9: /Novo fluxo dos documentos de/,
    's9-regras': /9\.1 As cinco regras de ouro \(/, 's9-fluxo': /^\s*9\.2 A matrícula inicial em 5 etapas/m, 's9-pacotes': /^\s*9\.3 O que a Bruna escolhe/m,
    's9-docs': /9\.4 Os documentos do kit v1\.4 e quem assina \(/, 's9-avulsos': /^\s*9\.5 Documentos avulsos/m, 's9-fluxos': /9\.6 Fluxos do dia a dia \(/, 's9-pend': /^\s*9\.7 Decisões e pendências da Diretoria/m, s10: /^\s*10\s+Privacidade e quem procurar/m,
  };
  const pg = {};
  for (const [k, re] of Object.entries(alvo)) {
    for (let i = 2; i < txt.length; i++) if (re.test(txt[i])) { pg[k] = String(i + 1); break; }
  }
  console.log(JSON.stringify(pg), 'páginas:', txt.length - 1);
  await render(b, pg, OUT);
  await b.close();
})();
