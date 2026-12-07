<section class="carte carte-login">
    <?php foreach ($erreurs as $erreur): ?>
        <p class="alerte alerte-erreur"><?= e($erreur) ?></p>
    <?php endforeach; ?>

    <form method="post" action="index.php?route=auth/login" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <label>Adresse e-mail
            <input type="email" name="email" maxlength="100" autocomplete="username"
                   value="<?= e($email) ?>" autofocus>
        </label>

        <label>Mot de passe
            <input type="password" name="mot_de_passe" autocomplete="current-password">
        </label>

        <button type="submit" class="btn btn-principal">Se connecter</button>
    </form>
</section>