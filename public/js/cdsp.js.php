<?php

require_once(__DIR__ . '/../../inc/bootstrap.php');
cdspbranding_load_glpi(__DIR__);

header('Content-Type: application/javascript; charset=UTF-8');
header('Cache-Control: private, no-store, max-age=0');
header('Vary: Cookie');

try {
    $isLoggedIn = !empty($_SESSION['glpiID']);
    $cfg        = $isLoggedIn
        ? PluginCdspbrandingConfig::resolveForEntity((int)($_SESSION['glpiactive_entity'] ?? 0))
        : PluginCdspbrandingConfig::resolveForLogin();

    if (empty($cfg['is_enabled'])) {
        exit;
    }

    $glpiPrimaryHex   = PluginCdspbrandingConfig::detectGlpiPrimaryColor();
    $currentInterface = $isLoggedIn ? (string)Session::getCurrentInterface() : 'helpdesk';
    $globalVisibility = (string)($cfg['quicklinks_visibility'] ?? 'both');
    $activeLinks      = $isLoggedIn
        ? PluginCdspbrandingConfig::filterLinksForInterface($cfg['links'] ?? [], $currentInterface, $globalVisibility)
        : [];

    $payload = [
        'isLoggedIn'     => $isLoggedIn,
        'interface'      => $currentInterface,
        'pageTitle'      => PluginCdspbrandingConfig::getEffectivePageTitle($cfg),
        'bannerLight'    => PluginCdspbrandingConfig::getBannerLogoUrl($cfg, 'light'),
        'bannerDark'     => PluginCdspbrandingConfig::getBannerLogoUrl($cfg, 'dark'),
        'loginLight'     => PluginCdspbrandingConfig::getLoginLogoUrl($cfg, 'light'),
        'loginDark'      => PluginCdspbrandingConfig::getLoginLogoUrl($cfg, 'dark'),
        'glpiPrimaryHex' => $glpiPrimaryHex,
        'faviconUrl'     => PluginCdspbrandingConfig::getFaviconFromBanner($cfg, $glpiPrimaryHex),
        'links'          => $activeLinks,
    ];

    $encodedPayload = json_encode(
        $payload,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
    );
    if ($encodedPayload === false) {
        exit;
    }
} catch (\Throwable $e) {
    exit;
}
?>

