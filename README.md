# E-Stock Pro

Mini-projet *Programmation Web 2* (POO, PDO, MVC) · Université Cadi Ayyad, FSSM · 2026/2027
Auteure : *KADIRI Sanae* · Filière IAP

Application web de gestion de stock en *PHP / MySQL* : connexion par rôles, tableau de bord
avec indicateurs (KPIs), recherche et filtres, CRUD des produits, ajustement des quantités
et export CSV. Elle suit l'architecture *MVC* avec un point d'entrée unique.

## Fonctionnalités

- Connexion sécurisée (mot de passe haché, session, deux rôles : ADMIN et GESTIONNAIRE)
- Tableau de bord : valeur totale du stock, nombre de références, produits en alerte
- Recherche par nom, filtre par catégorie, lignes rouges pour les produits en alerte
- Boutons + et − pour ajuster le stock (jamais en dessous de 0)
- ADMIN seulement : ajouter, modifier, supprimer un produit
- Export de l'inventaire en CSV (inventaire_AAAA-MM-JJ.csv)

## Installation (XAMPP)

1. Copier le dossier e_stock_pro dans C:\xampp\htdocs\.
2. Démarrer *Apache* et *MySQL* dans le panneau XAMPP.
3. Ouvrir http://localhost/phpmyadmin, onglet *SQL*, coller le contenu de
   database.sql et exécuter (une seule fois). Cela crée la base gestion_stock_db,
   ses 3 tables, les comptes de test et 8 produits de démonstration.
4. Ouvrir http://localhost/e_stock_pro/public/.

Si MySQL a un mot de passe pour root, le renseigner dans config/database.php.

## Comptes de test (mot de passe : password)

| E-mail | Nom | Rôle | Droits |
|---|---|---|---|
| admin@estock.ma | Sanae Kadiri | ADMIN | tout |
| stock@estock.ma | Youssef Bennani | GESTIONNAIRE | consulter, filtrer, ajuster (+/−), exporter |

## Structure du projet

    e_stock_pro/
    ├── config/database.php        classe ConnexionBDD (PDO) + fonction e()
    ├── app/
    │   ├── helpers.php            protection CSRF
    │   ├── Models/                Personne, Utilisateur, Produit, StockManager (DAO)
    │   ├── Controllers/           AuthController, ProduitController, ExportController
    │   ├── Views/                 layout/, auth/, produits/ (HTML uniquement)
    │   └── Core/                  Router, Controller (classe mère)
    ├── public/                    index.php (front controller) + assets/ (CSS, JS)
    └── database.sql

*Flux d'une requête :* navigateur → public/index.php → Router → Contrôleur →
Modèle (PDO / MySQL) → Contrôleur → Vue → page HTML.

## Sécurité mise en œuvre

- Requêtes préparées PDO partout (injection SQL)
- Échappement de toute donnée affichée avec e() (XSS)
- Validation côté serveur dans un tableau $erreurs
- password_hash / password_verify, session_regenerate_id(true), cookies de session durcis
- Contrôle d'accès par session et par rôle, côté serveur
- Jeton CSRF sur tous les formulaires POST
- Post/Redirect/Get après chaque écriture
- try / catch (PDOException) : aucun message SQL affiché à l'utilisateur
- Dossiers app/ et config/ protégés par .htaccess

## Tests

1. Connexion avec un mauvais mot de passe : message « Identifiants incorrects. »
2. Connexion admin@estock.ma : tableau de bord, 3 KPIs, 3 lignes rouges
3. Recherche « sou » et filtre par catégorie
4. Boutons + et − (− sur un stock à 0 : message, stock inchangé)
5. Ajouter un produit valide, puis avec des champs invalides (messages d'erreur)
6. Saisir <b>Test</b> comme libellé : affiché tel quel, sans gras
7. Modifier puis supprimer un produit, puis F5 : pas de double traitement
8. Connexion stock@estock.ma : pas de boutons admin ; ?route=produit/ajouter renvoie 403
9. ?route=produit/supprimer dans la barre d'adresse : « Méthode non autorisée » (405)
10. Export CSV : fichier téléchargé, accents corrects dans Excel