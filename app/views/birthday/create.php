<?php $title = 'Créer Anniversaire'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="container mt-4">
<div class="mb-3">
    <a href="<?= e('/birthday/index?' . http_build_query(['mois' => (int)$mois, 'annee' => (int)$annee])) ?>" class="btn btn-outline-secondary">
        &larr; Retour aux anniversaires
    </a>
</div>
<div class="card-modern">
<div class="card-header-pastel"><?= $title ?></div>
<div class="card-body">

<form method="post" action="/birthday/save">

<!-- ================= HIDDEN ================= -->
<input type="hidden" name="token" value="<?= e($token) ?>">
<input type="hidden" name="id_resident" value="<?= e($id_resident) ?>">
<input type="hidden" name="annee" value="<?= $annee ?>">
<input type="hidden" name="mois" value="<?= $mois ?>">
<input type="hidden" name="motif" value="Birthday">

<!-- ================= RESIDENT ================= -->
<div class="card mb-3 shadow-sm">
    <div class="card-body">
        <h5 class="mb-2">Anniversaire</h5>
        <p class="mb-1">
            <strong>Résident :</strong>
            (<?= $id_resident ?>)
            <?= $resident['Prenom'] ?> <?= $resident['Nom'] ?> – <?= $resident['Gender'] ?>
        </p>
        <p class="mb-0">
            <strong>Date anniversaire :</strong>
            <?= sprintf('%02d-%02d-%d', $jour, $mois, $annee) ?>
        </p>
         <p class="mb-0">
            <strong>Contact Famille :</strong>
            <?= $resident['Famille'] ?>(
                <?= $resident['Relation'] ?>) -
                <?php if ($resident['Tel_default'] == 1): ?>
                    <span class="badge badge-danger">Default</span>
                    <?= $resident['Tel1'] ?> /
                <?php else:  ?>
                     <?= $resident['Tel1']? $resident['Tel1'] . ' <a class="btn btn-secondary btn-sm py-0 px-2" href="/birthday/telByDefault?id='.$id_resident.'&tel=1&year='.$annee.'&month='.$mois.'&day='.$jour.'">Defaut</a>' : 'NC' ?> / 
                <?php endif ?>
                <?php if ($resident['Tel_default'] == 2): ?>
                    <span class="badge badge-danger">Default</span>
                    <?= $resident['Tel2'] ?> /
                <?php else:  ?>
                     <?= $resident['Tel2']? $resident['Tel2'] . ' <a class="btn btn-secondary btn-sm py-0 px-2" href="/birthday/telByDefault?id='.$id_resident.'&tel=2&year='.$annee.'&month='.$mois.'&day='.$jour.'">Defaut</a>' : 'NC' ?> /
                <?php endif ?>
                <?php if ($resident['Tel_default'] == 3): ?>
                    <span class="badge badge-danger">Default</span>
                    <?= $resident['Tel3'] ?> 
                <?php else:  ?>
                     <?= $resident['Tel3']? $resident['Tel3'] . ' <a class="btn btn-secondary btn-sm py-0 px-2" href="/birthday/telByDefault?id='.$id_resident.'&tel=3&year='.$annee.'&month='.$mois.'&day='.$jour.'">Defaut</a>' : 'NC' ?>  
                <?php endif ?>
        </p>
    </div>
</div>

<?php require __DIR__ . '/failed_calls.php'; ?>
<!-- ================= INFOS FÊTE ================= -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <div class="form-row align-items-end">

            <div class="form-group col-md-2">
                <label>Pax</label>
                <input type="number" name="pax" class="form-control">
            </div>

            <div class="form-group col-md-3">
                <label>Date</label>
                <input type="date"
                       name="date"
                       class="form-control"
                       value="<?= sprintf('%d-%02d-%02d', $annee, $mois, $jour) ?>">
            </div>

            <div class="form-group col-md-3">
                <label>Heure</label>
                <select name="heure" class="form-control">
                    <?php foreach ($options['Heure'] as $h): ?>
                        <option value="<?= e($h) ?>"><?= e($h) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group col-md-4">
                <label>Lieux</label>
                <select name="lieux" class="form-control">
                    <?php foreach ($options['Lieux'] as $l): ?>
                        <option value="<?= e($l) ?>"><?= e($l) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

        </div>
    </div>
</div>

