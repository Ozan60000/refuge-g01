import {useState} from "react";
import {Link} from "react-router";
import {mockAlertes} from "../JeuEssai.ts";
import type {Alerte} from "../utils.ts";

// Texte et couleur Bootstrap du badge selon le type d'alerte
function badgeType(type: string) {
    if (type == "ALERTE") return {texte: "Alerte", couleur: "danger"};
    if (type == "CONSIGNE_OFFICIELLE") return {texte: "Consigne officielle", couleur: "primary"};
    if (type == "RECOMMANDATION") return {texte: "Recommandation", couleur: "warning"};
    return {texte: "Information", couleur: "secondary"};
}

function CarteAlerte({alerte}: { alerte: Alerte }) {
    const badge = badgeType(alerte.type);
    return (
        <div className="border border-2 p-3 my-2 rounded-3 border-danger-subtle bg-white">
            <span className={"badge text-bg-" + badge.couleur + " mb-2"}>{badge.texte}</span>
            <p className="mb-1">{alerte.message}</p>
            <p className="small mb-1">
                {alerte.commune.nom} - émise le {alerte.date_publication.toLocaleString("fr-fr")}
            </p>
            <p className="small mb-1">Valable jusqu'au {alerte.date_expiration.toLocaleString("fr-fr")}</p>
            <Link className="small" to={"/incident/" + alerte.incident.id}>Voir l'incident</Link>
        </div>
    )
}

export default function Alertes() {
    // On garde la date du moment où la page s'ouvre
    const [maintenant] = useState(() => new Date());

    // Les plus récentes en premier
    const triees = [...mockAlertes].sort((a, b) => b.date_publication.getTime() - a.date_publication.getTime());
    const enCours = triees.filter(a => a.date_expiration > maintenant);
    const passees = triees.filter(a => a.date_expiration <= maintenant);

    return (
        <div className="container">
            <h1 className="text-center">Alertes</h1>

            <h2 className="h4 mt-4">En cours ({enCours.length})</h2>
            {enCours.length == 0 && <p>Aucune alerte en cours.</p>}
            {enCours.map(a => <CarteAlerte key={a.id} alerte={a}/>)}

            <h2 className="h4 mt-4">Historique ({passees.length})</h2>
            {passees.length == 0 && <p>Aucune alerte passée.</p>}
            {passees.map(a => <CarteAlerte key={a.id} alerte={a}/>)}
        </div>
    )
}
