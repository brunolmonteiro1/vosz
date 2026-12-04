// Gera o PDF do playbook (A4 horizontal). Uso: node gerar_pdf.cjs [pasta-para-previas]
const { chromium } = require('playwright');
const path = require('path');
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1123, height: 794 } });
  await p.goto('file://' + path.join(__dirname, 'playbook_ivav.html'), { waitUntil: 'networkidle' });
  await p.evaluate(() => document.fonts.ready);
  await p.pdf({ path: path.join(__dirname, 'Playbook_IVAV_Fila_e_Bolsa.pdf'), width: '297mm', height: '210mm', printBackground: true, preferCSSPageSize: true, tagged: true });
  if (process.argv[2]) {
    const pgs = await p.$$('.pg');
    for (let i = 0; i < pgs.length; i++) await pgs[i].screenshot({ path: path.join(process.argv[2], 'p' + String(i + 1).padStart(2, '0') + '.png') });
  }
  await b.close();
})();
