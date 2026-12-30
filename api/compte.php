<?php
// Besoins, zones suivies et centres enregistrés de l'utilisateur connecté
require_once __DIR__ . "/fonctions.php";
$user = verifierNiveau($pdo, 1);

$requete = $pdo->prepare("SELECT need_id FROM user_needs WHERE user_id = :id");
$requete->execute(["id" => $user["id"]]);
$besoins = $requete->fetchAll(PDO::FETCH_COLUMN);

$requete = $pdo->prepare("SELECT zone_id FROM user_monitored_zones WHERE user_id = :id");
$requete->execute(["id" => $user["id"]]);
$zones = $requete->fetchAll(PDO::FETCH_COLUMN);

$requete = $pdo->prepare("SELECT c.center_id AS id,
                                 c.center_name AS nom,
                                 ci.city_name AS commune_nom,
                                 c.status AS etat,
                                 c.available_places AS places_dispo
                            FROM user_favorite_centers uf
                            JOIN centers c ON c.center_id = uf.center_id
                            JOIN cities ci ON ci.city_id = c.city_id
                           WHERE uf.user_id = :id
                           ORDER BY c.center_name");
$requete->execute(["id" => $user["id"]]);
$centres = $requete->fetchAll();

echo json_encode(["besoins" => $besoins, "zones" => $zones, "centres" => $centres]);
