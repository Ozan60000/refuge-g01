import {Link} from "react-router";
import {Marker, Popup} from "react-leaflet";
import CarteComp from "../components/Carte.tsx";
import Bouton, {varianteBouton} from "../components/Bouton.tsx";
import {mockAlertes, mockCentres} from "../JeuEssai.ts";
import {useState} from "react";

export default function Home() {
    // On garde la date du moment où la page s'ouvre
    const [maintenant] = useState(() => new Date());
    // On garde seulement les alertes qui ne sont pas encore expirées
    const alertesEnCours = mockAlertes.filter(a => a.date_expiration > maintenant);
    const centresOuverts = mockCentres.filter(c => c.etat == "Ouvert");

    return (
        <>
            <div className="bg-warning-subtle text-center p-2 small">
                Prototype pédagogique, données fictives. En cas d'urgence réelle, appelez le 112 ou le 18.
            </div>

            {alertesEnCours.length > 0 &&
                <div className="border border-2 border-danger rounded-3 p-3 m-3">
                    <p className="fw-bold text-danger mb-1">Alerte en cours</p>
                    <p className="mb-1">{alertesEnCours[0].message}</p>
                    <Link to="/alertes">Voir toutes les alertes ({alertesEnCours.length})</Link>
                </div>
            }

            <h1 className="text-center mt-3">Trouver un hébergement d'urgence</h1>
            <p className="text-center">
                {centresOuverts.length} centres ouverts en ce moment autour d'Amiens.
            </p>

            <div className="d-flex justify-content-center gap-3 mb-3">
                <Link to="/trouver-centre">
                    <Bouton variante={varianteBouton.primaire} text="Trouver un hébergement"/>
                </Link>
                <Link to="/carte">
                    <Bouton variante={varianteBouton.secondaire} text="Voir la carte"/>
                </Link>
            </div>

            <div className="d-flex justify-content-center m-2">
                <CarteComp height="350px" width="100%" zoom={12}>
                    {centresOuverts.map(c =>
                        <Marker key={c.id} position={c.position}>
                            <Popup>
                                {c.nom} <br/>
                                {c.places_dispo} places libres <br/>
                                <Link to={"/centre/" + c.id}>Voir le centre</Link>
                            </Popup>
                        </Marker>
                    )}
                </CarteComp>
            </div>
        </>
    )
}
