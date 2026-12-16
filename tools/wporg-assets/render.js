// Renders the WordPress.org page assets into .wordpress-org/ (banners and icons).
// Usage (from the repository root): node tools/wporg-assets/render.js   (needs playwright)
const { chromium } = require('playwright');
const path = require('path');
const root = path.resolve(__dirname, '..', '..');
const out = path.join(root, '.wordpress-org');
(async () => {
  const b = await chromium.launch();
  const banner = 'file://' + path.join(__dirname, 'banner.html');
  for (const [w, h, s] of [[1544, 500, 1], [772, 250, 0.5]]) {
    const p = await b.newPage({ viewport: { width: 1544, height: 500 }, deviceScaleFactor: s });
    await p.goto(banner); await p.waitForLoadState('networkidle');
    await p.screenshot({ path: path.join(out, `banner-${w}x${h}.png`) });
    await p.close();
  }
  const icon = 'file://' + path.join(__dirname, 'icon.html');
  for (const s of [256, 128]) {
    const p = await b.newPage({ viewport: { width: s, height: s } });
    await p.goto(icon); await p.waitForLoadState('networkidle');
    await p.screenshot({ path: path.join(out, `icon-${s}x${s}.png`) });
    await p.close();
  }
  await b.close();
})();
