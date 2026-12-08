import { spawn } from 'node:child_process';
import { existsSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

export const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const chromePaths = [
  process.env.CHROME_PATH,
  'C:/Program Files/Google/Chrome/Application/chrome.exe',
  'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  '/usr/bin/google-chrome',
  '/usr/bin/chromium',
  '/usr/bin/chromium-browser',
];

function findChrome() {
  const found = chromePaths.find((path) => path && existsSync(path));
  if (!found) throw new Error('Chrome not found, set CHROME_PATH');
  return found;
}

export class Browser {
  static async launch() {
    const profile = mkdtempSync(join(tmpdir(), 'loosenut-shots-'));
    const proc = spawn(findChrome(), ['--headless=new', '--remote-debugging-port=0', '--no-first-run', '--no-default-browser-check', '--hide-scrollbars', `--user-data-dir=${profile}`, 'about:blank'], { stdio: ['ignore', 'ignore', 'pipe'] });
    const wsUrl = await new Promise((resolve, reject) => {
      let log = '';
      proc.stderr.on('data', (chunk) => {
        log += chunk;
        const match = log.match(/DevTools listening on (ws:\/\/\S+)/);
        if (match) resolve(match[1]);
      });
      proc.on('exit', () => reject(new Error('Chrome exited before it was ready')));
    });
    const socket = new WebSocket(wsUrl);
    await new Promise((resolve, reject) => { socket.onopen = resolve; socket.onerror = reject; });
    return new Browser(proc, socket, profile);
  }

  constructor(proc, socket, profile) {
    this.proc = proc;
    this.socket = socket;
    this.profile = profile;
    this.nextId = 1;
    this.pending = new Map();
    this.listeners = new Map();
    socket.onmessage = (event) => {
      const msg = JSON.parse(event.data);
      if (msg.id && this.pending.has(msg.id)) {
        const { resolve, reject } = this.pending.get(msg.id);
        this.pending.delete(msg.id);
        if (msg.error) reject(new Error(msg.error.message)); else resolve(msg.result);
        return;
      }
      const key = (msg.sessionId || '') + ':' + msg.method;
      (this.listeners.get(key) || []).forEach((fn) => fn(msg.params));
    };
  }

  send(method, params = {}, sessionId) {
    const id = this.nextId++;
    this.socket.send(JSON.stringify({ id, method, params, sessionId }));
    return new Promise((resolve, reject) => this.pending.set(id, { resolve, reject }));
  }

  once(sessionId, method) {
    const key = sessionId + ':' + method;
    return new Promise((resolve) => {
      const list = this.listeners.get(key) || [];
      const fn = (params) => {
        this.listeners.set(key, (this.listeners.get(key) || []).filter((f) => f !== fn));
        resolve(params);
      };
      this.listeners.set(key, [...list, fn]);
    });
  }

  async newPage({ width = 1440, height = 900, mobile = false, reducedMotion = false } = {}) {
    const { browserContextId } = await this.send('Target.createBrowserContext');
    const { targetId } = await this.send('Target.createTarget', { url: 'about:blank', browserContextId });
    const { sessionId } = await this.send('Target.attachToTarget', { targetId, flatten: true });
    const page = new Page(this, targetId, sessionId, browserContextId);
    await page.send('Page.enable');
    await page.send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: mobile ? 3 : 1, mobile });
    if (mobile) await page.send('Emulation.setTouchEmulationEnabled', { enabled: true, maxTouchPoints: 5 });
    if (reducedMotion) await page.send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
    return page;
  }

  async close() {
    try { await this.send('Browser.close'); } catch (error) { this.proc.kill(); }
    await sleep(500);
    try { rmSync(this.profile, { recursive: true, force: true }); } catch (error) { this.profile = null; }
  }
}

export class Page {
  constructor(browser, targetId, sessionId, contextId) {
    this.browser = browser;
    this.targetId = targetId;
    this.sessionId = sessionId;
    this.contextId = contextId;
  }

  send(method, params = {}) {
    return this.browser.send(method, params, this.sessionId);
  }

  async goto(url, { settleMs = 1500 } = {}) {
    const loaded = this.browser.once(this.sessionId, 'Page.loadEventFired');
    await this.send('Page.navigate', { url });
    await loaded;
    await sleep(settleMs);
  }

  async eval(fn) {
    const { result } = await this.send('Runtime.evaluate', { expression: `(${fn})()`, awaitPromise: true, returnByValue: true });
    return result.value;
  }

  async screenshot({ path, quality = 72, fullPage = false }) {
    const params = { format: 'jpeg', quality, captureBeyondViewport: fullPage };
    if (fullPage) {
      const { cssContentSize } = await this.send('Page.getLayoutMetrics');
      params.clip = { x: 0, y: 0, width: cssContentSize.width, height: cssContentSize.height, scale: 1 };
    }
    const { data } = await this.send('Page.captureScreenshot', params);
    writeFileSync(path, Buffer.from(data, 'base64'));
  }

  async close() {
    await this.browser.send('Target.closeTarget', { targetId: this.targetId });
    await this.browser.send('Target.disposeBrowserContext', { browserContextId: this.contextId });
  }
}
