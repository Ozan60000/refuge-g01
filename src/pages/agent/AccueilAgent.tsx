import {useContext} from "react";
import {Link} from "react-router";
import {Table} from "react-bootstrap";
import {UserContext} from "../../utils.ts";
import {mockCentres} from "../../JeuEssai.ts";

export default function AccueilAgent() {
    const user = useContext(UserContext)?.user;

    // Seuls les agents (niveau 2) et les admins peuvent venir ici
    if (!user || user.Role.permissions < 2) {
        return (
            <div className="text-center mt-5">
                <p>Cette page est réservée aux agents.</p>
                <Link to="/login">Se connecter avec un compte agent</Link>
            </div>
        )
    }

    // TODO : charger les centres depuis l'API
    return (
        <div className="container">
            <h1 className="text-center">Espace agent</h1>
            <p className="text-center">Bonjour {user.prenom}, voici les centres que vous pouvez mettre à jour.</p>

            <Table striped bordered hover responsive className="mt-3">
                <thead>
                <tr>
                    <th>Centre</th>
                    <th>Commune</th>
                    <th>État</th>
                    <th>Places libres</th>
                    <th>Mis à jour le</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                {mockCentres.map(c => (
                    <tr key={c.id}>
                        <td>{c.nom}</td>
                        <td>{c.commune.nom}</td>
                        <td>{c.etat}</td>
                        <td>{c.places_dispo} / {c.capacite_max}</td>
                        <td>{c.date_maj.toLocaleString("fr-fr")}</td>
                        <td><Link to={"/agent/centre/" + c.id}>Modifier</Link></td>
                    </tr>
                ))}
                </tbody>
            </Table>
        </div>
    )
}
