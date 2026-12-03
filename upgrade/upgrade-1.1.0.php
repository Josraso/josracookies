<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.1.0 (PrestaShop 9): el hook "header" pasa a su nombre actual "displayHeader".
 */
function upgrade_module_1_1_0($module)
{
    $module->unregisterHook('header');
    $module->registerHook('displayHeader');
    $module->prioritizeHook('displayHeader');
    $module->prioritizeHook('actionOutputHTMLBefore');

    return true;
}
