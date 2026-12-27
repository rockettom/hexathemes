// Pictures of the skins (thumbnail.webp, 1200x900): the page on a computer and a phone, the name and the trade.
// They are shown on the Skins screen and, when the skin is the theme of the site, under Appearance > Themes.
//   node tools/skins/pictures.mjs http://127.0.0.1:8099 skin,skin      (HEXA_CHROME = path of the browser)
// Imports the skins on a THROW-AWAY site made with tests/ci/make-site.sh of HexaBuilder. Use a new site for each shop
// skin: categories left by another shop would show in the picture. Run it from a folder where playwright-core is installed.
import { createRequire } from 'node:module';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
const { chromium } = createRequire(join(process.cwd(), 'x.js'))('playwright-core');
const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const [ , , BASE, LIST = '' ] = process.argv;
const kinds = {};
for (const f of [ 'pictures.json', 'pictures-pro.json' ]) {
  const file = join(ROOT, 'tools', 'skins', f);
  if (existsSync(file)) Object.assign(kinds, JSON.parse(readFileSync(file, 'utf8')));
}
const uri = (type, buffer) => `data:${type};base64,${buffer.toString('base64')}`;
const folder = (slug) => [ 'skins', 'skins-pro' ].map(d => join(ROOT, d, slug)).find(d => existsSync(join(d, 'skin.json')));
const font = (family, id) => readFileSync(join(ROOT, 'fonts', id, 'font.css'), 'utf8')
  .replace(/font-family:[^;]+;/g, `font-family:${family};`)
  .replace(/url\(([a-z0-9-]+\.woff2)\)/g, (m, f) => `url(${uri('font/woff2', readFileSync(join(ROOT, 'fonts', id, f)))})`);
const mix = (hex, white) => '#' + [ 1, 3, 5 ].map(i => Math.round(parseInt(hex.slice(i, i + 2), 16) * (1 - white) + 255 * white).toString(16).padStart(2, '0')).join('');

const browser = await chromium.launch({ executablePath: process.env.HEXA_CHROME || undefined, args: [ '--no-sandbox' ] });
const ctx = await browser.newContext({ viewport: { width: 1440, height: 1090 }, deviceScaleFactor: 1.5 });
await ctx.route(u => u.protocol.startsWith('http') && !u.href.startsWith(BASE), r => r.abort());
const page = await ctx.newPage();
await page.goto(BASE + '/wp-login.php');
await page.fill('#user_login', 'admin'); await page.fill('#user_pass', 'admin123');
await Promise.all([ page.waitForNavigation(), page.click('#wp-submit') ]);

const shot = async (id, width, height) => {
  const p = await ctx.newPage();
  await p.setViewportSize({ width, height });
  await p.goto(`${BASE}/?page_id=${id}&preview=true`, { waitUntil: 'networkidle' });
  // The tool bar, the cookie banner and the round buttons would cover the page.
  await p.addStyleTag({ content: '#wpadminbar,.hxa-ck,.hxa-ck-reopen,.hxa-chat,.hxa-top{display:none!important}html,html body{margin-top:0!important;--wp-admin--admin-bar--height:0px!important}' });
  await p.evaluate(() => { document.body.classList.remove('admin-bar'); document.documentElement.style.setProperty('margin-top', '0', 'important'); });
  await p.waitForTimeout(2600); // typed headlines and counters
  const png = await p.screenshot();
  await p.close();
  return uri('image/png', png);
};

for (const slug of LIST ? LIST.split(',') : Object.keys(kinds)) {
  const dir = folder(slug), skin = JSON.parse(readFileSync(join(dir, 'skin.json'), 'utf8'));
  await page.goto(BASE + '/wp-admin/admin.php?page=hexathemes');
  await Promise.all([ page.waitForNavigation(), page.locator(`form:has(input[name=skin][value="${slug}"]) button[type=submit]`).first().click() ]);
  const id = new URL(page.url()).searchParams.get('skin');
  if (!id) throw new Error(`${slug}: not imported`);
  const [ wide, phone ] = await Promise.all([ shot(id, 1440, 1090), shot(id, 390, 844) ]);
  const color = (key) => skin.fields.find(f => f.key === key)?.default;
  const dark = color('color_dark'), type = skin.type || {}, name = skin.name.split(' - ')[0];
  const p = await browser.newPage({ viewport: { width: 1200, height: 900 } });
  // WordPress cuts the picture to 3:2 on the list of themes: the name and the pages start in the upper 800 px.
  await p.setContent(`<!doctype html><style>${font('H', skin.fonts.heading)}${font('B', skin.fonts.body)}
*{box-sizing:border-box;margin:0}body{width:1200px;height:900px;overflow:hidden;position:relative;background:${mix(color('color_accent'), .8)};color:${dark}}
header{position:absolute;left:60px;right:60px;top:0;height:180px;display:flex;justify-content:space-between;align-items:center;white-space:nowrap}
h1{font:${type.heading_weight || 700} 92px/1 H;letter-spacing:${type.heading_tracking || 0};text-transform:${type.heading_case || 'none'}}span{font:600 46px/1 B}
img{display:block;width:100%}.pc{position:absolute;left:60px;top:180px;width:930px;height:700px;border-radius:16px;overflow:hidden;box-shadow:0 30px 60px ${dark}40}
.phone{position:absolute;right:60px;top:285px;width:284px;border:12px solid #15171c;border-radius:46px;background:#15171c;overflow:hidden;box-shadow:0 30px 60px ${dark}66}.phone img{border-radius:34px}</style>
<header><h1></h1><span></span></header><div class="pc"><img src="${wide}"></div><div class="phone"><img src="${phone}"></div>`);
  await p.evaluate(([ n, k ]) => { document.querySelector('h1').textContent = n; document.querySelector('span').textContent = k; return document.fonts.ready; }, [ name, kinds[slug] ]);
  await p.waitForTimeout(200);
  const png = uri('image/png', await p.screenshot());
  const webp = await p.evaluate(async (src) => { const i = new Image(); i.src = src; await i.decode(); const c = document.createElement('canvas'); c.width = 1200; c.height = 900; c.getContext('2d').drawImage(i, 0, 0); return c.toDataURL('image/webp', .8); }, png);
  const data = Buffer.from(webp.split(',')[1], 'base64');
  writeFileSync(join(dir, 'thumbnail.webp'), data);
  await p.close();
  console.log(`${slug}: ${Math.round(data.length / 1024)} KB`);
}
await browser.close();
