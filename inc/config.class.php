<?php

class PluginCdspbrandingConfig extends CommonDBTM
{
    public static string $rightname = 'config';

    private const MAX_UPLOAD_BYTES     = 2097152; // 2 Mo
    private const MAX_IMAGE_DIMENSION  = 4096;
    private const ALLOWED_IMAGE_EXTS   = ['png', 'jpg', 'jpeg', 'webp'];
    private const ALLOWED_MIME_TO_EXT  = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];

    /** @var array<string, string> */
    private static array $faviconRuntimeCache = [];

    public static function getPluginVersion(): string
    {
        if (!defined('PLUGIN_CDSPBRANDING_VERSION') && file_exists(__DIR__ . '/../setup.php')) {
            include_once(__DIR__ . '/../setup.php');
        }
        return defined('PLUGIN_CDSPBRANDING_VERSION') ? PLUGIN_CDSPBRANDING_VERSION : '0.0.0';
    }

    public static function getDefaultPageTitle(): string
    {
        return '';
    }

    public static function getEffectivePageTitle(array $cfg): string
    {
        if (empty($cfg['enable_page_title'])) {
            return '';
        }
        return trim((string)($cfg['page_title'] ?? ''));
    }

    public static function getWebPath(): string
    {
        global $CFG_GLPI;
        return rtrim((string)($CFG_GLPI['root_doc'] ?? ''), '/') . '/plugins/cdspbranding';
    }

    public static function getTable($classname = null): string
    {
        return 'glpi_plugin_cdspbranding_configs';
    }

    public static function getTypeName($nb = 0): string
    {
        return __('CDSP Branding', 'cdspbranding');
    }

    public static function getAvailableIcons(): array
    {
        return [
            'ti-link'          => 'Lien standard',
            'ti-world'         => 'Globe / Intranet',
            'ti-lifebuoy'      => 'Support / Assistance',
            'ti-messages'      => 'Messagerie instantanée',
            'ti-brand-office'  => 'Suite bureautique / Office',
            'ti-mail'          => 'Messagerie / Webmail',
            'ti-cloud'         => 'Cloud / Stockage',
            'ti-folder'        => 'Dossier / Partage',
            'ti-book'          => 'Documentation / Wiki',
            'ti-calendar'      => 'Agenda',
            'ti-users'         => 'Annuaire / RH',
            'ti-shield-lock'   => 'Sécurité / Portail',
            'ti-external-link' => 'Lien externe',
            'ti-category'      => 'Catégorie / Sous-groupe',
        ];
    }

    public static function getAvailableLinkTypes(): array
    {
        return [
            'link'    => 'Lien',
            'header'  => 'Sous-groupe (titre)',
            'divider' => 'Séparateur',
        ];
    }

    public static function getAvailableVisibilities(): array
    {
        return [
            'both'     => 'Les deux interfaces',
            'helpdesk' => 'Simplifiée (demandeur)',
            'central'  => 'Standard (technicien)',
        ];
    }

    public static function getGlobalMenuVisibilities(): array
    {
        return [
            'both'     => 'Les deux interfaces (selon chaque lien)',
            'helpdesk' => 'Interface simplifiée uniquement (demandeurs)',
            'central'  => 'Interface standard uniquement (techniciens)',
            'none'     => 'Masquer pour tout le monde',
        ];
    }

    public static function guessIconForLink(string $label, string $url): string
    {
        $h = strtolower($label . ' ' . $url);
        return match (true) {
            str_contains($h, 'chat'), str_contains($h, 'messagerie'), str_contains($h, 'matrix'), str_contains($h, 'teams') => 'ti-messages',
            str_contains($h, 'sharepoint'), str_contains($h, 'microsoft'), str_contains($h, '365'), str_contains($h, 'office') => 'ti-brand-office',
            str_contains($h, 'intranet'), str_contains($h, 'portail') => 'ti-world',
            str_contains($h, 'glpi'), str_contains($h, 'support'), str_contains($h, 'ticket') => 'ti-lifebuoy',
            str_contains($h, 'mail'), str_contains($h, 'webmail'), str_contains($h, 'outlook') => 'ti-mail',
            str_contains($h, 'doc'), str_contains($h, 'wiki') => 'ti-book',
            default => 'ti-link',
        };
    }

    public static function sanitizeLinkUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return '';
        }

        // Chemin interne relatif sûr (interdit les URLs protocol-relative "//...")
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }

        $scheme = strtolower((string)(parse_url($url, PHP_URL_SCHEME) ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return '';
        }

        return $url;
    }

    public static function getDefaultLinks(): array
    {
        return [
            ['type' => 'link', 'label' => 'Intranet',      'url' => '', 'icon' => 'ti-world',    'enabled' => false, 'indent' => false, 'visibility' => 'both'],
            ['type' => 'link', 'label' => 'Documentation', 'url' => '', 'icon' => 'ti-book',     'enabled' => false, 'indent' => false, 'visibility' => 'both'],
            ['type' => 'link', 'label' => 'Support',       'url' => '', 'icon' => 'ti-lifebuoy', 'enabled' => false, 'indent' => false, 'visibility' => 'both'],
        ];
    }

    public static function getDefaults(): array
    {
        return [
            'entities_id'           => 0,
            'is_enabled'            => 1,
            'inherit_parent'        => 1,
            'apply_to_children'     => 1,
            'enable_page_title'     => 0,
            'logo_banner_path'      => null,
            'logo_banner_dark_path' => null,
            'logo_login_path'       => null,
            'logo_login_dark_path'  => null,
            'favicon_path'          => null,
            'page_title'            => self::getDefaultPageTitle(),
            'quicklinks_visibility' => 'both',
            'links'                 => self::getDefaultLinks(),
            'inheritance_status'    => 'default',
            'inherited_from_name'   => null,
            'has_own_record'        => false,
        ];
    }

    public static function getEntitiesOptions(): array
    {
        /** @var DBmysql $DB */
        global $DB;

        $canConfigGlobal = Session::haveRight('config', UPDATE);
        $options         = [];

        if ($canConfigGlobal || Session::haveAccessToEntity(0)) {
            $options[0] = __('Entité racine (0)', 'cdspbranding');
        }

        if (!$DB->tableExists('glpi_entities')) {
            return $options;
        }

        $criteria = [
            'SELECT' => ['id', 'completename', 'name'],
            'FROM'   => 'glpi_entities',
            'ORDER'  => ['completename ASC', 'name ASC'],
        ];

        if (!$canConfigGlobal) {
            $activeEntities = array_values(array_map('intval', (array)($_SESSION['glpiactiveentities'] ?? [])));
            if (empty($activeEntities)) {
                return $options;
            }
            $criteria['WHERE'] = ['id' => $activeEntities];
        }

        $iterator = $DB->request($criteria);

        foreach ($iterator as $row) {
            $id    = (int)$row['id'];
            $label = trim((string)($row['completename'] ?? ''));
            if ($label === '') {
                $label = trim((string)($row['name'] ?? '')) ?: ('#' . $id);
            }
            $options[$id] = $label;
        }

        return $options;
    }

    public static function normalizeLinks($raw): array
    {
        if (is_string($raw)) {
            if ($raw === '') {
                return self::getDefaultLinks();
            }
            $raw = json_decode($raw, true);
        }
        if (!is_array($raw)) {
            return self::getDefaultLinks();
        }

        if (isset($raw['intranet']) || isset($raw['tchap']) || isset($raw['m365'])) {
            $legacy = [
                'm365'     => ['Suite bureautique', 'ti-brand-office'],
                'tchap'    => ['Messagerie',        'ti-messages'],
                'intranet' => ['Intranet',          'ti-world'],
                'glpi'     => ['Support',           'ti-lifebuoy'],
            ];
            $converted = [];
            foreach ($legacy as $k => $meta) {
                if (!isset($raw[$k]) || !is_array($raw[$k])) {
                    continue;
                }
                $converted[] = [
                    'type'       => 'link',
                    'label'      => trim((string)($raw[$k]['label'] ?? '')) ?: $meta[0],
                    'url'        => trim((string)($raw[$k]['url'] ?? '')),
                    'icon'       => $meta[1],
                    'enabled'    => !empty($raw[$k]['enabled']),
                    'indent'     => false,
                    'visibility' => 'both',
                ];
            }
            $raw = $converted;
        }

        $allowedIcons        = array_keys(self::getAvailableIcons());
        $allowedTypes        = array_keys(self::getAvailableLinkTypes());
        $allowedVisibilities = array_keys(self::getAvailableVisibilities());
        $items = [];

        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $type = trim((string)($row['type'] ?? 'link'));
            if (!in_array($type, $allowedTypes, true)) {
                $type = 'link';
            }

            $visibility = trim((string)($row['visibility'] ?? 'both'));
            if (!in_array($visibility, $allowedVisibilities, true)) {
                $visibility = 'both';
            }

            $label = trim((string)($row['label'] ?? ''));
            $url   = self::sanitizeLinkUrl((string)($row['url'] ?? ''));
            $icon  = trim((string)($row['icon'] ?? ''));
            if (!in_array($icon, $allowedIcons, true)) {
                $icon = $type === 'header' ? 'ti-category' : self::guessIconForLink($label, $url);
            }

            if ($type === 'divider') {
                $items[] = [
                    'type'       => 'divider',
                    'label'      => '',
                    'url'        => '',
                    'icon'       => 'ti-minus',
                    'enabled'    => !empty($row['enabled']),
                    'indent'     => false,
                    'visibility' => $visibility,
                ];
                continue;
            }

            if ($type === 'header') {
                if ($label === '') {
                    continue;
                }
                $items[] = [
                    'type'       => 'header',
                    'label'      => $label,
                    'url'        => '',
                    'icon'       => $icon,
                    'enabled'    => !empty($row['enabled']),
                    'indent'     => false,
                    'visibility' => $visibility,
                ];
                continue;
            }

            if ($label === '' && $url === '') {
                continue;
            }
            $items[] = [
                'type'       => 'link',
                'label'      => $label !== '' ? $label : $url,
                'url'        => $url,
                'icon'       => $icon,
                'enabled'    => !empty($row['enabled']),
                'indent'     => !empty($row['indent']),
                'visibility' => $visibility,
            ];
        }

        return $items;
    }

    public static function filterLinksForInterface(array $links, string $currentInterface, string $globalVisibility = 'both'): array
    {
        $iface     = ($currentInterface === 'helpdesk') ? 'helpdesk' : 'central';
        $globalVis = in_array($globalVisibility, array_keys(self::getGlobalMenuVisibilities()), true)
            ? $globalVisibility
            : 'both';

        if ($globalVis === 'none') {
            return [];
        }
        if ($globalVis !== 'both' && $globalVis !== $iface) {
            return [];
        }

        $filtered = [];

        foreach ($links as $item) {
            if (empty($item['enabled'])) {
                continue;
            }
            $vis = (string)($item['visibility'] ?? 'both');
            if ($vis !== 'both' && $vis !== $iface) {
                continue;
            }

            $type  = (string)($item['type'] ?? 'link');
            $label = (string)($item['label'] ?? '');
            $url   = self::sanitizeLinkUrl((string)($item['url'] ?? ''));
            $icon  = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($item['icon'] ?? '')) ?: 'ti-link';

            if ($type === 'divider') {
                $filtered[] = ['type' => 'divider'];
            } elseif ($type === 'header' && $label !== '') {
                $filtered[] = ['type' => 'header', 'label' => $label, 'icon' => $icon];
            } elseif ($type === 'link' && $url !== '') {
                $filtered[] = [
                    'type'   => 'link',
                    'label'  => $label !== '' ? $label : $url,
                    'url'    => $url,
                    'icon'   => $icon,
                    'indent' => !empty($item['indent']),
                ];
            }
        }

        $withoutEmptyHeaders = [];
        $count = count($filtered);
        for ($i = 0; $i < $count; $i++) {
            $curr = $filtered[$i];
            if ($curr['type'] === 'header') {
                $hasLinkUnder = false;
                for ($j = $i + 1; $j < $count; $j++) {
                    if ($filtered[$j]['type'] === 'header') {
                        break;
                    }
                    if ($filtered[$j]['type'] === 'link') {
                        $hasLinkUnder = true;
                        break;
                    }
                }
                if (!$hasLinkUnder) {
                    continue;
                }
            }
            $withoutEmptyHeaders[] = $curr;
        }

        $cleaned = [];
        foreach ($withoutEmptyHeaders as $entry) {
            if ($entry['type'] === 'divider') {
                if (empty($cleaned) || end($cleaned)['type'] === 'divider') {
                    continue;
                }
            }
            $cleaned[] = $entry;
        }
        while (!empty($cleaned) && end($cleaned)['type'] === 'divider') {
            array_pop($cleaned);
        }

        foreach ($cleaned as $entry) {
            if ($entry['type'] === 'link') {
                return $cleaned;
            }
        }

        return [];
    }

    /**
     * Normalise un chemin d'image stocké (compatibilité rétroactive "public/img/..." et format GLPI 12 "img/...").
     * Retourne [relPathSansPublic, cacheBusterSuffix] ou null si invalide.
     *
     * @return array{0: string, 1: string}|null
     */
    private static function parseSafeAssetRelPath(?string $storedPath): ?array
    {
        $raw = trim((string)$storedPath);
        if ($raw === '' || str_contains($raw, "\0") || str_contains($raw, '..')) {
            return null;
        }

        $parts   = explode('?', $raw, 2);
        $rawPath = ltrim((string)(parse_url($parts[0], PHP_URL_PATH) ?? $parts[0]), '/');

        if (str_starts_with($rawPath, 'public/')) {
            $rawPath = substr($rawPath, strlen('public/'));
        }

        if (!preg_match('#^img/[a-zA-Z0-9._-]+\.(png|jpe?g|webp)$#i', $rawPath)) {
            return null;
        }

        $suffix = '';
        if (isset($parts[1]) && preg_match('/^v=\d+$/', $parts[1])) {
            $suffix = '?' . $parts[1];
        }

        return [$rawPath, $suffix];
    }

    public static function getAssetUrl(?string $storedPath): string
    {
        if ($storedPath === null || trim($storedPath) === '') {
            return '';
        }

        $webDir = self::getWebPath();
        $phpDir = Plugin::getPhpDir('cdspbranding');
        $parsed = self::parseSafeAssetRelPath($storedPath);

        if ($parsed !== null) {
            [$relPath, $suffix] = $parsed;
            if (is_file($phpDir . '/public/' . $relPath)) {
                return $webDir . '/' . $relPath . $suffix;
            }
        }

        return '';
    }

    private static function resolveVariantUrl(array $cfg, string $lightKey, string $darkKey, string $mode): string
    {
        $lightUrl = self::getAssetUrl((string)($cfg[$lightKey] ?? ''));
        $darkUrl  = self::getAssetUrl((string)($cfg[$darkKey] ?? ''));

        return ($mode === 'light')
            ? ($lightUrl !== '' ? $lightUrl : $darkUrl)
            : ($darkUrl !== '' ? $darkUrl : $lightUrl);
    }

    public static function getBannerLogoUrl(array $cfg, string $mode = 'dark'): string
    {
        return self::resolveVariantUrl($cfg, 'logo_banner_path', 'logo_banner_dark_path', $mode);
    }

    public static function getLoginLogoUrl(array $cfg, string $mode = 'light'): string
    {
        return self::resolveVariantUrl($cfg, 'logo_login_path', 'logo_login_dark_path', $mode);
    }

    public static function detectGlpiPrimaryColor(): string
    {
        $paletteMap = [
            'auror'     => '#273656',
            'bleu'      => '#265c97',
            'dark'      => '#1e293b',
            'green'     => '#286643',
            'ice'       => '#2b5b84',
            'midnight'  => '#172033',
            'orange'    => '#b84a14',
            'pink'      => '#9e2a63',
            'purple'    => '#533582',
            'red'       => '#a32626',
            'tealtiger' => '#176363',
            'yellow'    => '#9c6f00',
        ];
        $palette = strtolower(trim((string)($_SESSION['glpipalette'] ?? '')));
        return $paletteMap[$palette] ?? '#273656';
    }

    public static function getFaviconFromBanner(array $cfg, ?string $overridePrimaryColor = null): string
    {
        $hex = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$overridePrimaryColor)
            ? strtoupper((string)$overridePrimaryColor)
            : strtoupper(self::detectGlpiPrimaryColor());

        $phpDir         = Plugin::getPhpDir('cdspbranding');
        $fullBannerFile = null;
        $bannerRel      = null;

        foreach (['logo_banner_dark_path', 'logo_banner_path'] as $key) {
            $parsed = self::parseSafeAssetRelPath($cfg[$key] ?? null);
            if ($parsed !== null && is_file($phpDir . '/public/' . $parsed[0])) {
                $bannerRel      = $parsed[0];
                $fullBannerFile = $phpDir . '/public/' . $parsed[0];
                break;
            }
        }

        // Aucun logo bannière personnalisé présent : conserver le favicon natif GLPI
        if ($fullBannerFile === null || $bannerRel === null) {
            return '';
        }

        if (!function_exists('imagecreatetruecolor')) {
            return self::getAssetUrl($bannerRel);
        }

        $mtime    = (int)@filemtime($fullBannerFile);
        $cacheKey = md5($fullBannerFile . '|' . $mtime . '|' . $hex);

        if (isset(self::$faviconRuntimeCache[$cacheKey])) {
            return self::$faviconRuntimeCache[$cacheKey];
        }

        $cacheDir = defined('GLPI_TMP_DIR') && is_dir(GLPI_TMP_DIR) && is_writable(GLPI_TMP_DIR)
            ? GLPI_TMP_DIR
            : sys_get_temp_dir();
        $cacheFile = rtrim($cacheDir, '/\\') . DIRECTORY_SEPARATOR . 'cdspbranding_fav_' . $cacheKey . '.png';

        if (is_file($cacheFile) && is_readable($cacheFile)) {
            $cachedPng = @file_get_contents($cacheFile);
            if (is_string($cachedPng) && $cachedPng !== '') {
                $dataUri = 'data:image/png;base64,' . base64_encode($cachedPng);
                self::$faviconRuntimeCache[$cacheKey] = $dataUri;
                return $dataUri;
            }
        }

        $ext = strtolower(pathinfo($fullBannerFile, PATHINFO_EXTENSION));
        $src = null;
        if ($ext === 'png') {
            $src = @imagecreatefrompng($fullBannerFile);
        } elseif ($ext === 'jpg' || $ext === 'jpeg') {
            $src = @imagecreatefromjpeg($fullBannerFile);
        } elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
            $src = @imagecreatefromwebp($fullBannerFile);
        }

        if (!$src) {
            return self::getAssetUrl($bannerRel);
        }

        $size   = 64;
        $canvas = imagecreatetruecolor($size, $size);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);

        $r       = (int)hexdec(substr($hex, 1, 2));
        $g       = (int)hexdec(substr($hex, 3, 2));
        $b       = (int)hexdec(substr($hex, 5, 2));
        $bgColor = imagecolorallocate($canvas, $r, $g, $b);

        imagefilledrectangle($canvas, 0, 0, $size, $size, $bgColor);

        imagealphablending($src, true);
        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw > 0 && $sh > 0) {
            $pad   = 8;
            $maxW  = $size - ($pad * 2);
            $maxH  = $size - ($pad * 2);
            $ratio = min($maxW / $sw, $maxH / $sh);
            $dw    = max(1, (int)round($sw * $ratio));
            $dh    = max(1, (int)round($sh * $ratio));
            $dx    = (int)round(($size - $dw) / 2);
            $dy    = (int)round(($size - $dh) / 2);

            imagealphablending($canvas, true);
            imagecopyresampled($canvas, $src, $dx, $dy, 0, 0, $dw, $dh, $sw, $sh);
        }
        imagedestroy($src);

        ob_start();
        imagepng($canvas);
        $pngData = (string)ob_get_clean();
        imagedestroy($canvas);

        if ($pngData !== '') {
            @file_put_contents($cacheFile, $pngData, LOCK_EX);
            $dataUri = 'data:image/png;base64,' . base64_encode($pngData);
            self::$faviconRuntimeCache[$cacheKey] = $dataUri;
            return $dataUri;
        }

        return self::getAssetUrl($bannerRel);
    }

    private static function getRawRowForEntity(int $entityId): ?array
    {
        /** @var DBmysql $DB */
        global $DB;

        if (!$DB->tableExists(self::getTable())) {
            return null;
        }
        foreach ($DB->request(['FROM' => self::getTable(), 'WHERE' => ['entities_id' => $entityId], 'LIMIT' => 1]) as $row) {
            return $row;
        }
        return null;
    }

    private static function getEntityName(int $entityId): string
    {
        if ($entityId === 0) {
            return __('Entité racine', 'cdspbranding');
        }
        $entity = new Entity();
        return $entity->getFromDB($entityId) ? $entity->getField('name') : ('#' . $entityId);
    }

    public static function resolveForLogin(): array
    {
        /** @var DBmysql $DB */
        global $DB;

        $rootCfg = self::resolveForEntity(0);
        if (!$DB->tableExists(self::getTable())) {
            return $rootCfg;
        }

        if (self::getLoginLogoUrl($rootCfg, 'light') !== ''
            || self::getLoginLogoUrl($rootCfg, 'dark') !== ''
        ) {
            return $rootCfg;
        }

        $rows = $DB->request([
            'FROM'  => self::getTable(),
            'WHERE' => ['is_enabled' => 1],
            'ORDER' => ['entities_id ASC', 'date_mod DESC', 'id DESC'],
            'LIMIT' => 10,
        ]);
        foreach ($rows as $row) {
            if (self::getAssetUrl((string)($row['logo_login_path'] ?? '')) !== ''
                || self::getAssetUrl((string)($row['logo_login_dark_path'] ?? '')) !== ''
            ) {
                return self::resolveForEntity((int)$row['entities_id']);
            }
        }

        return $rootCfg;
    }

    public static function resolveForEntity(int $entityId): array
    {
        $entityId = max(0, $entityId);
        $defaults = self::getDefaults();
        $ownRow   = self::getRawRowForEntity($entityId);
        $hasOwn   = ($ownRow !== null);

        // L'entité racine (0) ne peut pas hériter d'elle-même ; toute entité avec inherit_parent=0 utilise sa propre configuration
        if ($hasOwn && ($entityId === 0 || (int)$ownRow['inherit_parent'] === 0)) {
            return array_merge($defaults, $ownRow, [
                'entities_id'           => $entityId,
                'inherit_parent'        => ($entityId === 0) ? 0 : (int)$ownRow['inherit_parent'],
                'enable_page_title'     => isset($ownRow['enable_page_title']) ? (int)$ownRow['enable_page_title'] : 0,
                'page_title'            => trim((string)($ownRow['page_title'] ?? '')),
                'quicklinks_visibility' => (string)($ownRow['quicklinks_visibility'] ?? 'both'),
                'links'                 => self::normalizeLinks($ownRow['links_json'] ?? null),
                'inheritance_status'    => 'custom',
                'inherited_from_name'   => null,
                'has_own_record'        => true,
            ]);
        }

        if ($entityId > 0) {
            // getAncestorsOf() renvoie les ancêtres de la racine vers le parent direct :
            // on inverse l'ordre pour hériter de l'ancêtre le plus proche.
            $ancestors = array_reverse(array_values(array_map('intval', getAncestorsOf('glpi_entities', $entityId))));
            if (!in_array(0, $ancestors, true)) {
                $ancestors[] = 0;
            }

            foreach ($ancestors as $ancestorId) {
                if ($ancestorId === $entityId) {
                    continue;
                }
                $ancRow = self::getRawRowForEntity($ancestorId);
                if ($ancRow === null) {
                    continue;
                }
                // L'ancêtre doit être activé, propager aux sous-entités, et porter sa propre configuration (ou être la racine)
                $ownsConfig = ($ancestorId === 0 || (int)$ancRow['inherit_parent'] === 0);
                if ((int)$ancRow['is_enabled'] === 1
                    && (int)$ancRow['apply_to_children'] === 1
                    && $ownsConfig
                ) {
                    $resolved = array_merge($defaults, $ancRow);
                    if ($hasOwn) {
                        foreach (['is_enabled', 'inherit_parent', 'apply_to_children'] as $flag) {
                            $resolved[$flag] = (int)$ownRow[$flag];
                        }
                    }
                    $resolved['entities_id']           = $entityId;
                    $resolved['enable_page_title']     = isset($ancRow['enable_page_title']) ? (int)$ancRow['enable_page_title'] : 0;
                    $resolved['page_title']            = trim((string)($ancRow['page_title'] ?? ''));
                    $resolved['quicklinks_visibility'] = (string)($ancRow['quicklinks_visibility'] ?? 'both');
                    $resolved['links']                 = self::normalizeLinks($ancRow['links_json'] ?? null);
                    $resolved['inheritance_status']    = 'inherited';
                    $resolved['inherited_from_name']   = self::getEntityName($ancestorId);
                    $resolved['has_own_record']        = $hasOwn;
                    return $resolved;
                }
            }
        }

        $defaults['entities_id']    = $entityId;
        $defaults['has_own_record'] = $hasOwn;
        if ($entityId === 0) {
            $defaults['inherit_parent'] = 0;
        }
        if ($hasOwn) {
            foreach (['is_enabled', 'inherit_parent', 'apply_to_children'] as $flag) {
                $defaults[$flag] = (int)$ownRow[$flag];
            }
        }
        return $defaults;
    }

    /**
     * Lit et encode en base64 une image d'asset valide pour l'export JSON autonome.
     *
     * @return array{mime: string, data: string}|null
     */
    private static function encodeAssetForExport(?string $storedPath): ?array
    {
        $parsed = self::parseSafeAssetRelPath($storedPath);
        if ($parsed === null) {
            return null;
        }

        $fullFile = Plugin::getPhpDir('cdspbranding') . '/public/' . $parsed[0];
        if (!is_file($fullFile) || !is_readable($fullFile)) {
            return null;
        }

        $size = (int)@filesize($fullFile);
        if ($size <= 0 || $size > self::MAX_UPLOAD_BYTES) {
            return null;
        }

        $binary = @file_get_contents($fullFile);
        if (!is_string($binary) || $binary === '') {
            return null;
        }

        $detectedMime = self::detectValidatedImageMime($binary);
        if ($detectedMime === null) {
            return null;
        }

        return [
            'mime' => $detectedMime,
            'data' => base64_encode($binary),
        ];
    }

    /**
     * Vérifie le type MIME réel et les dimensions d'un contenu binaire image.
     */
    private static function detectValidatedImageMime(string $binary): ?string
    {
        $len = strlen($binary);
        if ($len <= 0 || $len > self::MAX_UPLOAD_BYTES) {
            return null;
        }

        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_buffer($finfo, $binary) ?: null;
                finfo_close($finfo);
            }
        }

        $imgInfo = @getimagesizefromstring($binary);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return null;
        }
        if ((int)$imgInfo[0] > self::MAX_IMAGE_DIMENSION || (int)$imgInfo[1] > self::MAX_IMAGE_DIMENSION) {
            return null;
        }

        $detectedMime = is_string($mime) && $mime !== '' ? strtolower($mime) : strtolower((string)($imgInfo['mime'] ?? ''));
        return isset(self::ALLOWED_MIME_TO_EXT[$detectedMime]) ? $detectedMime : null;
    }

    /**
     * Décode, valide et restaure sur disque une image embarquée en base64 dans un export JSON.
     */
    private static function importAssetFromBase64(array $assetEntry, int $entityId, string $prefix): ?string
    {
        $entityId = max(0, $entityId);
        $rawData  = trim((string)($assetEntry['data'] ?? ''));
        if ($rawData === '') {
            return null;
        }

        // Accepte aussi un éventuel préfixe data URI "data:image/...;base64,..."
        if (preg_match('/^data:image\/[a-z0-9.+-]+;base64,(.+)$/is', $rawData, $m)) {
            $rawData = $m[1];
        }

        $binary = base64_decode($rawData, true);
        if (!is_string($binary) || $binary === '') {
            return null;
        }

        $detectedMime = self::detectValidatedImageMime($binary);
        if ($detectedMime === null) {
            return null;
        }

        $safeExt   = self::ALLOWED_MIME_TO_EXT[$detectedMime];
        $uploadDir = Plugin::getPhpDir('cdspbranding') . '/public/img/';
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return null;
        }

        $safePrefix = preg_replace('/[^a-z0-9_]/', '', strtolower($prefix));
        $filename   = sprintf('ent_%d_%s.%s', $entityId, $safePrefix, $safeExt);
        $target     = $uploadDir . $filename;

        if (@file_put_contents($target, $binary, LOCK_EX) === false) {
            return null;
        }

        @chmod($target, 0644);
        foreach (self::ALLOWED_IMAGE_EXTS as $otherExt) {
            if ($otherExt !== $safeExt) {
                $oldFile = $uploadDir . sprintf('ent_%d_%s.%s', $entityId, $safePrefix, $otherExt);
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
        }

        return 'img/' . $filename . '?v=' . time();
    }

    public static function exportConfigJson(int $entityId, bool $includeAssets = true): string
    {
        $resolved = self::resolveForEntity($entityId);
        $export   = [
            'plugin'                => 'cdspbranding',
            'version'               => self::getPluginVersion(),
            'exported_at'           => gmdate('c'),
            'source_entities_id'    => $entityId,
            'is_enabled'            => !empty($resolved['is_enabled']) ? 1 : 0,
            'inherit_parent'        => !empty($resolved['inherit_parent']) ? 1 : 0,
            'apply_to_children'     => !empty($resolved['apply_to_children']) ? 1 : 0,
            'enable_page_title'     => !empty($resolved['enable_page_title']) ? 1 : 0,
            'page_title'            => (string)($resolved['page_title'] ?? ''),
            'logo_banner_path'      => (string)($resolved['logo_banner_path'] ?? ''),
            'logo_banner_dark_path' => (string)($resolved['logo_banner_dark_path'] ?? ''),
            'logo_login_path'       => (string)($resolved['logo_login_path'] ?? ''),
            'logo_login_dark_path'  => (string)($resolved['logo_login_dark_path'] ?? ''),
            'favicon_path'          => (string)($resolved['favicon_path'] ?? ''),
            'quicklinks_visibility' => (string)($resolved['quicklinks_visibility'] ?? 'both'),
            'links'                 => self::normalizeLinks($resolved['links'] ?? []),
        ];

        if ($includeAssets) {
            $assets = [];
            foreach (['logo_banner_path', 'logo_banner_dark_path', 'logo_login_path', 'logo_login_dark_path'] as $assetKey) {
                $encoded = self::encodeAssetForExport($resolved[$assetKey] ?? null);
                if ($encoded !== null) {
                    $assets[$assetKey] = $encoded;
                }
            }
            $export['assets'] = $assets;
        }

        return (string)json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function sanitizeAssetPath(?string $path, ?string $fallback): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }
        $parsed = self::parseSafeAssetRelPath($path);
        if ($parsed === null) {
            if ($fallback === null || trim($fallback) === '') {
                return null;
            }
            $parsedFallback = self::parseSafeAssetRelPath($fallback);
            return $parsedFallback !== null ? ($parsedFallback[0] . $parsedFallback[1]) : null;
        }
        return $parsed[0] . $parsed[1];
    }

    public static function importConfigJson(int $targetEntityId, string $jsonString): bool
    {
        /** @var DBmysql $DB */
        global $DB;

        $targetEntityId = max(0, $targetEntityId);
        $decoded        = json_decode($jsonString, true);
        if (!is_array($decoded)) {
            return false;
        }

        $src      = isset($decoded['config']) && is_array($decoded['config']) ? $decoded['config'] : $decoded;
        $existing = self::getRawRowForEntity($targetEntityId);

        $globalVis = trim((string)($src['quicklinks_visibility'] ?? ($existing['quicklinks_visibility'] ?? 'both')));
        if (!in_array($globalVis, array_keys(self::getGlobalMenuVisibilities()), true)) {
            $globalVis = 'both';
        }

        $embeddedAssets = (isset($src['assets']) && is_array($src['assets'])) ? $src['assets'] : [];
        $assetSlots     = [
            'logo_banner_path'      => 'banner_light',
            'logo_banner_dark_path' => 'banner_dark',
            'logo_login_path'       => 'login_light',
            'logo_login_dark_path'  => 'login_dark',
        ];
        $resolvedAssets = [];
        foreach ($assetSlots as $col => $prefix) {
            $restored = null;
            if (isset($embeddedAssets[$col]) && is_array($embeddedAssets[$col])) {
                $restored = self::importAssetFromBase64($embeddedAssets[$col], $targetEntityId, $prefix);
            }
            if ($restored !== null) {
                $resolvedAssets[$col] = $restored;
            } elseif (array_key_exists($col, $src)) {
                $resolvedAssets[$col] = self::sanitizeAssetPath($src[$col], $existing[$col] ?? null);
            } else {
                $resolvedAssets[$col] = $existing[$col] ?? null;
            }
        }

        $bannerLight = $resolvedAssets['logo_banner_path'];
        $bannerDark  = $resolvedAssets['logo_banner_dark_path'];
        $loginLight  = $resolvedAssets['logo_login_path'];
        $loginDark   = $resolvedAssets['logo_login_dark_path'];
        $faviconPath = ($bannerDark ?: $bannerLight)
            ?: (array_key_exists('favicon_path', $src)
                ? self::sanitizeAssetPath($src['favicon_path'], $existing['favicon_path'] ?? null)
                : ($existing['favicon_path'] ?? null));

        $rawLinks = $src['links'] ?? ($src['links_json'] ?? null);
        $links    = ($rawLinks !== null) ? self::normalizeLinks($rawLinks) : self::normalizeLinks($existing['links_json'] ?? null);

        $pageTitle = trim((string)($src['page_title'] ?? ($existing['page_title'] ?? '')));

        $data = [
            'entities_id'           => $targetEntityId,
            'is_enabled'            => array_key_exists('is_enabled', $src) ? (!empty($src['is_enabled']) ? 1 : 0) : (int)($existing['is_enabled'] ?? 1),
            'inherit_parent'        => ($targetEntityId === 0) ? 0 : (array_key_exists('inherit_parent', $src) ? (!empty($src['inherit_parent']) ? 1 : 0) : (int)($existing['inherit_parent'] ?? 0)),
            'apply_to_children'     => array_key_exists('apply_to_children', $src) ? (!empty($src['apply_to_children']) ? 1 : 0) : (int)($existing['apply_to_children'] ?? 1),
            'enable_page_title'     => array_key_exists('enable_page_title', $src) ? (!empty($src['enable_page_title']) ? 1 : 0) : (int)($existing['enable_page_title'] ?? 0),
            'logo_banner_path'      => $bannerLight,
            'logo_banner_dark_path' => $bannerDark,
            'logo_login_path'       => $loginLight,
            'logo_login_dark_path'  => $loginDark,
            'favicon_path'          => $faviconPath,
            'page_title'            => $pageTitle,
            'quicklinks_visibility' => $globalVis,
            'links_json'            => json_encode($links, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ];

        $table = self::getTable();
        if ($existing) {
            $DB->update($table, $data, ['entities_id' => $targetEntityId]);
        } else {
            $DB->insert($table, $data);
        }

        return true;
    }

    public static function showConfigPage(int $entityId = 0): void
    {
        $entityId        = max(0, $entityId);
        $resolvedConfig  = self::resolveForEntity($entityId);
        $pluginWebDir    = self::getWebPath();
        $entitiesOptions = self::getEntitiesOptions();
        $entityLabel     = $entitiesOptions[$entityId] ?? self::getEntityName($entityId);
        $activeLinks     = 0;
        foreach (($resolvedConfig['links'] ?? []) as $lnk) {
            if (($lnk['type'] ?? 'link') === 'link' && !empty($lnk['enabled'])) {
                $activeLinks++;
            }
        }

        \Glpi\Application\View\TemplateRenderer::getInstance()->display(
            '@cdspbranding/config.html.twig',
            [
                'plugin_version'           => self::getPluginVersion(),
                'selected_entity'          => $entityId,
                'selected_entity_label'    => $entityLabel,
                'entities_options'         => $entitiesOptions,
                'config'                   => $resolvedConfig,
                'active_links_count'       => $activeLinks,
                'glpi_primary_hex'         => self::detectGlpiPrimaryColor(),
                'default_page_title'       => self::getDefaultPageTitle(),
                'exported_config_json'     => self::exportConfigJson($entityId, false),
                'available_icons'          => self::getAvailableIcons(),
                'available_link_types'     => self::getAvailableLinkTypes(),
                'available_visibilities'   => self::getAvailableVisibilities(),
                'global_menu_visibilities' => self::getGlobalMenuVisibilities(),
                'banner_light_preview_url' => self::getBannerLogoUrl($resolvedConfig, 'light'),
                'banner_dark_preview_url'  => self::getBannerLogoUrl($resolvedConfig, 'dark'),
                'login_light_preview_url'  => self::getLoginLogoUrl($resolvedConfig, 'light'),
                'login_dark_preview_url'   => self::getLoginLogoUrl($resolvedConfig, 'dark'),
                'favicon_preview_url'      => self::getFaviconFromBanner($resolvedConfig),
                'plugin_web_dir'           => $pluginWebDir,
                'form_action'              => $pluginWebDir . '/front/config.php',
            ]
        );
    }

    private static function handleUpload(array $file, int $entityId, string $prefix, ?string $currentPath): ?string
    {
        $entityId = max(0, $entityId);

        if (empty($file['tmp_name']) || !isset($file['error']) || (int)$file['error'] !== UPLOAD_ERR_OK) {
            return $currentPath;
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_UPLOAD_BYTES || !is_uploaded_file($file['tmp_name'])) {
            return $currentPath;
        }

        $clientExt = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($clientExt, self::ALLOWED_IMAGE_EXTS, true)) {
            return $currentPath;
        }

        // Vérification réelle du type MIME et des dimensions d'image
        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $file['tmp_name']) ?: null;
                finfo_close($finfo);
            }
        }

        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return $currentPath;
        }
        if ((int)$imgInfo[0] > self::MAX_IMAGE_DIMENSION || (int)$imgInfo[1] > self::MAX_IMAGE_DIMENSION) {
            return $currentPath;
        }

        $detectedMime = is_string($mime) && $mime !== '' ? strtolower($mime) : strtolower((string)($imgInfo['mime'] ?? ''));
        if (!isset(self::ALLOWED_MIME_TO_EXT[$detectedMime])) {
            return $currentPath;
        }

        $safeExt   = self::ALLOWED_MIME_TO_EXT[$detectedMime];
        $uploadDir = Plugin::getPhpDir('cdspbranding') . '/public/img/';
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return $currentPath;
        }

        $safePrefix = preg_replace('/[^a-z0-9_]/', '', strtolower($prefix));
        $filename   = sprintf('ent_%d_%s.%s', $entityId, $safePrefix, $safeExt);
        $target     = $uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $target)) {
            @chmod($target, 0644);
            // Nettoyer les éventuels anciens fichiers portant une autre extension
            foreach (self::ALLOWED_IMAGE_EXTS as $otherExt) {
                if ($otherExt !== $safeExt) {
                    $oldFile = $uploadDir . sprintf('ent_%d_%s.%s', $entityId, $safePrefix, $otherExt);
                    if (is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }
            }
            return 'img/' . $filename . '?v=' . time();
        }
        return $currentPath;
    }

    public static function saveForEntity(int $entityId, array $post, array $files = []): void
    {
        /** @var DBmysql $DB */
        global $DB;

        $entityId = max(0, $entityId);
        $existing = self::getRawRowForEntity($entityId);

        $currBannerLight = !empty($post['clear_logo_banner_light']) ? null : ($existing['logo_banner_path'] ?? null);
        $currBannerDark  = !empty($post['clear_logo_banner_dark']) ? null : ($existing['logo_banner_dark_path'] ?? null);
        $currLoginLight  = !empty($post['clear_logo_login_light']) ? null : ($existing['logo_login_path'] ?? null);
        $currLoginDark   = !empty($post['clear_logo_login_dark']) ? null : ($existing['logo_login_dark_path'] ?? null);

        $logoBannerLight = self::handleUpload($files['logo_banner_file'] ?? [], $entityId, 'banner_light', $currBannerLight);
        $logoBannerDark  = self::handleUpload($files['logo_banner_dark_file'] ?? [], $entityId, 'banner_dark', $currBannerDark);
        $logoLoginLight  = self::handleUpload($files['logo_login_file'] ?? [], $entityId, 'login_light', $currLoginLight);
        $logoLoginDark   = self::handleUpload($files['logo_login_dark_file'] ?? [], $entityId, 'login_dark', $currLoginDark);

        $pageTitle = trim((string)($post['page_title'] ?? ''));

        $globalVis = trim((string)($post['quicklinks_visibility'] ?? 'both'));
        if (!in_array($globalVis, array_keys(self::getGlobalMenuVisibilities()), true)) {
            $globalVis = 'both';
        }

        $data = [
            'entities_id'           => $entityId,
            'is_enabled'            => !empty($post['is_enabled']) ? 1 : 0,
            'inherit_parent'        => ($entityId === 0) ? 0 : (!empty($post['inherit_parent']) ? 1 : 0),
            'apply_to_children'     => !empty($post['apply_to_children']) ? 1 : 0,
            'enable_page_title'     => !empty($post['enable_page_title']) ? 1 : 0,
            'logo_banner_path'      => $logoBannerLight,
            'logo_banner_dark_path' => $logoBannerDark,
            'logo_login_path'       => $logoLoginLight,
            'logo_login_dark_path'  => $logoLoginDark,
            'favicon_path'          => $logoBannerDark ?: $logoBannerLight,
            'page_title'            => $pageTitle,
            'quicklinks_visibility' => $globalVis,
            'links_json'            => json_encode(self::normalizeLinks($post['quicklinks'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ];

        $table = self::getTable();
        if ($existing) {
            $DB->update($table, $data, ['entities_id' => $entityId]);
        } else {
            $DB->insert($table, $data);
        }
    }

    public static function resetDefaultVisuals(int $entityId): void
    {
        /** @var DBmysql $DB */
        global $DB;

        $entityId = max(0, $entityId);
        $defaults = self::getDefaults();
        $visuals  = [
            'logo_banner_path'      => null,
            'logo_banner_dark_path' => null,
            'logo_login_path'       => null,
            'logo_login_dark_path'  => null,
            'favicon_path'          => null,
        ];

        $existing = self::getRawRowForEntity($entityId);
        if ($existing) {
            $DB->update(self::getTable(), $visuals, ['entities_id' => $entityId]);
        } else {
            $DB->insert(self::getTable(), [
                'entities_id'           => $entityId,
                'is_enabled'            => (int)$defaults['is_enabled'],
                'inherit_parent'        => ($entityId === 0) ? 0 : (int)$defaults['inherit_parent'],
                'apply_to_children'     => (int)$defaults['apply_to_children'],
                'enable_page_title'     => (int)$defaults['enable_page_title'],
                'logo_banner_path'      => null,
                'logo_banner_dark_path' => null,
                'logo_login_path'       => null,
                'logo_login_dark_path'  => null,
                'favicon_path'          => null,
                'page_title'            => $defaults['page_title'],
                'quicklinks_visibility' => $defaults['quicklinks_visibility'],
                'links_json'            => json_encode(self::getDefaultLinks(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    public static function resetInheritance(int $entityId): void
    {
        /** @var DBmysql $DB */
        global $DB;

        $entityId = max(0, $entityId);
        if ($entityId === 0) {
            $DB->update(self::getTable(), ['inherit_parent' => 0, 'is_enabled' => 1], ['entities_id' => 0]);
        } else {
            $DB->delete(self::getTable(), ['entities_id' => $entityId]);
        }
    }
}
