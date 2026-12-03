<?php
// Connexion d'un utilisateur
// Le site envoie en POST : {"email": "...", "mdp": "..."}

require_once __DIR__ . "/connexion.php";
session_start();

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    http_response_code(405);
    echo json_encode(["erreur" => "Utiliser POST"]);
    exit;
}

// On lit le JSON envoyé par le site
$donnees = json_decode(file_get_contents("php://input"), true);
$email = trim($donnees["email"] ?? "");
$mdp = $donnees["mdp"] ?? "";

if ($email == "" || $mdp == "") {
    http_response_code(400);
    echo json_encode(["erreur" => "Mail et mot de passe obligatoires"]);
    exit;
}

$requete = $pdo->prepare("SELECT u.user_id, u.last_name, u.first_name, u.username, u.email,
                                 u.phone_number, u.password_hash,
                                 r.role_id, r.role_name, r.permission_level
                            FROM users u
                            JOIN roles r ON r.role_id = u.role_id
                           WHERE u.email = :email
                             AND u.is_active = TRUE");
$requete->execute(["email" => $email]);
$user = $requete->fetch();

// password_verify compare le mot de passe tapé avec le haché de la base
// Même message dans les deux cas pour ne pas dire si le mail existe
if (!$user || !password_verify($mdp, $user["password_hash"])) {
    http_response_code(401);
    echo json_encode(["erreur" => "Mail ou mot de passe incorrect"]);
    exit;
}

// On garde l'utilisateur en session
session_regenerate_id(true);
$_SESSION["user_id"] = $user["user_id"];
$_SESSION["permission"] = $user["permission_level"];

$requete = $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE user_id = :id");
$requete->execute(["id" => $user["user_id"]]);

// On renvoie l'utilisateur SANS le haché du mot de passe
echo json_encode([
    "id" => $user["user_id"],
    "nom" => $user["last_name"],
    "prenom" => $user["first_name"],
    "pseudo" => $user["username"],
    "email" => $user["email"],
    "tel" => $user["phone_number"],
    "role" => [
        "id" => $user["role_id"],
        "libelle" => $user["role_name"],
        "permissions" => $user["permission_level"]
    ]
]);
