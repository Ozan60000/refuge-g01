<?php
// Fonctions utilisées par les pages de l'API qui ont besoin de la session
require_once __DIR__ . "/connexion.php";

// Si une requête plante, on ne montre pas l'erreur SQL au visiteur
set_exception_handler(function () {
    erreur(500, "Erreur du serveur, réessayez plus tard");
});

// Le cookie n'est pas lisible en JavaScript et ne marche pas depuis un autre site
session_set_cookie_params([
    "httponly" => true,
    "samesite" => "Strict",
    "secure" => isset($_SERVER["HTTPS"])
]);
session_start();

// Renvoie un message d'erreur et arrête la page
function erreur($code, $message) {
    http_response_code($code);
    echo json_encode(["erreur" => $message]);
    exit;
}

// Lit le JSON envoyé en POST par le site
function lireDonnees() {
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        erreur(405, "Il faut utiliser POST");
    }
    $donnees = json_decode(file_get_contents("php://input"), true);
    if (!is_array($donnees)) {
        erreur(400, "Données invalides");
    }
    return $donnees;
}

// Récupère un texte obligatoire et vérifie sa longueur
function lireTexte($donnees, $champ, $max) {
    $texte = $donnees[$champ] ?? "";
    if (!is_string($texte) || trim($texte) == "") {
        erreur(400, "Le champ " . $champ . " est obligatoire");
    }
    $texte = trim($texte);
    if (mb_strlen($texte) > $max) {
        erreur(400, "Le champ " . $champ . " est trop long (" . $max . " caractères maximum)");
    }
    return $texte;
}

// Récupère une liste d'identifiants, par exemple les besoins cochés
function lireListe($donnees, $champ) {
    $liste = $donnees[$champ] ?? [];
    if (!is_array($liste)) {
        erreur(400, "Le champ " . $champ . " est invalide");
    }
    return array_unique(array_map("intval", $liste));
}

// Un mot de passe doit avoir une longueur minimum, une lettre et un chiffre
function verifierMdp($mdp, $longueur) {
    if (!is_string($mdp) || strlen($mdp) < $longueur
        || !preg_match("/[a-zA-Z]/", $mdp) || !preg_match("/[0-9]/", $mdp)) {
        erreur(400, "Le mot de passe doit avoir au moins " . $longueur . " caractères, avec une lettre et un chiffre");
    }
}

// Cherche un compte actif, sans le mot de passe
function chercherUtilisateur($pdo, $id) {
    $requete = $pdo->prepare("SELECT u.user_id AS id,
                                     u.last_name AS nom,
                                     u.first_name AS prenom,
                                     u.username AS pseudo,
                                     u.email,
                                     u.alert_consent AS accord_alertes,
                                     r.role_name AS role,
                                     r.permission_level AS niveau
                                FROM users u
                                JOIN roles r ON r.role_id = u.role_id
                               WHERE u.user_id = :id
                                 AND u.is_active = TRUE");
    $requete->execute(["id" => $id]);
    return $requete->fetch();
}

// Renvoie l'utilisateur de la session, ou null s'il n'est pas connecté
function utilisateurConnecte($pdo) {
    if (!isset($_SESSION["user_id"])) {
        return null;
    }
    // Déconnexion après 15 minutes sans rien faire
    if (time() - $_SESSION["derniere_action"] > 15 * 60) {
        $_SESSION = [];
        return null;
    }
    $_SESSION["derniere_action"] = time();

    // On relit la base à chaque fois, comme ça un compte désactivé est bloqué tout de suite
    $user = chercherUtilisateur($pdo, $_SESSION["user_id"]);
    return $user ? $user : null;
}

// Bloque la page si l'utilisateur n'a pas le bon niveau
// 1 = inscrit, 2 = agent, 3 = administrateur
function verifierNiveau($pdo, $niveau) {
    $user = utilisateurConnecte($pdo);
    if (!$user) {
        erreur(401, "Vous devez vous connecter");
    }
    if ($user["niveau"] < $niveau) {
        erreur(403, "Vous n'avez pas le droit de faire cette action");
    }
    return $user;
}

// Garde un compte en session après la connexion ou l'inscription
function ouvrirSession($id) {
    session_regenerate_id(true);
    $_SESSION["user_id"] = $id;
    $_SESSION["derniere_action"] = time();
}

// Ajoute une ligne dans le journal
// $cible est la colonne à remplir (target_center_id, target_incident_id...)
function ajouterJournal($pdo, $user, $action, $description, $cible, $id) {
    $colonnes = ["target_user_id", "target_center_id", "target_incident_id", "target_alert_id"];
    if (!in_array($cible, $colonnes)) {
        return;
    }
    $requete = $pdo->prepare("INSERT INTO audit_logs (action_type, description, actor_user_id, $cible)
                              VALUES (:action, :description, :auteur, :id)");
    $requete->execute([
        "action" => $action,
        "description" => $description,
        "auteur" => $user["id"],
        "id" => $id
    ]);
}
