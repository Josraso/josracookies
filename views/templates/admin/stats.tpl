<div class="panel">
    <h3><i class="icon icon-bar-chart"></i> Registro de consentimientos (prueba legal)</h3>
    <p>
        Total histórico: <strong>{$totalConsents}</strong> &nbsp;|&nbsp;
        Aceptaron analítica (histórico): <strong>{$acceptedAnalytics}</strong> &nbsp;|&nbsp;
        Aceptaron marketing (histórico): <strong>{$acceptedMarketing}</strong>
    </p>

    <form method="get" action="{$adminIndex|escape:'html':'UTF-8'}" class="form-inline" style="margin-bottom:12px">
        <input type="hidden" name="controller" value="AdminModules">
        <input type="hidden" name="configure" value="josracookies">
        <input type="hidden" name="token" value="{$token}">
        <div class="form-group">
            <select name="jc_filter_category" class="form-control">
                <option value="">Todas las categorías</option>
                <option value="analytics" {if $filterCategory=='analytics'}selected{/if}>Solo analítica aceptada</option>
                <option value="marketing" {if $filterCategory=='marketing'}selected{/if}>Solo marketing aceptado</option>
                <option value="preferences" {if $filterCategory=='preferences'}selected{/if}>Solo preferencias aceptadas</option>
            </select>
        </div>
        <div class="form-group">
            <label>Desde</label>
            <input type="date" name="jc_date_from" class="form-control" value="{$dateFrom|escape:'html':'UTF-8'}">
        </div>
        <div class="form-group">
            <label>Hasta</label>
            <input type="date" name="jc_date_to" class="form-control" value="{$dateTo|escape:'html':'UTF-8'}">
        </div>
        <button type="submit" class="btn btn-default"><i class="icon icon-filter"></i> Filtrar</button>
        <button type="submit" name="exportJosracookiesLogs" value="1" class="btn btn-default">
            <i class="icon icon-download"></i> Exportar CSV
        </button>
    </form>

    <p>Mostrando {$lastLogs|@count} de {$totalFiltered} resultados (página {$currentPage} de {$totalPages})</p>

    <table class="table">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Analítica</th>
                <th>Marketing</th>
                <th>Preferencias</th>
                <th>IP (hash)</th>
                <th>Página</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$lastLogs item=log}
            <tr>
                <td>{$log.date_add}</td>
                <td>{if $log.analytics}Sí{else}No{/if}</td>
                <td>{if $log.marketing}Sí{else}No{/if}</td>
                <td>{if $log.preferences}Sí{else}No{/if}</td>
                <td><small>{$log.ip_hash|truncate:12:"..."}</small></td>
                <td><small>{$log.page_url|truncate:50:"..."}</small></td>
            </tr>
            {foreachelse}
            <tr><td colspan="6">No hay consentimientos que coincidan con el filtro.</td></tr>
            {/foreach}
        </tbody>
    </table>

    {if $totalPages > 1}
    <nav>
        <ul class="pagination">
            {if $currentPage > 1}
            <li><a href="{$baseUrl}&jc_page={$currentPage-1}&jc_filter_category={$filterCategory|escape:'html':'UTF-8'}&jc_date_from={$dateFrom|escape:'html':'UTF-8'}&jc_date_to={$dateTo|escape:'html':'UTF-8'}">&laquo; Anterior</a></li>
            {/if}
            <li class="active"><span>Página {$currentPage} / {$totalPages}</span></li>
            {if $currentPage < $totalPages}
            <li><a href="{$baseUrl}&jc_page={$currentPage+1}&jc_filter_category={$filterCategory|escape:'html':'UTF-8'}&jc_date_from={$dateFrom|escape:'html':'UTF-8'}&jc_date_to={$dateTo|escape:'html':'UTF-8'}">Siguiente &raquo;</a></li>
            {/if}
        </ul>
    </nav>
    {/if}
</div>
