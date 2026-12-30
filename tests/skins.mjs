// Browser test of every skin on a THROW-AWAY site with HexaBuilder and HexaThemes active:
// preview, import, settings panel, the page on a computer and a phone, its links, the editor.
//   npm install --no-save --prefix tests playwright-core
//   node tests/skins.mjs http://127.0.0.1:8099 [skin,skin]      (HEXA_CHROME = path of the browser)
import { chromium } from 'playwright-core';
const BASE = process.argv[2], ONLY = process.argv[3] ? process.argv[3].split(',') : null;
const out = (s) => console.log(s);
const browser = await chromium.launch({ executablePath: process.env.HEXA_CHROME || undefined, args: [ '--no-sandbox' ] });
const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
await ctx.route(u => !u.href.startsWith(BASE), r => r.abort());
const page = await ctx.newPage();
let problems = [];
const watch = (p, tag) => {
  p.on('console', m => { if (m.type() === 'error' && !/Failed to load resource|Permissions policy violation: unload/.test(m.text())) problems.push(`${tag()}: console: ${m.text().slice(0, 200)}`); });
  p.on('requestfailed', r => { if (r.url().startsWith(BASE) && !/ERR_ABORTED/.test(r.failure()?.errorText || '')) problems.push(`${tag()}: request failed ${r.url()}`); });
  p.on('pageerror', e => problems.push(`${tag()}: JS error: ${e.message.slice(0, 200)}`));
  p.on('response', r => { const u = r.url(); if (r.status() >= 400 && u.startsWith(BASE) && !u.includes('favicon')) problems.push(`${tag()}: HTTP ${r.status()} ${u}`); });
};
let cur = 'login'; watch(page, () => cur);
await page.goto(BASE + '/wp-login.php');
await page.fill('#user_login', 'admin'); await page.fill('#user_pass', 'admin123');
await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);
const GAL = BASE + '/wp-admin/admin.php?page=hexathemes';
await page.goto(GAL);
const skins = await page.$$eval('form input[name=skin]', els => els.map(e => ({ slug: e.value, disabled: !!e.form.querySelector('button[type=submit][disabled]') })));
out(`skins on screen: ${skins.map(s => s.slug + (s.disabled ? '(locked)' : '')).join(', ')}`);
const checkFront = async (url, tag) => {
  cur = tag;
  const r = await page.goto(url, { waitUntil: 'networkidle' });
  if (!r || r.status() >= 400) problems.push(`${tag}: front status ${r && r.status()}`);
  const html = await page.content();
  if (/\{\{[a-z0-9_]+\}\}/.test(html)) problems.push(`${tag}: unreplaced token ${html.match(/\{\{[a-z0-9_]+\}\}/)[0]}`);
  if (/Fatal error|Warning:|Notice:|Deprecated:/.test(await page.innerText('body'))) problems.push(`${tag}: PHP message on page`);
  const broken = await page.$$eval('img', imgs => imgs.filter(i => i.complete && i.naturalWidth === 0 && i.getAttribute('src') && i.src.startsWith(location.origin)).map(i => i.getAttribute('src')));
  broken.forEach(b => problems.push(`${tag}: broken image ${b}`));
  await page.setViewportSize({ width: 375, height: 800 });
  await page.waitForTimeout(300);
  const ov = await page.evaluate(() => {
    const w = document.documentElement.clientWidth; const bad = [];
    document.querySelectorAll('body *').forEach(e => { const r = e.getBoundingClientRect(); if (r.width && r.right > w + 2 && getComputedStyle(e).position !== 'fixed') bad.push((e.className && e.className.toString().split(' ')[0]) || e.tagName); });
    return { sw: document.documentElement.scrollWidth, w, bad: [...new Set(bad)].slice(0, 5) };
  });
  if (ov.sw > ov.w + 2) problems.push(`${tag}: horizontal overflow on mobile (${ov.sw}px > ${ov.w}px) ${ov.bad.join(' ')}`);
  await page.setViewportSize({ width: 1366, height: 900 });
  return html;
};
for (const s of skins) {
  if (ONLY && !ONLY.includes(s.slug)) continue;
  const before = problems.length; const t0 = Date.now();
  if (s.disabled) { out(`--   ${s.slug}: import disabled (locked or requirements)`); continue; }
  // preview
  cur = s.slug + ' preview'; await page.goto(GAL);
  const prev = await page.$eval(`form:has(input[name=skin][value="${s.slug}"])`, f => { const c = f.closest('.hxt-card') || f.parentElement; const a = c.querySelector('a.hxt-thumb') || f.querySelector('a.button'); return a && a.href; }).catch(() => null);
  if (prev) await checkFront(prev, s.slug + ' preview'); else problems.push(`${s.slug}: no preview link`);
  // import
  cur = s.slug + ' import'; await page.goto(GAL);
  const form = page.locator(`form:has(input[name=skin][value="${s.slug}"])`);
  await Promise.all([page.waitForNavigation(), form.locator('button[type=submit]').click()]);
  const u = new URL(page.url());
  if (u.searchParams.get('hexathemes_msg') !== 'imported') { problems.push(`${s.slug}: import result ${u.searchParams.get('hexathemes_msg')}`); out(`FAIL ${s.slug}`); problems.slice(before).forEach(x => out('       ' + x)); continue; }
  const id = u.searchParams.get('skin');
  // panel save
  cur = s.slug + ' panel';
  const first = page.locator('form input[name^="hexathemes_skin"][type=text]').first();
  if (await first.count()) await first.fill('Test <b>ąę</b> & "quote"');
  await Promise.all([page.waitForNavigation(), page.locator('form:has(input[name=action][value=hexathemes_apply]) button[type=submit]').click()]);
  const m2 = new URL(page.url()).searchParams.get('hexathemes_msg');
  if (m2 !== 'saved') problems.push(`${s.slug}: panel save result ${m2}`);
  const prevLink = await page.$$eval('a.button', as => (as.find(a => a.textContent.trim() === 'Preview' || a.textContent.trim() === 'Podgląd') || {}).href);
  const html = await checkFront(prevLink || `${BASE}/?page_id=${id}&preview=true`, s.slug + ' page');
  if (html.includes('<b>ąę</b>')) problems.push(`${s.slug}: panel text NOT escaped`);
  // sub-pages (site skins) + all same-origin links
  const links = [...new Set(await page.$$eval('a[href]', as => as.map(a => a.href)))].filter(h => h.startsWith(BASE) && !h.includes('#') && !h.includes('wp-admin') && !h.includes('logout') && !h.includes('add-to-cart')).slice(0, 15);
  for (const l of links) { cur = s.slug + ' link'; const r = await page.goto(l).catch(e => null); if (!r || r.status() >= 400) problems.push(`${s.slug}: link ${l} -> ${r && r.status()}`); }
  // editor
  cur = s.slug + ' editor';
  await page.goto(`${BASE}/wp-admin/admin.php?page=hexa-editor&post=${id}`);
  try { await page.waitForSelector('.hxb-app', { timeout: 15000 }); await page.waitForTimeout(2000);
    const n = await page.locator('.hxb-row').count();
    if (!n) problems.push(`${s.slug} editor: no nodes visible in the editor`);
  } catch (e) { problems.push(`${s.slug} editor: did not open (${e.message.slice(0, 80)})`); }
  // The skin as the theme of the site: a real theme, its settings, posts and the 404 page in its style.
  cur = `${s.slug} theme`;
  await page.goto(BASE + '/wp-admin/themes.php');
  const skinTheme = await page.locator('.theme.active[data-slug^="hexa-"]').count();
  await page.goto(`${GAL}&skin=${id}`);
  const front = page.locator('form:has(input[value=hexathemes_front]) button');
  if (!skinTheme && await front.count()) {
    // Only the front page: Appearance > Themes says that another theme runs the site, and has the button.
    await Promise.all([page.waitForNavigation(), front.click()]);
    await page.goto(BASE + '/wp-admin/themes.php');
    if (await page.locator('.notice form:has(input[value=hexathemes_theme])').count() !== 1) { problems.push(`${s.slug} theme: no notice on the list of themes`); await page.goto(`${GAL}&skin=${id}`); }
  }
  const use = page.locator('form:has(input[value=hexathemes_theme]) button');
  if (await use.count()) {
    await Promise.all([page.waitForNavigation({ timeout: 90000 }), use.click()]);
    if (!/admin\.php\?page=hexathemes-settings&hexathemes_msg=theme$/.test(page.url())) problems.push(`${s.slug} theme: ended on ${page.url()}`);
    await page.goto(BASE + '/wp-admin/themes.php');
    if (await page.locator(`.theme.active[data-slug="hexa-${s.slug}"]`).count() !== 1) problems.push(`${s.slug} theme: not the active theme`);
    await checkFront(BASE + '/', `${s.slug} theme front`);
    if (await page.evaluate(() => { const c = getComputedStyle(document.body); return parseFloat(c.paddingLeft) + parseFloat(c.paddingRight); }) > 0) problems.push(`${s.slug} theme: strips along the edges of the page`);
    if (await page.locator('.hxb-w').count() === 0) problems.push(`${s.slug} theme: the front page is not the skin page`);
    await checkFront(BASE + '/?p=1', `${s.slug} theme post`);
  } else problems.push(`${s.slug} theme: no button`);
  const p = problems.slice(before);
  out(`${p.length ? 'FAIL' : 'ok  '} ${s.slug} (page ${id}, ${links.length} links, ${((Date.now() - t0) / 1000).toFixed(1)}s)`);
  p.forEach(x => out('       ' + x));
}
await browser.close();
out(`TOTAL problems: ${problems.length}`); problems.filter(p=>p.startsWith("login")).forEach(p=>out("  "+p));
process.exit(problems.length ? 1 : 0);
