// Legacy views render both PHP and client-side templates. Only translate exact
// catalog entries in UI positions. Never modify form values, record cells or IDs.
(() => {
  'use strict';
  const locale = window.olamaLocale;
  if (!locale) return;
  const own = (key) => Object.prototype.hasOwnProperty.call(locale.labels, key);
  function translate(text) {
    if (typeof text !== 'string' || !text) return text;
    const normalized = text.trim().replace(/\s+/g, ' ');
    if (!normalized) return text;
    let key = normalized;
    let prefix = '', suffix = '';
    if (!own(key)) {
      const parts = normalized.match(/^([\s•·+#\d٠-٩()–—:\/-]*)(.+?)([\s•·+#\d٠-٩()–—:\/.!…؟?-]*)$/u);
      if (!parts || !own(parts[2])) return text;
      [,prefix,key,suffix] = parts;
    }
    const value = locale.labels[key];
    return text.replace(text.trim(), () => prefix + value + suffix);
  }
  locale.translate = translate;

  const roots = '#wpbody-content, [data-olama-view], #oa, [data-olama-gateway], .olama-gateway-login';
  const direction = '.oe-container, .os-exam-acceptance-wrap, .os-exam-student-wrap, .olama-exam-wrap, .olama-exam-tabs, .olama-exam-preview-header, .oa-audit, .contract-toolbar, .olama-customers-wrap, .oin, .olama-drive-picker, .wrap, .olama-page, dialog, [data-olama-view], #oa, [data-olama-gateway], .olama-gateway-login, .olama-gateway-notice, .og-direct, .og-print-report, .olama-attendance-shortcode';
  const controls = 'button, label, legend, thead th, tfoot th, summary, caption, .nav-tab, .button, [role="tab"], [role="button"], [role="alert"], [role="status"], [data-olama-label], option[value]';
  const text = 'h1,h2,h3,h4,h5,h6,p,li,dt,small,b,strong,span,a,th[scope="row"],.description,.notice,.error,.message,.empty,.updated';
  const ignored = 'textarea, [contenteditable], [translate="no"], [data-olama-record], code, pre, script, style, svg, .contract-document, .select2-selection__rendered, .select2-results, .avatar, .user-name, bdi, .display-name';
  const all = [direction, controls, text, '[placeholder]', '[aria-label]', '[title]', 'input[type="button"]'].join(',');
  const original = new WeakMap();
  function localize(el) {
    if (el.closest(ignored)) return;
    if (el.matches(direction)) {
      el.lang = locale.lang;
      el.dir = locale.dir;
    }
    if (el.matches(controls) || (el.matches(text) && !el.closest('tbody,td,[data-record-id]'))) {
      for (const node of el.childNodes) {
        if (node.nodeType !== Node.TEXT_NODE || node.data === original.get(node)) continue;
        const value = translate(node.data);
        if (node.data !== value) {
          original.set(node, value);
          node.data = value;
        }
      }
    }
    for (const key of ['placeholder','aria-label','title']) {
      const value=el.getAttribute(key);
      if (value && translate(value)!==value) el.setAttribute(key,translate(value));
    }
    if (el.matches('input[type="button"]:not([name])')) el.value=translate(el.value);
  }
  function scan(node) {
    if (node.nodeType!==Node.ELEMENT_NODE || node.closest(ignored)) return;
    if(node.matches(all)) localize(node);
    node.querySelectorAll(all).forEach(localize);
  }
  function start() {
    const observer = new MutationObserver(records => {
      const changed = new Set();
      for(const record of records){
        const parent=record.target.nodeType===Node.TEXT_NODE?record.target.parentElement:record.target;
        if(!parent || !parent.isConnected)continue;
        if(parent.matches(all))changed.add(parent);
        for(const child of record.addedNodes)if(child.nodeType===Node.ELEMENT_NODE)scan(child);
      }
      changed.forEach(localize);
    });
    for(const root of document.querySelectorAll(roots)){
      if (root.parentElement?.closest(roots)) continue;
      root.lang=locale.lang;
      root.dir=locale.dir;
      scan(root);
      observer.observe(root,{childList:true,subtree:true,characterData:true});
    }
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',start,{once:true});
  else start();
})();