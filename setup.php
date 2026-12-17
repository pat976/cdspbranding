<?php

use Glpi\Http\Firewall;

define('PLUGIN_CDSPBRANDING_VERSION', '0.7.4');
define('PLUGIN_CDSPBRANDING_MIN_GLPI', '12.0.0');
define('PLUGIN_CDSPBRANDING_MIN_PHP', '8.2.0');

function plugin_init_cdspbranding(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['cdspbranding'] = true;

    include_once(__DIR__ . '/inc/config.class.php');

    if (class_exists(Firewall::class)
        && method_exists(Firewall::class, 'addPluginStrategyForLegacyScripts')
        && defined(Firewall::class . '::STRATEGY_NO_CHECK')
    ) {
        try {
            Firewall::addPluginStrategyForLegacyScripts(
                'cdspbranding',
                '#^/(public/)?(css/cdsp\.css\.php|js/cdsp\.js\.php)$#',
                Firewall::STRATEGY_NO_CHECK
            );
        } catch (\Throwable $e) {
            // Ne jamais bloquer le chargement du plugin si la signature Firewall évolue
        }
    }

    if (!Plugin::isPluginActive('cdspbranding')) {
        return;
    }

    if (Session::haveRight('config', UPDATE) || Session::haveRight('entity', UPDATE)) {
        $PLUGIN_HOOKS['config_page']['cdspbranding'] = 'front/config.php';
    }

    $PLUGIN_HOOKS['display_login']['cdspbranding']    = 'plugin_cdspbranding_display_login';
    $PLUGIN_HOOKS['add_css']['cdspbranding'][]        = 'css/cdspbranding-admin.css';
    $PLUGIN_HOOKS['add_css']['cdspbranding'][]        = 'css/cdsp.css.php';
    $PLUGIN_HOOKS['add_javascript']['cdspbranding'][] = 'js/cdsp.js.php';
}

