<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class JosracookiesConsentModuleFrontController extends ModuleFrontController
{
    public $ajax = true;

    /** Solo responde JSON: no hace falta montar la página entera (más rápido en PrestaShop 8/9) */
    public function initContent()
    {
        $this->ajaxProcess();
    }

    public function displayAjax()
    {
        $this->ajaxProcess();
    }

    public function ajaxProcess()
    {
        header('Content-Type: application/json');

        if (Tools::getValue('action') === 'log'
            && isset($_SERVER['REQUEST_METHOD']) && Tools::strtoupper($_SERVER['REQUEST_METHOD']) === 'POST') {
            die(json_encode(['success' => $this->logConsent()]));
        }

        die(json_encode(['success' => false]));
    }

    /** Máximo de registros por visitante (IP) y hora: frena a quien llene la tabla a propósito */
    const MAX_PER_HOUR = 30;

    private function logConsent()
    {
        // El identificador lo genera front.js: jc-<marca de tiempo>-<aleatorio>
        $consentId = (string) Tools::getValue('consent_id');
        if (!preg_match('/^jc-[0-9a-z-]{1,60}$/i', $consentId)) {
            return false;
        }
        $analytics = Tools::getValue('analytics') ? 1 : 0;
        $marketing = Tools::getValue('marketing') ? 1 : 0;
        $preferences = Tools::getValue('preferences') ? 1 : 0;

        $ip = Tools::getRemoteAddr();
        $ipHash = hash('sha256', $ip . _COOKIE_KEY_);
        $userAgent = pSQL(Tools::substr(isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '', 0, 250));
        $pageUrl = pSQL(Tools::substr(strip_tags((string) Tools::getValue('page_url', '')), 0, 490));

        $recent = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'josracookies_consent_log`
             WHERE ip_hash = \'' . pSQL($ipHash) . '\' AND date_add > DATE_SUB(NOW(), INTERVAL 1 HOUR)'
        );
        if ($recent >= self::MAX_PER_HOUR) {
            return false;
        }

        Db::getInstance()->insert('josracookies_consent_log', [
            'consent_id' => pSQL($consentId),
            'necessary' => 1,
            'analytics' => $analytics,
            'marketing' => $marketing,
            'preferences' => $preferences,
            'ip_hash' => $ipHash,
            'user_agent' => $userAgent,
            'id_lang' => (int) $this->context->language->id,
            'page_url' => $pageUrl,
            'date_add' => date('Y-m-d H:i:s'),
        ]);

        // Limpieza automática: ~1 de cada 200 registros dispara un borrado de
        // entradas más antiguas que el periodo de retención configurado. Así
        // la tabla nunca crece sin límite y no depende de tener un cron activo.
        if (mt_rand(1, 200) === 1) {
            $retentionDays = (int) Configuration::get('JOSRACOOKIES_LOG_RETENTION_DAYS');
            if ($retentionDays > 0) {
                Db::getInstance()->execute(
                    'DELETE FROM `' . _DB_PREFIX_ . 'josracookies_consent_log`
                     WHERE date_add < DATE_SUB(NOW(), INTERVAL ' . $retentionDays . ' DAY)'
                );
            }
        }

        return true;
    }
}
