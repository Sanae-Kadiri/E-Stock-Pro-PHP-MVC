<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>E-Stock Pro – <?= e($titrePage ?? '') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="barre">
    <a class="logo" href="index.php?route=produit/index">E-Stock Pro</a>

    <?php if (!empty($userConnecte)): ?>
        <nav class="menu">
            <a href="index.php?route=produit/index">Tableau de bord</a>
            <?php if (($userConnecte['role'] ?? '') === 'ADMIN'): ?>
                <a href="index.php?route=produit/ajouter">+ Ajouter un produit</a>
            <?php endif; ?>
            <a href="index.php?route=export/csv">Exporter en CSV</a>
        </nav>
        <div class="utilisateur">
            <span><?= e($userConnecte['prenom'] ?? '') ?> <?= e($userConnecte['nom'] ?? '') ?></span>
            <span class="badge"><?= e($userConnecte['role'] ?? '') ?></span>
            <form method="post" action="index.php?route=auth/logout" class="inline">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <button type="submit" class="btn btn-lien">Déconnexion</button>
            </form>
        </div>
    <?php endif; ?>
</header>

<main class="contenu">
    <?php if (!empty($flash)): ?>
        <div class="alerte alerte-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <h1><?= e($titrePage ?? '') ?></h1>