<?php

require_once(__DIR__ . '/../inc/bootstrap.php');
cdspbranding_load_glpi(__DIR__);

$canConfigGlobal = Session::haveRight('config', UPDATE);
$canEditEntity   = Session::haveRight('entity', UPDATE);

if (!$canConfigGlobal && !$canEditEntity) {
    if (class_exists(\Glpi\Exception\Http\AccessDeniedHttpException::class)) {
        throw new \Glpi\Exception\Http\AccessDeniedHttpException();
    }
    Html::displayRightError();
    exit;
}

$selectedEntity = isset($_REQUEST['entities_id'])
    ? max(0, (int)$_REQUEST['entities_id'])
    : max(0, (int)($_SESSION['glpiactive_entity'] ?? 0));

if (!$canConfigGlobal && !Session::haveAccessToEntity($selectedEntity)) {
    if (class_exists(\Glpi\Exception\Http\AccessDeniedHttpException::class)) {
        throw new \Glpi\Exception\Http\AccessDeniedHttpException();
    }
    Html::displayRightError();
    exit;
}

$redirectUrl = PluginCdspbrandingConfig::getWebPath() . '/front/config.php?entities_id=' . $selectedEntity;

// Les actions POST sont protégées par le mécanisme CSRF natif de GLPI 12 (CheckCsrfListener)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (isset($_POST['export_json'])) {
        $json = PluginCdspbrandingConfig::exportConfigJson($selectedEntity, true);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Disposition: attachment; filename="cdspbranding-entity-' . $selectedEntity . '.json"');
        header('Content-Length: ' . strlen($json));
        echo $json;
        exit;
    }

    if (isset($_POST['import_json'])) {
        $rawJson     = '';
        $maxJsonSize = 12582912; // 12 Mo max (inclut jusqu'à 4 logos encodés en base64)
        if (!empty($_FILES['import_json_file']['tmp_name'])) {
            $err  = (int)($_FILES['import_json_file']['error'] ?? UPLOAD_ERR_NO_FILE);
            $size = (int)($_FILES['import_json_file']['size'] ?? 0);
            if ($err === UPLOAD_ERR_OK
                && $size > 0
                && $size <= $maxJsonSize
                && is_uploaded_file($_FILES['import_json_file']['tmp_name'])
            ) {
                $rawJson = (string)file_get_contents($_FILES['import_json_file']['tmp_name']);
            } elseif ($err !== UPLOAD_ERR_NO_FILE) {
                Session::addMessageAfterRedirect(__('Fichier JSON invalide ou trop volumineux (max 12 Mo).', 'cdspbranding'), true, ERROR);
                Html::redirect($redirectUrl);
            }
        }
        if (trim($rawJson) === '' && isset($_POST['import_json_text'])) {
            $text = (string)$_POST['import_json_text'];
            if (strlen($text) <= $maxJsonSize) {
                $rawJson = $text;
            }
        }

        if (PluginCdspbrandingConfig::importConfigJson($selectedEntity, $rawJson)) {
            Session::addMessageAfterRedirect(__('Configuration JSON importée avec succès.', 'cdspbranding'), true, INFO);
        } else {
            Session::addMessageAfterRedirect(__('JSON invalide : import impossible.', 'cdspbranding'), true, ERROR);
        }
        Html::redirect($redirectUrl);
    } elseif (isset($_POST['save_config'])) {
        PluginCdspbrandingConfig::saveForEntity($selectedEntity, $_POST, $_FILES);
        Session::addMessageAfterRedirect(__('Configuration enregistrée avec succès.', 'cdspbranding'), true, INFO);
        Html::redirect($redirectUrl);
    } elseif (isset($_POST['reset_default_visuals'])) {
        PluginCdspbrandingConfig::resetDefaultVisuals($selectedEntity);
        Session::addMessageAfterRedirect(__('Visuels réinitialisés (retour aux logos GLPI par défaut).', 'cdspbranding'), true, INFO);
        Html::redirect($redirectUrl);
    } elseif (isset($_POST['reset_inheritance'])) {
        PluginCdspbrandingConfig::resetInheritance($selectedEntity);
        Session::addMessageAfterRedirect(__('Héritage réinitialisé.', 'cdspbranding'), true, INFO);
        Html::redirect($redirectUrl);
    }
}

Html::header(
    PluginCdspbrandingConfig::getTypeName(1),
    '',
    'config',
    'plugin'
);

PluginCdspbrandingConfig::showConfigPage($selectedEntity);

Html::footer();
