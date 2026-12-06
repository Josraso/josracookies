<?php
/**
 * JosraCookies - Módulo de consentimiento de cookies con bloqueo real (prior blocking)
 * Autor: josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/JosracookiesUpdater.php';

class Josracookies extends Module
{
    /** Categorías fijas del sistema */
    const CATEGORIES = ['necessary', 'analytics', 'marketing', 'preferences'];

    /** Nombres en castellano de las categorías, de cómo se busca y de los tipos */
    const CATEGORY_LABELS = [
        'necessary' => 'Necesarias',
        'analytics' => 'Analítica',
        'marketing' => 'Marketing / publicidad',
        'preferences' => 'Preferencias (mapas, vídeos...)',
    ];
    const MATCH_LABELS = [
        'src' => 'Dirección (src)',
        'inline' => 'Código dentro del script',
        'both' => 'Dirección y código',
    ];

    /** Patrones activos de esta petición (se leen una sola vez por página) */
    private $activePatterns = null;

    public function __construct()
    {
        $this->name = 'josracookies';
        $this->tab = 'front_office_features';
        $this->version = '1.2.1';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => '9.99.99',
        ];

        parent::__construct();

        $this->displayName = $this->l('JosraCookies - Consentimiento y bloqueo real de cookies');
        $this->description = $this->l('Banner RGPD con bloqueo previo real de scripts/iframes hasta que el usuario consiente, por categorías.');
        $this->confirmUninstall = $this->l('¿Seguro que quieres desinstalar? Se perderá el registro de consentimientos.');
        $this->is_configurable = 1;
    }

    public function install()
    {
        if (!parent::install()
            || !$this->createTables()
            || !$this->registerHook('displayHeader')
            || !$this->registerHook('displayBeforeBodyClosingTag')
            || !$this->registerHook('actionOutputHTMLBefore')
            || !$this->getUpdater()->registerHooks()
        ) {
            return false;
        }

        $this->setDefaultConfig();
        $this->seedDefaultPatterns();
        $this->prioritizeHook('displayHeader');
        $this->prioritizeHook('actionOutputHTMLBefore');

        return true;
    }

    public function uninstall()
    {
        $this->getUpdater()->notifyUninstall();

        if (!parent::uninstall()) {
            return false;
        }
        $this->dropTables();

        foreach ($this->configKeys() as $key) {
            Configuration::deleteByName($key);
        }
        Configuration::deleteByName('JOSRACOOKIES_UPD_TS');
        Configuration::deleteByName('JOSRACOOKIES_UPD_INFO');
        Configuration::deleteByName('JOSRACOOKIES_UPD_SU');
        Configuration::deleteByName('JOSRACOOKIES_UPD_LT');
        Configuration::deleteByName('JOSRACOOKIES_HOOKFIX');

        return true;
    }

    /* ---------------------------------------------------------------
     * Instalación: tablas
     * --------------------------------------------------------------- */

    private function createTables()
    {
        $sql = [];

        $sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'josracookies_pattern` (
            `id_pattern` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(100) NOT NULL,
            `category` ENUM(\'necessary\',\'analytics\',\'marketing\',\'preferences\') NOT NULL DEFAULT \'analytics\',
            `match_type` ENUM(\'src\',\'inline\',\'both\') NOT NULL DEFAULT \'src\',
            `pattern` VARCHAR(255) NOT NULL,
            `target` ENUM(\'script\',\'iframe\') NOT NULL DEFAULT \'script\',
            `active` TINYINT(1) NOT NULL DEFAULT 1,
            `is_default` TINYINT(1) NOT NULL DEFAULT 0,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_pattern`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4';

        $sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'josracookies_consent_log` (
            `id_log` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `consent_id` VARCHAR(64) NOT NULL,
            `necessary` TINYINT(1) NOT NULL DEFAULT 1,
            `analytics` TINYINT(1) NOT NULL DEFAULT 0,
            `marketing` TINYINT(1) NOT NULL DEFAULT 0,
            `preferences` TINYINT(1) NOT NULL DEFAULT 0,
            `ip_hash` VARCHAR(64) NOT NULL,
            `user_agent` VARCHAR(255) NULL,
            `id_lang` INT UNSIGNED NULL,
            `page_url` VARCHAR(500) NULL,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_log`),
            KEY `consent_id` (`consent_id`),
            KEY `date_add` (`date_add`),
            KEY `ip_hash` (`ip_hash`, `date_add`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4';

        foreach ($sql as $query) {
            if (!Db::getInstance()->execute($query)) {
                return false;
            }
        }

        return true;
    }

    /** Índice para el límite de registros por visitante (tablas creadas antes de la 1.2.0) */
    public function ensureIpHashIndex()
    {
        $table = _DB_PREFIX_ . 'josracookies_consent_log';
        $exists = Db::getInstance()->executeS('SHOW INDEX FROM `' . $table . '` WHERE Key_name = \'ip_hash\'');
        if ($exists) {
            return true;
        }

        return (bool) Db::getInstance()->execute('ALTER TABLE `' . $table . '` ADD KEY `ip_hash` (`ip_hash`, `date_add`)');
    }

    private function dropTables()
    {
        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'josracookies_pattern`');
        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'josracookies_consent_log`');
    }

    private function configKeys()
    {
        return [
            'JOSRACOOKIES_TITLE',
            'JOSRACOOKIES_TEXT',
            'JOSRACOOKIES_COLOR_BG',
            'JOSRACOOKIES_COLOR_BTN',
            'JOSRACOOKIES_COLOR_TEXT',
            'JOSRACOOKIES_POLICY_URL',
            'JOSRACOOKIES_CONSENT_MODE_V2',
            'JOSRACOOKIES_LOG_RETENTION_DAYS',
            'JOSRACOOKIES_FLOATING_ENABLED',
            'JOSRACOOKIES_FLOATING_POSITION',
            'JOSRACOOKIES_CONSENT_DAYS',
            'JOSRACOOKIES_POLICY_VERSION',
            'JOSRACOOKIES_AUDIT_MODE',
            'JOSRACOOKIES_BANNER_STYLE',
        ];
    }

    private function setDefaultConfig()
    {
        Configuration::updateValue('JOSRACOOKIES_COLOR_BG', '#1c1c1c');
        Configuration::updateValue('JOSRACOOKIES_COLOR_BTN', '#2ecc71');
        Configuration::updateValue('JOSRACOOKIES_COLOR_TEXT', '#ffffff');
        Configuration::updateValue('JOSRACOOKIES_POLICY_URL', '');
        Configuration::updateValue('JOSRACOOKIES_CONSENT_MODE_V2', 1);
        Configuration::updateValue('JOSRACOOKIES_LOG_RETENTION_DAYS', 395); // ~13 meses, recomendación AEPD
        Configuration::updateValue('JOSRACOOKIES_FLOATING_ENABLED', 1);
        Configuration::updateValue('JOSRACOOKIES_FLOATING_POSITION', 'left');
        Configuration::updateValue('JOSRACOOKIES_CONSENT_DAYS', 365);
        Configuration::updateValue('JOSRACOOKIES_POLICY_VERSION', 1);
        Configuration::updateValue('JOSRACOOKIES_AUDIT_MODE', 0);
        Configuration::updateValue('JOSRACOOKIES_BANNER_STYLE', 'bar');

        // Textos multiidioma: mismo valor por defecto en todos los idiomas activos
        $languages = Language::getLanguages(false);
        $titles = [];
        $texts = [];
        foreach ($languages as $lang) {
            $titles[(int) $lang['id_lang']] = 'Uso de cookies';
            $texts[(int) $lang['id_lang']] = 'Usamos cookies propias y de terceros para el funcionamiento de la web, analítica y marketing. Puedes aceptar todas, rechazarlas o configurar tus preferencias.';
        }
        Configuration::updateValue('JOSRACOOKIES_TITLE', $titles);
        Configuration::updateValue('JOSRACOOKIES_TEXT', $texts);
    }

    /**
     * Catálogo inicial. Cada versión que añade rastreadores los mete en
     * newPatterns<versión>() para que el upgrade solo añada esos (y no
     * vuelva a crear los que la tienda haya borrado a propósito).
     */
    public function defaultPatterns()
    {
        return array_merge($this->basePatterns(), $this->newPatterns120());
    }

    private function basePatterns()
    {
        return [
            ['Google Analytics 4 / gtag.js', 'analytics', 'both', 'googletagmanager.com/gtag/js', 'script'],
            ['Google Analytics (analytics.js)', 'analytics', 'both', 'google-analytics.com', 'script'],
            ['Google Tag Manager', 'analytics', 'both', 'googletagmanager.com/gtm.js', 'script'],
            ['Meta / Facebook Pixel', 'marketing', 'both', 'connect.facebook.net', 'script'],
            ['Meta Pixel (inline fbq)', 'marketing', 'inline', 'fbq(', 'script'],
            ['Brevo / Sendinblue', 'marketing', 'both', 'sibautomation.com', 'script'],
            ['Brevo tracker alterno', 'marketing', 'both', 'brevo.com', 'script'],
            ['Hotjar', 'analytics', 'both', 'hotjar.com', 'script'],
            ['Microsoft Clarity', 'analytics', 'both', 'clarity.ms', 'script'],
            ['TikTok Pixel', 'marketing', 'both', 'analytics.tiktok.com', 'script'],
            ['Criteo', 'marketing', 'both', 'criteo.com', 'script'],
            ['Doubleclick / Google Ads', 'marketing', 'both', 'doubleclick.net', 'script'],
            ['YouTube embed', 'marketing', 'src', 'youtube.com/embed', 'iframe'],
            ['Youtube-nocookie embed', 'preferences', 'src', 'youtube-nocookie.com', 'iframe'],
            ['Vimeo embed', 'marketing', 'src', 'player.vimeo.com', 'iframe'],
            ['Google Maps embed', 'preferences', 'src', 'google.com/maps/embed', 'iframe'],
        ];
    }

    /** Rastreadores añadidos en la 1.2.0 */
    public function newPatterns120()
    {
        return [
            ['Google Ads (conversiones)', 'marketing', 'both', 'googleadservices.com', 'script'],
            ['LinkedIn Insight Tag', 'marketing', 'both', 'snap.licdn.com', 'script'],
            ['Pinterest Tag', 'marketing', 'both', 's.pinimg.com/ct', 'script'],
            ['X / Twitter Ads', 'marketing', 'both', 'static.ads-twitter.com', 'script'],
            ['Microsoft Ads (UET)', 'marketing', 'both', 'bat.bing.com', 'script'],
            ['Snapchat Pixel', 'marketing', 'both', 'sc-static.net', 'script'],
            ['Klaviyo', 'marketing', 'both', 'static.klaviyo.com', 'script'],
            ['HubSpot', 'marketing', 'both', 'js.hs-scripts.com', 'script'],
            ['Mailchimp', 'marketing', 'both', 'chimpstatic.com', 'script'],
            ['Yandex Metrica', 'analytics', 'both', 'mc.yandex.ru', 'script'],
            ['Google Maps (API JS)', 'preferences', 'src', 'maps.googleapis.com', 'script'],
            ['Spotify embed', 'preferences', 'src', 'open.spotify.com/embed', 'iframe'],
        ];
    }

    /**
     * Inserta los patrones que no existan todavía (por el texto del patrón).
     *
     * @param array|null $defaults lista a insertar; por defecto, todo el catálogo
     */
    public function seedDefaultPatterns($defaults = null)
    {
        if ($defaults === null) {
            $defaults = $this->defaultPatterns();
        }

        foreach ($defaults as $d) {
            $exists = Db::getInstance()->getValue(
                'SELECT id_pattern FROM `' . _DB_PREFIX_ . 'josracookies_pattern` WHERE pattern = "' . pSQL($d[3]) . '"'
            );
            if ($exists) {
                continue;
            }
            Db::getInstance()->insert('josracookies_pattern', [
                'name' => pSQL($d[0]),
                'category' => pSQL($d[1]),
                'match_type' => pSQL($d[2]),
                'pattern' => pSQL($d[3]),
                'target' => pSQL($d[4]),
                'active' => 1,
                'is_default' => 1,
                'date_add' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /* ---------------------------------------------------------------
     * Actualizaciones (servidor de josra)
     * --------------------------------------------------------------- */

    public function getUpdater()
    {
        return new JosracookiesUpdater($this);
    }

    /** Aviso periódico al servidor de actualizaciones (solo en el back-office) */
    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
        $this->fixLegacyHookOnce();
    }

    /** PS 8.1+: la versión nueva aparece en Gestor de módulos > Actualizaciones */
    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /**
     * Sube la posición del hook para que nuestro módulo se ejecute lo antes posible
     * respecto a los demás módulos enganchados al mismo hook.
     */
    public function prioritizeHook($hookName)
    {
        $idHook = Hook::getIdByName($hookName);
        if (!$idHook) {
            return;
        }
        Db::getInstance()->update(
            'hook_module',
            ['position' => 0],
            'id_hook = ' . (int) $idHook . ' AND id_module = ' . (int) $this->id
        );
    }

    /**
     * Las instalaciones que vienen de 1.0.x quedaron colgadas del hook "header",
     * que es el nombre antiguo de "displayHeader". PrestaShop las sigue
     * ejecutando, pero deja un aviso de obsoleto en el registro de errores en
     * cada visita a la tienda y, si también está registrado "displayHeader",
     * ejecuta el módulo dos veces. Esto pasa el registro al hook bueno.
     *
     * @return bool
     */
    public function migrateLegacyHeaderHook()
    {
        if (!$this->id) {
            return true;
        }

        $db = Db::getInstance();

        // El id se busca directamente en la tabla de hooks y no con
        // Hook::getIdByName('header'): cuando existen a la vez la fila antigua
        // "header" y el alias de "displayHeader", ese método puede devolver el id
        // de displayHeader y se borraría el registro bueno.
        $idLegacy = (int) $db->getValue(
            'SELECT `id_hook` FROM `' . _DB_PREFIX_ . 'hook` WHERE LOWER(`name`) = \'header\''
        );
        if (!$idLegacy) {
            return true;
        }

        $legacyRows = (int) $db->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'hook_module`
                WHERE `id_hook` = ' . $idLegacy . ' AND `id_module` = ' . (int) $this->id
        );
        if (!$legacyRows) {
            return true;
        }

        // Primero el hook correcto, para que el módulo no se quede sin ninguno
        $idGood = (int) $db->getValue(
            'SELECT `id_hook` FROM `' . _DB_PREFIX_ . 'hook` WHERE LOWER(`name`) = \'displayheader\''
        );
        $goodRows = $idGood ? (int) $db->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'hook_module`
                WHERE `id_hook` = ' . $idGood . ' AND `id_module` = ' . (int) $this->id
        ) : 0;
        if (!$goodRows && !$this->registerHook('displayHeader')) {
            return false;
        }

        $this->unregisterHook($idLegacy);
        // Por si la versión de PrestaShop dejó alguna fila atrás
        $db->delete('hook_module', '`id_hook` = ' . $idLegacy . ' AND `id_module` = ' . (int) $this->id);
        $db->delete('hook_module_exceptions', '`id_hook` = ' . $idLegacy . ' AND `id_module` = ' . (int) $this->id);

        $this->prioritizeHook('displayHeader');

        return true;
    }

    /**
     * Repara el registro del hook una sola vez, para las actualizaciones subidas
     * por FTP sin pasar por el gestor de módulos. Nunca lanza errores.
     */
    protected function fixLegacyHookOnce()
    {
        if ((int) Configuration::getGlobalValue('JOSRACOOKIES_HOOKFIX') === 1) {
            return;
        }

        try {
            if ($this->migrateLegacyHeaderHook()) {
                Configuration::updateGlobalValue('JOSRACOOKIES_HOOKFIX', 1);
            }
        } catch (Exception $e) {
            // El back-office nunca debe fallar por esto
        } catch (Throwable $e) {
        }
    }

    /* ---------------------------------------------------------------
     * Hooks front
     * --------------------------------------------------------------- */

    /**
     * Neutraliza scripts/iframes que coincidan con el catálogo de patrones,
     * directamente sobre el HTML final antes de enviarlo al navegador.
     * Esto es lo que garantiza el bloqueo REAL (no llegan a ejecutarse).
     */
    public function hookActionOutputHTMLBefore($params)
    {
        if (!isset($params['html'])) {
            return;
        }

        $html = $params['html'];
        $patterns = $this->getActivePatterns();

        if (empty($patterns)) {
            return;
        }

        // Neutralizar <script ...>...</script> (evitando tocar los del propio módulo).
        // Se recorre el HTML a mano en lugar de con una expresión regular: en páginas muy grandes
        // (p. ej. clientes con miles de direcciones en el JSON de PrestaShop) la regex agotaba el
        // límite de PCRE, devolvía null y la página salía EN BLANCO.
        $html = $this->processScripts($html, $patterns);

        // Neutralizar <iframe src="...">
        $iframes = preg_replace_callback(
            '/<iframe\b([^>]*)\ssrc=["\']([^"\']+)["\']([^>]*)>/i',
            function ($m) use ($patterns) {
                return $this->neutralizeIframeTag($m[0], $m[2], $patterns);
            },
            $html
        );
        if (is_string($iframes)) {
            $html = $iframes;
        }

        $params['html'] = $html;

        // Compatibilidad con implementaciones que devuelven el string
        return $html;
    }

    /** Recorre las etiquetas <script> del HTML sin expresiones regulares sobre el contenido */
    private function processScripts($html, $patterns)
    {
        $out = '';
        $pos = 0;
        $len = strlen($html);
        while ($pos < $len) {
            $start = stripos($html, '<script', $pos);
            if ($start === false) {
                break;
            }
            $next = isset($html[$start + 7]) ? $html[$start + 7] : '';
            if ($next !== '>' && !ctype_space($next)) { // <scripts>, <script-x>... no son etiquetas script
                $out .= substr($html, $pos, $start + 7 - $pos);
                $pos = $start + 7;
                continue;
            }
            $openEnd = strpos($html, '>', $start);
            if ($openEnd === false) {
                break;
            }
            $close = stripos($html, '</script', $openEnd);
            if ($close === false) {
                break;
            }
            $closeEnd = strpos($html, '>', $close);
            if ($closeEnd === false) {
                break;
            }
            $attrs = substr($html, $start + 7, $openEnd - $start - 7);
            $content = substr($html, $openEnd + 1, $close - $openEnd - 1);
            $fullTag = substr($html, $start, $closeEnd + 1 - $start);
            $out .= substr($html, $pos, $start - $pos);
            $out .= stripos($attrs, 'josracookies-core') !== false ? $fullTag : $this->neutralizeScriptTag($fullTag, $attrs, $content, $patterns);
            $pos = $closeEnd + 1;
        }

        return $out . substr($html, $pos);
    }

    private function neutralizeScriptTag($fullTag, $attrs, $content, $patterns)
    {
        // Solo se tocan scripts ejecutables: JSON-LD (datos estructurados para Google),
        // plantillas y otros tipos de datos se dejan como están aunque contengan un patrón.
        $type = '';
        if (preg_match('/\stype=["\']([^"\']*)["\']/i', $attrs, $tm)) {
            $type = Tools::strtolower(trim($tm[1]));
        }
        if ($type !== '' && $type !== 'module' && strpos($type, 'javascript') === false && strpos($type, 'ecmascript') === false) {
            return $fullTag;
        }

        $srcMatch = null;
        if (preg_match('/\ssrc=["\']([^"\']+)["\']/i', $attrs, $sm)) {
            $srcMatch = $sm[1];
        }

        $category = $this->matchCategory($srcMatch, $content, $patterns, 'script');

        if (!$category || $category === 'necessary') {
            return $fullTag;
        }

        // ya viene neutralizado manualmente (type=text/plain con data-jc-category)
        if (stripos($attrs, 'data-jc-category') !== false) {
            return $fullTag;
        }

        // Modo auditoría: no se bloquea nada todavía, solo se deja constancia
        // en el propio código fuente de qué se habría bloqueado, para poder
        // revisarlo con Ctrl+U sin arriesgarse a romper nada en producción.
        if ((int) Configuration::get('JOSRACOOKIES_AUDIT_MODE')) {
            return '<!-- josracookies [modo auditoría]: este script SE BLOQUEARÍA (categoría: ' . $category . ') si el modo auditoría estuviera desactivado -->' . $fullTag;
        }

        $newAttrs = preg_replace('/\stype=["\'][^"\']*["\']/i', '', $attrs);
        $srcAttr = '';
        if ($srcMatch !== null) {
            $newAttrs = preg_replace('/\ssrc=["\'][^"\']*["\']/i', '', $newAttrs);
            $srcAttr = ' data-jc-src="' . $srcMatch . '"';
        }

        // Los scripts de tipo "module" se reactivan con su tipo original
        $typeAttr = $type === 'module' ? ' data-jc-type="module"' : '';

        return '<script type="text/plain" data-jc-category="' . $category . '"' . $srcAttr . $typeAttr . $newAttrs . '>' . $content . '</script>';
    }

    private function neutralizeIframeTag($fullTag, $src, $patterns)
    {
        $category = $this->matchCategory($src, '', $patterns, 'iframe');

        if (!$category || $category === 'necessary') {
            return $fullTag;
        }

        if (stripos($fullTag, 'data-jc-category') !== false) {
            return $fullTag;
        }

        if ((int) Configuration::get('JOSRACOOKIES_AUDIT_MODE')) {
            return '<!-- josracookies [modo auditoría]: este iframe SE BLOQUEARÍA (categoría: ' . $category . ') si el modo auditoría estuviera desactivado -->' . $fullTag;
        }

        $newTag = preg_replace('/\ssrc=["\'][^"\']+["\']/i', '', $fullTag);
        $newTag = str_replace('<iframe', '<iframe data-jc-category="' . $category . '" data-jc-src="' . $src . '" src="about:blank"', $newTag);

        return $newTag;
    }

    private function matchCategory($src, $content, $patterns, $target)
    {
        foreach ($patterns as $p) {
            if ($p['target'] !== $target) {
                continue;
            }
            $needle = $p['pattern'];
            $found = false;

            if (in_array($p['match_type'], ['src', 'both']) && $src && stripos($src, $needle) !== false) {
                $found = true;
            }
            if (!$found && in_array($p['match_type'], ['inline', 'both']) && $content && stripos($content, $needle) !== false) {
                $found = true;
            }

            if ($found) {
                return $p['category'];
            }
        }

        return null;
    }

    private function getActivePatterns()
    {
        if ($this->activePatterns === null) {
            $rows = Db::getInstance()->executeS(
                'SELECT * FROM `' . _DB_PREFIX_ . 'josracookies_pattern` WHERE active = 1'
            );
            $this->activePatterns = $rows ?: [];
        }

        return $this->activePatterns;
    }

    /** Nombre antiguo del hook: red de seguridad para instalaciones 1.0.x que
     *  todavía no hayan pasado por la migración de la 1.2.1. */
    public function hookHeader($params)
    {
        return $this->hookDisplayHeader($params);
    }

    public function hookDisplayHeader($params)
    {
        $this->context->controller->registerStylesheet(
            'josracookies-css',
            'modules/' . $this->name . '/views/css/front.css',
            ['media' => 'all', 'priority' => 1]
        );

        $patterns = $this->getActivePatterns();
        $patternsJson = json_encode(array_map(function ($p) {
            return [
                'category' => $p['category'],
                'match_type' => $p['match_type'],
                'pattern' => $p['pattern'],
                'target' => $p['target'],
            ];
        }, $patterns), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        // GUARDIÁN: se ejecuta ANTES que cualquier otro script de la página.
        // Da igual de dónde venga el tracker (tema, módulo, código pegado a mano,
        // inyectado por JS, etc.): en cuanto intente crear un <script>/<iframe>,
        // hacer un fetch/XHR, mandar un sendBeacon o cargar un píxel <img>,
        // pasa por aquí primero y se bloquea si la categoría no tiene consentimiento.
        $guardSnippet = "
<script class=\"josracookies-core\">
(function(){
var JC_PATTERNS = " . $patternsJson . ";
function jcGetConsent(){
  var m = document.cookie.match(/(^| )josracookies_consent=([^;]+)/);
  if(!m) return null;
  try {
    var c = JSON.parse(decodeURIComponent(m[2]));
    // Si la tienda ha subido la 'versión de política', cualquier consentimiento
    // guardado con una versión distinta se considera caducado y hay que
    // volver a preguntar (por ejemplo, tras añadir un tracker nuevo importante).
    var currentVersion = window.josracookiesPolicyVersion || 1;
    if (c && c.v !== currentVersion) return null;
    return c;
  } catch(e){ return null; }
}
function jcCategoryFor(url, target){
  if(!url) return null;
  for(var i=0;i<JC_PATTERNS.length;i++){
    var p = JC_PATTERNS[i];
    if(p.target !== target) continue;
    if((p.match_type==='src'||p.match_type==='both') && url.indexOf(p.pattern)!==-1) return p.category;
  }
  return null;
}
function jcAllowed(cat){
  if(!cat || cat === 'necessary') return true;
  if(window.josracookiesAuditMode){
    var c2 = jcGetConsent();
    if(!c2 || !c2[cat]){
      console.warn('[JosraCookies · modo auditoría] se habría bloqueado una llamada de la categoría ' + cat + ' (no está bloqueando de verdad porque el modo auditoría está activo)');
    }
    return true;
  }
  var c = jcGetConsent();
  return !!(c && c[cat]);
}
window.__jcAllowed = jcAllowed;
window.__jcCategoryFor = jcCategoryFor;
window.__jcGetConsent = jcGetConsent;

// 1) document.createElement -> vigila cualquier <script>/<iframe> creado por JS
var jcOrigCreateElement = document.createElement;
document.createElement = function(tagName){
  var el = jcOrigCreateElement.apply(document, arguments);
  var tag = String(tagName).toLowerCase();
  if(tag === 'script' || tag === 'iframe'){
    jcGuardElement(el, tag);
  }
  return el;
};

function jcGuardElement(el, tag){
  var target = tag;
  var origSetAttribute = el.setAttribute.bind(el);
  el.setAttribute = function(name, value){
    if(String(name).toLowerCase() === 'src'){
      var cat = jcCategoryFor(value, target);
      if(cat && !jcAllowed(cat)){
        origSetAttribute('data-jc-blocked-src', value);
        origSetAttribute('data-jc-category', cat);
        return;
      }
    }
    return origSetAttribute(name, value);
  };
  try {
    Object.defineProperty(el, 'src', {
      configurable: true,
      get: function(){ return el.getAttribute('src') || ''; },
      set: function(value){
        var cat = jcCategoryFor(value, target);
        if(cat && !jcAllowed(cat)){
          origSetAttribute('data-jc-blocked-src', value);
          origSetAttribute('data-jc-category', cat);
          return;
        }
        origSetAttribute('src', value);
      }
    });
  } catch(e){}
}

// 2) fetch -> bloquea llamadas directas a endpoints de analítica/marketing
if(window.fetch){
  var jcOrigFetch = window.fetch;
  window.fetch = function(input, init){
    var url = typeof input === 'string' ? input : (input && input.url) || '';
    var cat = jcCategoryFor(url, 'script');
    if(cat && !jcAllowed(cat)){
      return Promise.resolve(new Response(null, {status:204}));
    }
    return jcOrigFetch.apply(this, arguments);
  };
}

// 3) XMLHttpRequest -> igual que fetch pero para XHR clásico
var jcOrigOpen = XMLHttpRequest.prototype.open;
XMLHttpRequest.prototype.open = function(method, url){
  var cat = jcCategoryFor(url, 'script');
  this.__jcBlocked = !!(cat && !jcAllowed(cat));
  return jcOrigOpen.apply(this, arguments);
};
var jcOrigSend = XMLHttpRequest.prototype.send;
XMLHttpRequest.prototype.send = function(){
  if(this.__jcBlocked) return;
  return jcOrigSend.apply(this, arguments);
};

// 4) sendBeacon -> usado por muchos trackers para el 'último' envío
if(navigator.sendBeacon){
  var jcOrigBeacon = navigator.sendBeacon.bind(navigator);
  navigator.sendBeacon = function(url, data){
    var cat = jcCategoryFor(url, 'script');
    if(cat && !jcAllowed(cat)) return true;
    return jcOrigBeacon(url, data);
  };
}

// 5) Image() -> píxeles de seguimiento (Facebook, Google Ads conversion, etc.)
var JcOrigImage = window.Image;
window.Image = function(w, h){
  var img = arguments.length > 1 ? new JcOrigImage(w, h) : (arguments.length ? new JcOrigImage(w) : new JcOrigImage());
  var desc = Object.getOwnPropertyDescriptor(HTMLImageElement.prototype, 'src');
  Object.defineProperty(img, 'src', {
    configurable: true,
    get: function(){ return desc.get.call(img); },
    set: function(value){
      var cat = jcCategoryFor(value, 'script');
      if(cat && !jcAllowed(cat)) return;
      desc.set.call(img, value);
    }
  });
  return img;
};
// Para que new Image() instanceof Image siga funcionando en los scripts de la tienda
window.Image.prototype = JcOrigImage.prototype;
})();
</script>";

        // Consent Mode v2: por defecto denegado, se actualiza al consentir (siempre "necesario")
        $consentModeSnippet = '';
        if (Configuration::get('JOSRACOOKIES_CONSENT_MODE_V2')) {
            $consentModeSnippet = "
<script class=\"josracookies-core\">
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
(function(){
  // Si el visitante ya decidió, se envía su decisión desde el principio, antes de que
  // carguen las etiquetas de Google (así la primera página vista ya cuenta bien).
  var c = window.__jcGetConsent ? window.__jcGetConsent() : null;
  var a = c && c.analytics ? 'granted' : 'denied';
  var m = c && c.marketing ? 'granted' : 'denied';
  var p = c && c.preferences ? 'granted' : 'denied';
  gtag('consent', 'default', {
    'ad_storage': m,
    'ad_user_data': m,
    'ad_personalization': m,
    'analytics_storage': a,
    'functionality_storage': 'granted',
    'personalization_storage': p,
    'security_storage': 'granted',
    'wait_for_update': 500
  });
  gtag('set', 'ads_data_redaction', m === 'denied');
})();
</script>";
        }

        $floatingEnabled = (int) Configuration::get('JOSRACOOKIES_FLOATING_ENABLED') ? 'true' : 'false';
        $floatingSnippet = "
<script class=\"josracookies-core\">window.josracookiesFloatingEnabled = " . $floatingEnabled . ";</script>";

        $idLang = (int) $this->context->language->id;
        $consentDays = (int) Configuration::get('JOSRACOOKIES_CONSENT_DAYS') ?: 365;
        $policyVersion = (int) Configuration::get('JOSRACOOKIES_POLICY_VERSION') ?: 1;
        $auditMode = (int) Configuration::get('JOSRACOOKIES_AUDIT_MODE') ? 'true' : 'false';
        $extraSettingsSnippet = "
<script class=\"josracookies-core\">
window.josracookiesConsentDays = " . $consentDays . ";
window.josracookiesPolicyVersion = " . $policyVersion . ";
window.josracookiesAuditMode = " . $auditMode . ";
</script>";

        Media::addJsDef([
            'josracookiesAjaxUrl' => $this->context->link->getModuleLink($this->name, 'consent', [], true),
            'josracookiesTexts' => [
                'title' => Configuration::get('JOSRACOOKIES_TITLE', $idLang),
                'text' => Configuration::get('JOSRACOOKIES_TEXT', $idLang),
                'policyUrl' => Configuration::get('JOSRACOOKIES_POLICY_URL'),
            ],
            'josracookiesColors' => [
                'bg' => Configuration::get('JOSRACOOKIES_COLOR_BG'),
                'btn' => Configuration::get('JOSRACOOKIES_COLOR_BTN'),
                'text' => Configuration::get('JOSRACOOKIES_COLOR_TEXT'),
            ],
            'josracookiesFloatingEnabled' => (bool) Configuration::get('JOSRACOOKIES_FLOATING_ENABLED'),
            'josracookiesCategoryLabels' => self::CATEGORY_LABELS,
        ]);

        $this->context->controller->registerJavascript(
            'josracookies-front',
            'modules/' . $this->name . '/views/js/front.js',
            ['position' => 'head', 'priority' => 1, 'attributes' => 'class="josracookies-core"']
        );

        return $extraSettingsSnippet . $guardSnippet . $consentModeSnippet . $floatingSnippet;
    }

    public function hookDisplayBeforeBodyClosingTag($params)
    {
        $this->context->smarty->assign([
            'colorBg' => Configuration::get('JOSRACOOKIES_COLOR_BG'),
            'colorBtn' => Configuration::get('JOSRACOOKIES_COLOR_BTN'),
            'colorText' => Configuration::get('JOSRACOOKIES_COLOR_TEXT'),
            'floatingPosition' => Configuration::get('JOSRACOOKIES_FLOATING_POSITION'),
            'bannerStyle' => Configuration::get('JOSRACOOKIES_BANNER_STYLE'),
        ]);

        return $this->fetch('module:josracookies/views/templates/hook/banner.tpl');
    }

    /* ---------------------------------------------------------------
     * Configuración (getContent) - SIN tab en el sidebar, todo aquí
     * --------------------------------------------------------------- */

    /**
     * index.php del back-office con ruta desde la raíz. En PS 8/9 la configuración se abre por la ruta
     * Symfony (.../improve/modules/manage/action/configure/josracookies), así que una dirección relativa
     * "index.php?controller=..." acaba en .../configure/index.php y da error al guardar.
     */
    protected function adminIndexUrl()
    {
        return __PS_BASE_URI__ . basename(_PS_ADMIN_DIR_) . '/index.php';
    }

    /** Dirección de la configuración del módulo (sin token) */
    protected function adminModuleUrl()
    {
        return $this->adminIndexUrl() . '?controller=AdminModules&configure=' . $this->name;
    }

    public function getContent()
    {
        // Exportación CSV de consentimientos: se genera el fichero y se corta aquí.
        if (Tools::isSubmit('exportJosracookiesLogs')) {
            $this->exportConsentLogsCsv();
        }

        // Exportación del catálogo de patrones en JSON.
        if (Tools::isSubmit('exportJosracookiesPatterns')) {
            $this->exportPatternsJson();
        }

        $updater = $this->getUpdater();
        $output = $updater->processRequest();

        if (Tools::isSubmit('submitJosracookiesConfig')) {
            $titles = [];
            $texts = [];
            foreach (Language::getLanguages(false) as $lang) {
                $idLang = (int) $lang['id_lang'];
                $titles[$idLang] = (string) Tools::getValue('JOSRACOOKIES_TITLE_' . $idLang);
                $texts[$idLang] = (string) Tools::getValue('JOSRACOOKIES_TEXT_' . $idLang);
            }
            Configuration::updateValue('JOSRACOOKIES_TITLE', $titles);
            Configuration::updateValue('JOSRACOOKIES_TEXT', $texts);
            Configuration::updateValue('JOSRACOOKIES_COLOR_BG', $this->colorValue('JOSRACOOKIES_COLOR_BG', '#1c1c1c'));
            Configuration::updateValue('JOSRACOOKIES_COLOR_BTN', $this->colorValue('JOSRACOOKIES_COLOR_BTN', '#2ecc71'));
            Configuration::updateValue('JOSRACOOKIES_COLOR_TEXT', $this->colorValue('JOSRACOOKIES_COLOR_TEXT', '#ffffff'));
            $policyUrl = trim((string) Tools::getValue('JOSRACOOKIES_POLICY_URL'));
            if ($policyUrl !== '' && !preg_match('#^(https?://|/)#i', $policyUrl)) {
                $output .= $this->displayWarning($this->l('La URL de la política debe empezar por https://, http:// o /. No se ha cambiado.'));
                $policyUrl = (string) Configuration::get('JOSRACOOKIES_POLICY_URL');
            }
            Configuration::updateValue('JOSRACOOKIES_POLICY_URL', $policyUrl);
            Configuration::updateValue('JOSRACOOKIES_CONSENT_MODE_V2', (int) Tools::getValue('JOSRACOOKIES_CONSENT_MODE_V2'));
            Configuration::updateValue('JOSRACOOKIES_LOG_RETENTION_DAYS', max(30, (int) Tools::getValue('JOSRACOOKIES_LOG_RETENTION_DAYS', 395)));
            Configuration::updateValue('JOSRACOOKIES_FLOATING_ENABLED', (int) Tools::getValue('JOSRACOOKIES_FLOATING_ENABLED'));
            Configuration::updateValue('JOSRACOOKIES_FLOATING_POSITION', Tools::getValue('JOSRACOOKIES_FLOATING_POSITION') === 'right' ? 'right' : 'left');
            Configuration::updateValue('JOSRACOOKIES_CONSENT_DAYS', max(1, (int) Tools::getValue('JOSRACOOKIES_CONSENT_DAYS', 365)));
            Configuration::updateValue('JOSRACOOKIES_AUDIT_MODE', (int) Tools::getValue('JOSRACOOKIES_AUDIT_MODE'));
            Configuration::updateValue('JOSRACOOKIES_BANNER_STYLE', Tools::getValue('JOSRACOOKIES_BANNER_STYLE') === 'corner' ? 'corner' : 'bar');
            $output .= $this->displayConfirmation($this->l('Configuración guardada.'));
        }

        if (Tools::isSubmit('submitJosracookiesBumpVersion')) {
            $newVersion = (int) Configuration::get('JOSRACOOKIES_POLICY_VERSION') + 1;
            Configuration::updateValue('JOSRACOOKIES_POLICY_VERSION', $newVersion);
            $output .= $this->displayConfirmation($this->l('Versión de política actualizada a ') . $newVersion . $this->l('. A partir de ahora, todos los visitantes volverán a ver el banner de cookies, aunque ya hubieran decidido antes.'));
        }

        if (Tools::isSubmit('submitJosracookiesPattern')) {
            $error = $this->savePatternFromRequest();
            $output .= $error === true
                ? $this->displayConfirmation($this->l('Patrón guardado.'))
                : $this->displayError($error);
        }

        if (Tools::isSubmit('deletePattern')) {
            $idPattern = (int) Tools::getValue('id_pattern');
            Db::getInstance()->delete('josracookies_pattern', 'id_pattern = ' . $idPattern);
            $output .= $this->displayConfirmation($this->l('Patrón eliminado.'));
        }

        if (Tools::isSubmit('submitJosracookiesImportPatterns') && isset($_FILES['patterns_file']) && $_FILES['patterns_file']['error'] === UPLOAD_ERR_OK) {
            $imported = $this->importPatternsJson($_FILES['patterns_file']['tmp_name']);
            if ($imported === false) {
                $output .= $this->displayError($this->l('El archivo no es un catálogo válido de JosraCookies.'));
            } else {
                $output .= $this->displayConfirmation($imported . $this->l(' patrones importados (los ya existentes con el mismo patrón se han actualizado).'));
            }
        }

        $forms = $this->renderConfigForm() . $this->renderPatternsList() . $this->renderConsentStats();
        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available'])
            ? $output . $panel . $forms
            : $output . $forms . $panel;
    }

    /** Color #rrggbb del formulario, o el valor por defecto si no es válido */
    private function colorValue($key, $default)
    {
        $value = trim((string) Tools::getValue($key));

        return preg_match('/^#[0-9a-f]{6}$/i', $value) ? Tools::strtolower($value) : $default;
    }

    private function exportPatternsJson()
    {
        $rows = Db::getInstance()->executeS(
            'SELECT name, category, match_type, pattern, target, active FROM `' . _DB_PREFIX_ . 'josracookies_pattern` ORDER BY category, name'
        );

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="josracookies_catalogo_' . date('Y-m-d_His') . '.json"');
        echo json_encode(['patterns' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function importPatternsJson($tmpFilePath)
    {
        $content = file_get_contents($tmpFilePath);
        $data = json_decode($content, true);

        if (!is_array($data) || !isset($data['patterns']) || !is_array($data['patterns'])) {
            return false;
        }

        $count = 0;
        foreach ($data['patterns'] as $p) {
            if (!is_array($p) || empty($p['pattern']) || empty($p['category']) || empty($p['match_type']) || empty($p['target'])) {
                continue;
            }
            if (!in_array($p['category'], self::CATEGORIES, true)) {
                continue;
            }
            if (!in_array($p['match_type'], ['src', 'inline', 'both'], true)) {
                continue;
            }
            if (!in_array($p['target'], ['script', 'iframe'], true)) {
                continue;
            }

            $existingId = (int) Db::getInstance()->getValue(
                'SELECT id_pattern FROM `' . _DB_PREFIX_ . 'josracookies_pattern` WHERE pattern = "' . pSQL($p['pattern']) . '"'
            );

            $row = [
                'name' => pSQL(Tools::substr(isset($p['name']) && $p['name'] !== '' ? (string) $p['name'] : (string) $p['pattern'], 0, 100)),
                'category' => pSQL($p['category']),
                'match_type' => pSQL($p['match_type']),
                'pattern' => pSQL(Tools::substr((string) $p['pattern'], 0, 255)),
                'target' => pSQL($p['target']),
                'active' => !empty($p['active']) ? 1 : 0,
            ];

            if ($existingId) {
                Db::getInstance()->update('josracookies_pattern', $row, 'id_pattern = ' . $existingId);
            } else {
                $row['is_default'] = 0;
                $row['date_add'] = date('Y-m-d H:i:s');
                Db::getInstance()->insert('josracookies_pattern', $row);
            }
            $count++;
        }

        return $count;
    }

    /** @return true|string true o el motivo por el que no se guarda */
    private function savePatternFromRequest()
    {
        $name = trim((string) Tools::getValue('name'));
        $pattern = trim((string) Tools::getValue('pattern'));
        $category = (string) Tools::getValue('category');
        $matchType = (string) Tools::getValue('match_type');
        $target = (string) Tools::getValue('target');

        if ($pattern === '' || Tools::strlen($pattern) < 3) {
            return $this->l('El patrón debe tener al menos 3 caracteres (un texto tan corto bloquearía casi todo).');
        }
        if (!in_array($category, self::CATEGORIES, true)
            || !in_array($matchType, ['src', 'inline', 'both'], true)
            || !in_array($target, ['script', 'iframe'], true)) {
            return $this->l('Categoría, búsqueda o tipo no válidos.');
        }

        $data = [
            'name' => pSQL(Tools::substr($name !== '' ? $name : $pattern, 0, 100)),
            'category' => pSQL($category),
            'match_type' => pSQL($matchType),
            'pattern' => pSQL(Tools::substr($pattern, 0, 255)),
            'target' => pSQL($target),
            'active' => Tools::getValue('active') ? 1 : 0,
        ];

        $idPattern = (int) Tools::getValue('id_pattern');

        if ($idPattern) {
            Db::getInstance()->update('josracookies_pattern', $data, 'id_pattern = ' . $idPattern);
        } else {
            $data['is_default'] = 0;
            $data['date_add'] = date('Y-m-d H:i:s');
            Db::getInstance()->insert('josracookies_pattern', $data);
        }

        return true;
    }

    private function renderConfigForm()
    {
        $languages = Language::getLanguages(false);
        $titlesByLang = [];
        $textsByLang = [];
        foreach ($languages as $lang) {
            $idLang = (int) $lang['id_lang'];
            $titlesByLang[] = ['id_lang' => $idLang, 'name' => $lang['name'], 'value' => Configuration::get('JOSRACOOKIES_TITLE', $idLang)];
            $textsByLang[$idLang] = Configuration::get('JOSRACOOKIES_TEXT', $idLang);
        }
        foreach ($titlesByLang as &$row) {
            $row['text_value'] = $textsByLang[$row['id_lang']];
        }
        unset($row);

        $this->context->smarty->assign([
            'languages' => $titlesByLang,
            'colorBg' => Configuration::get('JOSRACOOKIES_COLOR_BG'),
            'colorBtn' => Configuration::get('JOSRACOOKIES_COLOR_BTN'),
            'colorText' => Configuration::get('JOSRACOOKIES_COLOR_TEXT'),
            'policyUrl' => Configuration::get('JOSRACOOKIES_POLICY_URL'),
            'consentModeV2' => Configuration::get('JOSRACOOKIES_CONSENT_MODE_V2'),
            'retentionDays' => Configuration::get('JOSRACOOKIES_LOG_RETENTION_DAYS'),
            'floatingEnabled' => Configuration::get('JOSRACOOKIES_FLOATING_ENABLED'),
            'floatingPosition' => Configuration::get('JOSRACOOKIES_FLOATING_POSITION'),
            'consentDays' => Configuration::get('JOSRACOOKIES_CONSENT_DAYS'),
            'policyVersion' => Configuration::get('JOSRACOOKIES_POLICY_VERSION'),
            'auditMode' => Configuration::get('JOSRACOOKIES_AUDIT_MODE'),
            'bannerStyle' => Configuration::get('JOSRACOOKIES_BANNER_STYLE'),
            'currentIndex' => $this->adminModuleUrl(),
            'adminIndex' => $this->adminIndexUrl(),
            'token' => Tools::getAdminTokenLite('AdminModules'),
        ]);

        return $this->fetch('module:josracookies/views/templates/admin/configure.tpl');
    }

    private function renderPatternsList()
    {
        $patterns = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'josracookies_pattern` ORDER BY category, name'
        );

        $this->context->smarty->assign([
            'patterns' => $patterns,
            'categories' => self::CATEGORIES,
            'categoryLabels' => self::CATEGORY_LABELS,
            'matchLabels' => self::MATCH_LABELS,
            'currentIndex' => $this->adminModuleUrl(),
            'token' => Tools::getAdminTokenLite('AdminModules'),
        ]);

        return $this->fetch('module:josracookies/views/templates/admin/patterns.tpl');
    }

    private function buildLogFilterWhere()
    {
        $where = [];

        $filterCategory = Tools::getValue('jc_filter_category');
        if (in_array($filterCategory, ['analytics', 'marketing', 'preferences'], true)) {
            $where[] = pSQL($filterCategory) . ' = 1';
        }

        $dateFrom = Tools::getValue('jc_date_from');
        if ($dateFrom && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = 'date_add >= "' . pSQL($dateFrom) . ' 00:00:00"';
        }

        $dateTo = Tools::getValue('jc_date_to');
        if ($dateTo && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = 'date_add <= "' . pSQL($dateTo) . ' 23:59:59"';
        }

        return $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    }

    private function renderConsentStats()
    {
        $perPage = 20;
        $page = max(1, (int) Tools::getValue('jc_page', 1));
        $offset = ($page - 1) * $perPage;

        $whereSql = $this->buildLogFilterWhere();

        $total = (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'josracookies_consent_log`');
        $totalFiltered = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'josracookies_consent_log` ' . $whereSql
        );
        $acceptedAnalytics = (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'josracookies_consent_log` WHERE analytics = 1');
        $acceptedMarketing = (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'josracookies_consent_log` WHERE marketing = 1');

        $logs = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'josracookies_consent_log` ' . $whereSql . '
             ORDER BY date_add DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset
        );

        $totalPages = max(1, (int) ceil($totalFiltered / $perPage));
        $baseUrl = $this->adminModuleUrl() . '&token=' . Tools::getAdminTokenLite('AdminModules');

        $this->context->smarty->assign([
            'adminIndex' => $this->adminIndexUrl(),
            'totalConsents' => $total,
            'totalFiltered' => $totalFiltered,
            'acceptedAnalytics' => $acceptedAnalytics,
            'acceptedMarketing' => $acceptedMarketing,
            'lastLogs' => $logs,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'baseUrl' => $baseUrl,
            'filterCategory' => Tools::getValue('jc_filter_category'),
            'dateFrom' => Tools::getValue('jc_date_from'),
            'dateTo' => Tools::getValue('jc_date_to'),
        ]);

        return $this->fetch('module:josracookies/views/templates/admin/stats.tpl');
    }

    private function exportConsentLogsCsv()
    {
        $whereSql = $this->buildLogFilterWhere();

        $rows = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'josracookies_consent_log` ' . $whereSql . ' ORDER BY date_add DESC'
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="josracookies_consentimientos_' . date('Y-m-d_His') . '.csv"');

        $out = fopen('php://output', 'w');
        // BOM para que Excel abra bien los acentos
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['Fecha', 'ID consentimiento', 'Analítica', 'Marketing', 'Preferencias', 'IP (hash)', 'User Agent', 'Página'], ';');

        foreach ((array) $rows as $row) {
            fputcsv($out, [
                $row['date_add'],
                $row['consent_id'],
                $row['analytics'] ? 'Sí' : 'No',
                $row['marketing'] ? 'Sí' : 'No',
                $row['preferences'] ? 'Sí' : 'No',
                $row['ip_hash'],
                $row['user_agent'],
                $row['page_url'],
            ], ';');
        }

        fclose($out);
        exit;
    }
}
