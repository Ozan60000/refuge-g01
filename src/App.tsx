import {Route, Routes} from "react-router";
import Layout from "./Layout.tsx";
import Home from "./pages/Home.tsx";
import Carte from "./pages/Carte.tsx";
import TrouverHebergement from "./pages/TrouverHebergement.tsx";
import Alertes from "./pages/Alertes.tsx";
import Connexion from "./pages/Connexion.tsx"
import Centre from "./pages/Centre.tsx"
import Inscription from "./pages/Inscription.tsx";
import Incident from "./pages/Incident.tsx";
import MonCompte from "./pages/MonCompte.tsx";
import MentionsLegales from "./pages/MentionsLegales.tsx";
import Confidentialite from "./pages/Confidentialite.tsx";
import AccueilAgent from "./pages/agent/AccueilAgent.tsx";
import ModifierCentre from "./pages/agent/ModifierCentre.tsx";
import PageIntrouvable from "./pages/PageIntrouvable.tsx";
import "bootstrap/dist/css/bootstrap.min.css";
import "./css/refuge.css";
import "./css/App.css";
import {useState} from "react";
import {UserContext, type Utilisateur} from "./utils.ts";

export default function App() {
    const [user, setUser] = useState<Utilisateur | null>(null);

    return (
        <UserContext value={{user: user, setUser: setUser}}>
            <Routes>
                <Route path={"/"} element={<Layout/>}>
                    <Route index element={<Home/>}/>
                    <Route path={"/carte"} element={<Carte/>}/>
                    <Route path={"/trouver-centre"} element={<TrouverHebergement/>}/>
                    <Route path={"/alertes"} element={<Alertes/>}/>
                    <Route path={"/login"} element={<Connexion/>}/>
                    <Route path={"/inscription"} element={<Inscription/>}/>
                    <Route path={"/centre/:id"} element={<Centre/>}/>
                    <Route path={"/incident/:id"} element={<Incident/>}/>
                    <Route path={"/mon-compte"} element={<MonCompte/>}/>
                    <Route path={"/mentions-legales"} element={<MentionsLegales/>}/>
                    <Route path={"/confidentialite"} element={<Confidentialite/>}/>
                    <Route path={"/agent"} element={<AccueilAgent/>}/>
                    <Route path={"/agent/centre/:id"} element={<ModifierCentre/>}/>
                    <Route path={"*"} element={<PageIntrouvable/>}/>
                </Route>
            </Routes>
        </UserContext>
    );
}

// TODO : Adapter la prise de données avec la vraie BDD quand disponible