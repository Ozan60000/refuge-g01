<?php
// Fonctions pour les zones dessinées sur la carte
// Dans la base une zone est un texte WKT avec la longitude puis la latitude
// Leaflet veut l'inverse, la latitude puis la longitude

// "POLYGON((2.62 50.01, 2.68 50.01))" devient [[50.01, 2.62], [50.01, 2.68]]
function wktVersPoints($wkt) {
    $texte = str_replace(["POLYGON((", "))"], "", $wkt);
    $points = [];
    foreach (explode(",", $texte) as $couple) {
        $valeurs = explode(" ", trim($couple));
        $points[] = [(float) $valeurs[1], (float) $valeurs[0]];
    }
    return $points;
}

// Fait le chemin inverse, avec une vérification des points
function pointsVersWkt($points) {
    if (!is_array($points) || count($points) < 3 || count($points) > 50) {
        erreur(400, "La zone doit avoir entre 3 et 50 points");
    }
    $couples = [];
    foreach ($points as $point) {
        $lat = $point[0] ?? null;
        $lon = $point[1] ?? null;
        if (!is_numeric($lat) || !is_numeric($lon) || abs($lat) > 90 || abs($lon) > 180) {
            erreur(400, "Un point de la zone est invalide");
        }
        $couples[] = round($lon, 6) . " " . round($lat, 6);
    }
    // Le dernier point doit être le même que le premier pour fermer la zone
    if ($couples[0] != $couples[count($couples) - 1]) {
        $couples[] = $couples[0];
    }
    return "POLYGON((" . implode(", ", $couples) . "))";
}

// Milieu d'une zone (moyenne des points)
function milieuZone($points) {
    $lat = 0;
    $lon = 0;
    foreach ($points as $point) {
        $lat = $lat + $point[0];
        $lon = $lon + $point[1];
    }
    return [$lat / count($points), $lon / count($points)];
}

// Distance en km entre deux points avec la formule de Haversine
function distanceKm($a, $b) {
    $dLat = deg2rad($b[0] - $a[0]);
    $dLon = deg2rad($b[1] - $a[1]);
    $x = sin($dLat / 2) ** 2 + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLon / 2) ** 2;
    return 6371 * 2 * asin(sqrt($x));
}

// Zones touchées par un incident
function zonesIncident($pdo, $id) {
    $requete = $pdo->prepare("SELECT z.zone_id AS id, z.zone_name AS nom, z.boundary_wkt
                                FROM zones z
                                JOIN incident_zones iz ON iz.zone_id = z.zone_id
                               WHERE iz.incident_id = :id");
    $requete->execute(["id" => $id]);
    $zones = [];
    foreach ($requete->fetchAll() as $zone) {
        $zones[] = [
            "id" => $zone["id"],
            "nom" => $zone["nom"],
            "perimetre" => wktVersPoints($zone["boundary_wkt"])
        ];
    }
    return $zones;
}
