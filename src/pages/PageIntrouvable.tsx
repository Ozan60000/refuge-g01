import {Link} from "react-router";

// Affichée quand l'adresse ne correspond à aucune page
export default function PageIntrouvable() {
    return (
        <div className="text-center mt-5">
            <h1>Page introuvable</h1>
            <p>Cette page n'existe pas.</p>
            <Link to="/">Retour à l'accueil</Link>
        </div>
    )
}
