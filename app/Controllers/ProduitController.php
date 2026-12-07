<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Produit;
use App\Models\StockManager;
use App\Models\Utilisateur;
use InvalidArgumentException;
use PDOException;

class ProduitController extends Controller
{
    private StockManager $stock;

    public function __construct()
    {
        $this->stock = new StockManager();
    }

    // ===== CONSULTATION (ADMIN et GESTIONNAIRE) =====

    /** GET : tableau de bord = KPIs + recherche/filtre + catalogue. */
    public function index(): void
    {
        $this->requireLogin();

        $recherche   = mb_substr($this->lireGet('q'), 0, 100);
        $categorieId = $this->lireEntier(INPUT_GET, 'categorie');

        $this->render('produits/index', [
            'titrePage'   => 'Tableau de bord',
            'stats'       => $this->stock->getStatistiques(),
            'produits'    => $this->stock->getAllProduits($categorieId, $recherche),
            'categories'  => $this->stock->getCategories(),
            'recherche'   => $recherche,
            'categorieId' => $categorieId,
            'estAdmin'    => $this->estAdmin(),
        ]);
    }

    /** POST : bouton + / - (ADMIN et GESTIONNAIRE). */
    public function ajusterQuantite(): void
    {
        $this->requireLogin();
        csrf_check();

        $id    = $this->lireEntier(INPUT_POST, 'id');
        $delta = (int) $this->lirePost('delta');

        // Liste blanche : seuls +1 et -1 sont acceptés
        if ($id === null || !in_array($delta, [1, -1], true)) {
            $this->erreur(400, 'Requête invalide.');
        }

        if (!$this->stock->modifierQuantite($id, $delta)) {
            $this->flash('erreur', 'Quantité inchangée (stock déjà à 0 ou produit introuvable).');
        }

        // On revient sur la même page filtrée
        $this->redirect('produit/index', [
            'q'         => $this->lirePost('q'),
            'categorie' => $this->lireEntier(INPUT_POST, 'categorie'),
        ]);
    }

    // ===== ACTIONS RÉSERVÉES À L'ADMIN =====

    /** GET : formulaire d'ajout vide. */
    public function ajouter(): void
    {
        $this->requireRole(Utilisateur::ROLE_ADMIN);

        $old = ['libelle' => '', 'prix' => '', 'quantite' => '0', 'seuil_alerte' => '5', 'categorie_id' => ''];
        $this->render('produits/ajouter', $this->donneesFormulaire('Ajouter un produit', 'produit/ajouter', null, $old, []));
    }

    /** POST : enregistre le nouveau produit. */
    public function creer(): void
    {
        $this->requireRole(Utilisateur::ROLE_ADMIN);
        csrf_check();

        [$erreurs, $old, $produit] = $this->lireEtValider(null);

        if ($produit !== null) {
            try {
                $this->stock->ajouterProduit($produit);
                $this->flash('succes', 'Produit ajouté avec succès.');
                $this->redirect('produit/index');   // Post/Redirect/Get
            } catch (PDOException $e) {
                $erreurs[] = $this->messageErreurSql($e);
            }
        }
        // En cas d'erreur : on réaffiche le formulaire avec les messages et les valeurs saisies
        $this->render('produits/ajouter', $this->donneesFormulaire('Ajouter un produit', 'produit/ajouter', null, $old, $erreurs));
    }

    /** GET : formulaire de modification pré-rempli (?route=produit/modifier&id=3). */
    public function modifier(): void
    {
        $this->requireRole(Utilisateur::ROLE_ADMIN);

        $id = $this->lireEntier(INPUT_GET, 'id');
        $produit = $id !== null ? $this->stock->getProduitById($id) : null;
        if ($produit === null) {
            $this->erreur(404, 'Produit introuvable.');
        }

        $old = [
            'libelle'      => $produit->getLibelle(),
            'prix'         => number_format($produit->getPrix(), 2, '.', ''),
            'quantite'     => (string) $produit->getQuantite(),
            'seuil_alerte' => (string) $produit->getSeuilAlerte(),
            'categorie_id' => $produit->getCategorieId() !== null ? (string) $produit->getCategorieId() : '',
        ];
        $this->render('produits/modifier', $this->donneesFormulaire('Modifier un produit', 'produit/modifier', $id, $old, []));
    }

