<?php

require_once(__DIR__ . '/../../inc/bootstrap.php');
cdspbranding_load_glpi(__DIR__);

header('Content-Type: text/css; charset=UTF-8');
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

    $escapeCssUrl = static function (string $url): string {
        return str_replace(['\\', '"', "'", ')', "\r", "\n"], ['\\\\', '\\"', "\\'", '\\)', '', ''], $url);
    };

    $bannerDark   = $escapeCssUrl(PluginCdspbrandingConfig::getBannerLogoUrl($cfg, 'dark'));
    $bannerLight  = $escapeCssUrl(PluginCdspbrandingConfig::getBannerLogoUrl($cfg, 'light'));
    $hasBannerImg = ($bannerDark !== '' || $bannerLight !== '');
} catch (\Throwable $e) {
    exit;
}
?>

#cdsp-quicklinks-dropdown-item { position: relative; }

#cdsp-quicklinks-dropdown-item > a.cdsp-ql-toggle {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px !important;
    border: none !important;
    outline: none !important;
    box-shadow: none !important;
    background: transparent !important;
    border-radius: 6px;
    margin: 0 4px;
    font-weight: 500;
    cursor: pointer;
    user-select: none;
    white-space: nowrap;
}

#cdsp-quicklinks-dropdown-item > a.cdsp-ql-toggle:hover,
#cdsp-quicklinks-dropdown-item > a.cdsp-ql-toggle:focus {
    border: none !important;
    outline: none !important;
    box-shadow: none !important;
    background: transparent !important;
}

#cdsp-quicklinks-dropdown-item .cdsp-ql-arrow { font-size: 0.95rem; transition: transform 0.18s ease; }
#cdsp-quicklinks-dropdown-item.is-open .cdsp-ql-arrow { transform: rotate(180deg); }

#cdsp-quicklinks-dropdown-item .cdsp-ql-menu {
    display: none;
    position: absolute;
    top: calc(100% + 4px);
    left: 4px;
    min-width: 240px;
    background-color: var(--tblr-bg-surface, var(--bs-body-bg, #ffffff));
    border: 1px solid var(--tblr-border-color, var(--bs-border-color, #e2e8f0));
    border-radius: 8px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.16);
    padding: 6px 0;
    z-index: 1090;
}

#cdsp-quicklinks-dropdown-item.is-open .cdsp-ql-menu { display: block; }

/* Dans une barre latérale verticale (interface standard), éviter tout rognage overflow */
aside #cdsp-quicklinks-dropdown-item {
    display: block !important;
}

aside #cdsp-quicklinks-dropdown-item .cdsp-ql-menu {
    position: static;
    min-width: 0;
    width: calc(100% - 8px);
    margin: 4px;
    box-shadow: none;
}

#cdsp-quicklinks-dropdown-item .cdsp-ql-menu .cdsp-ql-header {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 6px 14px 4px 14px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--tblr-muted, var(--bs-secondary-color, #64748b));
}

#cdsp-quicklinks-dropdown-item .cdsp-ql-menu .cdsp-ql-divider {
    height: 1px;
    background-color: var(--tblr-border-color, var(--bs-border-color, #e2e8f0));
    margin: 6px 0;
    border: 0;
}

#cdsp-quicklinks-dropdown-item .cdsp-ql-menu a.cdsp-ql-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 14px;
    color: var(--tblr-body-color, var(--bs-body-color, #1e293b)) !important;
    text-decoration: none !important;
    font-size: 0.9rem;
    border: none !important;
}

#cdsp-quicklinks-dropdown-item .cdsp-ql-menu a.cdsp-ql-link.is-indented {
    padding-left: 28px;
}

#cdsp-quicklinks-dropdown-item .cdsp-ql-menu a.cdsp-ql-link:hover,
#cdsp-quicklinks-dropdown-item .cdsp-ql-menu a.cdsp-ql-link:focus {
    background-color: var(--tblr-bg-surface-secondary, var(--bs-tertiary-bg, #f1f5f9));
}

#cdsp-quicklinks-dropdown-item .cdsp-ql-left { display: inline-flex; align-items: center; gap: 8px; }
#cdsp-quicklinks-dropdown-item .cdsp-ql-left i { font-size: 1.05rem; }

<?php if ($hasBannerImg): ?>
/* Masquage anti-flash conditionné à l'exécution active du JS (évite un logo invisible si le JS ne charge pas) */
html.cdsp-js-ready .navbar-brand img:not([data-cdsp-ready="1"]):not(.cdsp-custom-banner-logo):not([src*="cdspbranding"]),
html.cdsp-js-ready header img[alt*="GLPI"]:not([data-cdsp-ready="1"]):not(.cdsp-custom-banner-logo):not([src*="cdspbranding"]),
html.cdsp-js-ready aside img[alt*="GLPI"]:not([data-cdsp-ready="1"]):not(.cdsp-custom-banner-logo):not([src*="cdspbranding"]),
html.cdsp-js-ready .login-logo img:not([data-cdsp-ready="1"]):not([src*="cdspbranding"]) {
    opacity: 0 !important;
}

.navbar-brand img[data-cdsp-ready="1"],
.navbar-brand img.cdsp-custom-banner-logo,
.navbar-brand img[src*="cdspbranding"],
header img[alt*="GLPI"][data-cdsp-ready="1"],
aside img[alt*="GLPI"][data-cdsp-ready="1"],
#cdsp-login-brand img {
    opacity: 1 !important;
    visibility: visible !important;
}

html.cdsp-logging-out .navbar-brand img,
html.cdsp-logging-out .navbar-brand .glpi-logo,
html.cdsp-logging-out .glpi-logo,
html.cdsp-logging-out .login-logo {
    opacity: 0 !important;
    visibility: hidden !important;
}

.navbar-brand .glpi-logo,
header .glpi-logo,
aside .glpi-logo {
    background-image: url("<?= $bannerDark ?>") !important;
    background-size: contain !important;
    background-repeat: no-repeat !important;
    background-position: center left !important;
}

.navbar-brand .glpi-logo[data-cdsp-surface="light"],
header .glpi-logo[data-cdsp-surface="light"],
aside .glpi-logo[data-cdsp-surface="light"] {
    background-image: url("<?= $bannerLight ?>") !important;
}

.cdsp-custom-banner-logo {
    max-height: 46px !important;
    width: auto !important;
    object-fit: contain !important;
    display: inline-block !important;
}
<?php endif; ?>
