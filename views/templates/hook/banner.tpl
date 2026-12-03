<style>
{literal}
#josracookies-banner,#josracookies-banner *{font-size:14px!important;line-height:1.4!important;box-sizing:border-box!important;-webkit-text-size-adjust:100%!important;text-size-adjust:100%!important;margin:0;padding:0}
#josracookies-banner{display:none;position:fixed!important;left:0;right:0;bottom:0;z-index:999999;padding:16px 20px!important;max-height:85vh;overflow-y:auto;width:100%}
#josracookies-banner .jc-inner{max-width:1100px;margin:0 auto!important;display:flex;flex-wrap:wrap;align-items:center;gap:14px}
#josracookies-banner .jc-text strong,#josracookies-banner #josracookies-title{font-size:15px!important;font-weight:700!important;display:block;margin-bottom:4px!important}
#josracookies-banner .jc-actions{display:flex;gap:8px!important;flex-wrap:wrap}
#josracookies-banner button{padding:9px 14px!important;border-radius:4px!important;font-weight:600!important;white-space:nowrap}
@media (max-width:700px){
#josracookies-banner,#josracookies-banner *{font-size:13px!important}
#josracookies-banner .jc-text strong,#josracookies-banner #josracookies-title{font-size:14px!important}
#josracookies-banner .jc-inner{flex-direction:column;align-items:stretch}
#josracookies-banner .jc-actions button{flex:1;padding:10px 6px!important;font-size:12px!important}
}
#josracookies-banner.jc-style-corner{left:auto;right:18px;bottom:18px;max-width:380px;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.35)}
#josracookies-banner.jc-style-corner .jc-inner{flex-direction:column;align-items:stretch}
#josracookies-banner.jc-style-corner .jc-actions{flex-direction:column}
#josracookies-banner.jc-style-corner .jc-actions button{width:100%}
@media (max-width:700px){
#josracookies-banner.jc-style-corner{left:12px;right:12px;bottom:12px;max-width:none}
}
{/literal}
</style>
<div id="josracookies-banner" role="dialog" aria-live="polite" aria-labelledby="josracookies-title" aria-describedby="josracookies-text" class="jc-style-{$bannerStyle|default:'bar'|escape:'html':'UTF-8'}" style="--jc-bg: {$colorBg|default:'#1c1c1c'|escape:'html':'UTF-8'}; --jc-btn: {$colorBtn|default:'#2ecc71'|escape:'html':'UTF-8'}; --jc-text: {$colorText|default:'#ffffff'|escape:'html':'UTF-8'}; background: {$colorBg|default:'#1c1c1c'|escape:'html':'UTF-8'}; color: {$colorText|default:'#ffffff'|escape:'html':'UTF-8'};">
    <div class="jc-inner">
        <div class="jc-text">
            <strong id="josracookies-title"></strong><br>
            <span id="josracookies-text"></span>
            <span id="josracookies-policy-link"></span>
        </div>
        <div class="jc-actions">
            <button type="button" id="josracookies-reject-all">Rechazar todo</button>
            <button type="button" id="josracookies-configure">Configurar</button>
            <button type="button" id="josracookies-accept-all">Aceptar todo</button>
        </div>
    </div>

    <div id="josracookies-panel">
        <div class="jc-cat">
            <label>Necesarias (siempre activas)</label>
            <input type="checkbox" checked disabled>
        </div>
        <div class="jc-cat">
            <label for="jc-cat-analytics">Analítica</label>
            <input type="checkbox" id="jc-cat-analytics">
        </div>
        <div class="jc-cat">
            <label for="jc-cat-marketing">Marketing / Publicidad</label>
            <input type="checkbox" id="jc-cat-marketing">
        </div>
        <div class="jc-cat">
            <label for="jc-cat-preferences">Preferencias (mapas, vídeos...)</label>
            <input type="checkbox" id="jc-cat-preferences">
        </div>
        <button type="button" id="josracookies-save-prefs">Guardar preferencias</button>
    </div>
</div>

<button type="button" id="josracookies-reopen" class="jc-floating-btn jc-position-{$floatingPosition|default:'left'|escape:'html':'UTF-8'}"
    style="display:none" title="Preferencias de cookies" aria-label="Preferencias de cookies">🍪</button>

<script class="josracookies-core">
{literal}
document.addEventListener('DOMContentLoaded', function () {
    var t = window.josracookiesTexts || {};
    var titleEl = document.getElementById('josracookies-title');
    var textEl = document.getElementById('josracookies-text');
    var policyEl = document.getElementById('josracookies-policy-link');
    if (titleEl) titleEl.textContent = t.title || 'Uso de cookies';
    if (textEl) textEl.textContent = t.text || '';
    if (policyEl && t.policyUrl && /^(https?:\/\/|\/)/i.test(t.policyUrl)) {
        var a = document.createElement('a');
        a.href = t.policyUrl;
        a.textContent = 'Más información';
        policyEl.appendChild(document.createTextNode(' '));
        policyEl.appendChild(a);
    }
});
{/literal}
</script>
