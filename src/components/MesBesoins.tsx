import {useState} from "react";
import {mockBesoins, mockBesoinsUtilisateurs} from "../JeuEssai.ts";
import type {Utilisateur} from "../utils.ts";

export default function MesBesoins({user}: { user: Utilisateur }) {
    // Liste des id des besoins déjà cochés par l'utilisateur
    const [besoins, setBesoins] = useState<number[]>(
        mockBesoinsUtilisateurs.filter(b => b.utilisateurId == user.id).map(b => b.besoinId)
    );
    const [message, setMessage] = useState<string>("");

    const changer = (besoinId: number, coche: boolean) => {
        if (coche) {
            setBesoins([...besoins, besoinId]);
        } else {
            setBesoins(besoins.filter(id => id != besoinId));
        }
        setMessage("");
    }

    const enregistrer = () => {
        // On enlève les anciens besoins de l'utilisateur puis on remet ceux cochés
        // TODO : envoyer à l'API quand elle sera prête
        for (let i = mockBesoinsUtilisateurs.length - 1; i >= 0; i--) {
            if (mockBesoinsUtilisateurs[i].utilisateurId == user.id) {
                mockBesoinsUtilisateurs.splice(i, 1);
            }
        }
        besoins.forEach(id => mockBesoinsUtilisateurs.push({utilisateurId: user.id, besoinId: id}));
        setMessage("Vos besoins sont enregistrés.");
    }

    return (
        <div className="border rounded-3 p-3 bg-white mt-3">
            <h2 className="h5">Mes besoins</h2>
            <p className="small">Ils servent à vous proposer en premier les centres adaptés.</p>
            {mockBesoins.map(b => (
                <div key={b.id}>
                    <input type="checkbox" id={"besoin-" + b.id} checked={besoins.includes(b.id)}
                           onChange={e => changer(b.id, e.target.checked)}/>
                    <label className="ms-2" htmlFor={"besoin-" + b.id}>{b.libelle}</label>
                </div>
            ))}
            <button className="mt-2" onClick={enregistrer}>Enregistrer</button>
            {message != "" && <p className="small text-success mt-2 mb-0">{message}</p>}
        </div>
    )
}
