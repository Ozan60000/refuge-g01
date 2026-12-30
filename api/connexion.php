<?php
// Connexion à la base de données avec PDO
// Ce fichier est inclus au début de chaque page de l'API

require_once __DIR__ . "/config.php";

// Toutes les réponses de l'API sont en JSON
header("Content-Type: application/json; charset=utf-8");

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOTE;dbname=$DB_NOM;charset=utf8mb4",
        $DB_UTILISATEUR,
        $DB_MDP
    );
    // En cas d'erreur SQL, PDO lance une exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Les résultats sont des tableaux avec le nom des colonnes
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["erreur" => "Connexion à la base impossible"]);
    exit;
}

// Heure de Paris pour PHP et pour la base, même si le serveur est réglé autrement
date_default_timezone_set("Europe/Paris");
$pdo->exec("SET time_zone = '" . date("P") . "'");
