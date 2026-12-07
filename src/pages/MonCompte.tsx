import {useContext} from "react";
import {Link, useNavigate} from "react-router";
import {UserContext} from "../utils.ts";
import Bouton, {varianteBouton} from "../components/Bouton.tsx";
import CommunesSuivies from "../components/CommunesSuivies.tsx";
import MesBesoins from "../components/MesBesoins.tsx";
import {seDeconnecter} from "../api.ts";

export default function MonCompte() {
    const context = useContext(UserContext);
    const user = context?.user;
    const navigate = useNavigate();

    // Page réservée aux personnes connectées
    if (!user) {
        return (
            <div className="text-center mt-5">
                <p>Vous devez être connecté pour voir votre compte.</p>
                <Link to="/login">Se connecter</Link>
            </div>
        )
    }

    const deconnecter = () => {
        seDeconnecter();
        context?.setUser(null);
        navigate("/");
    }

    return (
        <>
            <h1 className="text-center">Mon compte</h1>
            <div className="container mt-4" style={{maxWidth: "600px"}}>
                <div className="border rounded-3 p-3 bg-white">
                    <h2 className="h5">Mes informations</h2>
                    <p className="mb-1"><b>Nom :</b> {user.nom} {user.prenom}</p>
                    <p className="mb-1"><b>Pseudo :</b> {user.pseudo}</p>
                    <p className="mb-1"><b>Mail :</b> {user.email}</p>
                    <p className="mb-1"><b>Téléphone :</b> {user.tel != "" ? user.tel : "non renseigné"}</p>
                    <p className="mb-0"><b>Rôle :</b> {user.Role.libelle}</p>
                </div>
                <CommunesSuivies user={user}/>
                <MesBesoins user={user}/>
                <div className="mt-3 text-center">
                    <Bouton variante={varianteBouton.danger} text="Se déconnecter" onClick={deconnecter}/>
                </div>
            </div>
        </>
    )
}
