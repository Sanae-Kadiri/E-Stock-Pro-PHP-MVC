<?php 
namespace App\Models;

use InvalidArgumentException;

class Utilisateur extends Personne 
{
    public const ROLE_ADMIN        = 'ADMIN';
    public const ROLE_GESTIONNAIRE = 'GESTIONNAIRE';

    private ?int $id;
    private string $motDePasse;  // toujours le HACHÉ, jamais le mot de passe en claire
    private string $role;

    public function __construct(
        string $nom,
        string $prenom,
        string $email,
        string $motDePasseHache,
        string $role = self::ROLE_GESTIONNAIRE,
        ?int $id = null
    ) {
        parent:: __construct($nom, $prenom, $email);
        $this->motDePasse = $motDePasseHache;
        $this->setRole($role);
        $this->id = $id;
    }

    /**Fabrique : crée un utillisateur à partir d'un mot de passe EN CLAIR. */
    public static function creerAvecMotDePasseClair(
        string $nom,
        string $prenom,
        string $email,
        string $motDePasseClair,
        string $role = self::ROLE_GESTIONNAIRE 
    ): self {
        return new self($nom, $prenom, $email, password_hash($motDePasseClair, PASSWORD_DEFAULT), $role);
    }

    public function getId(): ?int             { return $this->id; }
    public function getMotDePasse(): string   { return $this->motDePasse; }    
    public function getRole(): string         { return $this->role; }
    
    public function setRole(string $role): void 
    {
        if (!in_array($role, [self::ROLE_ADMIN, self::ROLE_GESTIONNAIRE], true))
            {
                throw new InvalidArgumentException('Rôle invalide.');
            }
            $this->role = $role;
    }

    public function estAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**compare le mot de passe saisi avec le haché stocké. */
    public function verifierMotDePasse(string $motDePasseClaire): bool
    {
        return password_verify($motDePasseClaire, $this->motDePasse);
    }
    
    /**Redéfinition (polymorphisme) : on réutilise celle du parent puis on ajoute le rôle. */
    public function __toString(): string
    {
        return parent::__toString() . ' (' . $this->role . ')';
    }

}