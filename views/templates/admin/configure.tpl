<div class="alert alert-warning">
    <strong>Aviso importante sobre el alcance de este módulo:</strong>
    JosraCookies bloquea de forma preventiva los scripts, iframes y llamadas de red que coincidan con el
    catálogo de patrones configurado más abajo, e incluye un catálogo con los rastreadores más comunes
    ya preparado. Aun así, ningún sistema automático puede garantizar al 100% la detección de absolutamente
    cualquier script de terceros, especialmente los que se añadan, modifiquen o camuflen después de la
    instalación (temas, otros módulos, código insertado manualmente, o cambios futuros en cómo un tercero
    carga su propio script). <strong>Es responsabilidad del titular de la tienda</strong> revisar periódicamente
    su web (auditorías de cookies) y mantener actualizado el catálogo de patrones con cualquier rastreador
    nuevo que detecte, así como consultar con un asesor legal/DPO para su caso concreto. El autor del módulo
    no garantiza el cumplimiento normativo automático ni se responsabiliza de sanciones derivadas de
    rastreadores no cubiertos por la configuración del catálogo.
</div>

<div class="panel">
    <h3><i class="icon icon-cogs"></i> Configuración del banner</h3>
    <form method="post" action="{$currentIndex}&token={$token}" enctype="multipart/form-data">

        <h4>Textos por idioma</h4>
        {foreach from=$languages item=lang}
        <div class="well" style="margin-bottom:10px">
            <strong>{$lang.name}</strong>
            <div class="form-group" style="margin-top:8px">
                <label>Título del banner</label>
                <input type="text" name="JOSRACOOKIES_TITLE_{$lang.id_lang}" class="form-control" value="{$lang.value|escape:'html':'UTF-8'}">
            </div>
            <div class="form-group">
                <label>Texto del banner</label>
                <textarea name="JOSRACOOKIES_TEXT_{$lang.id_lang}" class="form-control" rows="3">{$lang.text_value|escape:'html':'UTF-8'}</textarea>
            </div>
        </div>
        {/foreach}

        <div class="form-group">
            <label>URL de la política de cookies (opcional)</label>
            <input type="text" name="JOSRACOOKIES_POLICY_URL" class="form-control" value="{$policyUrl|escape:'html':'UTF-8'}" placeholder="https://tutienda.com/politica-cookies">
        </div>
        <div class="form-group">
            <label>Color de fondo</label>
            <input type="color" name="JOSRACOOKIES_COLOR_BG" value="{$colorBg}">
        </div>
        <div class="form-group">
            <label>Color de los botones</label>
            <input type="color" name="JOSRACOOKIES_COLOR_BTN" value="{$colorBtn}">
        </div>
        <div class="form-group">
            <label>Color del texto</label>
            <input type="color" name="JOSRACOOKIES_COLOR_TEXT" value="{$colorText}">
        </div>
        <div class="form-group">
            <label>Estilo del banner</label>
            <select name="JOSRACOOKIES_BANNER_STYLE" class="form-control" style="width:auto">
                <option value="bar" {if $bannerStyle=='bar'}selected{/if}>Barra fija abajo (ocupa todo el ancho)</option>
                <option value="corner" {if $bannerStyle=='corner'}selected{/if}>Caja en la esquina (menos invasivo)</option>
            </select>
        </div>
        <div class="form-group">
            <label>
                <input type="checkbox" name="JOSRACOOKIES_CONSENT_MODE_V2" value="1" {if $consentModeV2}checked{/if}>
                Activar Google Consent Mode v2 (recomendado si usas GA4/Google Ads)
            </label>
        </div>
        <hr>
        <div class="form-group">
            <label>
                <input type="checkbox" name="JOSRACOOKIES_FLOATING_ENABLED" value="1" {if $floatingEnabled}checked{/if}>
                Mostrar botón flotante para que el cliente pueda reabrir sus preferencias en cualquier momento
            </label>
        </div>
        <div class="form-group">
            <label>Posición del botón flotante</label>
            <select name="JOSRACOOKIES_FLOATING_POSITION" class="form-control" style="width:auto">
                <option value="left" {if $floatingPosition=='left'}selected{/if}>Izquierda</option>
                <option value="right" {if $floatingPosition=='right'}selected{/if}>Derecha</option>
            </select>
        </div>
        <hr>
        <div class="form-group">
            <label>Días que dura el consentimiento guardado</label>
            <input type="number" name="JOSRACOOKIES_CONSENT_DAYS" class="form-control" style="width:150px" value="{$consentDays}" min="1">
            <p class="help-block">Pasado este tiempo, al visitante le vuelve a salir el banner desde cero. En cualquier momento puede cambiar de opinión antes con el botón flotante 🍪, sin esperar a que caduque.</p>
        </div>
        <div class="form-group">
            <label>Días de retención del registro de consentimientos</label>
            <input type="number" name="JOSRACOOKIES_LOG_RETENTION_DAYS" class="form-control" style="width:150px" value="{$retentionDays}" min="30">
            <p class="help-block">Pasado este tiempo se borran automáticamente los registros antiguos (recomendado: 395 días / ~13 meses).</p>
        </div>
        <div class="form-group">
            <label>
                <input type="checkbox" name="JOSRACOOKIES_AUDIT_MODE" value="1" {if $auditMode}checked{/if}>
                Modo "solo auditar" (no bloquea nada todavía, solo deja constancia en el código fuente de lo que bloquearía)
            </label>
            <p class="help-block">Actívalo cuando instales el módulo en una tienda nueva para comprobar el catálogo de patrones sin riesgo de romper nada. Desactívalo cuando confirmes que todo está bien detectado.</p>
        </div>
        <button type="submit" name="submitJosracookiesConfig" class="btn btn-primary">
            <i class="icon icon-save"></i> Guardar configuración
        </button>
    </form>

    <hr>
    <h4>Versión de la política de cookies</h4>
    <p>Versión actual: <strong>{$policyVersion}</strong></p>
    <form method="post" action="{$currentIndex}&token={$token}" onsubmit="return confirm('Esto hará que TODOS los visitantes, aunque ya hubieran decidido antes, vuelvan a ver el banner de cookies. ¿Seguro?');">
        <button type="submit" name="submitJosracookiesBumpVersion" class="btn btn-default">
            <i class="icon icon-refresh"></i> Forzar nuevo consentimiento a todos los visitantes
        </button>
        <p class="help-block">Úsalo cuando añadas un tracker nuevo importante y quieras que todo el mundo vuelva a decidir, en lugar de esperar a que caduque el consentimiento guardado.</p>
    </form>

    <hr>
    <h4>Catálogo de patrones: exportar / importar</h4>
    <div style="display:flex;gap:20px;flex-wrap:wrap">
        <form method="post" action="{$currentIndex}&token={$token}">
            <button type="submit" name="exportJosracookiesPatterns" value="1" class="btn btn-default">
                <i class="icon icon-download"></i> Exportar catálogo (JSON)
            </button>
            <p class="help-block">Para llevarte el catálogo ya afinado a otra instalación del módulo.</p>
        </form>
        <form method="post" action="{$currentIndex}&token={$token}" enctype="multipart/form-data">
            <div class="form-group">
                <input type="file" name="patterns_file" accept="application/json">
            </div>
            <button type="submit" name="submitJosracookiesImportPatterns" class="btn btn-default">
                <i class="icon icon-upload"></i> Importar catálogo
            </button>
            <p class="help-block">Los patrones con el mismo texto se actualizan; el resto se añaden nuevos.</p>
        </form>
    </div>
</div>
