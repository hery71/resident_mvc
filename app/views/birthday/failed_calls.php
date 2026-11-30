<div class="card mb-3"><div class="card-body">
<h5>Historique des appels</h5>
<div class="table-responsive"><table class="table table-sm table-striped">
<thead><tr><th>Date et heure (Atlantique)</th><th>Utilisateur</th><th>Numéro appelé</th><th>État / motif</th></tr></thead>
<tbody id="failedCallRows">
<?php foreach ($callLogs as $log): ?><tr><?php foreach (['date_appel','user_name','numero','Etat'] as $field): ?><td><?= e($log[$field] ?? '') ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table></div>
<p id="failedCallEmpty" <?= $callLogs ? 'hidden' : '' ?>>Aucun appel enregistré.</p>
<button type="button" class="btn btn-outline-info" id="showFailedCall" aria-expanded="false" aria-controls="failedCallFields">Ajouter un appel non abouti</button>
<div id="failedCallFields" class="mt-3" hidden>
<div class="form-group"><label for="failedCallNumber">Numéro appelé</label>
<select id="failedCallNumber" class="form-control"><option value="">-- Choisir --</option>
<?php foreach ($callNumbers as $key => $number): ?><option value="<?= e($number) ?>" <?= $key === 'Tel' . (int)($resident['Tel_default'] ?? 0) ? 'selected' : '' ?>><?= e($number) ?></option><?php endforeach; ?>
</select></div>
<div class="form-group"><label for="failedCallState">Motif obligatoire</label>
<select id="failedCallState" class="form-control"><option value="">-- Choisir --</option>
<?php foreach (CallLogModel::FAILED_STATES as $state): ?><option value="<?= e($state) ?>"><?= e($state) ?></option><?php endforeach; ?>
</select></div>
<?php if (!$callNumbers): ?><p class="alert alert-warning">Ajoutez un numéro à la fiche du résident pour enregistrer un appel.</p><?php endif; ?>
<button type="button" class="btn btn-info" id="saveFailedCall" <?= !$callNumbers ? 'disabled' : '' ?>>Enregistrer l’appel non abouti</button>
</div><p id="failedCallMessage" class="mt-2" role="status"></p>
</div></div>
<script>
(() => {
const get = id => document.getElementById(id);
get('showFailedCall').addEventListener('click', () => {
    const fields = get('failedCallFields'); fields.hidden = !fields.hidden;
    get('showFailedCall').setAttribute('aria-expanded', String(!fields.hidden));
});
get('saveFailedCall').addEventListener('click', async () => {
    const message = get('failedCallMessage'), button = get('saveFailedCall');
    const number = get('failedCallNumber').value, state = get('failedCallState').value;
    message.className = 'mt-2 text-danger';
    if (!number || !state) { message.textContent = 'Choisissez un numéro et un motif.'; return; }
    const data = new FormData();
    data.set('token', <?= json_encode($token, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
    data.set('id_resident', <?= json_encode((string)$id_resident) ?>);
    data.set('numero', number); data.set('etat', state);
    button.disabled = true;
    try {
        const response = await fetch('/birthday/saveFailedCall', {method:'POST', body:data, headers:{Accept:'application/json'}});
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Enregistrement impossible.');
        const row = document.createElement('tr');
        ['date_appel','user_name','numero','Etat'].forEach(key => { const cell = document.createElement('td'); cell.textContent = result.log[key] || ''; row.appendChild(cell); });
        get('failedCallRows').prepend(row); get('failedCallEmpty').hidden = true;
        get('failedCallState').value = ''; message.className = 'mt-2 text-success'; message.textContent = result.message;
    } catch(error) { message.textContent = error.message || 'Connexion impossible. Veuillez réessayer.'; }
    finally { button.disabled = false; }
});
})();
</script>
