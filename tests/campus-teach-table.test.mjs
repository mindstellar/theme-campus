// Renders the earnings table at phone width in headless Chrome: the Total row is as wide as the course rows.
// Use: node tests/campus-teach-table.test.mjs (CHROME names the browser; without one the check is skipped)
import { execFileSync } from 'node:child_process';
import { existsSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import assert from 'node:assert/strict';

const chrome = process.env.CHROME || '/opt/google/chrome/chrome';
if (!existsSync(chrome)) {
  console.log('SKIP campus-teach-table: no Chrome at ' + chrome);
  process.exit(0);
}

const css = fileURLToPath(new URL('../css/teach.css', import.meta.url));
const row = (title) => `<tr><td class="lead"><b>${title}</b></td><td class="num" data-label="Sales">1</td><td class="num" data-label="Paid by students">$39.00</td><td class="num" data-label="Your share">$31.20</td></tr>`;
const page = `<!doctype html><meta name="viewport" content="width=device-width"><link rel="stylesheet" href="file://${css}">
<body style="margin:0;padding:16px"><div class="lms-t lms-t-earn"><table class="lms-t-table">
<thead><tr><th>Course</th><th class="num">Sales</th><th class="num">Paid by students</th><th class="num">Your share</th></tr></thead>
<tbody>${row('Colour theory for designers')}${row('Glazing')}</tbody>
<tfoot><tr><td class="lead">Total</td><td class="num" data-label="Sales">2</td><td class="num" data-label="Paid by students">$39.00</td><td class="num" data-label="Your share">$31.20</td></tr></tfoot>
</table></div>
<script>
const w = (s) => Math.round(document.querySelector(s).getBoundingClientRect().width);
document.body.setAttribute('data-out', JSON.stringify({ table: w('.lms-t-table'), body: w('tbody tr'), foot: w('tfoot tr') }));
</script></body>`;

const dir = mkdtempSync(join(tmpdir(), 'campus-table-'));
try {
  const file = join(dir, 'page.html');
  writeFileSync(file, page);
  const dom = execFileSync(chrome, ['--headless=new', '--disable-gpu', '--no-sandbox', '--allow-file-access-from-files', '--user-data-dir=' + join(dir, 'profile'), '--window-size=390,900', '--virtual-time-budget=2000', '--dump-dom', 'file://' + file], { encoding: 'utf8', timeout: 60000, stdio: ['ignore', 'pipe', 'ignore'] });
  const m = dom.match(/data-out="([^"]+)"/);
  assert.ok(m, 'the page reported its widths');
  const out = JSON.parse(m[1].replace(/&quot;/g, '"'));
  assert.ok(out.body > 300, 'a course row fills the phone width: ' + JSON.stringify(out));
  assert.equal(out.foot, out.body, 'the Total row is as wide as a course row: ' + JSON.stringify(out));
  console.log('campus-teach-table: ok');
} finally {
  rmSync(dir, { recursive: true, force: true });
}
