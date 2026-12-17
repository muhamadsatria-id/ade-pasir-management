// Navigasi parsial (PJAX) untuk halaman ringan.
// Halaman berat (kasir / detail transaksi) sengaja tetap memakai reload penuh.

if (!window.__TB39_SPA_NAVIGATOR_INSTALLED__) {
    window.__TB39_SPA_NAVIGATOR_INSTALLED__ = true;

    const CONTENT = '#spa-content';
    const MODALS = '#spa-modals';
    const SCRIPTS = '#spa-scripts';
    const NAV_SELECTORS = [
        'aside[aria-label="Modul utama"] a',
        '#desktopSidebar nav a',
        '#mobileSidebar nav a',
    ];

    let progressTimer = null;

    function progressStart() {
        const el = document.getElementById('spa-progress');
        if (!el) return;
        if (progressTimer) window.clearTimeout(progressTimer);
        el.style.transition = 'none';
        el.style.width = '0';
        el.style.opacity = '1';
        window.requestAnimationFrame(() => {
            el.style.transition = 'width 220ms ease, opacity 180ms ease';
            el.style.width = '65%';
        });
    }

    function progressDone() {
        const el = document.getElementById('spa-progress');
        if (!el) return;
        el.style.width = '100%';
        progressTimer = window.setTimeout(() => {
            el.style.opacity = '0';
            progressTimer = window.setTimeout(() => {
                el.style.transition = 'none';
                el.style.width = '0';
            }, 200);
        }, 160);
    }

    // Hanya rute kasir/detail transaksi yang berat; indeks /sales tetap SPA.
    function isHeavySalesPath(path) {
        return /(^|\/)sales\/(?:create|[0-9]+(?:\/(?:edit|print|print-escp|invoice|refund|test|print-direct|invoice-direct|record-print))?|refunds\/[0-9]+\/print)(\/|$)/i.test(path);
    }

    function isIgnoredUrl(url, anchor) {
        if (url.protocol !== 'http:' && url.protocol !== 'https:') return true;
        if (url.origin !== window.location.origin) return true;
        if (anchor) {
            if (anchor.hasAttribute('data-no-spa') || anchor.closest('[data-no-spa]')) return true;
            if (anchor.hasAttribute('download')) return true;
            if (anchor.target && anchor.target !== '_self') return true;
        }
        const path = url.pathname.replace(/\/+$/, '') || '/';
        if (/\/(login|logout)(\/|$)/i.test(path)) return true;
        if (isHeavySalesPath(path)) return true;
        if (/\/(export|print|print-escp|download|backup|restore|template)(\/|$)/i.test(path)) return true;
        return false;
    }

    // Beri penanda pada link detail/print transaksi yang ada di dalam @yield (tidak diubah di sini).
    function markHeavyLinks() {
        document.querySelectorAll('a[href]').forEach((anchor) => {
            if (anchor.hasAttribute('data-spa-checked')) return;
            anchor.setAttribute('data-spa-checked', '1');
            try {
                const url = new URL(anchor.getAttribute('href'), window.location.href);
                if (isHeavySalesPath(url.pathname.replace(/\/+$/, '') || '/')) anchor.setAttribute('data-no-spa', '');
            } catch (error) {
                // href tidak valid: biarkan browser menanganinya.
            }
        });
    }

    function refreshStabilizers() {
        ['TB39Interaction', 'TB39UiStability', 'TB39ConfirmModalClean'].forEach((name) => {
            const api = window[name];
            if (api && typeof api.refresh === 'function') {
                try {
                    api.refresh();
                } catch (error) {
                    console.warn('[spa] gagal menyegarkan ' + name, error);
                }
            }
        });
    }

    function linkKey(link) {
        try {
            const url = new URL(link.getAttribute('href') || link.href, window.location.href);
            return url.origin === window.location.origin
                ? url.pathname.replace(/\/+$/, '') || '/'
                : url.href;
        } catch (error) {
            return link.getAttribute('href') || '';
        }
    }

    // Salin class ke <a> dan seluruh anaknya (span/svg), termasuk aria-current.
    function copyNavNode(source, target) {
        const className = source.getAttribute('class');
        if (className) target.setAttribute('class', className);
        else target.removeAttribute('class');

        if (source.hasAttribute('aria-current')) {
            target.setAttribute('aria-current', source.getAttribute('aria-current'));
        } else {
            target.removeAttribute('aria-current');
        }

        const sourceChildren = Array.from(source.children);
        const targetChildren = Array.from(target.children);
        sourceChildren.forEach((child, index) => {
            const match = targetChildren[index];
            if (match && match.tagName === child.tagName) copyNavNode(child, match);
        });
    }

    function syncNavClasses(nextDocument) {
        NAV_SELECTORS.forEach((selector) => {
            const current = Array.from(document.querySelectorAll(selector));
            const incoming = Array.from(nextDocument.querySelectorAll(selector));
            const byKey = new Map();
            incoming.forEach((el) => {
                const key = linkKey(el);
                if (!byKey.has(key)) byKey.set(key, []);
                byKey.get(key).push(el);
            });

            current.forEach((el, index) => {
                const queue = byKey.get(linkKey(el));
                const source = (queue && queue.shift()) || incoming[index];
                if (source) copyNavNode(source, el);
            });
        });
    }

    const STYLE_START = '<!-- spa-styles-start -->';
    const STYLE_END = '<!-- spa-styles-end -->';

    function extractStyleBlock(html) {
        const start = html.indexOf(STYLE_START);
        const end = html.indexOf(STYLE_END);
        if (start === -1 || end === -1 || end < start) return null;
        return html.slice(start + STYLE_START.length, end);
    }

    function syncHeadStyles(nextHtml) {
        const nextBlock = extractStyleBlock(nextHtml);
        if (nextBlock === null) return;

        const head = document.head;
        const walker = document.createTreeWalker(head, NodeFilter.SHOW_COMMENT);
        let startNode = null;
        let endNode = null;
        while (walker.nextNode()) {
            const value = (walker.currentNode.nodeValue || '').trim();
            if (value === 'spa-styles-start') startNode = walker.currentNode;
            if (value === 'spa-styles-end') endNode = walker.currentNode;
        }
        if (!startNode || !endNode || startNode === endNode) return;

        // Hapus node lama di antara marker.
        let node = startNode.nextSibling;
        while (node && node !== endNode) {
            const next = node.nextSibling;
            node.remove();
            node = next;
        }

        // Sisipkan style/link halaman tujuan (aman: blok berasal dari HTML aplikasi sendiri).
        const template = document.createElement('template');
        template.innerHTML = nextBlock.trim();
        endNode.parentNode.insertBefore(template.content, endNode);
    }

    // Hanya listener DOMContentLoaded yang didaftarkan selama swap yang dipanggil manual.
    async function withDomReadyCapture(callback) {
        const nativeAddEventListener = document.addEventListener;
        const captured = [];
        document.addEventListener = function (type, listener, options) {
            if (type === 'DOMContentLoaded' && typeof listener === 'function') {
                captured.push(listener);
                return;
            }
            return nativeAddEventListener.call(this, type, listener, options);
        };
        try {
            await callback(captured);
        } finally {
            document.addEventListener = nativeAddEventListener;
        }
        return captured;
    }

    function fireDomReady(listeners) {
        const event = new Event('DOMContentLoaded');
        listeners.forEach((listener) => {
            try {
                listener.call(document, event);
            } catch (error) {
                console.warn('[spa] gagal menjalankan DOMContentLoaded', error);
            }
        });
    }

    // Kumpulkan hanya deklarasi fungsi top-level, bukan function expression / fungsi bersarang.
    // Scanner ini memahami komentar, string, template literal, dan literal RegExp (/…/flags).
    function topLevelFunctionNames(code) {
        const found = [];
        const identifier = /[\w$]/;
        const regexFlags = /[a-z]/i;
        const regexStart = new Set([
            '', '=', '(', '[', ',', ':', ';', '!', '?', '{', '}', '=>',
            '&&', '||', '??', '+', '-', '*', '%', '&', '|', '^', '~',
            'return', 'case', 'throw', 'typeof', 'delete', 'void',
            'in', 'of', 'new', 'await', 'yield', 'else', 'do'
        ]);
        const functionBoundary = new Set(['', ';', '{', '}']);

        let depth = 0;
        let state = 'code';
        let last = '';
        let inClass = false;
        let i = 0;

        while (i < code.length) {
            const ch = code[i];
            const next = code[i + 1];

            if (state === 'code') {
                if (ch === '/' && next === '/') { state = 'line'; i += 2; continue; }
                if (ch === '/' && next === '*') { state = 'block'; i += 2; continue; }
                if (ch === '/' && next === '=') { last = '/='; i += 2; continue; }
                if (ch === '=' && next === '>') { last = '=>'; i += 2; continue; }
                if (ch === '/' && regexStart.has(last)) {
                    state = 'regex';
                    inClass = false;
                    last = '<regex>';
                    i++;
                    continue;
                }
                if (ch === "'" || ch === '"' || ch === '`') {
                    state = ch;
                    last = '<string>';
                    i++;
                    continue;
                }
                if (ch === '{') { depth++; last = '{'; i++; continue; }
                if (ch === '}') { depth = Math.max(0, depth - 1); last = '}'; i++; continue; }

                if (depth === 0 && (ch === 'f' || ch === 'a') && functionBoundary.has(last)) {
                    const match = /^(?:async\s+)?function\s*\*?\s*([A-Za-z_$][\w$]*)\s*\(/.exec(code.slice(i));
                    if (match) {
                        found.push(match[1]);
                        i += match[0].length;
                        last = match[1];
                        continue;
                    }
                }

                if (identifier.test(ch)) {
                    let j = i;
                    while (j < code.length && identifier.test(code[j])) j++;
                    last = code.slice(i, j);
                    i = j;
                    continue;
                }
                if (!/\s/.test(ch)) last = ch;
                i++;
                continue;
            }

            if (state === 'line') {
                if (ch === '\n') state = 'code';
                i++;
                continue;
            }
            if (state === 'block') {
                if (ch === '*' && next === '/') { state = 'code'; i += 2; continue; }
                i++;
                continue;
            }
            if (state === 'regex') {
                if (ch === '\\') { i += 2; continue; }
                if (ch === '[') { inClass = true; i++; continue; }
                if (ch === ']') { inClass = false; i++; continue; }
                if (ch === '/' && !inClass) {
                    state = 'code';
                    i++;
                    while (i < code.length && regexFlags.test(code[i])) i++;
                    last = '<regex>';
                    continue;
                }
                if (ch === '\n') { state = 'code'; last = '<regex>'; }
                i++;
                continue;
            }

            // String atau template literal: escape dan kutip penutup saja yang penting.
            if (ch === '\\') { i += 2; continue; }
            if (ch === state) { state = 'code'; last = '<string>'; }
            i++;
        }
        return Array.from(new Set(found));
    }

    // new Function() mengisolasi const/let, try/catch menangkap SyntaxError & error runtime.
    // Ekspor fungsi ditaruh di awal blok: function declaration sudah di-hoist, jadi tersedia
    // sebelum statement top-level (listener/throw) apa pun dijalankan.
    function wrapInlineCode(code) {
        const names = topLevelFunctionNames(code);
        const exports = names.length
            ? names.map((name) => `if (typeof ${name} === 'function') { window.${name} = ${name}; }`).join('\n') + '\n'
            : '';
        const body = exports + code;
        return 'try { new Function(' + JSON.stringify(body) + ').call(window); }' +
            ' catch (error) { console.warn(\'[spa] gagal mengeksekusi script halaman\', error); }';
    }

    function inlineScriptCode(original) {
        const code = original.textContent;
        if (!code.trim()) return code;
        const type = (original.getAttribute('type') || '').trim().toLowerCase();
        if (type && !['text/javascript', 'application/javascript', 'javascript', 'text/ecmascript'].includes(type)) {
            return code;
        }
        return wrapInlineCode(code);
    }

    async function runScripts(host, source) {
        const scripts = Array.from(source.querySelectorAll('script'));
        host.replaceChildren();
        for (const original of scripts) {
            const script = document.createElement('script');
            Array.from(original.attributes).forEach((attr) => {
                if (attr.name !== 'src') script.setAttribute(attr.name, attr.value);
            });
            const src = original.getAttribute('src');
            if (src) {
                const scriptUrl = new URL(src, window.location.href);
                if (scriptUrl.origin !== window.location.origin) continue;
                script.src = scriptUrl.href;
                script.async = false;
                await new Promise((resolve) => {
                    script.onload = resolve;
                    script.onerror = resolve;
                    host.appendChild(script);
                });
            } else {
                script.textContent = inlineScriptCode(original);
                host.appendChild(script);
            }
        }
    }

    function runInlineScriptsIn(root) {
        root.querySelectorAll('script:not([src])').forEach((original) => {
            if (!original.textContent.trim()) return;
            const script = document.createElement('script');
            script.textContent = inlineScriptCode(original);
            original.replaceWith(script);
        });
    }

    // Pengaman terakhir: setiap onclick yang memanggil fungsi global harus punya target.
    // Jika tidak, paksa reload penuh agar tombol tidak menjadi diam setelah SPA swap.
    const INLINE_HANDLER_RE = /(^|[^\w$.])([A-Za-z_$][\w$]*)\s*\(/g;
    const RESERVED_HANDLER_NAMES = new Set([
        'if', 'for', 'while', 'switch', 'catch', 'return', 'typeof', 'new',
        'void', 'delete', 'function', 'await', 'yield', 'do', 'else', 'case',
        'in', 'of', 'instanceof', 'throw'
    ]);

    function verifyInlineHandlers() {
        if (window.__TB39_SPA_HANDLER_RELOAD__) return true;

        const roots = [document.querySelector(CONTENT), document.querySelector(MODALS)].filter(Boolean);
        for (const root of roots) {
            const elements = root.querySelectorAll('[onclick]');
            for (const element of elements) {
                const handler = element.getAttribute('onclick') || '';
                INLINE_HANDLER_RE.lastIndex = 0;
                let match;
                while ((match = INLINE_HANDLER_RE.exec(handler)) !== null) {
                    const name = match[2];
                    if (RESERVED_HANDLER_NAMES.has(name)) continue;
                    if (typeof window[name] === 'function') continue;

                    console.warn('[spa] onclick memanggil fungsi yang tidak tersedia:', name, element);
                    window.__TB39_SPA_HANDLER_RELOAD__ = true;
                    window.location.reload();
                    return true;
                }
            }
        }
        return false;
    }

    function formUrl(form) {
        const url = new URL(form.action || window.location.href, window.location.href);
        new URLSearchParams(new FormData(form)).forEach((value, key) => {
            url.searchParams.set(key, value);
        });
        return url;
    }

    // Khusus <select onchange="...location.href..."> yang tidak memicu event submit.
    function selectUrl(select, inline) {
        if (select.form && select.name && (select.form.method || 'get').toLowerCase() === 'get') {
            return formUrl(select.form);
        }
        const param = inline.match(/searchParams\.set\(\s*['"]([^'"]+)['"]/);
        if (param) {
            const url = new URL(window.location.href);
            url.searchParams.set(param[1], select.value);
            return url;
        }
        const literal = inline.match(/location\.(?:href|assign|replace)\s*=\s*['"]([^'"]+)['"]/);
        if (literal) {
            try {
                const url = new URL(literal[1], window.location.href);
                const key = inline.match(/\?([^=?'"]+)=['"]?\s*\+/) ||
                    Array.from(url.searchParams.keys())[0];
                if (key || select.name) url.searchParams.set(key || select.name, select.value);
                return url;
            } catch (error) {
                return null;
            }
        }
        return null;
    }

    async function navigate(target, options = {}) {
        const url = new URL(target, window.location.href);
        if (isIgnoredUrl(url)) {
            window.location.href = url.href;
            return;
        }

        progressStart();
        try {
            const response = await fetch(url.href, {
                credentials: 'same-origin',
                headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const type = response.headers.get('content-type') || '';
            if (!response.ok || !type.includes('text/html')) throw new Error('Respons bukan HTML 200');

            const html = await response.text();
            const nextDocument = new DOMParser().parseFromString(html, 'text/html');
            const nextContent = nextDocument.querySelector(CONTENT);
            const nextModals = nextDocument.querySelector(MODALS);
            const nextScripts = nextDocument.querySelector(SCRIPTS);
            const currentContent = document.querySelector(CONTENT);
            const currentModals = document.querySelector(MODALS);
            const currentScripts = document.querySelector(SCRIPTS);
            if (!nextContent || !nextModals || !nextScripts || !currentContent || !currentModals || !currentScripts) {
                throw new Error('Kontainer SPA tidak ditemukan');
            }

            syncHeadStyles(html);

            currentContent.innerHTML = nextContent.innerHTML;
            currentContent.scrollTop = 0;
            currentModals.innerHTML = nextModals.innerHTML;
            const domReadyListeners = await withDomReadyCapture(async () => {
                await runScripts(currentScripts, nextScripts);
                runInlineScriptsIn(currentContent);
                runInlineScriptsIn(currentModals);
            });
            fireDomReady(domReadyListeners);
            if (verifyInlineHandlers()) return;

            document.title = nextDocument.title;
            syncNavClasses(nextDocument);
            if (options.push !== false) window.history.pushState({ spa: true }, '', url.href);
            markHeavyLinks();
            refreshStabilizers();
            progressDone();
        } catch (error) {
            progressDone();
            window.location.href = url.href; // fallback aman
        }
    }

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const anchor = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!anchor) return;
        const href = anchor.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
        let url;
        try {
            url = new URL(href, window.location.href);
        } catch (error) {
            return;
        }
        if (isIgnoredUrl(url, anchor)) return;
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
        event.preventDefault();
        navigate(url.href);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if ((form.method || 'get').toLowerCase() !== 'get') return;
        if ((form.target && form.target !== '_self') || form.hasAttribute('data-no-spa')) return;
        const url = formUrl(form);
        if (isIgnoredUrl(url)) return;
        event.preventDefault();
        navigate(url.href);
    });

    // form.submit() tidak memicu event submit, jadi dibungkus untuk form GET.
    const nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function (...args) {
        if ((this.method || 'get').toLowerCase() === 'get' && !this.hasAttribute('data-no-spa')) {
            const url = formUrl(this);
            if (!isIgnoredUrl(url)) {
                navigate(url.href);
                return;
            }
        }
        return nativeSubmit.apply(this, args);
    };

    document.addEventListener('change', (event) => {
        const select = event.target;
        if (!(select instanceof HTMLSelectElement)) return;
        if (select.closest('[data-no-spa]')) return;
        const inline = select.getAttribute('onchange') || '';
        if (!/location\.(?:href|assign|replace)\s*=/.test(inline) && !/this\.form\.submit\(/.test(inline)) return;
        const url = selectUrl(select, inline);
        if (!url || isIgnoredUrl(url)) return;
        event.stopPropagation(); // cegah handler inline melakukan reload
        navigate(url.href);
    }, true);

    window.addEventListener('popstate', () => {
        navigate(window.location.href, { push: false });
    });

    markHeavyLinks();
}
