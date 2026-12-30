<?php
// Liste des zones de la carte
require_once __DIR__ . "/connexion.php";
require_once __DIR__ . "/zones_fonctions.php";

$zones = [];
$lignes = $pdo->query("SELECT zone_id, zone_name, boundary_wkt FROM zones ORDER BY zone_name")->fetchAll();
foreach ($lignes as $ligne) {
    $zones[] = [
        "id" => $ligne["zone_id"],
        "nom" => $ligne["zone_name"],
        "perimetre" => wktVersPoints($ligne["boundary_wkt"])
    ];
}
echo json_encode($zones);
