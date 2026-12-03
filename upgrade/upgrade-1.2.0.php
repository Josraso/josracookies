<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.2.0: actualizaciones desde el servidor de josra, índice para el límite de
 * registros por visitante y rastreadores nuevos en el catálogo.
 */
function upgrade_module_1_2_0($module)
{
    $module->ensureIpHashIndex();
    // Solo los rastreadores nuevos: los que la tienda haya borrado del catálogo no vuelven
    $module->seedDefaultPatterns($module->newPatterns120());

    return $module->getUpdater()->registerHooks();
}
