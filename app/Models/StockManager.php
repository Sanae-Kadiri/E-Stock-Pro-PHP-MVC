<?php
namespace App\Models;

use ConnexionBDD;
use LogicException;
use PDO;

class StockManager
{
    // Base commune des SELECT : LEFT JOIN, un produit sans catégorie reste visible
    private const SELECT_PRODUIT =
        'SELECT p.id, p.libelle, p.prix, p.quantite, p.seuil_alerte, p.categorie_id, c.libelle AS categorie
         FROM produits p
         LEFT JOIN categories c ON c.id = p.categorie_id';

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = ConnexionBDD::getConnection();
    }

    // ===== LECTURE =====

    public function getAllProduits(?int $categorieId = null, ?string $recherche = null): array
    {
        $sql = self::SELECT_PRODUIT . ' WHERE 1 = 1';
        $parametres = [];

        if ($categorieId !== null) {
            $sql .= ' AND p.categorie_id = :categorie';
            $parametres['categorie'] = $categorieId;
        }
        if ($recherche !== null && $recherche !== '') {
            $sql .= ' AND p.libelle LIKE :recherche';
            // addcslashes : les % et _ saisis sont cherchés tels quels
            $parametres['recherche'] = '%' . addcslashes($recherche, '%_\\') . '%';
        }
        $sql .= ' ORDER BY p.libelle ASC';

        $stmt = $this->pdo->prepare($sql);   // 1. la structure part seule
        $stmt->execute($parametres);         // 2. les données voyagent séparément

        return array_map(fn(array $ligne) => $this->hydrater($ligne), $stmt->fetchAll());
    }

    public function getProduitById(int $id): ?Produit
    {
        $stmt = $this->pdo->prepare(self::SELECT_PRODUIT . ' WHERE p.id = :id');
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch();

        return $ligne ? $this->hydrater($ligne) : null;
    }

    /** Les 3 indicateurs du tableau de bord, calculés par MySQL. */
    public function getStatistiques(): array
    {
        $sql = 'SELECT COALESCE(SUM(prix * quantite), 0) AS valeur_totale,
                       COUNT(*) AS nb_references,
                       COUNT(CASE WHEN quantite <= seuil_alerte THEN 1 END) AS nb_alertes
                FROM produits';
        $ligne = $this->pdo->query($sql)->fetch();

        return [
            'valeur_totale' => (float) $ligne['valeur_totale'],
            'nb_references' => (int) $ligne['nb_references'],
            'nb_alertes'    => (int) $ligne['nb_alertes'],
        ];
    }

    public function getCategories(): array
    {
        return $this->pdo->query('SELECT id, libelle FROM categories ORDER BY libelle ASC')->fetchAll();
    }

    public function getUtilisateurParEmail(string $email): ?Utilisateur
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nom, prenom, email, mot_de_passe, role FROM utilisateurs WHERE email = :email'
        );
        $stmt->execute(['email' => $email]);
        $ligne = $stmt->fetch();

        if (!$ligne) {
            return null;
        }
        return new Utilisateur(
            $ligne['nom'],
            $ligne['prenom'],
            $ligne['email'],
            $ligne['mot_de_passe'],
            $ligne['role'],
            (int) $ligne['id']
        );
    }

    // ===== ÉCRITURE =====

    public function ajouterProduit(Produit $p): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO produits (libelle, prix, quantite, seuil_alerte, categorie_id)
             VALUES (:libelle, :prix, :quantite, :seuil, :categorie)'
        );
        return $stmt->execute([
            'libelle'   => $p->getLibelle(),
            'prix'      => $p->getPrix(),
            'quantite'  => $p->getQuantite(),
            'seuil'     => $p->getSeuilAlerte(),
            'categorie' => $p->getCategorieId(),
        ]);
    }

    public function modifierProduit(Produit $p): bool
    {
        if ($p->getId() === null) {
            throw new LogicException('Impossible de modifier un produit sans identifiant.');
        }
        $stmt = $this->pdo->prepare(
            'UPDATE produits
             SET libelle = :libelle, prix = :prix, quantite = :quantite,
                 seuil_alerte = :seuil, categorie_id = :categorie
             WHERE id = :id'
        );
        return $stmt->execute([
            'libelle'   => $p->getLibelle(),
            'prix'      => $p->getPrix(),
            'quantite'  => $p->getQuantite(),
            'seuil'     => $p->getSeuilAlerte(),
            'categorie' => $p->getCategorieId(),
            'id'        => $p->getId(),
        ]);
    }

    /** delta > 0 ajoute, delta < 0 retire ; la quantité ne descend jamais sous 0. */
    public function modifierQuantite(int $idProduit, int $delta): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE produits SET quantite = GREATEST(0, quantite + :delta) WHERE id = :id'
        );
        $stmt->bindValue(':delta', $delta, PDO::PARAM_INT);
        $stmt->bindValue(':id', $idProduit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;   // false si rien n'a changé
    }

    public function supprimerProduit(int $idProduit): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM produits WHERE id = :id');
        $stmt->execute(['id' => $idProduit]);

        return $stmt->rowCount() > 0;
    }

    // ===== EXPORT CSV =====

    /** Envoie l'inventaire au navigateur en fichier CSV. Rien ne doit être affiché avant. */
    public function exporterStockCSV(string $filename): void
    {
        $nomFichier = preg_replace('/[^A-Za-z0-9._-]/', '', $filename);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nomFichier . '"');

        $sortie = fopen('php://output', 'w');
        fwrite($sortie, chr(239) . chr(187) . chr(191));   // BOM UTF-8 : Excel affiche bien les accents

        fputcsv($sortie, ['ID', 'Libelle', 'Prix', 'Quantite', 'Statut', 'Categorie'], ';', '"', '');

        foreach ($this->getAllProduits() as $p) {
            fputcsv($sortie, [
                $p->getId(),
                $this->neutraliserFormule($p->getLibelle()),
                number_format($p->getPrix(), 2, ',', ''),
                $p->getQuantite(),
                $p->estEnAlerte() ? 'ALERTE STOCK' : 'EN STOCK',
                $this->neutraliserFormule($p->getCategorie() ?? ''),
            ], ';', '"', '');
        }
        fclose($sortie);
    }

    // ===== OUTILS PRIVÉS =====

    /** Transforme une ligne SQL (tableau associatif) en objet Produit. */
    private function hydrater(array $ligne): Produit
    {
        return new Produit(
            $ligne['libelle'],
            (float) $ligne['prix'],
            (int) $ligne['quantite'],
            (int) $ligne['seuil_alerte'],
            $ligne['categorie_id'] !== null ? (int) $ligne['categorie_id'] : null,
            (int) $ligne['id'],
            $ligne['categorie']
        );
    }

    /** Un texte commençant par = + - ou @ serait pris pour une formule par Excel. */
    private function neutraliserFormule(string $texte): string
    {
        return preg_match('/^[=+@-]/', $texte) === 1 ? "'" . $texte : $texte;
    }
}