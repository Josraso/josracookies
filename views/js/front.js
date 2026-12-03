/**
 * JosraCookies front.js
 * Gestiona el banner, guarda el consentimiento y reactiva
 * los scripts/iframes que fueron neutralizados en el servidor.
 */
(function () {
    'use strict';

    var COOKIE_NAME = 'josracookies_consent';

    function getConsentDays() {
        return window.josracookiesConsentDays || 365;
    }

    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return match ? decodeURIComponent(match[2]) : null;
    }

    function setCookie(name, value, days) {
        var d = new Date();
        d.setTime(d.getTime() + (days * 24 * 60 * 60 * 1000));
        document.cookie = name + '=' + encodeURIComponent(value) + ';expires=' + d.toUTCString() + ';path=/;SameSite=Lax';
    }

    function uuid() {
        return 'jc-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
    }

    function getConsent() {
        var raw = getCookie(COOKIE_NAME);
        if (!raw) {
            return null;
        }
        try {
            var c = JSON.parse(raw);
            // Si la tienda ha subido la versión de política, un consentimiento
            // guardado con una versión distinta ya no es válido: hay que
            // volver a preguntar.
            var currentVersion = window.josracookiesPolicyVersion || 1;
            if (c && c.v !== currentVersion) {
                return null;
            }
            return c;
        } catch (e) {
            return null;
        }
    }

    function saveConsent(categories) {
        var consent = {
            id: uuid(),
            v: window.josracookiesPolicyVersion || 1,
            necessary: true,
            analytics: !!categories.analytics,
            marketing: !!categories.marketing,
            preferences: !!categories.preferences,
            ts: Date.now()
        };
        setCookie(COOKIE_NAME, JSON.stringify(consent), getConsentDays());

        // Log de prueba en servidor (evidencia legal)
        var params = new URLSearchParams();
        params.append('action', 'log');
        params.append('consent_id', consent.id);
        params.append('analytics', consent.analytics ? 1 : 0);
        params.append('marketing', consent.marketing ? 1 : 0);
        params.append('preferences', consent.preferences ? 1 : 0);
        params.append('page_url', window.location.href);

        if (window.josracookiesAjaxUrl) {
            fetch(window.josracookiesAjaxUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params.toString()
            }).catch(function () {});
        }

        hideBanner();

        // Recargamos para que el guardián (que se ejecuta al principio del <head>)
        // vea el consentimiento ya guardado desde el primer instante. Esto es lo que
        // garantiza que funcione pase lo que pase cómo esté metido cada tracker
        // (tema, módulo, código a mano, inyectado por JS...): no hay que "reactivar"
        // nada a mano, simplemente en la recarga ya no se bloquea.
        window.location.reload();
    }

    function activateByConsent(consent) {
        // Scripts neutralizados
        document.querySelectorAll('script[data-jc-category]').forEach(function (node) {
            var cat = node.getAttribute('data-jc-category');
            if (cat !== 'necessary' && !consent[cat]) {
                return;
            }
            if (node.getAttribute('data-jc-activated') === '1') {
                return;
            }
            var s = document.createElement('script');
            var src = node.getAttribute('data-jc-src');
            if (src) {
                s.src = src;
            } else {
                s.textContent = node.textContent;
            }
            s.setAttribute('data-jc-activated', '1');
            node.setAttribute('data-jc-activated', '1');
            node.parentNode.insertBefore(s, node.nextSibling);
        });

        // Iframes neutralizados
        document.querySelectorAll('iframe[data-jc-category]').forEach(function (node) {
            var cat = node.getAttribute('data-jc-category');
            if (cat !== 'necessary' && !consent[cat]) {
                return;
            }
            var src = node.getAttribute('data-jc-src');
            if (src && node.getAttribute('src') !== src) {
                node.setAttribute('src', src);
            }
        });
    }

    function hideBanner() {
        var el = document.getElementById('josracookies-banner');
        if (el) {
            el.style.display = 'none';
        }
    }

    function showBanner() {
        var el = document.getElementById('josracookies-banner');
        if (el) {
            el.style.display = 'block';
        }
    }

    function showFloatingButton() {
        var el = document.getElementById('josracookies-reopen');
        if (el && window.josracookiesFloatingEnabled) {
            el.style.display = 'flex';
            el.style.alignItems = 'center';
            el.style.justifyContent = 'center';
        }
    }

    function hideFloatingButton() {
        var el = document.getElementById('josracookies-reopen');
        if (el) {
            el.style.display = 'none';
        }
    }

    function prefillPanel(consent) {
        var analytics = document.getElementById('jc-cat-analytics');
        var marketing = document.getElementById('jc-cat-marketing');
        var preferences = document.getElementById('jc-cat-preferences');
        if (consent) {
            if (analytics) analytics.checked = !!consent.analytics;
            if (marketing) marketing.checked = !!consent.marketing;
            if (preferences) preferences.checked = !!consent.preferences;
        }
    }

    function showPanel() {
        var el = document.getElementById('josracookies-panel');
        if (el) {
            el.style.display = 'block';
        }
    }

    function bindEvents() {
        var acceptAll = document.getElementById('josracookies-accept-all');
        var rejectAll = document.getElementById('josracookies-reject-all');
        var configureBtn = document.getElementById('josracookies-configure');
        var savePrefs = document.getElementById('josracookies-save-prefs');
        var reopenBtn = document.getElementById('josracookies-reopen');

        if (acceptAll) {
            acceptAll.addEventListener('click', function () {
                saveConsent({ analytics: true, marketing: true, preferences: true });
            });
        }
        if (rejectAll) {
            rejectAll.addEventListener('click', function () {
                saveConsent({ analytics: false, marketing: false, preferences: false });
            });
        }
        if (configureBtn) {
            configureBtn.addEventListener('click', function () {
                showPanel();
            });
        }
        if (savePrefs) {
            savePrefs.addEventListener('click', function () {
                var analytics = document.getElementById('jc-cat-analytics');
                var marketing = document.getElementById('jc-cat-marketing');
                var preferences = document.getElementById('jc-cat-preferences');
                saveConsent({
                    analytics: analytics ? analytics.checked : false,
                    marketing: marketing ? marketing.checked : false,
                    preferences: preferences ? preferences.checked : false
                });
            });
        }
        if (reopenBtn) {
            reopenBtn.addEventListener('click', function () {
                prefillPanel(getConsent());
                hideFloatingButton();
                showBanner();
                showPanel();
            });
        }
    }

    function removeDuplicateBanners() {
        // Si el módulo se ha quedado enganchado más de una vez al hook (típico
        // tras instalar/desinstalar varias veces sin limpiar bien), puede haber
        // dos banners en la página con los mismos IDs. Nos quedamos solo con el
        // último, para que siempre se lean las casillas del banner correcto.
        var banners = document.querySelectorAll('#josracookies-banner');
        if (banners.length > 1) {
            for (var i = 0; i < banners.length - 1; i++) {
                banners[i].parentNode.removeChild(banners[i]);
            }
        }
        var reopenButtons = document.querySelectorAll('#josracookies-reopen');
        if (reopenButtons.length > 1) {
            for (var j = 0; j < reopenButtons.length - 1; j++) {
                reopenButtons[j].parentNode.removeChild(reopenButtons[j]);
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        removeDuplicateBanners();
        var consent = getConsent();
        bindEvents();

        if (consent) {
            hideBanner();
            showFloatingButton();
            activateByConsent(consent);
            if (typeof window.gtag === 'function') {
                window.gtag('consent', 'update', {
                    'analytics_storage': consent.analytics ? 'granted' : 'denied',
                    'ad_storage': consent.marketing ? 'granted' : 'denied',
                    'ad_user_data': consent.marketing ? 'granted' : 'denied',
                    'ad_personalization': consent.marketing ? 'granted' : 'denied'
                });
            }
        } else {
            hideFloatingButton();
            showBanner();
        }
    });

    // API pública por si algún tema/módulo quiere reabrir el panel
    window.josracookies = {
        openPreferences: function () {
            prefillPanel(getConsent());
            hideFloatingButton();
            showBanner();
            showPanel();
        },
        getConsent: getConsent
    };
})();
