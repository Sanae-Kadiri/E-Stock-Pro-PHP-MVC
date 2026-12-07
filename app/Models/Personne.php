<?php
namespace App\Models;

use InvalidArgumentException;

abstract class Personne
{
    protected string $nom;
    protected string $prenom;
    protected string $email;

    public function __construct(string $nom, string $prenom, string $email)
    {
        $this->setNom($nom);
        $this->setPrenom($prenom);
        $this->setEmail($email);
    }

    public function getNom(): string    { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getEmail(): string  { return $this->email; }

    public function setNom(string $nom): void
    {
        $nom = trim($nom);
        if ($nom === '' || mb_strlen($nom) > 50) {
            throw new InvalidArgumentException('Le nom est obligatoire (50 caractères maximum).');
        }
        $this->nom = $nom;
    }

    public function setPrenom(string $prenom): void
    {
        $prenom = trim($prenom);
        if ($prenom === '' || mb_strlen($prenom) > 50) {
            throw new InvalidArgumentException('Le prénom est obligatoire (50 caractères maximum).');
        }
        $this->prenom = $prenom;
    }

    public function setEmail(string $email): void
    {
        $email = trim($email);
        if (mb_strlen($email) > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Adresse e-mail invalide.');
        }
        $this->email = $email;
    }

    /** Méthode abstraite : chaque classe fille DOIT la définir (polymorphisme). */
    abstract public function getRole(): string;

    /** Méthode magique : appelée quand on fait echo $personne. */
    public function __toString(): string
    {
        return $this->prenom . ' ' . mb_strtoupper($this->nom);
    }
}