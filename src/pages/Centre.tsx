import {Link, useParams} from "react-router";
import {Card} from "react-bootstrap";
import Bouton, {varianteBouton} from "../components/Bouton.tsx";
import {images, type StatutCentre, type Centre as tCentre} from "../utils.ts";
import {useEffect, useState} from "react";
import {chargerCentre} from "../api.ts";

// Donne le temps depuis la dernière mise à jour, par exemple "il y a 15 min"
function depuisQuand(date: Date): string {
    const minutes = Math.round((Date.now() - date.getTime()) / 60000);
    if (minutes < 60) return "il y a " + minutes + " min";
    const heures = Math.round(minutes / 60);
    if (heures < 24) return "il y a " + heures + " h";
    return "le " + date.toLocaleDateString("fr-fr");
}

// Couleur du texte selon l'état du centre (variables de refuge.css)
function couleurEtat(etat: StatutCentre): string {
    if (etat == "Ouvert") return "var(--ouvert-texte)";
    if (etat == "Complet") return "var(--complet-texte)";
    return "var(--ferme-texte)";
}

// Une ligne de la fiche avec son icône
function Ligne({icone, texte}: { icone: string, texte: string }) {
    return (
        <li className="d-flex align-items-center gap-2 mb-2">
            <img src={icone} alt="" width="24" height="24"/>
            <span>{texte}</span>
        </li>
    )
}

export default function Centre() {
    const id: number = Number(useParams().id)
    const [centre, setCentre] = useState<tCentre | undefined>(undefined);
    const [chargement, setChargement] = useState<boolean>(true);

    // On charge le centre depuis l'API quand l'id change
    useEffect(() => {
        chargerCentre(id).then(resultat => {
            setCentre(resultat);
            setChargement(false);
        });
    }, [id]);

    if (chargement) return <p className="text-center mt-5">Chargement...</p>
    if (!centre) return <p className="text-center mt-5">Erreur : centre pas trouvé ou non-existant</p>

    return (
        <>
            <h1 className={"text-center"}>{centre.nom}</h1>
            <div className="d-flex justify-content-center">
                <Card className="m-3" style={{width: "50%", minWidth: "320px"}}>
                    <Card.Header className="text-center">{centre.type}</Card.Header>
                    <Card.Body>
                        <Card.Title className="text-center" style={{color: couleurEtat(centre.etat)}}>
                            {centre.etat}
                        </Card.Title>
                        <ul className="list-unstyled mt-3">
                            <Ligne icone={images.position}
                                   texte={centre.adresse + ", " + centre.code_postal + " " + centre.commune.nom}/>
                            <Ligne icone={images.places}
                                   texte={centre.places_dispo + " places libres sur " + centre.capacite_max}/>
                            <Ligne icone={images.pmr} texte={"Accès PMR : " + (centre.acces_pmr ? "oui" : "non")}/>
                            <Ligne icone={images.animaux}
                                   texte={"Animaux acceptés : " + (centre.accueil_animaux ? "oui" : "non")}/>
                            <Ligne icone={images.sanitaires} texte={"Sanitaires : " + (centre.sanitaire ? "oui" : "non")}/>
                            <Ligne icone={images.restauration}
                                   texte={"Restauration : " + (centre.restauration ? "oui" : "non")}/>
                            <Ligne icone={images.horloge} texte={"Mis à jour " + depuisQuand(centre.date_maj)}/>
                        </ul>
                        <p className="small text-center mb-0">
                            Responsable : {centre.responsable.prenom} {centre.responsable.nom}
                        </p>
                    </Card.Body>
                    <Card.Footer className="text-center">
                        <Link to="/carte">
                            <Bouton variante={varianteBouton.secondaire} text="Voir sur la carte"/>
                        </Link>
                    </Card.Footer>
                </Card>
            </div>
        </>
    )
}
