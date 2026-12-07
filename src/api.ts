import type {Centre, StatutCentre, Utilisateur} from "./utils.ts";
import {mockCentres, mockUtilisateurs} from "./JeuEssai.ts";

// Ce que renvoie api/centres.php pour un centre
type CentreApi = {
    id: number;
    nom: string;
    adresse: string;
    code_postal: string;
    latitude: string;
    longitude: string;
    type: string;
    capacite_max: number;
    places_dispo: number;
    etat: string;
    date_maj: string;
    commune_id: number;
    commune_nom: string;
    commune_insee: string;
    responsable_nom: string | null;
    responsable_prenom: string | null;
    acces_pmr: number;
    accueil_animaux: number;
    sanitaire: number;
    restauration: number;
}

// Dans la base l'état est en minuscules ("ouvert"), dans le site avec une majuscule
function convertirEtat(etat: string): StatutCentre {
    if (etat == "ouvert") return "Ouvert";
    if (etat == "complet") return "Complet";
    return "Fermé";
}

// Transforme une ligne de l'API en Centre utilisable par les pages
function convertirCentre(c: CentreApi): Centre {
    const position: [number, number] = [Number(c.latitude), Number(c.longitude)];
    return {
        id: c.id,
        nom: c.nom,
        adresse: c.adresse,
        commune: {id: c.commune_id, nom: c.commune_nom, code_insee: Number(c.commune_insee), position: position},
        code_postal: Number(c.code_postal),
        position: position,
        type: c.type,
        responsable: {
            id: 0,
            nom: c.responsable_nom ?? "",
            prenom: c.responsable_prenom ?? "",
            pseudo: "",
            email: "",
            tel: "",
            mdp: "",
            Role: {id: 0, libelle: "", permissions: 0},
        },
        capacite_max: c.capacite_max,
        places_dispo: c.places_dispo,
        etat: convertirEtat(c.etat),
        acces_pmr: c.acces_pmr == 1,
        accueil_animaux: c.accueil_animaux == 1,
        sanitaire: c.sanitaire == 1,
        restauration: c.restauration == 1,
        // "2026-11-25 15:46:07" -> "2026-11-25T15:46:07" pour que JavaScript comprenne la date
        date_maj: new Date(c.date_maj.replace(" ", "T")),
    };
}

// Charge les centres depuis l'API PHP.
// Si l'API ne répond pas (XAMPP pas lancé), on garde le jeu d'essai pour que le site marche quand même.
export async function chargerCentres(): Promise<{ centres: Centre[], depuisApi: boolean }> {
    try {
        const reponse = await fetch("/api/centres.php");
        if (!reponse.ok) throw new Error("Erreur " + reponse.status);
        const donnees: CentreApi[] = await reponse.json();
        return {centres: donnees.map(convertirCentre), depuisApi: true};
    } catch {
        return {centres: mockCentres, depuisApi: false};
    }
}

// Charge un seul centre. Renvoie undefined si le centre n'existe pas.
// Si l'API ne répond pas, on cherche dans le jeu d'essai.
export async function chargerCentre(id: number): Promise<Centre | undefined> {
    try {
        const reponse = await fetch("/api/centres.php?id=" + id);
        if (reponse.status == 404) return undefined;
        if (!reponse.ok) throw new Error("Erreur " + reponse.status);
        const donnees: CentreApi = await reponse.json();
        return convertirCentre(donnees);
    } catch {
        return mockCentres.find(c => c.id === id);
    }
}

// Ce que renvoie api/login.php
type UtilisateurApi = {
    id: number;
    nom: string | null;
    prenom: string | null;
    pseudo: string | null;
    email: string;
    tel: string | null;
    role: { id: number, libelle: string, permissions: number };
}

// Connexion avec l'API.
// Renvoie l'utilisateur, ou un message d'erreur si le mail ou le mot de passe est faux.
// Si l'API ne répond pas, on vérifie dans le jeu d'essai.
export async function seConnecter(email: string, mdp: string): Promise<{ user: Utilisateur | null, erreur: string }> {
    let reponse: Response;
    let donnees;
    try {
        reponse = await fetch("/api/login.php", {
            method: "POST",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({email: email, mdp: mdp}),
        });
        // Erreur 500 ou plus : l'API (ou la base) ne marche pas
        if (reponse.status >= 500) throw new Error("Erreur " + reponse.status);
        donnees = await reponse.json();
    } catch {
        const trouve = mockUtilisateurs.find(u => u.email == email && u.mdp == mdp);
        return trouve ? {user: trouve, erreur: ""} : {user: null, erreur: "Mail ou mot de passe incorrect"};
    }

    if (!reponse.ok) {
        return {user: null, erreur: donnees.erreur};
    }

    const u: UtilisateurApi = donnees;
    return {
        user: {
            id: u.id,
            nom: u.nom ?? "",
            prenom: u.prenom ?? "",
            pseudo: u.pseudo ?? "",
            email: u.email,
            tel: u.tel ?? "",
            mdp: "", // on ne garde jamais le mot de passe dans le site
            Role: u.role,
        },
        erreur: "",
    };
}

// Déconnexion : on prévient l'API pour qu'elle ferme la session
export async function seDeconnecter() {
    try {
        await fetch("/api/logout.php");
    } catch {
        // API pas lancée : rien à faire
    }
}
