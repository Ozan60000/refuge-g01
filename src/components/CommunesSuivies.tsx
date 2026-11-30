import {useState} from "react";
import {mockCommunes, mockCommunesSuivies} from "../JeuEssai.ts";
import type {Utilisateur} from "../utils.ts";

export default function CommunesSuivies({user}: { user: Utilisateur }) {
    // Liste des id des communes que l'utilisateur suit déjà
    const [suivies, setSuivies] = useState<number[]>(
        mockCommunesSuivies.filter(s => s.utilisateurId == user.id).map(s => s.communeId)
    );

    const changer = (communeId: number, coche: boolean) => {
        // TODO : enregistrer dans la base avec l'API quand elle sera prête
        if (coche) {
            mockCommunesSuivies.push({utilisateurId: user.id, communeId: communeId});
            setSuivies([...suivies, communeId]);
        } else {
            const index = mockCommunesSuivies.findIndex(s => s.utilisateurId == user.id && s.communeId == communeId);
            mockCommunesSuivies.splice(index, 1);
            setSuivies(suivies.filter(id => id != communeId));
        }
    }

    return (
        <div className="border rounded-3 p-3 bg-white mt-3">
            <h2 className="h5">Communes suivies</h2>
            <p className="small">Vous serez prévenu quand une alerte concerne une de ces communes.</p>
            {mockCommunes.map(c => (
                <div key={c.id}>
                    <input type="checkbox" id={"commune-" + c.id} checked={suivies.includes(c.id)}
                           onChange={e => changer(c.id, e.target.checked)}/>
                    <label className="ms-2" htmlFor={"commune-" + c.id}>{c.nom}</label>
                </div>
            ))}
        </div>
    )
}