<!-- ================= BOISSONS ================= -->
<div class="card mb-3">
    <div class="card-header font-weight-bold">🥤 Boissons</div>
    <div class="card-body">
        <?php
        $boissons = ['tea'=>'Tea','coffee'=>'Coffee','pop'=>'Pop','juice'=>'Juice','milk'=>'Milk','water'=>'Water'];
        foreach ($boissons as $k=>$v): ?>
        <div class="form-check">
            <input type="hidden" name="<?= $k ?>" value="0">
            <input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1">
            <label class="form-check-label"><?= $v ?></label>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ================= NOURRITURE ================= -->
<div class="card mb-3">
    <div class="card-header font-weight-bold">🍰 Nourriture & condiments</div>
    <div class="card-body">
        <?php
        $food = ['cake'=>'Cake','sugar'=>'Sugar','saltpepper'=>'Salt & Pepper'];
        foreach ($food as $k=>$v): ?>
        <div class="form-check">
            <input type="hidden" name="<?= $k ?>" value="0">
            <input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1">
            <label class="form-check-label"><?= $v ?></label>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ================= DISPOSABLE ================= -->
<div class="card mb-3">
    <div class="card-header font-weight-bold">🧃 Disposable</div>
    <div class="card-body">
        <div class="form-check">
            <input type="hidden" name="disposable" value="0">
            <input class="form-check-input" type="checkbox" id="disposable" name="disposable" value="1">
            <label class="form-check-label">All Disposable</label>
        </div>
    </div>
</div>

<!-- ================= VAISSELLE ================= -->
<div class="card mb-3" id="vaisselles">
    <div class="card-header font-weight-bold">🍽️ Vaisselle</div>
    <div class="card-body">
        <?php
        $vaisselle = [
            'cups'=>'Cups','juiceglass'=>'Juice glass','foamglass'=>'Foam glass',
            'plasticdish6'=>'Plastic dish 6"','plasticdish9'=>'Plastic dish 9"'
        ];
        foreach ($vaisselle as $k=>$v): ?>
        <div class="form-check">
            <input type="hidden" name="<?= $k ?>" value="0">
            <input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1">
            <label class="form-check-label"><?= $v ?></label>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ================= USTENSILES ================= -->
<div class="card mb-3" id="ustensiles">
    <div class="card-header font-weight-bold">🍴 Ustensiles</div>
    <div class="card-body">
        <?php
        $ust = ['knife'=>'Knife','fork'=>'Fork','teaspoon'=>'Teaspoon','cakeknife'=>'Cake knife','napkin'=>'Napkin'];
        foreach ($ust as $k=>$v): ?>
        <div class="form-check">
            <input type="hidden" name="<?= $k ?>" value="0">
            <input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1">
            <label class="form-check-label"><?= $v ?></label>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ================= LINGE ================= -->
<div class="card mb-3" id="lingeDivers">
    <div class="card-header font-weight-bold">🧺 Linge & divers</div>
    <div class="card-body">
        <?php
        $linge = ['tablecloth'=>'Tablecloth','greycenter'=>'Grey center','trashbag'=>'Trash bag','kitchencloth'=>'Kitchen cloth'];
        foreach ($linge as $k=>$v): ?>
        <div class="form-check">
            <input type="hidden" name="<?= $k ?>" value="0">
            <input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1">
            <label class="form-check-label"><?= $v ?></label>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ================= INFO ================= -->
<div class="card mb-4">
    <div class="card-body">
        <label>Informations complémentaires</label>
        <input type="text" name="informations" class="form-control">
    </div>
</div>
<!-- ================= OBSERVATIONS ================= -->
<div class="card mb-3">
    <div class="card-body">
        <label>Observations</label>
        <select name="observation" class="form-control">
            <option value="">-- Choisir --</option>
            <?php foreach ($options['Observations'] as $o): ?>
                <option value="<?= e($o) ?>"><?= e($o) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<!-- ================= COMMENTAIRES ================= -->
<div class="card mb-4">
    <div class="card-body">
        <label>Commentaires</label>
        <select name="commentaires" class="form-control">
            <option value="">-- Choisir --</option>
            <?php foreach ($options['Commentaires'] as $c): ?>
                <option value="<?= e($c) ?>"><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>


<div class="text-right mb-5">
    <button class="btn btn-info btn-lg">💾 Enregistrer</button>
</div>

</form>
</div>
</div>
</div>

<!-- ================= JS DISPOSABLE ================= -->
<script>
    /*
document.addEventListener('DOMContentLoaded', function () {

    const disposable = document.getElementById('disposable');
    const sections = ['vaisselles','ustensiles','lingeDivers'];

    function toggleSections() {
        sections.forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.toggle('d-none', disposable.checked);
            if (disposable.checked) {
                el.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
            }
        });
    }

    if (disposable) {
        disposable.addEventListener('change', toggleSections);
        toggleSections();
    }
});
*/
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
