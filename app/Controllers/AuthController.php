<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\StockManager;

class AuthController extends Controller
{
    /** GET index.php?route=auth/login : affiche le formulaire. */
    public function login(): void
    {
        if (!empty($_SESSION['user'])) {
            $this->redirect('produit/index');   // déjà connecté
        }
        $this->render('auth/login', ['titrePage' => 'Connexion', 'erreurs' => [], 'email' => '']);
    }

    /** POST index.php?route=auth/login : vérifie les identifiants. */
    public function authentifier(): void
    {
        csrf_check();                                          // 1. CSRF

        $email = $this->lirePost('email');                     // 2. validation côté serveur
        $motDePasse = $this->lirePost('mot_de_passe', false);  // pas de trim sur un mot de passe

        $utilisateur = null;
        if ($email !== '' && $motDePasse !== '' && mb_strlen($email) <= 100) {
            $utilisateur = (new StockManager())->getUtilisateurParEmail($email);   // requête préparée
        }

        // 3. Le mot de passe est vérifié par PHP (password_verify), pas par SQL
        if ($utilisateur !== null && $utilisateur->verifierMotDePasse($motDePasse)) {
            session_regenerate_id(true);   // contre la fixation de session

            // On ne stocke JAMAIS le haché du mot de passe en session
            $_SESSION['user'] = [
                'id'     => $utilisateur->getId(),
                'nom'    => $utilisateur->getNom(),
                'prenom' => $utilisateur->getPrenom(),
                'email'  => $utilisateur->getEmail(),
                'role'   => $utilisateur->getRole(),
            ];
            $this->flash('succes', 'Bienvenue ' . $utilisateur->getPrenom() . ' !');
            $this->redirect('produit/index');   // Post/Redirect/Get
        }

        // Même message que le login ou le mot de passe soit faux : on ne révèle rien
        $this->render('auth/login', [
            'titrePage' => 'Connexion',
            'erreurs'   => ['Identifiants incorrects.'],
            'email'     => $email,
        ]);
    }

    /** POST index.php?route=auth/logout : détruit la session. */
    public function logout(): void
    {
        csrf_check();

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'domain'   => $p['domain'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();

        $this->redirect('auth/login');
    }
}