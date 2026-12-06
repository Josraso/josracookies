<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.2.1: pasa el registro del hook antiguo "header" al correcto,
 * "displayHeader", en las instalaciones que vienen de la 1.0.x.
 */
function upgrade_module_1_2_1($module)
{
    if (!$module->migrateLegacyHeaderHook()) {
        return false;
    }
    Configuration::updateGlobalValue('JOSRACOOKIES_HOOKFIX', 1);

    return $module->getUpdater()->registerHooks();
}
