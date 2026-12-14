<?php $title = 'OCR par zones (GD)'; require __DIR__ . '/../layout/header.php'; ?>
<style>
#ocrgdPreview { position:relative; display:inline-block; max-width:100%; touch-action:none; user-select:none; }
#ocrgdImage { display:block; max-width:100%; max-height:1000px; width:auto; height:auto; }
.ocrgd-zone { position:absolute; border:2px solid var(--zone-color); background:color-mix(in srgb, var(--zone-color) 12%, transparent); pointer-events:none; box-sizing:border-box; }
.ocrgd-zone span { background:var(--zone-color); color:white; font-size:12px; padding:1px 4px; position:absolute; left:0; bottom:100%; white-space:nowrap; }
.ocrgd-fields { display:grid; grid-template-columns:repeat(4,minmax(60px,1fr)); gap:8px; }
@media(min-width:992px) { .ocrgd-workspace { display:grid; grid-template-columns:minmax(240px,1fr) minmax(350px,1fr); gap:24px; align-items:start; } }
</style>
<div class="container-fluid mt-4 mb-4 px-4">
<div class="card-modern"><div class="card-header-pastel"><h1 class="h4 mb-0">OCR par zones (GD)</h1></div><div class="card-body">
<p>Chargez l’image d’une <strong>seule colonne de jour</strong>, comme votre menu du dimanche. Définissez les cinq zones de repas, puis lancez leur lecture séparément.</p>
<?php if (!$gdAvailable): ?><div class="alert alert-danger">L’extension PHP GD doit être activée sur le serveur.</div><?php endif; ?>
<form id="ocrgdForm" enctype="multipart/form-data">
<input type="hidden" name="token" value="<?= e($token) ?>">
<div class="row mb-3"><div class="col-md-7"><label for="ocrgdFile">Image de la colonne (PNG ou JPEG)</label><input class="form-control" type="file" name="document" id="ocrgdFile" accept="image/png,image/jpeg" required><small class="form-text text-muted">20 Mo et 12 mégapixels maximum. Évitez d’inclure les bordures dans les cadres.</small></div>
<div class="col-md-5"><label for="ocrgdLanguage">Langue</label><select class="form-control" name="language" id="ocrgdLanguage"><option value="fra+eng">Français et anglais</option><option value="eng">Anglais</option><option value="fra">Français</option></select></div></div>
<div id="ocrgdWorkspace" hidden>
<div class="ocrgd-workspace"><div>
<p>Sélectionnez un repas à droite, puis <strong>tracez son cadre sur l’image</strong>. Vous pouvez retracer le cadre ou ajuster les pourcentages.</p>
<div id="ocrgdPreview"><img id="ocrgdImage" alt="Image du menu à découper" draggable="false"></div>
</div><div>
<div class="alert alert-warning">Vérifiez les cinq cadres : excluez le titre du jour, les lignes « 2nd option » et les repas voisins. Les positions initiales sont indicatives.</div>
<?php $meals = ['breakfast' => ['Breakfast', '#176b9b'], 'lunch' => ['Lunch', '#237b42'], 'dessert_lunch' => ['Dessert lunch', '#9d4512'], 'dinner' => ['Dinner', '#7952a8'], 'dessert_dinner' => ['Dessert dinner', '#b52f62']]; ?>
<?php foreach ($meals as $key => [$label, $color]): ?>
<fieldset class="border rounded p-2 mb-3" data-zone="<?= $key ?>" data-color="<?= $color ?>">
<legend class="h6 w-auto px-1"><label class="mb-0"><input type="radio" name="activeZone" value="<?= $key ?>" <?= $key === 'breakfast' ? 'checked' : '' ?>> <?= $label ?></label></legend>
<div class="ocrgd-fields"><?php foreach (['x' => 'Gauche %', 'y' => 'Haut %', 'width' => 'Largeur %', 'height' => 'Hauteur %'] as $coord => $caption): ?>
<div><label class="small" for="<?= $key ?>_<?= $coord ?>"><?= $caption ?></label><input class="form-control form-control-sm" id="<?= $key ?>_<?= $coord ?>" type="number" min="0" max="100" step="0.1" data-coordinate="<?= $coord ?>" required></div>
<?php endforeach; ?></div></fieldset>
<?php endforeach; ?>
<button type="submit" id="ocrgdRun" class="btn btn-primary" <?= !$gdAvailable ? 'disabled' : '' ?>>Découper et lire les cinq repas</button>
<p role="status" aria-live="polite" id="ocrgdStatus" class="mt-2"></p>
</div></div>
</div></form>
<section id="ocrgdResults" hidden class="mt-4"><hr><h2 class="h5">Résultat par repas</h2>
<div class="alert alert-warning">Vérifiez les plats avec le document original. Un plat sur plusieurs lignes peut encore nécessiter une correction. Vous pouvez modifier puis copier chaque résultat.</div>
<?php foreach ($meals as $key => [$label, $color]): ?>
<div class="form-group"><label for="ocrgdResult_<?= $key ?>"><?= $label ?></label><textarea class="form-control" rows="5" id="ocrgdResult_<?= $key ?>"></textarea></div>
<?php endforeach; ?>
</section>
</div></div></div>
<script>
(() => {
    const form = document.getElementById('ocrgdForm');
    const fileInput = document.getElementById('ocrgdFile');
    const image = document.getElementById('ocrgdImage');
    const preview = document.getElementById('ocrgdPreview');
    const fields = Array.from(document.querySelectorAll('[data-zone]'));
    const status = document.getElementById('ocrgdStatus');
    const defaults = [[.01,.048,.98,.213],[.01,.315,.98,.15],[.01,.615,.98,.027],[.01,.69,.98,.135],[.01,.973,.98,.025]];
    let imageURL = null, start = null, busy = false;
    fields.forEach((field, i) => {
        const box = document.createElement('div'); box.className = 'ocrgd-zone'; box.id = 'zone_' + field.dataset.zone;
        box.style.setProperty('--zone-color', field.dataset.color);
        const label = document.createElement('span'); label.textContent = field.querySelector('legend').textContent.trim(); box.appendChild(label); preview.appendChild(box);
        field.querySelectorAll('[data-coordinate]').forEach((input, index) => input.value = (defaults[i][index] * 100).toFixed(1));
        field.addEventListener('input', () => draw(field)); draw(field);
    });
    function draw(field) {
        const values = Object.fromEntries(Array.from(field.querySelectorAll('[data-coordinate]'), input => [input.dataset.coordinate, Number(input.value)]));
        const box = document.getElementById('zone_' + field.dataset.zone);
        Object.assign(box.style, {left:values.x+'%',top:values.y+'%',width:values.width+'%',height:values.height+'%'});
    }
    fileInput.addEventListener('change', () => {
        const file = fileInput.files[0];
        document.getElementById('ocrgdWorkspace').hidden = true;
        if (imageURL) { URL.revokeObjectURL(imageURL); imageURL = null; }
        if (!file) return;
        if (!['image/png','image/jpeg'].includes(file.type) || file.size > 20*1024*1024) { alert('Choisissez un PNG ou JPEG de 20 Mo maximum.'); fileInput.value = ''; return; }
        imageURL = URL.createObjectURL(file); image.src = imageURL;
    });
    image.addEventListener('load', () => {
        if (image.naturalWidth * image.naturalHeight > 12000000) { alert('Image limitée à 12 mégapixels.'); fileInput.value = ''; return; }
        document.getElementById('ocrgdWorkspace').hidden = false;
    });
    image.addEventListener('error', () => { alert('Impossible de lire cette image.'); fileInput.value = ''; });
    function point(event) {
        const rect = preview.getBoundingClientRect();
        return {x:Math.max(0,Math.min(1,(event.clientX-rect.left)/rect.width)), y:Math.max(0,Math.min(1,(event.clientY-rect.top)/rect.height))};
    }
    preview.addEventListener('pointerdown', event => {
        if (busy || event.button !== 0) return;
        event.preventDefault(); start = {...point(event), id:document.querySelector('input[name="activeZone"]:checked').value}; preview.setPointerCapture(event.pointerId);
    });
    preview.addEventListener('pointermove', event => {
        if (!start) return;
        const end = point(event), field = fields.find(item => item.dataset.zone === start.id);
        const values = {x:Math.min(start.x,end.x), y:Math.min(start.y,end.y), width:Math.abs(end.x-start.x), height:Math.abs(end.y-start.y)};
        field.querySelectorAll('[data-coordinate]').forEach(input => input.value = (values[input.dataset.coordinate]*100).toFixed(1)); draw(field);
    });
    preview.addEventListener('pointerup', () => start = null);
    preview.addEventListener('pointercancel', () => start = null);
    form.addEventListener('submit', async event => {
        event.preventDefault(); if (busy || !fileInput.files.length) return;
        const zones = {};
        for (const field of fields) {
            const zone = Object.fromEntries(Array.from(field.querySelectorAll('[data-coordinate]'), input => [input.dataset.coordinate, Number(input.value)/100]));
            if (zone.width <= 0 || zone.height <= 0 || zone.x+zone.width > 1.000001 || zone.y+zone.height > 1.000001) { status.textContent = 'Corrigez les cadres : ils doivent rester dans l’image et avoir une taille positive.'; return; }
            zones[field.dataset.zone] = zone;
        }
        const body = new FormData(form); body.set('zones', JSON.stringify(zones));
        busy = true; const controls = Array.from(form.querySelectorAll('input, select, button')); controls.forEach(control => control.disabled = true);
        status.textContent = 'Découpage et lecture des cinq repas en cours…';
        try {
            const response = await fetch('/parametres/OCRGD', {method:'POST',body}); const result = await response.json();
            if (!response.ok || result.error) throw new Error(result.error || 'Le traitement a échoué.');
            if (!fields.every(field => typeof result.meals?.[field.dataset.zone] === 'string')) throw new Error('Réponse invalide du serveur.');
            fields.forEach(field => document.getElementById('ocrgdResult_'+field.dataset.zone).value = result.meals[field.dataset.zone]);
            document.getElementById('ocrgdResults').hidden = false;
            status.textContent = 'Lecture terminée. Vérifiez et corrigez les résultats ci-dessous.';
        } catch (error) { status.textContent = error instanceof SyntaxError ? 'Réponse du serveur illisible. Vérifiez les limites PHP de téléversement.' : error.message; }
        finally { busy = false; controls.forEach(control => control.disabled = false); }
    });
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