    /** POST : enregistre les modifications. */
    public function mettreAJour(): void
    {
        $this->requireRole(Utilisateur::ROLE_ADMIN);
        csrf_check();

        $id = $this->lireEntier(INPUT_POST, 'id');
        if ($id === null || $this->stock->getProduitById($id) === null) {
            $this->erreur(404, 'Produit introuvable.');
        }

        [$erreurs, $old, $produit] = $this->lireEtValider($id);

        if ($produit !== null) {
            try {
                $this->stock->modifierProduit($produit);
                $this->flash('succes', 'Produit modifié avec succès.');
                $this->redirect('produit/index');
            } catch (PDOException $e) {
                $erreurs[] = $this->messageErreurSql($e);
            }
        }
        $this->render('produits/modifier', $this->donneesFormulaire('Modifier un produit', 'produit/modifier', $id, $old, $erreurs));
    }

    /** POST : suppression (jamais en GET : un simple lien ne doit pas pouvoir effacer des données). */
    public function supprimer(): void
    {
        $this->requireRole(Utilisateur::ROLE_ADMIN);
        csrf_check();

        $id = $this->lireEntier(INPUT_POST, 'id');
        if ($id !== null && $this->stock->supprimerProduit($id)) {
            $this->flash('succes', 'Produit supprimé.');
        } else {
            $this->flash('erreur', 'Suppression impossible : produit introuvable.');
        }
        $this->redirect('produit/index');
    }

    // ===== OUTILS PRIVÉS =====

    /**
     * Lit le formulaire, valide les champs dans un tableau $erreurs, puis construit l'objet Produit.
     * Retourne [$erreurs, $old (valeurs saisies), $produit ou null].
     */
    private function lireEtValider(?int $id): array
    {
        $old = [
            'libelle'      => $this->lirePost('libelle'),
            'prix'         => str_replace(',', '.', $this->lirePost('prix')),   // accepte 12,50
            'quantite'     => $this->lirePost('quantite'),
            'seuil_alerte' => $this->lirePost('seuil_alerte'),
            'categorie_id' => $this->lirePost('categorie_id'),
        ];
        $erreurs = [];

        if ($old['libelle'] === '' || mb_strlen($old['libelle']) > 100) {
            $erreurs[] = 'Le libellé est obligatoire (100 caractères maximum).';
        }
        if (!preg_match('/^[0-9]{1,8}([.][0-9]{1,2})?$/', $old['prix'])) {
            $erreurs[] = 'Le prix doit être un nombre positif (2 décimales maximum).';
        }
        if (!ctype_digit($old['quantite']) || (int) $old['quantite'] > 1000000) {
            $erreurs[] = 'La quantité doit être un entier positif ou nul.';
        }
        if (!ctype_digit($old['seuil_alerte']) || (int) $old['seuil_alerte'] > 1000000) {
            $erreurs[] = "Le seuil d'alerte doit être un entier positif ou nul.";
        }

        // La catégorie est facultative, mais si elle est donnée elle doit exister (liste blanche)
        $categorieId = null;
        if ($old['categorie_id'] !== '') {
            $idsValides = array_map('intval', array_column($this->stock->getCategories(), 'id'));
            if (!ctype_digit($old['categorie_id']) || !in_array((int) $old['categorie_id'], $idsValides, true)) {
                $erreurs[] = 'La catégorie choisie est invalide.';
            } else {
                $categorieId = (int) $old['categorie_id'];
            }
        }

        if ($erreurs) {
            return [$erreurs, $old, null];
        }

        // Les setters de Produit valident une seconde fois (défense en profondeur)
        try {
            $produit = new Produit(
                $old['libelle'],
                (float) $old['prix'],
                (int) $old['quantite'],
                (int) $old['seuil_alerte'],
                $categorieId,
                $id
            );
        } catch (InvalidArgumentException $e) {
            return [[$e->getMessage()], $old, null];
        }
        return [[], $old, $produit];
    }

    /** Variables transmises à la vue formulaire (ajout ET modification). */
    private function donneesFormulaire(string $titre, string $routeAction, ?int $id, array $old, array $erreurs): array
    {
        return [
            'titrePage'   => $titre,
            'routeAction' => $routeAction,
            'idProduit'   => $id,
            'old'         => $old,
            'erreurs'     => $erreurs,
            'categories'  => $this->stock->getCategories(),
        ];
    }

    /** Traduit proprement une erreur SQL de contrainte (jamais de message technique à l'écran). */
    private function messageErreurSql(PDOException $e): string
    {
        $codeMysql = (int) ($e->errorInfo[1] ?? 0);

        if ($codeMysql === 1062) {   // violation de contrainte UNIQUE (doublon)
            return 'Cette valeur existe déjà (doublon).';
        }
        if ($codeMysql === 1452) {   // violation de clé étrangère
            return "La catégorie choisie n'existe pas.";
        }
        error_log('E-Stock Pro – erreur SQL : ' . $e->getMessage());
        return 'Une erreur technique est survenue. Réessayez plus tard.';
    }
}