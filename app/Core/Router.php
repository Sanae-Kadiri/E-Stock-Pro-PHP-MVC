<?php
namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $route, array $action): void
    {
        $this->routes['GET'][$route] = $action;
    }

    public function post(string $route, array $action): void
    {
        $this->routes['POST'][$route] = $action;
    }

    public function dispatch(string $methode, string $route): void
    {
        if (!isset($this->routes[$methode][$route])) {
            // La route existe-t-elle avec une autre méthode HTTP ? Alors 405, sinon 404.
            $existe = isset($this->routes['GET'][$route]) || isset($this->routes['POST'][$route]);
            http_response_code($existe ? 405 : 404);
            exit($existe ? 'Méthode non autorisée' : 'Page introuvable');
        }

        [$classe, $methodeControleur] = $this->routes[$methode][$route];
        (new $classe())->$methodeControleur();   // ex. (new ProduitController())->index()
    }
}