<?php

function plugin_cdspbranding_install(): bool
{
    /** @var DBmysql $DB */
    global $DB;

    include_once(__DIR__ . '/inc/config.class.php');

    $table            = PluginCdspbrandingConfig::getTable();
    $defaultTitle     = PluginCdspbrandingConfig::getDefaultPageTitle();
    $defaultLinksJson = json_encode(
        PluginCdspbrandingConfig::getDefaultLinks(),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );

    $charset   = DBConnection::getDefaultCharset();
    $collation = DBConnection::getDefaultCollation();
    $sign      = DBConnection::getDefaultPrimaryKeySignOption();

    $migration = new Migration(
        defined('PLUGIN_CDSPBRANDING_VERSION') ? PLUGIN_CDSPBRANDING_VERSION : '0.5.2'
    );

    if (!$DB->tableExists($table)) {
        $DB->doQuery("CREATE TABLE `$table` (
            `id` int {$sign} NOT NULL AUTO_INCREMENT,
            `entities_id` int {$sign} NOT NULL DEFAULT 0,
            `is_enabled` tinyint NOT NULL DEFAULT 1,
            `inherit_parent` tinyint NOT NULL DEFAULT 1,
            `apply_to_children` tinyint NOT NULL DEFAULT 1,
            `enable_page_title` tinyint NOT NULL DEFAULT 0,
            `logo_banner_path` varchar(255) DEFAULT NULL,
            `logo_banner_dark_path` varchar(255) DEFAULT NULL,
            `logo_login_path` varchar(255) DEFAULT NULL,
            `logo_login_dark_path` varchar(255) DEFAULT NULL,
            `favicon_path` varchar(255) DEFAULT NULL,
            `page_title` varchar(255) DEFAULT NULL,
            `quicklinks_visibility` varchar(20) NOT NULL DEFAULT 'both',
            `links_json` text,
            `date_mod` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unicity_entity` (`entities_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;");
    } else {
        $fields = [
            'enable_page_title'     => ['type' => 'bool',   'params' => ['value' => 0, 'after' => 'apply_to_children']],
            'logo_banner_dark_path' => ['type' => 'string', 'params' => ['value' => null, 'after' => 'logo_banner_path']],
            'logo_login_dark_path'  => ['type' => 'string', 'params' => ['value' => null, 'after' => 'logo_login_path']],
            'page_title'            => ['type' => 'string', 'params' => ['value' => null, 'after' => 'favicon_path']],
            'quicklinks_visibility' => ['type' => 'varchar(20)', 'params' => ['value' => 'both', 'after' => 'page_title']],
        ];
        foreach ($fields as $col => $def) {
            if (!$DB->fieldExists($table, $col)) {
                $migration->addField($table, $col, $def['type'], $def['params']);
            }
        }
        $migration->executeMigration();
    }

    if (count($DB->request(['FROM' => $table, 'WHERE' => ['entities_id' => 0]])) === 0) {
        $DB->insert($table, [
            'entities_id'           => 0,
            'is_enabled'            => 1,
            'inherit_parent'        => 0,
            'apply_to_children'     => 1,
            'enable_page_title'     => 0,
            'logo_banner_path'      => null,
            'logo_banner_dark_path' => null,
            'logo_login_path'       => null,
            'logo_login_dark_path'  => null,
            'favicon_path'          => null,
            'page_title'            => $defaultTitle,
            'quicklinks_visibility' => 'both',
            'links_json'            => $defaultLinksJson,
        ]);
    }

    return true;
}

function plugin_cdspbranding_uninstall(): bool
{
    /** @var DBmysql $DB */
    global $DB;

    include_once(__DIR__ . '/inc/config.class.php');
    $table = PluginCdspbrandingConfig::getTable();

    if ($DB->tableExists($table)) {
        if (method_exists($DB, 'dropTable')) {
            $DB->dropTable($table, true);
        } else {
            $DB->doQuery("DROP TABLE IF EXISTS `$table`");
        }
    }

    return true;
}
