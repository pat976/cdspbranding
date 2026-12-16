<?php

/**
 * Charge l'environnement GLPI uniquement en cas d'exécution hors point d'entrée
 * moderne GLPI 12 (public/index.php).
 */
function cdspbranding_load_glpi(string $startDir): void
{
    if (defined('GLPI_ROOT')) {
        return;
    }

    $envRoot = getenv('GLPI_ROOT');
    if (is_string($envRoot) && $envRoot !== '' && file_exists($envRoot . '/inc/includes.php')) {
        include_once($envRoot . '/inc/includes.php');
        return;
    }

    $dir = $startDir;
    for ($i = 0; $i < 6; $i++) {
        $parent = dirname($dir);
        if ($parent === $dir) {
            break;
        }
        $dir = $parent;
        if (file_exists($dir . '/inc/includes.php')) {
            include_once($dir . '/inc/includes.php');
            return;
        }
    }

    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('GLPI inc/includes.php introuvable.');
}
