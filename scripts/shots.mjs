import { pathToFileURL } from 'node:url';
import { join } from 'node:path';

const lib = process.env.SHOTS_LIB || '.';
const { Browser, sleep } = await import(pathToFileURL(join(lib, 'scripts/lib/cdp.mjs')).href);

const base = process.env.WP_URL || 'http://localhost:8095';
const out = new URL('../docs/shots/', import.meta.url);
const pages = {
  home: '/',
  services: '/services/',
  service: '/services/safety-check-tune/',
  pricing: '/pricing/',
  book: '/book/',
  contact: '/contact/',
  faq: '/faq/',
  journal: '/journal/',
  post: '/goatheads-why-davis-tyres-go-flat/',
};
const widths = [[1440, 900], [768, 1024], [390, 844]];

const browser = await Browser.launch();
try {
  for (const [width, height] of widths) {
    for (const [name, path] of Object.entries(pages)) {
      const fold = await browser.newPage({ width, height, mobile: width < 600 });
      await fold.goto(base + path, { settleMs: 2500 });
      await fold.screenshot({ path: new URL(`${name}-${width}.jpg`, out).pathname.replace(/^\/([A-Z]:)/, '$1'), quality: 78 });
      await fold.close();
      const full = await browser.newPage({ width, height, mobile: width < 600, reducedMotion: true });
      await full.goto(base + path, { settleMs: 1500 });
      await full.eval(() => document.querySelectorAll('img[loading="lazy"]').forEach((img) => { img.loading = 'eager'; }));
      await sleep(1500);
      await full.screenshot({ path: new URL(`${name}-${width}-full.jpg`, out).pathname.replace(/^\/([A-Z]:)/, '$1'), quality: 70, fullPage: true });
      await full.close();
      console.log(`${name} ${width}`);
    }
  }
} finally {
  await browser.close();
}
