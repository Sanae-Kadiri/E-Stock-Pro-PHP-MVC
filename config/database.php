<?php
// config/database.php — Connexion PDO (classe ConnexionBDD) + fonction e()

class ConnexionBDD
{
    private const HOST = 'localhost';
    private const DB   = 'gestion_stock_db';
    private const USER = 'root';
    private const PASS = ''; // vide par défaut sous XAMPP

    private static ?PDO $pdo = null; // une seule connexion partagée

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . self::HOST . ';dbname=' . self::DB . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, self::USER, self::PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }
}

/** Échappe une donnée avant de l'afficher dans du HTML (protection contre le XSS). */
function e(?string $val): string
{
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}