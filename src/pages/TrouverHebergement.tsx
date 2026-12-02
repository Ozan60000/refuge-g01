import {Link} from "react-router";
import type {Centre, StatutCentre} from "../utils.ts";
import {useEffect, useState} from "react";
import SelectionFiltre from "../components/SelectionFiltre.tsx";
import {Col, Row} from "react-bootstrap";
import {chargerCentres} from "../api.ts";

export type Filtres = {
    etat: StatutCentre | null;
    pmr: boolean | null;
    animaux: boolean | null;
    sanitaires: boolean | null;
}

export default function TrouverHebergement() {
    const [tousLesCentres, setTousLesCentres] = useState<Centre[]>([]);
    const [depuisApi, setDepuisApi] = useState<boolean>(false);
    const [chargement, setChargement] = useState<boolean>(true);
    const [filtre, setFiltre] = useState<Filtres>({etat: null, pmr: null, animaux: null, sanitaires: null})

    // On charge les centres une seule fois, à l'ouverture de la page
    useEffect(() => {
        chargerCentres().then(resultat => {
            setTousLesCentres(resultat.centres);
            setDepuisApi(resultat.depuisApi);
            setChargement(false);
        });
    }, []);

    // La liste filtrée est calculée à chaque affichage (plus besoin d'un useEffect)
    const {pmr, animaux, sanitaires, etat} = filtre;
    let listeCentres: Centre[] = etat == null ? tousLesCentres : tousLesCentres.filter(c => c.etat == etat)
    if (pmr) {
        listeCentres = listeCentres.filter(c => c.acces_pmr == pmr)
    }
    if (animaux) {
        listeCentres = listeCentres.filter(c => c.accueil_animaux == animaux)
    }
    if (sanitaires) {
        listeCentres = listeCentres.filter(c => c.sanitaire == sanitaires)
    }

    return (
        <>
            <h1 className={"text-center"}>Trouver un hébergement</h1>
            <p className="text-center small">
                {chargement ? "Chargement..." : depuisApi ? "Données de la base" : "Données du jeu d'essai (API non lancée)"}
            </p>
            <hr className="container border-2 rounded"/>
            <Row>
                <Col xs={6}>
                    <SelectionFiltre filtre={filtre} setFiltre={setFiltre}/>
                </Col>
                <Col xs={6}>
                    <div className={"container mt-5 d-flex justify-content-start"}>
                        <ul className={"list-unstyled"}>
                            {listeCentres.map(c =>
                                <Link className={"text-decoration-none text-dark text-center"} key={c.id}
                                      to={"/centre/" + c.id}>
                                    <li>{c.nom} - {c.commune.nom} ({c.places_dispo} places)</li>
                                </Link>
                            )}
                        </ul>
                    </div>
                </Col>
            </Row>
        </>
    )
}
