/**
 * App modal: opens app pages in a popup instead of navigating away, so the
 * address bar keeps showing the list page (e.g. /customers, never /customers/12).
 *
 *  - Open:  <a href="/customers/12" data-modal>  or  Modal.open(url)
 *  - Pages are requested with header "X-Modal: 1"; the server renders them
 *    without sidebar/header (layouts/modal.php). All permission checks still apply.
 *  - Inside the modal, forms submit via fetch and links to modal-friendly
 *    sections (/customers, /exams) stay inside the modal.
 *  - A form that ends on the page behind the modal (e.g. after delete) closes
 *    the modal; if anything was saved, the page behind is refreshed on close.
 */
(function () {
  const base = (document.querySelector('meta[name="app-base"]') || {}).content || '';
  const STAY = [base + '/customers', base + '/exams', base + '/suppliers']; // sections that open inside the modal
  let root, panel, body, titleEl, subEl, dirty = false, busy = false;
  // Panel widths a page can ask for with data-modal-size on any element.
  const SIZES = { sm: 'max-w-md', md: 'max-w-2xl', lg: 'max-w-3xl', xl: 'max-w-5xl' };

  function build() {
    root = document.createElement('div');
    root.id = 'app-modal';
    root.className = 'fixed inset-0 z-50 hidden overflow-y-auto';
    root.setAttribute('role', 'dialog');
    root.setAttribute('aria-modal', 'true');
    root.innerHTML =
      '<div class="app-modal-backdrop absolute inset-0 bg-black/40 backdrop-blur-[2px]" data-modal-close></div>' +
      '<div class="pointer-events-none relative flex min-h-full items-center justify-center p-3 sm:p-6">' +
      '  <div class="app-modal-panel pointer-events-auto flex max-h-[calc(100vh-1.5rem)] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-slate-50 shadow-2xl ring-1 ring-black/5 sm:max-h-[calc(100vh-3rem)]">' +
      '    <div class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-4">' +
      '      <div class="min-w-0">' +
      '        <h2 class="truncate text-base font-semibold tracking-tight text-slate-900" id="app-modal-title"></h2>' +
      '        <p class="mt-0.5 hidden text-sm text-slate-500" id="app-modal-sub"></p>' +
      '      </div>' +
      '      <button type="button" class="-mr-2 rounded-lg p-2 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-900" data-modal-close aria-label="Close (Esc)">' +
      '        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg></button>' +
      '    </div>' +
      '    <div class="app-modal-body overflow-y-auto overscroll-contain p-6" id="app-modal-body"></div>' +
      '  </div>' +
      '</div>';
    document.body.appendChild(root);
    body = root.querySelector('#app-modal-body');
    titleEl = root.querySelector('#app-modal-title');
    subEl = root.querySelector('#app-modal-sub');
    panel = root.querySelector('.app-modal-panel');

    root.addEventListener('click', function (e) {
      if (e.target.closest('[data-modal-close]')) { e.preventDefault(); close(); return; }
      const a = e.target.closest('a[href]');
      if (!a || a.target === '_blank' || a.hasAttribute('download') || e.ctrlKey || e.metaKey || e.shiftKey) return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin) return;
      e.preventDefault();
      if (url.pathname === location.pathname && !url.search) { close(); return; } // "back to list" links
      if (stays(url.pathname)) { load(url.href); } else { location.href = url.href; }
    });

    body.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return; // cancelled by a data-confirm dialog
      const form = e.target;
      if (form.hasAttribute('data-no-modal')) return;
      e.preventDefault();
      const method = (form.getAttribute('method') || 'get').toUpperCase();
      let fd;
      try { fd = new FormData(form, e.submitter); } catch (_) { fd = new FormData(form); if (e.submitter && e.submitter.name) fd.append(e.submitter.name, e.submitter.value); }
      const action = form.getAttribute('action') || location.href;
      if (method === 'GET') {
        const u = new URL(action, location.href);
        for (const [k, v] of fd.entries()) u.searchParams.set(k, v);
        load(u.href);
      } else {
        load(action, { method: 'POST', body: fd });
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && isOpen()) { e.preventDefault(); close(); }
    });
  }

  function stays(path) {
    return STAY.some(p => path === p || path.startsWith(p + '/')) && !/\/print$/.test(path);
  }
  function isOpen() { return root && !root.classList.contains('hidden'); }

  async function load(url, opts) {
    if (busy) return;
    busy = true;
    if (!isOpen()) {
      root.classList.remove('hidden');
      document.documentElement.classList.add('overflow-hidden');
      body.innerHTML = '';
    }
    body.style.opacity = '0.5';
    try {
      const res = await fetch(url, Object.assign({ headers: { 'X-Modal': '1' }, credentials: 'same-origin' }, opts || {}));
      const finalUrl = new URL(res.url);
      // Server says "this belongs on a full page" (e.g. customer profile after saving).
      const nav = res.headers.get('X-Modal-Navigate');
      if (nav) { dirty = false; location.href = nav; return; }
      const html = await res.text();
      if (opts && opts.method === 'POST' && res.ok) dirty = true;

      // A save that lands back on the page behind us: close and refresh it.
      if (opts && opts.method === 'POST' && finalUrl.pathname === location.pathname) {
        busy = false;
        close(true);
        return;
      }
      // Not a modal fragment (login page after session timeout, other full page): go there.
      if (html.indexOf('data-modal-fragment') === -1) {
        location.href = finalUrl.href;
        return;
      }
      body.innerHTML = html;
      const frag = body.querySelector('[data-modal-fragment]');
      dress(frag);
      runScripts(body);
      body.scrollTop = 0;
      const auto = body.querySelector('[autofocus]') || body.querySelector('input:not([type=hidden]), select, textarea');
      if (auto) setTimeout(() => auto.focus(), 30);
    } catch (err) {
      body.innerHTML = '<p class="py-10 text-center text-sm text-red-600">Could not load. Check the connection and try again.</p>';
    } finally {
      body.style.opacity = '';
      busy = false;
    }
  }

  /**
   * Fit the panel to the page inside it:
   *  - [data-modal-head]: its .page-title becomes the modal title (no duplicate heading)
   *  - [data-modal-size="sm|md|lg|xl"]: panel width (default xl)
   *  - [data-modal-plain]: a single form; white panel, no card-in-card
   */
  function dress(frag) {
    const head = frag && frag.querySelector('[data-modal-head]');
    const h = head && head.querySelector('.page-title');
    if (h) {
      titleEl.innerHTML = h.innerHTML;
      const sub = head.querySelector('[data-modal-sub]');
      subEl.textContent = sub ? sub.textContent.trim() : '';
      subEl.classList.toggle('hidden', !sub);
      head.hidden = true;
    } else {
      titleEl.textContent = frag ? frag.dataset.title : '';
      subEl.classList.add('hidden');
    }
    const sized = frag && frag.querySelector('[data-modal-size]');
    const size = SIZES[sized ? sized.dataset.modalSize : 'xl'] || SIZES.xl;
    Object.values(SIZES).forEach(c => panel.classList.remove(c));
    panel.classList.add(size);
    const plain = !!(frag && frag.querySelector('[data-modal-plain]'));
    panel.classList.toggle('bg-white', plain);
    panel.classList.toggle('bg-slate-50', !plain);
  }

  /** Scripts inserted with innerHTML don't run; re-create them so they do. */
  function runScripts(el) {
    el.querySelectorAll('script').forEach(function (old) {
      const s = document.createElement('script');
      for (const attr of old.attributes) s.setAttribute(attr.name, attr.value);
      if (old.src) s.src = old.src + (old.src.includes('?') ? '&' : '?') + 'm=' + Date.now();
      else s.textContent = old.textContent;
      old.replaceWith(s);
    });
  }

  function close(forceReload) {
    if (!root) return;
    root.classList.add('hidden');
    document.documentElement.classList.remove('overflow-hidden');
    body.innerHTML = '';
    if (dirty || forceReload) { dirty = false; location.reload(); }
  }

  window.Modal = { open: load, close: close };

  document.addEventListener('DOMContentLoaded', build);
  // Any link marked data-modal opens in the modal (works for links added later too).
  document.addEventListener('click', function (e) {
    const a = e.target.closest('a[data-modal]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
    e.preventDefault();
    load(a.href);
  });
})();
