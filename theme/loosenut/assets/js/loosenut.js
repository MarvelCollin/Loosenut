(() => {
  const root = document.documentElement;
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
  const fitHero = window.matchMedia('(min-width: 901px) and (min-height: 560px)');
  const wideCaption = window.matchMedia('(min-width: 901px)');
  const roomy = window.matchMedia('(min-height: 500px)');
  const inEditor = document.body.classList.contains('elementor-editor-active') || window.location.search.includes('elementor-preview');
  const motion = root.classList.contains('ln-motion') && !reduce.matches && !inEditor && 'IntersectionObserver' in window;
  const scrollLinked = 'CSS' in window && CSS.supports('animation-timeline: view()');
  const expo = 'cubic-bezier(.16,1,.3,1)';

  window.lnReady = true;
  if (!motion) root.classList.remove('ln-motion', 'ln-booting');

  const header = document.querySelector('.ln-top');
  const setHeaderHeight = () => {
    if (header) root.style.setProperty('--ln-top-h', header.offsetHeight + 'px');
  };
  setHeaderHeight();

  initMenu();
  initArea();
  document.querySelectorAll('.ln-wall').forEach((wall) => initWall(wall));
  if (motion) {
    initReveals();
    initTag();
    initDrift();
    if (finePointer.matches) initTrail();
  } else {
    document.querySelectorAll('.ln-tag').forEach((tag) => tag.classList.add('is-open'));
  }
  if (root.classList.contains('ln-booting') && !document.querySelector('.ln-wall.is-3d')) finishBoot();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAccordions); else initAccordions();

  function rise(el, distance, duration, delay) {
    return el.animate([{ opacity: 0, translate: '0 ' + distance + 'px' }, { opacity: 1, translate: '0 0' }], { duration, delay, easing: expo, fill: 'backwards' });
  }

  function finishBoot() {
    try { sessionStorage.setItem('ln-boot', '1'); } catch (e) { root.dataset.lnBoot = '1'; }
    if (motion) {
      const title = document.querySelector('.ln-hero__intro > .ln-hero__title');
      if (title) title.animate([{ translate: '0 22px' }, { translate: '0 0' }], { duration: 900, easing: expo });
      document.querySelectorAll('.ln-hero__intro > :not(.ln-hero__title), .ln-caption, .ln-wallctl').forEach((el, i) => rise(el, 14, 800, 100 + i * 70));
    }
    root.classList.remove('ln-booting');
  }

  function onEnter(elements, rootMargin, handler) {
    if (!elements.length) return;
    const observer = new IntersectionObserver((entries) => {
      const entering = entries.filter((entry) => entry.isIntersecting).map((entry) => entry.target);
      if (!entering.length) return;
      entering.forEach((el) => observer.unobserve(el));
      entering.sort((a, b) => (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));
      handler(entering);
    }, { rootMargin });
    elements.forEach((el) => observer.observe(el));
  }

  function initAccordions() {
    if (window.elementorFrontend) {
      fixAccordionAria();
      return;
    }
    document.querySelectorAll('.elementor-accordion').forEach((accordion) => {
      const items = Array.from(accordion.querySelectorAll('.elementor-accordion-item')).map((item) => ({
        title: item.querySelector('.elementor-tab-title'),
        content: item.querySelector('.elementor-tab-content'),
      })).filter((item) => item.title && item.content);
      const set = (item, open) => {
        item.title.classList.toggle('elementor-active', open);
        item.content.classList.toggle('elementor-active', open);
        item.title.setAttribute('aria-expanded', String(open));
      };
      const toggle = (item) => {
        const open = !item.title.classList.contains('elementor-active');
        items.forEach((other) => { if (other !== item) set(other, false); });
        set(item, open);
      };
      items.forEach((item, index) => {
        set(item, index === 0);
        item.title.addEventListener('click', () => toggle(item));
        item.title.addEventListener('keydown', (event) => {
          if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            toggle(item);
            return;
          }
          const move = { ArrowDown: 1, ArrowUp: -1 }[event.key];
          if (!move) return;
          event.preventDefault();
          const next = items[(index + move + items.length) % items.length];
          (next.title.querySelector('[tabindex]') || next.title).focus();
        });
      });
    });
  }

  function fixAccordionAria() {
    const titles = document.querySelectorAll('.elementor-accordion .elementor-tab-title');
    if (!titles.length) return;
    const strip = (el) => el.hasAttribute('aria-selected') && el.removeAttribute('aria-selected');
    const observer = new MutationObserver((records) => records.forEach((r) => strip(r.target)));
    titles.forEach((el) => {
      strip(el);
      observer.observe(el, { attributes: true, attributeFilter: ['aria-selected'] });
    });
  }

  function initMenu() {
    const button = document.querySelector('.ln-top__menu');
    if (!button || !header) return;
    button.addEventListener('click', () => {
      const open = header.classList.toggle('is-open');
      button.setAttribute('aria-expanded', String(open));
      button.textContent = open ? 'Close' : 'Menu';
    });
  }

  function initArea() {
    document.querySelectorAll('.ln-area').forEach((area) => {
      const form = area.querySelector('form');
      const input = area.querySelector('input');
      const out = area.querySelector('output');
      let zips = {};
      try { zips = JSON.parse(area.dataset.zips || '{}'); } catch (e) { zips = {}; }
      const check = () => {
        const zip = input.value.replace(/\D/g, '').slice(0, 5);
        out.classList.remove('is-yes');
        if (zip.length < 5) {
          out.textContent = zip.length ? 'Five digits, please.' : '';
          return;
        }
        if (zips[zip]) {
          out.textContent = 'Yes, the van comes to you. ' + zips[zip] + '.';
          out.classList.add('is-yes');
        } else {
          out.textContent = 'That one is outside our van route, but you are welcome to drop the bike at the shop.';
        }
      };
      form.addEventListener('submit', (event) => { event.preventDefault(); check(); });
      input.addEventListener('input', () => { if (input.value.replace(/\D/g, '').length === 5) check(); });
    });
  }

  function textOf(el) {
    return el ? el.textContent.replace(/\s+/g, ' ').trim() : '';
  }

  function initWall(wall) {
    const hero = wall.closest('.ln-hero') || wall.parentElement;
    const panels = Array.from(wall.querySelectorAll(':scope > .ln-panel, :scope > .e-con-inner > .ln-panel'));
    const count = panels.length;
    if (count < 3) return;

    const items = panels.map((panel) => ({
      panel,
      title: textOf(panel.querySelector('.ln-panel__title')),
      meta: textOf(panel.querySelector('.ln-panel__ticket')),
      link: panel.querySelector('.ln-panel__link a'),
      poster: panel.classList.contains('ln-panel--poster'),
    }));

    const caption = hero.querySelector('.ln-caption');
    const titleWidget = caption && caption.querySelector('.ln-caption__title');
    const titleEl = titleWidget && (titleWidget.querySelector('.elementor-heading-title') || titleWidget);
    const metaEl = caption && caption.querySelector('.ln-caption__meta');
    const linkWidget = caption && caption.querySelector('.ln-caption__link');
    const linkEl = linkWidget && linkWidget.querySelector('a');
    if (caption && !caption.querySelector('.ln-caption__plate')) {
      const plate = document.createElement('div');
      plate.className = 'ln-caption__plate';
      Array.from(caption.children).forEach((child) => plate.append(child));
      caption.append(plate);
    }

    const pin = document.createElement('div');
    pin.className = 'ln-pin';
    const run = document.createElement('div');
    run.className = 'ln-pin__run';
    run.setAttribute('aria-hidden', 'true');
    hero.parentElement.insertBefore(pin, hero);
    pin.append(hero, run);
    const intro = hero.querySelector('.ln-hero__intro');
    const heroTop = () => (header ? header.offsetHeight : 0) - (fitHero.matches || !intro ? 0 : intro.offsetHeight);
    const travel = () => Math.round(window.innerHeight * (finePointer.matches ? 0.28 : 0.16) * (count - 1));
    const range = { start: 0, travel: 1, top: 0, width: window.innerWidth };
    const placePin = () => {
      range.top = heroTop();
      range.travel = Math.max(1, travel());
      range.width = window.innerWidth;
      hero.style.top = range.top + 'px';
      pin.style.setProperty('--ln-travel', range.travel + 'px');
      measure();
    };
    const measure = () => {
      range.start = pin.getBoundingClientRect().top + window.scrollY - range.top;
    };

    const stage = document.createElement('div');
    stage.className = 'ln-stage';
    hero.insertBefore(stage, wall);
    const controls = document.createElement('div');
    controls.className = 'ln-wallctl';
    controls.innerHTML = '<div class="ln-switchwrap"><div class="ln-switch" role="group" aria-label="How to show the jobs"><button type="button" data-view="wall">Wall</button><button type="button" data-view="list">List</button></div></div><button type="button" class="ln-arrow" data-step="-1" aria-label="Previous job on the wall">&larr;</button><button type="button" class="ln-arrow" data-step="1" aria-label="Next job on the wall">&rarr;</button>';
    const switchWrap = controls.querySelector('.ln-switchwrap');
    stage.append(controls, wall);
    if (caption) stage.append(caption);

    const canWall = motion && 'CSS' in window && CSS.supports('transform-style', 'preserve-3d');
    let view = 'wall';
    try { view = localStorage.getItem('ln-view') === 'list' ? 'list' : 'wall'; } catch (e) { view = 'wall'; }
    if (!canWall) {
      view = 'list';
      switchWrap.hidden = true;
    }
    root.classList.toggle('ln-list', view === 'list' || !roomy.matches);

    const track = document.createElement('div');
    track.className = 'ln-wall__track';
    const step = 360 / count;
    const state = { angle: 0, offset: 0, scroll: 0, current: -1, geometry: null, ticking: false, free: false, lag: 0, pending: null, inView: false, observer: null };

    function geometry() {
      const width = wall.clientWidth || window.innerWidth;
      const height = wall.clientHeight || window.innerHeight * 0.7;
      const phone = width < 900;
      const radius = phone ? width * 1.6 : Math.max(width * 0.9, 760);
      const perspective = radius * (phone ? 1.1 : 1.25);
      const far = perspective / (perspective + radius);
      const seg = (2 * radius * Math.tan(Math.PI / count) + 2) * far;
      const label = width < 768 ? 44 : 78;
      const stacked = !wideCaption.matches;
      const reserve = caption && caption.offsetHeight ? height - caption.offsetTop + 16 : (stacked ? 252 : 186);
      const panelTop = stacked ? Math.max(height * 0.04, 72) : height * 0.035;
      const panelBottom = height - reserve;
      const picH = Math.min((panelBottom - panelTop - label) * 0.86, seg * (phone ? 0.84 : 0.7) * 1.25, height * 0.52);
      const picTop = panelTop + Math.max(height * 0.03, (panelBottom - panelTop - picH - label) / 2);
      return {
        width, height, radius, perspective, seg,
        near: radius * far,
        picw: picH / 1.25,
        segtop: panelTop - height / 2,
        segh: panelBottom - panelTop,
        pictop: picTop - panelTop,
        labelLimit: phone ? step * 0.6 : step * 1.3,
        cutoff: visibleLimit(radius, perspective, width / 2),
      };
    }

    function visibleLimit(radius, perspective, half) {
      for (let deg = 0; deg < 90; deg += 1) {
        const rad = deg * Math.PI / 180;
        const projected = radius * Math.sin(rad) * perspective / (perspective + radius * Math.cos(rad));
        if (projected > half * 1.04) return deg + step / 2;
      }
      return 90 + step / 2;
    }

    function dwell(angle) {
      const n = Math.floor(angle / step);
      const f = angle / step - n;
      const eased = f < 0.5 ? 0.5 * Math.pow(f * 2, 2.2) : 1 - 0.5 * Math.pow((1 - f) * 2, 2.2);
      return (n + eased) * step;
    }

    function applyGeometry() {
      const g = geometry();
      state.geometry = g;
      wall.style.setProperty('--p', g.perspective.toFixed(1) + 'px');
      wall.style.setProperty('--r', g.near.toFixed(1) + 'px');
      wall.style.setProperty('--seg', g.seg.toFixed(1) + 'px');
      wall.style.setProperty('--segh', g.segh.toFixed(1) + 'px');
      wall.style.setProperty('--segtop', g.segtop.toFixed(1) + 'px');
      wall.style.setProperty('--picw', g.picw.toFixed(1) + 'px');
      wall.style.setProperty('--pictop', g.pictop.toFixed(1) + 'px');
      const sizes = Math.ceil(g.picw) + 'px';
      wall.querySelectorAll('.ln-panel img[srcset]').forEach((img) => { if (img.sizes !== sizes) img.sizes = sizes; });
      items.forEach((item) => { item.angle = undefined; });
      render();
    }

    function wrap(deg) {
      return ((deg % 360) + 540) % 360 - 180;
    }

    function render() {
      const g = state.geometry;
      if (!g || !wall.classList.contains('is-3d')) return;
      const calm = Math.max(0, 1 - state.lag / (step * 0.5));
      const shown = state.free ? state.angle : state.angle + (dwell(state.angle) - state.angle) * calm;
      const near = g.near.toFixed(1);
      items.forEach((item, i) => {
        const a = wrap(i * step - shown);
        const abs = Math.abs(a);
        const visible = abs < g.cutoff;
        if (item.visible !== visible) {
          item.visible = visible;
          item.panel.style.visibility = visible ? 'visible' : 'hidden';
          item.panel.classList.toggle('is-off', !visible);
        }
        if (!visible) return;
        const angle = a.toFixed(2);
        if (item.angle !== angle) {
          item.angle = angle;
          item.panel.style.transform = 'translateZ(' + near + 'px) rotateY(' + angle + 'deg) translateZ(-' + near + 'px)';
        }
        const shade = Math.round(Math.min(0.85, Math.max(0, (abs - 20) / 90)) * 50) / 50;
        if (item.shade !== shade) {
          item.shade = shade;
          item.panel.style.opacity = String(1 - shade);
        }
        const far = abs > g.labelLimit;
        if (item.far !== far) {
          item.far = far;
          item.panel.classList.toggle('is-far', far);
        }
      });
      const nearest = ((Math.round(state.angle / step) % count) + count) % count;
      if (nearest !== state.current) setCurrent(nearest);
    }

    function splitTitle(text) {
      if (!titleEl) return [];
      const spoken = document.createElement('span');
      spoken.className = 'elementor-screen-only';
      spoken.textContent = text;
      const fragment = document.createDocumentFragment();
      fragment.append(spoken);
      const chars = [];
      text.split(' ').forEach((word, index) => {
        if (index > 0) fragment.append(' ');
        const wordEl = document.createElement('span');
        wordEl.className = 'ln-word';
        wordEl.setAttribute('aria-hidden', 'true');
        word.split('').forEach((ch) => {
          const span = document.createElement('span');
          span.className = 'ln-char';
          span.style.setProperty('--i', chars.length);
          span.textContent = ch;
          wordEl.append(span);
          chars.push(span);
        });
        fragment.append(wordEl);
      });
      titleEl.replaceChildren(fragment);
      return chars;
    }

    let captionTimer = 0;

    function setCurrent(index) {
      const first = state.current === -1;
      const previous = items[state.current];
      state.current = index;
      const item = items[index];
      if (previous) previous.panel.classList.remove('is-current');
      item.panel.classList.add('is-current');
      if (!caption) return;
      clearTimeout(captionTimer);
      if (first) {
        writeCaption(item);
        return;
      }
      state.pending = item;
      if (state.lag < step * 0.35) flushCaption();
    }

    function flushCaption() {
      const item = state.pending;
      if (!item) return;
      state.pending = null;
      clearTimeout(captionTimer);
      captionTimer = setTimeout(() => requestAnimationFrame(() => {
        if (items[state.current] !== item) return;
        caption.classList.toggle('is-live', motion);
        writeCaption(item);
      }), 90);
    }

    function writeCaption(item) {
      splitTitle(item.title);
      if (metaEl) metaEl.textContent = (item.poster ? 'On the wall: ' : 'On the stand: ') + item.meta;
      if (linkWidget) {
        linkWidget.style.visibility = item.link ? '' : 'hidden';
        if (item.link && linkEl) {
          linkEl.href = item.link.href;
          const label = linkEl.querySelector('.elementor-button-text') || linkEl;
          label.textContent = 'Book this job →';
        }
      }
    }

    function readScroll() {
      const progress = Math.min(1, Math.max(0, (window.scrollY - range.start) / range.travel));
      state.scroll = progress * step * (count - 1);
    }

    function settle() {
      state.lag = 0;
      render();
      if (caption) caption.classList.remove('is-spinning');
      flushCaption();
      state.ticking = false;
    }

    function tick() {
      if (state.free || !wall.classList.contains('is-3d')) {
        state.ticking = false;
        return;
      }
      readScroll();
      const target = state.scroll + state.offset;
      const diff = target - state.angle;
      if (Math.abs(diff) < 0.02 || !state.inView) {
        state.angle = target;
        settle();
        return;
      }
      const now = performance.now();
      const frames = Math.min(3, Math.max(1, (now - (state.last || now - 16.7)) / 16.7));
      state.last = now;
      const limit = step * 0.2 * frames;
      state.angle += Math.max(-limit, Math.min(limit, diff * Math.min(0.4, 0.14 * frames)));
      state.lag = Math.abs(target - state.angle);
      render();
      const spinning = state.lag >= step * 0.35;
      if (caption && caption.classList.contains('is-spinning') !== spinning) caption.classList.toggle('is-spinning', spinning);
      if (!spinning) flushCaption();
      requestAnimationFrame(tick);
    }

    function kick() {
      if (state.ticking || state.free || !wall.classList.contains('is-3d')) return;
      state.ticking = true;
      state.last = 0;
      requestAnimationFrame(tick);
    }

    function goTo(index) {
      const target = state.scroll + state.offset;
      const currentIndex = Math.round(target / step);
      let delta = (index - currentIndex) % count;
      if (delta > count / 2) delta -= count;
      if (delta < -count / 2) delta += count;
      state.offset = (currentIndex + delta) * step - state.scroll;
      kick();
    }

    function snap() {
      const target = state.scroll + state.offset;
      state.offset = Math.round(target / step) * step - state.scroll;
      kick();
    }

    let drag = null;
    wall.addEventListener('pointerdown', (event) => {
      if (!wall.classList.contains('is-3d') || event.button > 0) return;
      drag = { x: event.clientX, y: event.clientY, start: state.offset, moved: false, id: event.pointerId };
    });
    wall.addEventListener('pointermove', (event) => {
      if (!drag || event.pointerId !== drag.id) return;
      const dx = event.clientX - drag.x;
      const dy = event.clientY - drag.y;
      if (!drag.moved && Math.abs(dx) > 8 && Math.abs(dx) > Math.abs(dy)) {
        drag.moved = true;
        wall.classList.add('is-dragging');
        try { wall.setPointerCapture(event.pointerId); } catch (e) { drag.captured = false; }
      }
      if (drag.moved) {
        const degPerPx = 360 / (2 * Math.PI * state.geometry.radius) * 1.6;
        state.offset = drag.start - dx * degPerPx;
        kick();
      }
    });
    const endDrag = () => {
      if (!drag) return;
      if (drag.moved) {
        wall.dataset.justDragged = '1';
        setTimeout(() => { delete wall.dataset.justDragged; }, 50);
        snap();
      }
      wall.classList.remove('is-dragging');
      drag = null;
    };
    wall.addEventListener('pointerup', endDrag);
    wall.addEventListener('pointercancel', endDrag);
    wall.addEventListener('click', (event) => {
      if (!wall.classList.contains('is-3d')) return;
      if (wall.dataset.justDragged) {
        event.preventDefault();
        return;
      }
      const panel = event.target.closest('.ln-panel');
      if (!panel) return;
      const index = panels.indexOf(panel);
      if (index !== state.current) {
        event.preventDefault();
        goTo(index);
      } else if (items[index].link && !event.target.closest('a')) {
        window.location.href = items[index].link.href;
      }
    });
    wall.addEventListener('focusin', (event) => {
      if (!wall.classList.contains('is-3d')) return;
      const panel = event.target.closest('.ln-panel');
      if (panel) goTo(panels.indexOf(panel));
    });
    controls.querySelectorAll('.ln-arrow').forEach((button) => {
      button.addEventListener('click', () => goTo((state.current + Number(button.dataset.step) + count) % count));
    });
    wall.addEventListener('keydown', (event) => {
      if (!wall.classList.contains('is-3d')) return;
      if (event.key === 'ArrowRight') { event.preventDefault(); goTo((state.current + 1) % count); }
      if (event.key === 'ArrowLeft') { event.preventDefault(); goTo((state.current - 1 + count) % count); }
    });

    function enterWall() {
      wall.classList.add('is-3d');
      hero.classList.add('is-3d');
      stage.classList.add('is-3d');
      if (!track.parentElement) {
        panels.forEach((panel) => track.append(panel));
        wall.append(track);
      }
      wall.setAttribute('tabindex', '0');
      wall.setAttribute('role', 'region');
      wall.setAttribute('aria-roledescription', 'carousel');
      wall.setAttribute('aria-label', 'The workshop wall. Use the arrow keys or the arrow buttons to walk along it.');
      pin.classList.add('is-3d');
      placePin();
      applyGeometry();
      wall.querySelectorAll('.ln-panel img').forEach((img) => {
        img.loading = 'eager';
        img.decoding = 'sync';
        if (img.decode) img.decode().catch(() => {});
      });
      const box = pin.getBoundingClientRect();
      state.inView = box.bottom > 0 && box.top < window.innerHeight;
      state.observer = new IntersectionObserver((entries) => {
        state.inView = entries[entries.length - 1].isIntersecting;
        if (state.inView) kick();
      }, { rootMargin: '120px 0px' });
      state.observer.observe(pin);
      readScroll();
      state.angle = state.scroll + state.offset;
      render();
    }

    function leaveWall() {
      if (state.observer) {
        state.observer.disconnect();
        state.observer = null;
      }
      state.inView = false;
      pin.classList.remove('is-3d');
      hero.style.removeProperty('top');
      wall.classList.remove('is-3d');
      hero.classList.remove('is-3d');
      stage.classList.remove('is-3d');
      if (track.parentElement) {
        panels.forEach((panel) => wall.append(panel));
        track.remove();
      }
      items.forEach((item) => {
        item.panel.style.removeProperty('visibility');
        item.panel.classList.remove('is-off');
        item.panel.style.removeProperty('transform');
        item.panel.style.removeProperty('opacity');
        item.panel.classList.remove('is-current', 'is-far');
        item.visible = undefined;
        item.shade = undefined;
        item.far = undefined;
        item.angle = undefined;
      });
      clearTimeout(captionTimer);
      state.pending = null;
      state.current = -1;
      wall.removeAttribute('tabindex');
      wall.removeAttribute('role');
      wall.removeAttribute('aria-roledescription');
      wall.removeAttribute('aria-label');
    }

    function setView(next, chosen) {
      view = next;
      if (chosen) {
        try { localStorage.setItem('ln-view', next); } catch (e) { root.dataset.lnView = next; }
      }
      const walled = next === 'wall' && canWall && roomy.matches;
      root.classList.toggle('ln-list', !walled);
      controls.hidden = !roomy.matches;
      controls.querySelectorAll('[data-view]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.view === next)));
      if (walled) enterWall(); else leaveWall();
      if (next === 'list' && motion && chosen) {
        panels.forEach((panel, i) => rise(panel, 24, 600, i * 50));
      }
      if (chosen) {
        const top = walled
          ? pin.getBoundingClientRect().top + window.scrollY - heroTop()
          : stage.getBoundingClientRect().top + window.scrollY - (header ? header.offsetHeight : 0);
        if (Math.abs(window.scrollY - top) > 4) window.scrollTo(0, Math.max(0, top));
      }
    }
    controls.querySelectorAll('[data-view]').forEach((b) => b.addEventListener('click', () => { if (b.dataset.view !== view) setView(b.dataset.view, true); }));
    roomy.addEventListener('change', () => setView(view));

    window.addEventListener('scroll', () => { if (state.inView) kick(); }, { passive: true });
    const refresh = () => {
      if (!pin.classList.contains('is-3d')) return;
      placePin();
      kick();
    };
    window.addEventListener('load', refresh);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(refresh);
    window.addEventListener('pageshow', (event) => { if (event.persisted) refresh(); });

    let resizeTimer = 0;
    window.addEventListener('resize', () => {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(() => {
        setHeaderHeight();
        if (!wall.classList.contains('is-3d')) return;
        if (window.innerWidth !== range.width || finePointer.matches) placePin(); else measure();
        applyGeometry();
        kick();
      }, 150);
    });

    setView(view);

    if (view === 'wall' && canWall && roomy.matches && root.classList.contains('ln-booting')) {
      state.free = true;
      const from = -step * 2.5;
      state.angle = from;
      render();
      const begin = performance.now() + 100;
      const spin = (now) => {
        const t = Math.min(1, Math.max(0, (now - begin) / 1600));
        state.angle = t === 1 ? 0 : from * Math.pow(2, -10 * t);
        render();
        if (t < 1) {
          requestAnimationFrame(spin);
          return;
        }
        state.free = false;
        kick();
      };
      requestAnimationFrame(spin);
      setTimeout(finishBoot, 650);
    } else if (root.classList.contains('ln-booting')) {
      finishBoot();
    }
  }

  function initReveals() {
    const sections = document.querySelectorAll('.ln-section, .ln-svc-hero, .ln-page');
    const parts = [];
    const images = [];
    sections.forEach((section) => {
      Array.from(section.querySelectorAll('.elementor-widget')).filter((el) => !el.closest('.ln-rows, .ln-quotes, .ln-tag, .ln-wall') && !el.classList.contains('ln-hero__title') && !el.classList.contains('ln-reveal') && !el.querySelector('form')).forEach((el) => {
        el.classList.add('ln-rise-item');
        parts.push(el);
      });
      section.querySelectorAll('.ln-reveal').forEach((el) => { if (!el.closest('.ln-wall') && el.querySelector('img')) images.push(el); });
    });
    onEnter(parts, '0px 0px -12% 0px', (batch) => {
      batch.forEach((el, i) => {
        el.style.transitionDelay = (i * 0.08).toFixed(2) + 's';
        el.classList.add('is-in');
      });
    });
    onEnter(images, '0px 0px -15% 0px', (batch) => batch.forEach((el) => el.classList.add('is-in')));

    const rows = Array.from(document.querySelectorAll('.ln-rows .ln-row'));
    onEnter(rows, '0px 0px -10% 0px', (batch) => {
      batch.forEach((row, i) => {
        const delay = i * 0.08;
        row.style.setProperty('--ln-d', delay.toFixed(2) + 's');
        Array.from(row.children).forEach((child, j) => { child.style.transitionDelay = (delay + 0.16 + j * 0.04).toFixed(2) + 's'; });
        row.classList.add('is-in');
      });
    });
  }

  function initTag() {
    onEnter(Array.from(document.querySelectorAll('.ln-tag')), '0px 0px -18% 0px', (batch) => batch.forEach((tag) => tag.classList.add('is-open')));
  }

  function initDrift() {
    const images = Array.from(document.querySelectorAll('.ln-reveal.ln-drift img'));
    const rows = window.matchMedia('(min-width: 900px)').matches ? Array.from(document.querySelectorAll('.ln-quotes')) : [];
    const distance = (row) => {
      const last = row.lastElementChild;
      return last ? Math.max(0, last.offsetLeft + last.offsetWidth - row.offsetLeft - row.clientWidth) : 0;
    };
    const measureRows = () => rows.forEach((row) => { row.lnDistance = distance(row); row.style.setProperty('--ln-qd', row.lnDistance + 'px'); });
    rows.forEach((row) => row.classList.add('is-drift'));
    measureRows();
    let resizeTimer = 0;
    window.addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(measureRows, 150); });
    if (scrollLinked) return;

    const tracked = images.map((img) => ({ box: img.closest('.ln-reveal'), apply: (p) => { img.style.translate = '0 ' + (-6 + 12 * p).toFixed(2) + '%'; } }))
      .concat(rows.map((row) => ({ box: row, apply: (p) => { const x = (row.lnDistance * (0.15 - p)).toFixed(1) + 'px 0'; Array.from(row.children).forEach((child) => { child.style.translate = x; }); } })));
    if (!tracked.length) return;
    const live = new Set();
    let queued = 0;
    const update = () => {
      queued = 0;
      const height = window.innerHeight;
      const progress = Array.from(live).map((item) => {
        const box = item.box.getBoundingClientRect();
        return [item, Math.min(1, Math.max(0, (height - box.top) / (height + box.height)))];
      });
      progress.forEach(([item, p]) => item.apply(p));
    };
    const schedule = () => { if (live.size && !queued) queued = requestAnimationFrame(update); };
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        const item = tracked.find((t) => t.box === entry.target);
        if (entry.isIntersecting) live.add(item); else live.delete(item);
      });
      schedule();
    });
    tracked.forEach((item) => observer.observe(item.box));
    window.addEventListener('scroll', schedule, { passive: true });
  }

  function initTrail() {
    const canvas = document.querySelector('.ln-trail');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const points = [];
    const life = 650;
    let running = false;
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const size = () => {
      canvas.width = window.innerWidth * dpr;
      canvas.height = window.innerHeight * dpr;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    };
    size();
    window.addEventListener('resize', size);
    window.addEventListener('pointermove', (event) => {
      if (event.pointerType !== 'mouse') return;
      const last = points[points.length - 1];
      if (last && Math.hypot(event.clientX - last.x, event.clientY - last.y) < 7) return;
      points.push({ x: event.clientX, y: event.clientY, t: performance.now() });
      if (points.length > 80) points.shift();
      if (!running) {
        running = true;
        canvas.classList.add('is-on');
        requestAnimationFrame(draw);
      }
    }, { passive: true });
    function draw(now) {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      while (points.length && now - points[0].t > life) points.shift();
      for (let i = 1; i < points.length; i++) {
        const a = points[i - 1];
        const b = points[i];
        const age = 1 - (now - b.t) / life;
        const angle = Math.atan2(b.y - a.y, b.x - a.x);
        const nx = Math.cos(angle + Math.PI / 2);
        const ny = Math.sin(angle + Math.PI / 2);
        const side = i % 2 ? 1 : -1;
        ctx.strokeStyle = 'rgba(220,242,58,' + (age * 0.9).toFixed(3) + ')';
        ctx.lineWidth = 3;
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.moveTo(b.x - nx * 7 + side * Math.cos(angle) * 2, b.y - ny * 7 + side * Math.sin(angle) * 2);
        ctx.lineTo(b.x + nx * 7 - side * Math.cos(angle) * 2, b.y + ny * 7 - side * Math.sin(angle) * 2);
        ctx.stroke();
      }
      if (points.length) {
        requestAnimationFrame(draw);
      } else {
        running = false;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        canvas.classList.remove('is-on');
      }
    }
  }
})();
