<!-- 1. Indicateurs clés (KPIs) calculés par MySQL -->
<section class="kpis">
    <article class="kpi">
        <span class="kpi-titre">Valeur totale du stock</span>
        <strong class="kpi-valeur"><?= e(number_format($stats['valeur_totale'], 2, ',', ' ')) ?> DH</strong>
    </article>
    <article class="kpi">
        <span class="kpi-titre">Nombre de références</span>
        <strong class="kpi-valeur"><?= (int) $stats['nb_references'] ?></strong>
    </article>
    <article class="kpi <?= $stats['nb_alertes'] > 0 ? 'kpi-alerte' : '' ?>">
        <span class="kpi-titre">Produits en alerte critique</span>
        <strong class="kpi-valeur"><?= (int) $stats['nb_alertes'] ?></strong>
    </article>
</section>

<!-- 2. Recherche et filtre par catégorie (méthode GET : l'URL reste partageable) -->
<form method="get" action="index.php" class="filtres">
    <input type="hidden" name="route" value="produit/index">
    <input type="search" name="q" maxlength="100" placeholder="Rechercher un produit…" value="<?= e($recherche) ?>">
    <select name="categorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $categorieId === (int) $c['id'] ? 'selected' : '' ?>>
                <?= e($c['libelle']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-principal">Filtrer</button>
    <a class="btn" href="index.php?route=produit/index">Réinitialiser</a>
    <a class="btn btn-export" href="index.php?route=export/csv">Exporter l'inventaire en CSV</a>
</form>

<!-- 3. Catalogue -->
<?php if (empty($produits)): ?>
    <p>Aucun produit ne correspond à votre recherche.</p>
<?php else: ?>
    <div class="tableau-conteneur">
        <table>
            <thead>
                <tr>
                    <th>Libellé</th>
                    <th>Catégorie</th>
                    <th class="num">Prix (DH)</th>
                    <th class="num">Quantité</th>
                    <th class="num">Seuil</th>
                    <th>Statut</th>
                    <th>Ajuster</th>
                    <?php if ($estAdmin): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($produits as $p): ?>
                <tr class="<?= $p->estEnAlerte() ? 'ligne-alerte' : '' ?>">
                    <td><?= e($p->getLibelle()) ?></td>
                    <td><?= e($p->getCategorie() ?? '—') ?></td>
                    <td class="num"><?= e(number_format($p->getPrix(), 2, ',', ' ')) ?></td>
                    <td class="num"><strong><?= (int) $p->getQuantite() ?></strong></td>
                    <td class="num"><?= (int) $p->getSeuilAlerte() ?></td>
                    <td>
                        <?php if ($p->estEnAlerte()): ?>
                            <span class="etiquette etiquette-alerte">ALERTE STOCK</span>
                        <?php else: ?>
                            <span class="etiquette etiquette-ok">EN STOCK</span>
                        <?php endif; ?>
                    </td>
                    <td class="ajuster">
                        <?php foreach ([-1 => '−', 1 => '+'] as $delta => $symbole): ?>
                            <form method="post" action="index.php?route=produit/quantite" class="inline">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $p->getId() ?>">
                                <input type="hidden" name="delta" value="<?= (int) $delta ?>">
                                <input type="hidden" name="q" value="<?= e($recherche) ?>">
                                <input type="hidden" name="categorie" value="<?= $categorieId !== null ? (int) $categorieId : '' ?>">
                                <button type="submit" class="btn btn-mini"><?= $symbole ?></button>
                            </form>
                        <?php endforeach; ?>
                    </td>
                    <?php if ($estAdmin): ?>
                        <td class="actions">
                            <a class="btn btn-mini" href="index.php?route=produit/modifier&amp;id=<?= (int) $p->getId() ?>">Modifier</a>
                            <form method="post" action="index.php?route=produit/supprimer" class="inline"
                                  data-confirm="Supprimer définitivement ce produit ?">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $p->getId() ?>">
                                <button type="submit" class="btn btn-mini btn-danger">Supprimer</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>