<?php
namespace App\Core;

use App\Models\Utilisateur;

abstract class Controller
{
    /** Affiche une vue dans le gabarit commun (header + vue + footer). */
    protected function render(string $vue, array $donnees = []): void
    {
        // Message flash : affiché une seule fois puis supprimé
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $userConnecte = $_SESSION['user'] ?? null;

        extract($donnees, EXTR_SKIP);   // ['produits' => [...]] devient la variable $produits
        require __DIR__ . '/../Views/layout/header.php';
        require __DIR__ . '/../Views/' . $vue . '.php';
        require __DIR__ . '/../Views/layout/footer.php';
    }

    /** Redirection (motif Post/Redirect/Get) puis arrêt du script. */
    protected function redirect(string $route, array $params = []): never
    {
        $url = 'index.php?route=' . $route;
        $params = array_filter($params, fn($v) => $v !== null && $v !== '');
        if ($params) {
            $url .= '&' . http_build_query($params);
        }
        header('Location: ' . $url);
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /** Page d'erreur avec le bon code HTTP (400, 403, 404…). */
    protected function erreur(int $code, string $message): never
    {
        http_response_code($code);
        $this->render('erreur', ['titrePage' => 'Erreur ' . $code, 'message' => $message]);
        exit;
    }

    // ---------- Contrôle d'accès (sessions et rôles) ----------

    protected function requireLogin(): void
    {
        if (empty($_SESSION['user'])) {
            $this->redirect('auth/login');
        }
    }

    protected function requireRole(string $role): void
    {
        $this->requireLogin();
        if (($_SESSION['user']['role'] ?? '') !== $role) {
            $this->erreur(403, 'Accès refusé : cette action est réservée au rôle ' . $role . '.');
        }
    }

    protected function estAdmin(): bool
    {
        return ($_SESSION['user']['role'] ?? '') === Utilisateur::ROLE_ADMIN;
    }

    // ---------- Lecture sûre des entrées ----------

    protected function lireGet(string $cle): string
    {
        $v = $_GET[$cle] ?? '';
        return is_string($v) ? trim($v) : '';   // refuse les tableaux (?q[]=x)
    }

    protected function lirePost(string $cle, bool $trim = true): string
    {
        $v = $_POST[$cle] ?? '';
        if (!is_string($v)) {
            return '';
        }
        return $trim ? trim($v) : $v;
    }

    /** Entier strictement positif venant de INPUT_GET ou INPUT_POST, sinon null. */
    protected function lireEntier(int $source, string $cle): ?int
    {
        $v = filter_input($source, $cle, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return is_int($v) ? $v : null;
    }
}