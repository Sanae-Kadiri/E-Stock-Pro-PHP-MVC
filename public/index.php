<?php
// public/index.php — Front Controller : point d'entrée UNIQUE de l'application
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\ExportController;
use App\Controllers\ProduitController;
use App\Core\Router;

// 1. Chargement automatique : App\Models\Produit  ->  app/Models/Produit.php
spl_autoload_register(function (string $classe): void {
    $prefixe = 'App\\';
    if (strncmp($classe, $prefixe, strlen($prefixe)) !== 0) {
        return;
    }
    $chemin = __DIR__ . '/../app/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
    if (is_file($chemin)) {
        require $chemin;
    }
});

require __DIR__ . '/../config/database.php';   // ConnexionBDD + e()
require __DIR__ . '/../app/helpers.php';        // csrf_token() + csrf_check()

// 2. En-têtes HTTP de sécurité
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'");

// 3. Session durcie
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),   // cookie HTTPS seulement quand le site est en HTTPS
    'httponly' => true,                        // cookie illisible en JavaScript
    'samesite' => 'Lax',                       // limite le CSRF
]);
ini_set('session.use_strict_mode', '1');
session_start();

// Expiration après 30 minutes d'inactivité
if (isset($_SESSION['derniere_activite']) && time() - $_SESSION['derniere_activite'] > 1800) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['derniere_activite'] = time();

// 4. Table de routage : route + méthode HTTP -> [Contrôleur, méthode]
$router = new Router();
$router->get('auth/login',         [AuthController::class,    'login']);
$router->post('auth/login',        [AuthController::class,    'authentifier']);
$router->post('auth/logout',       [AuthController::class,    'logout']);

$router->get('produit/index',      [ProduitController::class, 'index']);
$router->get('produit/ajouter',    [ProduitController::class, 'ajouter']);
$router->post('produit/ajouter',   [ProduitController::class, 'creer']);
$router->get('produit/modifier',   [ProduitController::class, 'modifier']);
$router->post('produit/modifier',  [ProduitController::class, 'mettreAJour']);
$router->post('produit/supprimer', [ProduitController::class, 'supprimer']);
$router->post('produit/quantite',  [ProduitController::class, 'ajusterQuantite']);

$router->get('export/csv',         [ExportController::class,  'csv']);

// 5. Exécution : ex. index.php?route=produit/ajouter
$route = $_GET['route'] ?? 'produit/index';
if (!is_string($route)) {
    $route = '';
}

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'], $route);
} catch (PDOException $e) {
    // Jamais de message SQL affiché à l'utilisateur : on écrit dans le journal d'erreurs
    error_log('E-Stock Pro – erreur PDO : ' . $e->getMessage());
    http_response_code(500);
    exit('Erreur interne du serveur. Vérifiez que MySQL est démarré et que la base gestion_stock_db existe.');
}