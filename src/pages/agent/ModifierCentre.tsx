import {useContext, useState} from "react";
import {Link, useParams} from "react-router";
import {type StatutCentre, UserContext} from "../../utils.ts";
import {mockCentres} from "../../JeuEssai.ts";

export default function ModifierCentre() {
    const user = useContext(UserContext)?.user;
    const id: number = Number(useParams().id);
    const centre = mockCentres.find(c => c.id === id);

    const [etat, setEtat] = useState<StatutCentre>(centre ? centre.etat : "Fermé");
    const [places, setPlaces] = useState<number>(centre ? centre.places_dispo : 0);
    const [erreur, setErreur] = useState<string>("");
    const [message, setMessage] = useState<string>("");

    if (!user || user.Role.permissions < 2) {
        return <p className="text-center mt-5">Cette page est réservée aux agents.</p>
    }
    if (!centre) {
        return <p className="text-center mt-5">Erreur : centre pas trouvé ou non-existant</p>
    }

    const enregistrer = () => {
        setMessage("");
        // Mêmes règles que les contraintes CHECK de la base
        if (places < 0 || places > centre.capacite_max) {
            setErreur("Le nombre de places doit être entre 0 et " + centre.capacite_max + ".");
            return;
        }
        if (etat == "Complet" && places != 0) {
            setErreur("Un centre complet doit avoir 0 place libre.");
            return;
        }
        setErreur("");

        // TODO : envoyer la modification à l'API (UPDATE centers)
        const index = mockCentres.findIndex(c => c.id === id);
        mockCentres[index] = {...centre, etat: etat, places_dispo: places, date_maj: new Date()};
        setMessage("Centre mis à jour.");
    }

    return (
        <div className="container" style={{maxWidth: "500px"}}>
            <h1 className="text-center h3">Modifier : {centre.nom}</h1>
            <p className="text-center small">Capacité maximale : {centre.capacite_max} places</p>

            <form className="d-flex flex-column" onSubmit={e => {
                e.preventDefault();
                enregistrer();
            }}>
                <label htmlFor="etat">État du centre</label>
                <select id="etat" className="mb-3" value={etat}
                        onChange={e => {
                            const nouvelEtat = e.target.value as StatutCentre;
                            setEtat(nouvelEtat);
                            // Si le centre est complet, il n'y a plus de place
                            if (nouvelEtat == "Complet") setPlaces(0);
                        }}>
                    <option value="Ouvert">Ouvert</option>
                    <option value="Complet">Complet</option>
                    <option value="Fermé">Fermé</option>
                </select>

                <label htmlFor="places">Places libres</label>
                <input id="places" className="mb-3" type="number" min={0} max={centre.capacite_max} value={places}
                       onChange={e => setPlaces(Number(e.target.value))}/>

                {erreur != "" && <p className="text-danger">{erreur}</p>}
                {message != "" && <p className="text-success">{message}</p>}
                <button>Enregistrer</button>
            </form>

            <p className="text-center mt-3"><Link to="/agent">Retour à l'espace agent</Link></p>
        </div>
    )
}
