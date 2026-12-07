import Container from "react-bootstrap/Container";
import {Navbar, Nav} from "react-bootstrap";
import {Link} from "react-router";
import {useContext} from "react";
import {UserContext} from "../utils.ts";
import logoBlanc from "../assets/refuge-logo-blanc.svg";

export default function NavBar() {
    const user = useContext(UserContext)?.user;

    return (
        <Navbar className="container-navbar" style={{backgroundColor: "var(--nuit)"}} data-bs-theme="dark" expand="lg">
            <Container>
                <Navbar.Brand as={Link} to="/">
                    <img
                        alt=""
                        src={logoBlanc}
                        width="32%"
                        height="32%"
                        className="d-inline-block align-top"
                    />{" "}
                </Navbar.Brand>
                <Navbar.Toggle aria-controls="basic-navbar-nav"/>
                <Navbar.Collapse id="basic-navbar-nav">
                    <Nav className="me-auto">
                        <Nav.Link as={Link} to="/trouver-centre">Trouver un hébergement</Nav.Link>
                        <Nav.Link as={Link} to="/carte">Carte des hébergements</Nav.Link>
                        <Nav.Link as={Link} to="/alertes">Historique des alertes</Nav.Link>
                        {/* Lien visible seulement pour les agents et les admins */}
                        {user && user.Role.permissions >= 2 &&
                            <Nav.Link as={Link} to="/agent">Espace agent</Nav.Link>}
                        {/* Si on est connecté on affiche "Mon compte", sinon "Connexion" */}
                        {user
                            ? <Nav.Link as={Link} to="/mon-compte">Mon compte</Nav.Link>
                            : <Nav.Link as={Link} to="/login">Connexion</Nav.Link>}
                    </Nav>
                </Navbar.Collapse>
            </Container>
        </Navbar>
    );
}
