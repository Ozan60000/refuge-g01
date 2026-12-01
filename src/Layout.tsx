import NavBar from "./components/Navbar.tsx";
import {Link, Outlet} from "react-router";

export default function Layout() {
    return (
        <>
            <NavBar/>
            <div className="main-content">
                <Outlet/>
            </div>
            <footer className="text-center small py-3 mt-4 border-top">
                REFUGE - SAE S3 groupe 01 - IUT d'Amiens
                {" | "}<Link to="/mentions-legales">Mentions légales</Link>
                {" | "}<Link to="/confidentialite">Confidentialité</Link>
            </footer>
        </>
    )
}
