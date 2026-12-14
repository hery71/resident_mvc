<?php $title = 'Reconnaissance de texte (OCR)'; require __DIR__ . '/../layout/header.php'; ?>
<div class="container mt-4 mb-4">
    <div class="card-modern">
        <div class="card-header-pastel"><h1 class="h4 mb-0">Reconnaissance de texte (OCR)</h1></div>
        <div class="card-body">
            <p>Extrayez le texte d’un PDF scanné ou d’une image. Le traitement s’effectue sur le serveur, avec Tesseract.</p>
            <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <?php if ($status['tesseract'] === false): ?>
                <div class="alert alert-warning">Tesseract est indisponible. Installez Tesseract avec les langues française et anglaise et ajoutez-le au PATH du serveur PHP.</div>
            <?php endif; ?>
            <?php if ($status['pdfinfo'] === false || $status['pdftoppm'] === false): ?>
                <div class="alert alert-warning">Pour les PDF, installez Poppler (pdfinfo et pdftoppm) et ajoutez-le au PATH du serveur PHP.</div>
            <?php endif; ?>
            <form method="post" action="/parametres/ocr" enctype="multipart/form-data" id="ocrForm">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="form-group"><label for="ocrDocument">Document à lire</label>
                    <input class="form-control" type="file" id="ocrDocument" name="document" accept="application/pdf,image/png,image/jpeg" required aria-describedby="ocrLimits">
                    <small id="ocrLimits" class="form-text text-muted">PDF, PNG ou JPEG · 20 Mo maximum · 10 pages maximum pour les PDF. La limite du serveur peut être inférieure.</small>
                </div>
                <div class="form-group"><label for="ocrLanguage">Langue du document</label>
                    <select class="form-control" name="language" id="ocrLanguage">
                        <?php foreach (['fra+eng' => 'Français et anglais', 'fra' => 'Français', 'eng' => 'Anglais'] as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $language === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit" <?= $status['tesseract'] === false ? 'disabled' : '' ?>>Extraire le texte</button>
                <span id="ocrProgress" role="status" aria-live="polite"></span>
            </form>
            <?php if ($text !== ''): ?>
            <hr><h2 class="h5">Texte reconnu</h2>
            <div class="alert alert-warning" role="note"><strong>Vérifiez les menus avant de continuer.</strong> Comparez le texte avec le document original et corrigez les plats, les jours et les repas. Après le nettoyage, vérifiez également que tous les aliments ont été conservés.</div>
            <p class="text-muted">Vérifiez le résultat : les colonnes des tableaux et les écritures manuscrites peuvent être mal reconnues.</p>
            <textarea class="form-control" id="ocrResult" rows="20" aria-label="Texte reconnu"><?= e($text) ?></textarea>
            <div class="mt-2">
                <button class="btn btn-secondary" type="button" id="ocrClean">Nettoyer le texte</button>
                <button class="btn btn-outline-secondary" type="button" id="ocrUndo" disabled>Annuler le nettoyage</button>
                <span id="ocrCleanStatus" role="status" aria-live="polite"></span>
            </div>
            <small class="form-text text-muted">Retire les titres de page, les en-têtes du foyer, les jours, les lignes de dates et les « 2nd option » vides. Les lignes ambiguës restent à corriger manuellement.</small>
            <details id="ocrRemoved" hidden class="mt-2"><summary>Voir les lignes retirées</summary><pre id="ocrRemovedText" style="white-space:pre-wrap"></pre></details>
            <button class="btn btn-outline-primary mt-2" type="button" id="ocrDownload">Télécharger le texte (.txt)</button>
            <?php endif; ?>
            <hr>
            <h2 class="h5">Répartir les menus</h2>
            <p>Copiez ou coupez les plats du texte ci-dessus, puis collez-les dans le repas du menu correspondant. Conservez les points-virgules entre les jours, du dimanche au samedi.</p>
            <div class="nav nav-tabs" role="tablist" aria-label="Menus">
                <?php for ($menu = 1; $menu <= 3; $menu++): ?>
                <button type="button" class="nav-link <?= $menu === 1 ? 'active' : '' ?>" id="ocrMenuTab<?= $menu ?>" role="tab" aria-controls="ocrMenuPanel<?= $menu ?>" aria-selected="<?= $menu === 1 ? 'true' : 'false' ?>" tabindex="<?= $menu === 1 ? '0' : '-1' ?>" data-ocr-menu="<?= $menu ?>">Menu <?= $menu ?></button>
                <?php endfor; ?>
            </div>
            <?php for ($menu = 1; $menu <= 3; $menu++): ?>
            <section id="ocrMenuPanel<?= $menu ?>" role="tabpanel" aria-labelledby="ocrMenuTab<?= $menu ?>" class="border border-top-0 p-3" <?= $menu === 1 ? '' : 'hidden' ?>>
                <?php foreach (['breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'dessert_lunch' => 'Dessert lunch', 'dinner' => 'Dinner', 'dessert_dinner' => 'Dessert dinner'] as $meal => $label): ?>
                <div class="form-group">
                    <label for="ocrMenu<?= $menu ?>_<?= $meal ?>"><?= e($label) ?></label>
                    <textarea class="form-control" id="ocrMenu<?= $menu ?>_<?= $meal ?>" name="menus[<?= $menu ?>][<?= $meal ?>]" rows="5" spellcheck="false"></textarea>
                </div>
                <?php endforeach; ?>
                <button class="btn btn-primary" type="button" data-ocr-separate="<?= $menu ?>">Faire les séparations</button>
                <button class="btn btn-outline-secondary" type="button" data-ocr-undo-separate="<?= $menu ?>" disabled>Annuler la séparation</button>
                <p class="mt-2 mb-0" role="status" aria-live="polite" id="ocrMenuStatus<?= $menu ?>"></p>
                <small class="form-text text-muted">PHP ajoute un « ; » devant chaque majuscule, sauf au début d’une cellule. Vérifiez les cinq repas après la séparation : « Cream of Wheat » devient « Cream of;Wheat ».</small>
            </section>
            <?php endfor; ?>
        </div>
    </div>
</div>
<script>
const ocrMealKeys = ['breakfast', 'lunch', 'dessert_lunch', 'dinner', 'dessert_dinner'];
const ocrMenuBackups = new Map();
document.querySelectorAll('[data-ocr-separate]').forEach(button => {
    button.addEventListener('click', async function () {
        const menu = this.dataset.ocrSeparate;
        const fields = ocrMealKeys.map(key => document.getElementById('ocrMenu' + menu + '_' + key));
        const before = fields.map(field => field.value);
        const status = document.getElementById('ocrMenuStatus' + menu);
        const body = new URLSearchParams({token: document.querySelector('#ocrForm input[name="token"]').value});
        fields.forEach((field, index) => body.set(ocrMealKeys[index], field.value));
        const undo = document.querySelector('[data-ocr-undo-separate="' + menu + '"]');
        this.disabled = true; undo.disabled = true;
        fields.forEach(field => field.readOnly = true);
        status.textContent = 'Séparation en cours…';
        try {
            const response = await fetch('/parametres/ocrSeparate', {method: 'POST', body});
            const result = await response.json();
            if (!response.ok || result.error) throw new Error(result.error || 'La séparation a échoué.');
            if (!ocrMealKeys.every(key => typeof result.meals?.[key] === 'string')) throw new Error('Réponse invalide du serveur.');
            if (ocrMealKeys.some((key, index) => result.meals[key] !== before[index])) {
                ocrMenuBackups.set(menu, before);
                fields.forEach((field, index) => field.value = result.meals[ocrMealKeys[index]]);
                status.textContent = 'Séparation effectuée. Vérifiez les plats et les jours dans les cinq repas.';
            } else status.textContent = 'Aucune nouvelle séparation détectée.';
        } catch (error) {
            status.textContent = error instanceof SyntaxError ? 'Impossible de lire la réponse. Votre texte est conservé.' : error.message;
        } finally {
            this.disabled = false; undo.disabled = !ocrMenuBackups.has(menu);
            fields.forEach(field => field.readOnly = false);
        }
    });
});
document.querySelectorAll('[data-ocr-undo-separate]').forEach(button => {
    button.addEventListener('click', function () {
        const menu = this.dataset.ocrUndoSeparate;
        const before = ocrMenuBackups.get(menu);
        if (!before) return;
        ocrMealKeys.forEach((key, index) => document.getElementById('ocrMenu' + menu + '_' + key).value = before[index]);
        ocrMenuBackups.delete(menu); this.disabled = true;
        document.getElementById('ocrMenuStatus' + menu).textContent = 'Séparation annulée.';
    });
});
const ocrMenuTabs = Array.from(document.querySelectorAll('[data-ocr-menu]'));
function ocrSelectMenu(tab) {
    ocrMenuTabs.forEach(item => {
        const selected = item === tab;
        item.classList.toggle('active', selected);
        item.setAttribute('aria-selected', String(selected));
        item.tabIndex = selected ? 0 : -1;
        document.getElementById(item.getAttribute('aria-controls')).hidden = !selected;
    });
}
ocrMenuTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => ocrSelectMenu(tab));
    tab.addEventListener('keydown', event => {
        let next;
        if (event.key === 'ArrowRight') next = (index + 1) % ocrMenuTabs.length;
        else if (event.key === 'ArrowLeft') next = (index + ocrMenuTabs.length - 1) % ocrMenuTabs.length;
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = ocrMenuTabs.length - 1;
        else return;
        event.preventDefault(); ocrSelectMenu(ocrMenuTabs[next]); ocrMenuTabs[next].focus();
    });
});
function ocrIsMetadata(line) {
    const value = line.trim();
    if (/^[-–—]*\s*Page\s+\d+\s*[-–—]*$/i.test(value)) return true;
    if (/^FOYER\s+ASSOMPTION\b/i.test(value)) return true;
    const days = /\b(?:Sunday|Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Dimanche|Lundi|Mardi|Mercredi|Jeudi|Vendredi|Samedi)\b/gi;
    const dayMatches = value.match(days) || [];
    if (dayMatches.length >= 2 && /^[\s;|,]*$/.test(value.replace(days, ''))) return true;
    const dates = /\b\d{1,2}\s*[-/.]\s*(?:[A-Za-zÀ-ÿ]{3,12}|\d{1,2})\s*[-/.]\s*\d{2,4}\b/g;
    if ((value.match(dates) || []).length > 0 && /^[\s;|,]*$/.test(value.replace(dates, ''))) return true;
    const options = /\b2\s*(?:nd|[eè]me|e)\s*(?:option|choix)\s*:?/gi;
    return (value.match(options) || []).length > 0 && /^[\s;|,]*$/.test(value.replace(options, ''));
}
let ocrBeforeCleaning = null;
document.getElementById('ocrClean')?.addEventListener('click', function () {
    const field = document.getElementById('ocrResult');
    const removed = [];
    const kept = field.value.split(/\r\n|\n|\r/).filter(line => {
        if (!ocrIsMetadata(line)) return true;
        removed.push(line); return false;
    });
    document.getElementById('ocrCleanStatus').textContent = ' ' + removed.length + ' ligne(s) retirée(s).';
    if (!removed.length) return;
    ocrBeforeCleaning = field.value;
    field.value = kept.join('\n');
    document.getElementById('ocrUndo').disabled = false;
    document.getElementById('ocrRemoved').hidden = false;
    document.getElementById('ocrRemovedText').textContent = removed.join('\n');
});
document.getElementById('ocrUndo')?.addEventListener('click', function () {
    if (ocrBeforeCleaning === null) return;
    document.getElementById('ocrResult').value = ocrBeforeCleaning;
    ocrBeforeCleaning = null; this.disabled = true;
    document.getElementById('ocrRemoved').hidden = true;
    document.getElementById('ocrCleanStatus').textContent = ' Nettoyage annulé.';
});
document.getElementById('ocrForm').addEventListener('submit', function () {
    this.querySelector('button[type="submit"]').disabled = true;
    document.getElementById('ocrProgress').textContent = ' Traitement en cours…';
});
document.getElementById('ocrDownload')?.addEventListener('click', function () {
    const url = URL.createObjectURL(new Blob(['\ufeff' + document.getElementById('ocrResult').value], {type: 'text/plain;charset=utf-8'}));
    const link = document.createElement('a'); link.href = url; link.download = 'texte-ocr.txt';
    document.body.appendChild(link); link.click(); link.remove(); setTimeout(() => URL.revokeObjectURL(url), 1000);
});
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
