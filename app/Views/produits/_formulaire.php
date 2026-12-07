<?php foreach ($erreurs as $erreur): ?>
    <p class="alerte alerte-erreur"><?= e($erreur) ?></p>
<?php endforeach; ?>

<form method="post" action="index.php?route=<?= e($routeAction) ?>" class="formulaire" novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <?php if ($idProduit !== null): ?>
        <input type="hidden" name="id" value="<?= (int) $idProduit ?>">
    <?php endif; ?>

    <label>Libellé *
        <input type="text" name="libelle" maxlength="100" value="<?= e($old['libelle']) ?>">
    </label>

    <label>Prix (DH) *
        <input type="text" name="prix" inputmode="decimal" value="<?= e($old['prix']) ?>">
    </label>

    <label>Quantité en stock *
        <input type="number" name="quantite" min="0" value="<?= e($old['quantite']) ?>">
    </label>

    <label>Seuil d'alerte *
        <input type="number" name="seuil_alerte" min="0" value="<?= e($old['seuil_alerte']) ?>">
    </label>

    <label>Catégorie
        <select name="categorie_id">
            <option value="">— Aucune —</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"
                    <?= (string) $c['id'] === $old['categorie_id'] ? 'selected' : '' ?>>
                    <?= e($c['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <div class="boutons">
        <button type="submit" class="btn btn-principal">Enregistrer</button>
        <a class="btn" href="index.php?route=produit/index">Annuler</a>
    </div>
</form>