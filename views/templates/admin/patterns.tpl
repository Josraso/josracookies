<div class="panel">
    <h3><i class="icon icon-filter"></i> Catálogo de scripts / iframes a bloquear</h3>
    <p class="alert alert-info">
        Cualquier &lt;script&gt; o &lt;iframe&gt; cuya dirección (<code>src</code>) o, según se elija, su código contenga el texto indicado
        se bloqueará hasta que el usuario acepte esa categoría. Ya viene precargado con los trackers más comunes;
        añade aquí cualquier otro que detectes en una auditoría.
    </p>

    <table class="table">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Categoría</th>
                <th>Dónde busca</th>
                <th>Patrón</th>
                <th>Tipo</th>
                <th>Activo</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$patterns item=p}
            <tr>
                <td>{$p.name|escape:'html':'UTF-8'}</td>
                <td>{if isset($categoryLabels[$p.category])}{$categoryLabels[$p.category]|escape:'html':'UTF-8'}{else}{$p.category|escape:'html':'UTF-8'}{/if}</td>
                <td>{if isset($matchLabels[$p.match_type])}{$matchLabels[$p.match_type]|escape:'html':'UTF-8'}{else}{$p.match_type|escape:'html':'UTF-8'}{/if}</td>
                <td><code>{$p.pattern|escape:'html':'UTF-8'}</code></td>
                <td>{$p.target}</td>
                <td>{if $p.active}Sí{else}No{/if}</td>
                <td>
                    <a href="#" class="btn btn-default btn-xs jc-edit-pattern"
                        data-id="{$p.id_pattern}" data-name="{$p.name|escape:'html':'UTF-8'}"
                        data-category="{$p.category}" data-match="{$p.match_type}"
                        data-pattern="{$p.pattern|escape:'html':'UTF-8'}" data-target="{$p.target}"
                        data-active="{$p.active}">
                        <i class="icon icon-pencil"></i>
                    </a>
                    <form method="post" action="{$currentIndex}&token={$token}" style="display:inline">
                        <input type="hidden" name="id_pattern" value="{$p.id_pattern}">
                        <button type="submit" name="deletePattern" class="btn btn-danger btn-xs"
                            onclick="return confirm('¿Eliminar este patrón?');">
                            <i class="icon icon-trash"></i>
                        </button>
                    </form>
                </td>
            </tr>
            {foreachelse}
            <tr><td colspan="7">Sin patrones todavía.</td></tr>
            {/foreach}
        </tbody>
    </table>

    <h4 id="jc-form-title">Añadir nuevo patrón</h4>
    <form method="post" action="{$currentIndex}&token={$token}" class="form-inline">
        <input type="hidden" name="id_pattern" id="jc-id-pattern" value="0">
        <div class="form-group">
            <input type="text" name="name" id="jc-name" class="form-control" placeholder="Nombre (ej: LinkedIn Insight Tag)" required>
        </div>
        <div class="form-group">
            <select name="category" id="jc-category" class="form-control">
                {foreach from=$categories item=c}
                <option value="{$c}">{$categoryLabels[$c]|escape:'html':'UTF-8'}</option>
                {/foreach}
            </select>
        </div>
        <div class="form-group">
            <select name="match_type" id="jc-match-type" class="form-control">
                <option value="src">{$matchLabels.src|escape:'html':'UTF-8'}</option>
                <option value="inline">{$matchLabels.inline|escape:'html':'UTF-8'}</option>
                <option value="both">{$matchLabels.both|escape:'html':'UTF-8'}</option>
            </select>
        </div>
        <div class="form-group">
            <input type="text" name="pattern" id="jc-pattern" class="form-control" placeholder="ej: snap.licdn.com" required>
        </div>
        <div class="form-group">
            <select name="target" id="jc-target" class="form-control">
                <option value="script">script</option>
                <option value="iframe">iframe</option>
            </select>
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="active" id="jc-active" value="1" checked> Activo</label>
        </div>
        <button type="submit" name="submitJosracookiesPattern" class="btn btn-default">
            <i class="icon icon-plus"></i> <span id="jc-submit-label">Añadir</span>
        </button>
        <button type="button" id="jc-cancel-edit" class="btn btn-link" style="display:none">Cancelar edición</button>
    </form>
</div>

<script>
{literal}
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.jc-edit-pattern').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            document.getElementById('jc-id-pattern').value = btn.dataset.id;
            document.getElementById('jc-name').value = btn.dataset.name;
            document.getElementById('jc-category').value = btn.dataset.category;
            document.getElementById('jc-match-type').value = btn.dataset.match;
            document.getElementById('jc-pattern').value = btn.dataset.pattern;
            document.getElementById('jc-target').value = btn.dataset.target;
            document.getElementById('jc-active').checked = btn.dataset.active === '1';
            document.getElementById('jc-form-title').textContent = 'Editando: ' + btn.dataset.name;
            document.getElementById('jc-submit-label').textContent = 'Guardar cambios';
            document.getElementById('jc-cancel-edit').style.display = 'inline';
            btn.closest('.panel').scrollIntoView({ behavior: 'smooth', block: 'end' });
        });
    });
    var cancelBtn = document.getElementById('jc-cancel-edit');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            document.getElementById('jc-id-pattern').value = '0';
            document.getElementById('jc-name').value = '';
            document.getElementById('jc-pattern').value = '';
            document.getElementById('jc-form-title').textContent = 'Añadir nuevo patrón';
            document.getElementById('jc-submit-label').textContent = 'Añadir';
            cancelBtn.style.display = 'none';
        });
    }
});
{/literal}
</script>
