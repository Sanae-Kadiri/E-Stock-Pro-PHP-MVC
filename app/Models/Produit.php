<?php
namespace App\Models;

use InvalidArgumentException;

class Produit
{
    private ?int $id;
    private string $libelle;
    private float $prix;
    private int $quantite;
    private int $seuilAlerte;
    private ?int $categorieId;     // clé étrangère (pour la base)
    private ?string $categorie;    // libellé de la catégorie (pour l'affichage)

    public function __construct(
        string $libelle,
        float $prix,
        int $quantite,
        int $seuilAlerte = 5,
        ?int $categorieId = null,
        ?int $id = null,
        ?string $categorie = null
    ) {
        $this->setLibelle($libelle);
        $this->setPrix($prix);
        $this->setQuantite($quantite);
        $this->setSeuilAlerte($seuilAlerte);
        $this->categorieId = $categorieId;
        $this->id = $id;
        $this->categorie = $categorie;
    }

    public function getId(): ?int            { return $this->id; }
    public function getLibelle(): string     { return $this->libelle; }
    public function getPrix(): float         { return $this->prix; }
    public function getQuantite(): int       { return $this->quantite; }
    public function getSeuilAlerte(): int    { return $this->seuilAlerte; }
    public function getCategorieId(): ?int   { return $this->categorieId; }
    public function getCategorie(): ?string  { return $this->categorie; }

    public function setLibelle(string $libelle): void
    {
        $libelle = trim($libelle);
        if ($libelle === '' || mb_strlen($libelle) > 100) {
            throw new InvalidArgumentException('Le libellé est obligatoire (100 caractères maximum).');
        }
        $this->libelle = $libelle;
    }

    public function setPrix(float $prix): void
    {
        if ($prix < 0) {
            throw new InvalidArgumentException('Le prix ne peut pas être négatif.');
        }
        $this->prix = $prix;
    }

    public function setQuantite(int $quantite): void
    {
        if ($quantite < 0) {
            throw new InvalidArgumentException('La quantité ne peut pas être négative.');
        }
        $this->quantite = $quantite;
    }

    public function setSeuilAlerte(int $seuil): void
    {
        if ($seuil < 0) {
            throw new InvalidArgumentException("Le seuil d'alerte ne peut pas être négatif.");
        }
        $this->seuilAlerte = $seuil;
    }

    public function setCategorieId(?int $categorieId): void
    {
        $this->categorieId = $categorieId;
    }

    /** true si le stock a atteint (ou passé sous) le seuil d'alerte. */
    public function estEnAlerte(): bool
    {
        return $this->quantite <= $this->seuilAlerte;
    }

    public function __toString(): string
    {
        return sprintf(
            '%s — %s DH (stock : %d)',
            $this->libelle,
            number_format($this->prix, 2, ',', ' '),
            $this->quantite
        );
    }
}