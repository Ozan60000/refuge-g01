import {useContext, useState} from "react";
import {UserContext} from "../utils.ts";
import {seConnecter} from "../api.ts";

export default function FormulaireConnexion() {
    const [mail, setMail] = useState<string>("")
    const [pwd, setPwd] = useState<string>("")
    const [erreur, setErreur] = useState<string>("")
    const context = useContext(UserContext);

    const valider = async () => {
        const resultat = await seConnecter(mail, pwd);
        if (resultat.user) {
            context?.setUser(resultat.user);
            setErreur("");
        } else {
            setErreur(resultat.erreur);
        }
        setPwd("");
    }

    return (
        <>
            <form className="mt-5 d-flex flex-column justify-content-center" onSubmit={e => {
                e.preventDefault();
                valider();
            }}>
                <input className="m-2" type="email" placeholder="Mail" value={mail}
                       onChange={e => setMail(e.target.value)}/>
                <input className="m-2" type="password" placeholder="Mot de passe" value={pwd}
                       onChange={e => setPwd(e.target.value)}/>
                {erreur != "" && <p className="text-center text-danger">{erreur}</p>}
                <button>Valider</button>
            </form>
        </>
    )
}