function plugin_cdspbranding_display_login(): void
{
    try {
        include_once(__DIR__ . '/inc/config.class.php');
        $cfg = PluginCdspbrandingConfig::resolveForLogin();
        if (empty($cfg['is_enabled'])) {
            return;
        }

        $payload = [
            'loginLight' => PluginCdspbrandingConfig::getLoginLogoUrl($cfg, 'light'),
            'loginDark'  => PluginCdspbrandingConfig::getLoginLogoUrl($cfg, 'dark'),
            'favicon'    => PluginCdspbrandingConfig::getFaviconFromBanner($cfg),
            'pageTitle'  => PluginCdspbrandingConfig::getEffectivePageTitle($cfg),
        ];

        if ($payload['loginLight'] === ''
            && $payload['loginDark'] === ''
            && $payload['favicon'] === ''
            && $payload['pageTitle'] === ''
        ) {
            return;
        }

        $jsonPayload = json_encode(
            $payload,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
        );
        if ($jsonPayload === false) {
            return;
        }
    } catch (\Throwable $e) {
        // Ne jamais bloquer l'affichage de la page de connexion en cas d'erreur de branding
        return;
    }

    echo <<<HTML
<style id="cdsp-login-anti-flash-style">
    html.cdsp-login-active .glpi-logo,
    html.cdsp-login-active .login-logo,
    html.cdsp-login-active .login-logo img,
    html.cdsp-login-active .card img[alt*="GLPI"],
    html.cdsp-login-active form img[alt*="GLPI"],
    html.cdsp-login-active img[src*="logo_glpi"],
    html.cdsp-login-active img[src*="glpi-logo"] {
        opacity: 0 !important;
        visibility: hidden !important;
        background-image: none !important;
    }
    .cdsp-login-injected-logo {
        text-align: center;
        margin: 0 auto 16px auto;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        max-width: 380px;
    }
    .cdsp-login-injected-logo img {
        max-height: 130px;
        max-width: 320px;
        width: auto;
        height: auto;
        object-fit: contain;
        display: inline-block;
        opacity: 1 !important;
        visibility: visible !important;
    }
</style>
<script>
(function () {
    const loginCfg = {$jsonPayload};
    const hasCustomLoginLogo = Boolean(loginCfg.loginLight || loginCfg.loginDark);
    if (hasCustomLoginLogo) {
        document.documentElement.classList.add('cdsp-login-active');
    }

    function isDarkContext(el) {
        if (document.documentElement.getAttribute('data-bs-theme') === 'dark'
            || (document.body && document.body.getAttribute('data-bs-theme') === 'dark')) {
            return true;
        }
        var node = el;
        while (node && node !== document.documentElement) {
            var bg = window.getComputedStyle(node).backgroundColor;
            var m = bg && bg.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?\s*\)/i);
            if (m && bg !== 'transparent') {
                var alpha = (typeof m[4] !== 'undefined') ? parseFloat(m[4]) : 1;
                if (alpha > 0.05) {
                    return ((0.299 * m[1] + 0.587 * m[2] + 0.114 * m[3]) / 255) < 0.5;
                }
            }
            node = node.parentElement;
        }
        return false;
    }

    function applyLoginBranding() {
        if (typeof window.__cdspOriginalGlpiTitle === 'undefined') {
            window.__cdspOriginalGlpiTitle = document.title;
        }
        var baseTitle = window.__cdspOriginalGlpiTitle || document.title || '';
        var customTitle = (loginCfg.pageTitle || '').trim();
        if (customTitle !== '') {
            if (/\bGLPI\b/i.test(baseTitle)) {
                document.title = baseTitle.replace(/\bGLPI\b/gi, customTitle);
            } else {
                document.title = baseTitle ? (baseTitle + ' - ' + customTitle) : customTitle;
            }
        }

        if (loginCfg.favicon) {
            document.querySelectorAll('link[rel="icon"], link[rel="shortcut icon"]').forEach(function (el) {
                el.type = 'image/png';
                el.href = loginCfg.favicon;
            });
        }

        if (!hasCustomLoginLogo) {
            return;
        }

        document.querySelectorAll('.glpi-logo, .login-logo, .login-logo img, .card img[alt*="GLPI"], form img[alt*="GLPI"], img[src*="logo_glpi"], img[src*="glpi-logo"]').forEach(function (el) {
            if (el.closest && el.closest('#cdsp-login-brand')) return;
            el.style.setProperty('display', 'none', 'important');
            el.style.setProperty('opacity', '0', 'important');
            el.style.setProperty('visibility', 'hidden', 'important');
            el.style.setProperty('background-image', 'none', 'important');
        });

        var pwd = document.querySelector('input[type="password"]');
        var form = pwd ? pwd.closest('form') : document.querySelector('form');
        var card = form ? (form.closest('.card, .login-box') || form) : null;
        if (card && card.parentElement) {
            var box = document.getElementById('cdsp-login-brand');
            if (!box) {
                box = document.createElement('div');
                box.id = 'cdsp-login-brand';
                box.className = 'cdsp-login-injected-logo';
                card.parentElement.insertBefore(box, card);
            }
            var targetSrc = isDarkContext(box) ? loginCfg.loginDark : loginCfg.loginLight;
            if (!targetSrc) {
                document.documentElement.classList.remove('cdsp-login-active');
                return;
            }
            var currentImg = box.querySelector('img');
            if (!currentImg) {
                currentImg = document.createElement('img');
                currentImg.className = 'cdsp-login-ready';
                currentImg.alt = 'Logo de connexion';
                currentImg.src = targetSrc;
                box.textContent = '';
                box.appendChild(currentImg);
            } else if (currentImg.getAttribute('src') !== targetSrc) {
                currentImg.setAttribute('src', targetSrc);
                currentImg.classList.add('cdsp-login-ready');
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applyLoginBranding);
    } else {
        applyLoginBranding();
    }
    window.addEventListener('load', applyLoginBranding);

    if (typeof MutationObserver !== 'undefined') {
        new MutationObserver(applyLoginBranding).observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-bs-theme']
        });
    }
})();
</script>
HTML;
}

function plugin_version_cdspbranding(): array
{
    return [
        'name'         => 'CDSP Branding',
        'version'      => PLUGIN_CDSPBRANDING_VERSION,
        'author'       => 'Patrice AILLAUD',
        'license'      => 'GPLv3+',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_CDSPBRANDING_MIN_GLPI,
            ],
            'php' => [
                'min' => PLUGIN_CDSPBRANDING_MIN_PHP,
            ],
        ],
    ];
}

function plugin_cdspbranding_check_prerequisites(): bool
{
    if (version_compare(GLPI_VERSION, PLUGIN_CDSPBRANDING_MIN_GLPI, '<')) {
        echo sprintf('Ce plugin nécessite GLPI >= %s.', PLUGIN_CDSPBRANDING_MIN_GLPI);
        return false;
    }

    if (version_compare(PHP_VERSION, PLUGIN_CDSPBRANDING_MIN_PHP, '<')) {
        echo sprintf('Ce plugin nécessite PHP >= %s.', PLUGIN_CDSPBRANDING_MIN_PHP);
        return false;
    }

    return true;
}

function plugin_cdspbranding_check_config(bool $verbose = false): bool
{
    return true;
}