(function () {
    const cfg = <?= $encodedPayload ?>;
    document.documentElement.classList.add('cdsp-js-ready');

    if (typeof window.__cdspOriginalGlpiTitle === 'undefined') {
        window.__cdspOriginalGlpiTitle = document.title;
    }

    function applyPageTitle() {
        const currentTitle = document.title || '';
        const customBrand = (cfg.pageTitle || '').trim();
        if (!customBrand) {
            return;
        }
        if (currentTitle.includes(customBrand)) {
            return;
        }
        window.__cdspOriginalGlpiTitle = currentTitle;
        document.title = /\bGLPI\b/i.test(currentTitle)
            ? currentTitle.replace(/\bGLPI\b/gi, customBrand)
            : (currentTitle ? `${currentTitle} - ${customBrand}` : customBrand);
    }

    function rgbToHex(rgbStr) {
        const m = rgbStr && rgbStr.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);
        if (!m) return null;
        const hex = (n) => Math.max(0, Math.min(255, parseInt(n, 10))).toString(16).padStart(2, '0').toUpperCase();
        return '#' + hex(m[1]) + hex(m[2]) + hex(m[3]);
    }

    function cssColorToHex(colorStr) {
        if (!colorStr) return null;
        const val = colorStr.trim();
        if (!val || val === 'transparent') return null;
        if (/^#[0-9A-Fa-f]{6}$/.test(val)) return val.toUpperCase();
        if (/^#[0-9A-Fa-f]{3}$/.test(val)) {
            return ('#' + val[1] + val[1] + val[2] + val[2] + val[3] + val[3]).toUpperCase();
        }
        const m = val.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?\s*\)/i);
        if (m) {
            const alpha = (typeof m[4] !== 'undefined') ? parseFloat(m[4]) : 1;
            if (alpha <= 0.05) return null;
            return rgbToHex(val);
        }
        try {
            const c = document.createElement('canvas');
            c.width = 1;
            c.height = 1;
            const ctx = c.getContext('2d');
            if (!ctx) return null;
            ctx.fillStyle = '#010203';
            ctx.fillStyle = val;
            ctx.fillRect(0, 0, 1, 1);
            const d = ctx.getImageData(0, 0, 1, 1).data;
            if (d[3] <= 12) return null;
            const hex = (n) => n.toString(16).padStart(2, '0').toUpperCase();
            return '#' + hex(d[0]) + hex(d[1]) + hex(d[2]);
        } catch (e) {
            return null;
        }
    }

    function detectDomPrimaryColor() {
        const targets = [document.documentElement, document.body].filter(Boolean);
        for (const el of targets) {
            const style = window.getComputedStyle(el);
            for (const varName of ['--glpi-mainmenu-bg', '--tblr-navbar-bg', '--tblr-primary', '--bs-primary']) {
                const hex = cssColorToHex(style.getPropertyValue(varName));
                if (hex && hex !== '#FFFFFF' && hex !== '#000000') return hex;
            }
        }
        const navSelectors = ['aside.navbar', 'header.navbar', '.navbar-vertical', '.navbar-expand-md.navbar', 'header', 'aside'];
        for (const sel of navSelectors) {
            const el = document.querySelector(sel);
            if (!el) continue;
            const bgHex = cssColorToHex(window.getComputedStyle(el).backgroundColor);
            if (bgHex && bgHex !== '#FFFFFF' && bgHex !== '#000000') return bgHex;
        }
        return (cfg.glpiPrimaryHex || '#273656').toUpperCase();
    }

    function setFaviconHref(href) {
        if (!href) return;
        let links = document.querySelectorAll('link[rel="icon"], link[rel="shortcut icon"]');
        if (!links.length) {
            const link = document.createElement('link');
            link.rel = 'icon';
            document.head.appendChild(link);
            links = [link];
        }
        links.forEach((el) => {
            el.type = 'image/png';
            if (el.getAttribute('href') !== href) {
                el.href = href;
            }
        });
        const preview = document.getElementById('cdsp-favicon-preview');
        if (preview && preview.getAttribute('src') !== href) {
            preview.src = href;
        }
    }

    function applyFavicon() {
        const primaryHex = detectDomPrimaryColor();
        const serverHex  = (cfg.glpiPrimaryHex || '').toUpperCase();
        const bannerSrc  = cfg.bannerDark || cfg.bannerLight || '';

        // Si la couleur détectée dans le DOM correspond déjà à celle générée côté serveur, réutiliser directement
        if (cfg.faviconUrl && cfg.faviconUrl.startsWith('data:image/png')) {
            setFaviconHref(cfg.faviconUrl);
            if (primaryHex === serverHex || !bannerSrc) {
                return;
            }
        }

        if (!bannerSrc) {
            if (cfg.faviconUrl) setFaviconHref(cfg.faviconUrl);
            return;
        }

        // Cache navigateur par (logo + couleur réelle du thème GLPI)
        const cacheKey = `cdsp_fav_v1|${bannerSrc}|${primaryHex}`;
        try {
            const cached = window.sessionStorage?.getItem(cacheKey);
            if (cached && cached.startsWith('data:image/png')) {
                setFaviconHref(cached);
                return;
            }
        } catch (e) {}

        const img = new Image();
        img.onload = function () {
            try {
                const size = 64;
                const canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = primaryHex;
                ctx.fillRect(0, 0, size, size);

                const pad = 8;
                const ratio = Math.min((size - pad * 2) / (img.naturalWidth || size), (size - pad * 2) / (img.naturalHeight || size));
                const dw = Math.max(1, Math.round((img.naturalWidth || size) * ratio));
                const dh = Math.max(1, Math.round((img.naturalHeight || size) * ratio));
                ctx.drawImage(img, Math.round((size - dw) / 2), Math.round((size - dh) / 2), dw, dh);
                const dataUrl = canvas.toDataURL('image/png');
                try { window.sessionStorage?.setItem(cacheKey, dataUrl); } catch (e) {}
                setFaviconHref(dataUrl);
            } catch (err) {
                setFaviconHref(cfg.faviconUrl || bannerSrc);
            }
        };
        img.onerror = function () {
            setFaviconHref(cfg.faviconUrl || bannerSrc);
        };
        img.src = bannerSrc;
    }

    function isDarkSurface(el) {
        if (document.documentElement.getAttribute('data-bs-theme') === 'dark'
            || document.body?.getAttribute('data-bs-theme') === 'dark') {
            return true;
        }
        let node = el;
        while (node && node !== document.documentElement) {
            const bg = window.getComputedStyle(node).backgroundColor;
            const m = bg && bg.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?\s*\)/i);
            if (m && bg !== 'transparent') {
                const alpha = (typeof m[4] !== 'undefined') ? parseFloat(m[4]) : 1;
                if (alpha > 0.05) {
                    return ((0.299 * m[1] + 0.587 * m[2] + 0.114 * m[3]) / 255) < 0.5;
                }
            }
            node = node.parentElement;
        }
        return true;
    }

    function setBannerImageElement(el, chosen, isDark) {
        el.setAttribute('data-cdsp-ready', '1');
        el.setAttribute('data-cdsp-surface', isDark ? 'dark' : 'light');
        if (el.tagName.toLowerCase() === 'img') {
            if (el.getAttribute('src') !== chosen) {
                el.setAttribute('src', chosen);
            }
            el.removeAttribute('srcset');
            el.alt = (cfg.pageTitle || 'Logo');
            el.classList.add('cdsp-custom-banner-logo');
        } else {
            const expectedBg = `url("${chosen}")`;
            if (el.style.getPropertyValue('background-image') !== expectedBg) {
                el.style.setProperty('background-image', expectedBg, 'important');
            }
            el.style.setProperty('background-size', 'contain', 'important');
            el.style.setProperty('background-repeat', 'no-repeat', 'important');
            el.style.setProperty('background-position', 'center left', 'important');
        }
    }

    function applyBannerLogo(lightUrl, darkUrl) {
        if (!cfg.isLoggedIn || (!lightUrl && !darkUrl) || document.documentElement.classList.contains('cdsp-logging-out')) return;

        document.querySelectorAll('.navbar-brand img, .navbar-brand .glpi-logo, .glpi-logo, header img[alt*="GLPI"], aside img[alt*="GLPI"]').forEach((el) => {
            if (el.closest?.('#cdsp-branding-app, #cdsp-login-brand')) return;
            const dark = isDarkSurface(el);
            const chosen = dark ? (darkUrl || lightUrl) : (lightUrl || darkUrl);
            if (chosen) setBannerImageElement(el, chosen, dark);
        });
    }

    function armLogoutAntiFlash() {
        if (window.__cdspLogoutGuardBound) return;
        if (!cfg.bannerLight && !cfg.bannerDark && !cfg.loginLight && !cfg.loginDark) return;
        window.__cdspLogoutGuardBound = true;

        document.addEventListener('click', function (e) {
            const trigger = e.target?.closest?.('a[href], button[data-testid]');
            if (!trigger) return;
            const href = (trigger.getAttribute('href') || '').toLowerCase();
            const act  = (trigger.getAttribute('data-testid') || '').toLowerCase();
            const isLogoutAction = /(?:^|\/)front\/logout\.php(?:[?#]|$)/i.test(href)
                || /(?:^|\/)logout(?:[?#]|$)/i.test(href)
                || act === 'logout'
                || act.includes('logout-btn');
            if (isLogoutAction) {
                document.documentElement.classList.add('cdsp-logging-out');
                document.querySelectorAll('.navbar-brand img, .navbar-brand .glpi-logo, .glpi-logo, .login-logo').forEach((el) => {
                    el.style.setProperty('opacity', '0', 'important');
                    el.style.setProperty('visibility', 'hidden', 'important');
                });
            }
        }, true);
    }

    function isSafeLinkUrl(url) {
        if (typeof url !== 'string') return false;
        const trimmed = url.trim();
        if (!trimmed || /[\x00-\x1F\x7F]/.test(trimmed)) return false;
        return /^\/(?!\/)/.test(trimmed) || /^https?:\/\//i.test(trimmed);
    }

    function sanitizeIconClass(icon) {
        if (typeof icon !== 'string') return 'ti-link';
        const clean = icon.replace(/[^a-zA-Z0-9_-]/g, '');
        return clean || 'ti-link';
    }

    function bindQuicklinksGlobalHandlers() {
        if (window.__cdspQuicklinksGlobalEventsBound) return;
        window.__cdspQuicklinksGlobalEventsBound = true;

        document.addEventListener('click', function (e) {
            const li = document.getElementById('cdsp-quicklinks-dropdown-item');
            if (!li || li.contains(e.target)) return;
            li.classList.remove('is-open');
            const toggle = li.querySelector('a.cdsp-ql-toggle');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        });

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            const li = document.getElementById('cdsp-quicklinks-dropdown-item');
            if (!li || !li.classList.contains('is-open')) return;
            li.classList.remove('is-open');
            const toggle = li.querySelector('a.cdsp-ql-toggle');
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            }
        });
    }

    function injectQuickLinksDropdownBeforePlugins(links) {
        if (!cfg.isLoggedIn || !Array.isArray(links) || !links.some((item) => item.type === 'link') || document.getElementById('cdsp-quicklinks-dropdown-item')) {
            return;
        }

        const navItems = Array.from(document.querySelectorAll('header .navbar-nav > li, header .nav > li, header .navbar-nav > .nav-item, .navbar .navbar-nav > li, .navbar .navbar-nav > .nav-item'));
        let pluginsItem = null;
        let faqItem = null;

        for (const li of navItems) {
            const txt = (li.textContent || '').trim().toLowerCase();
            const linkHref = (li.querySelector('a[href]')?.getAttribute('href') || '').toLowerCase();
            if (txt.includes('plugins') || linkHref.includes('/front/plugin.php')) pluginsItem = li;
            if (txt.includes('foire aux questions') || txt.includes('faq') || linkHref.includes('helpdesk.faq.php') || linkHref.includes('/faq')) faqItem = li;
        }

        const parentList = pluginsItem?.parentElement
            || faqItem?.parentElement
            || document.querySelector('header .navbar-nav')
            || document.querySelector('.navbar .navbar-nav')
            || document.querySelector('aside .navbar-nav');
        if (!parentList) return;

        const li = document.createElement('li');
        li.id = 'cdsp-quicklinks-dropdown-item';
        li.className = 'nav-item d-flex align-items-center';

        const toggle = document.createElement('a');
        toggle.href = '#';
        toggle.className = 'nav-link cdsp-ql-toggle';
        toggle.setAttribute('role', 'button');
        toggle.setAttribute('aria-expanded', 'false');

        const toggleIcon = document.createElement('i');
        toggleIcon.className = 'ti ti-apps';
        const toggleLabel = document.createElement('span');
        toggleLabel.textContent = 'Liens rapides';
        const toggleArrow = document.createElement('i');
        toggleArrow.className = 'ti ti-chevron-down cdsp-ql-arrow';
        toggle.append(toggleIcon, toggleLabel, toggleArrow);

        const menu = document.createElement('div');
        menu.className = 'cdsp-ql-menu';

        links.forEach((item) => {
            if (item.type === 'divider') {
                const hr = document.createElement('div');
                hr.className = 'cdsp-ql-divider';
                hr.setAttribute('role', 'separator');
                menu.appendChild(hr);
                return;
            }
            if (item.type === 'header') {
                const div = document.createElement('div');
                div.className = 'cdsp-ql-header';
                const iconEl = document.createElement('i');
                iconEl.className = 'ti ' + sanitizeIconClass(item.icon || 'ti-category');
                const spanEl = document.createElement('span');
                spanEl.textContent = String(item.label || '');
                div.append(iconEl, spanEl);
                menu.appendChild(div);
                return;
            }
            if (!isSafeLinkUrl(item.url)) {
                return;
            }
            const a = document.createElement('a');
            a.className = 'cdsp-ql-link' + (item.indent ? ' is-indented' : '');
            a.href = item.url;
            if (/^https?:\/\//i.test(item.url)) {
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
            }
            const left = document.createElement('span');
            left.className = 'cdsp-ql-left';
            const iconEl = document.createElement('i');
            iconEl.className = 'ti ' + sanitizeIconClass(item.icon);
            const labelEl = document.createElement('span');
            labelEl.textContent = String(item.label || item.url);
            left.append(iconEl, labelEl);
            a.appendChild(left);
            menu.appendChild(a);
        });

        toggle.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            toggle.setAttribute('aria-expanded', li.classList.toggle('is-open') ? 'true' : 'false');
        });

        bindQuicklinksGlobalHandlers();

        li.appendChild(toggle);
        li.appendChild(menu);

        if (pluginsItem) {
            parentList.insertBefore(li, pluginsItem);
        } else if (faqItem?.nextSibling) {
            parentList.insertBefore(li, faqItem.nextSibling);
        } else {
            parentList.appendChild(li);
        }
    }

    let __syncScheduled = false;
    function scheduleSync() {
        if (__syncScheduled) return;
        __syncScheduled = true;
        requestAnimationFrame(function () {
            __syncScheduled = false;
            applyPageTitle();
            applyBannerLogo(cfg.bannerLight, cfg.bannerDark);
            injectQuickLinksDropdownBeforePlugins(cfg.links);
        });
    }

    function bindScopedObservers() {
        if (window.__cdspBannerObserverBound || typeof MutationObserver === 'undefined') return;
        window.__cdspBannerObserverBound = true;

        // Observer les changements de thème clair/sombre sur <html>
        new MutationObserver(function () {
            applyFavicon();
            scheduleSync();
        }).observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-bs-theme']
        });

        // Observer uniquement les zones de navigation (header / aside) plutôt que tout document.body
        const navRoots = document.querySelectorAll('header, aside, nav.navbar');
        navRoots.forEach((navRoot) => {
            new MutationObserver(scheduleSync).observe(navRoot, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['src', 'class', 'data-bs-theme']
            });
        });

        // Observer les remplacements de haut niveau (Turbo / HTMX) sans écouter les attributs sur toute la page
        if (document.body) {
            new MutationObserver(scheduleSync).observe(document.body, {
                childList: true,
                subtree: false
            });
        }
    }

    function applyAllBranding() {
        applyPageTitle();
        applyFavicon();
        if (!cfg.isLoggedIn) return;
        applyBannerLogo(cfg.bannerLight, cfg.bannerDark);
        injectQuickLinksDropdownBeforePlugins(cfg.links);
        bindScopedObservers();
    }

    armLogoutAntiFlash();

    if (document.readyState !== 'loading') {
        applyAllBranding();
    } else {
        document.addEventListener('DOMContentLoaded', applyAllBranding);
    }

    ['turbo:before-render', 'turbo:render', 'turbo:load', 'htmx:afterSwap'].forEach(function (evtName) {
        document.addEventListener(evtName, scheduleSync);
    });
})();
