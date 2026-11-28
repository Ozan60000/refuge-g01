import {Link, useParams} from "react-router";
import {Polygon} from "react-leaflet";
import CarteComp from "../components/Carte.tsx";
import {mockAlertes, mockIncidents} from "../JeuEssai.ts";

// Couleur du niveau de l'incendie (variables de refuge.css)
const couleurNiveau = (niveau: number) => {
    if (niveau >= 3) return "var(--niveau-3)"
    if (niveau == 2) return "var(--niveau-2)"
    return "var(--niveau-1)"
}

export default function Incident() {
    const id: number = Number(useParams().id)
    const incident = mockIncidents.find(i => i.id === id)

    if (!incident) return <p>Erreur : incident pas trouvé ou non-existant</p>

    // Les alertes publiées pour cet incident
    const alertes = mockAlertes.filter(a => a.incident.id === incident.id)

    return (
        <>
            <h1 className="text-center">{incident.titre}</h1>
            <div className="container">
                <p>
                    <span className="badge me-2" style={{backgroundColor: couleurNiveau(incident.niveau)}}>
                        Niveau {incident.niveau}
                    </span>
                    {incident.etat == "EN_COURS" ? "En cours" : "Terminé"}
                </p>
                <p><b>Type :</b> {incident.type}</p>
                <p><b>Début :</b> {incident.date_debut.toLocaleString("fr-fr")}</p>
                <p>{incident.description}</p>

                <h2 className="h4 mt-4">Zone concernée</h2>
                <p>{incident.zone.nom}</p>
                <div className="d-flex justify-content-center mb-3">
                    <CarteComp height="350px" width="100%" zoom={13} center={incident.zone.perimetre[0]}>
                        <Polygon color="red" positions={incident.zone.perimetre}/>
                    </CarteComp>
                </div>

                <h2 className="h4 mt-4">Alertes liées</h2>
                {alertes.length == 0 && <p>Aucune alerte pour cet incident.</p>}
                {alertes.map(a => (
                    <div key={a.id} className="border border-2 p-3 my-2 rounded-3 border-danger-subtle">
                        <p className="mb-1">{a.message}</p>
                        <p className="small mb-0">Publiée le {a.date_publication.toLocaleString("fr-fr")}</p>
                    </div>
                ))}

                <Link to="/carte">Retour à la carte</Link>
            </div>
        </>
    )
}
