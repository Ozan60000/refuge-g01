export default function Confidentialite() {
    return (
        <div className="container" style={{maxWidth: "800px"}}>
            <h1 className="text-center">Confidentialité</h1>

            <h2 className="h5 mt-4">Sans compte</h2>
            <p>
                On peut utiliser REFUGE sans créer de compte. Si vous acceptez de donner votre position,
                elle sert seulement à afficher les centres les plus proches. Elle n'est pas enregistrée.
            </p>

            <h2 className="h5 mt-4">Avec un compte</h2>
            <p>
                Pour créer un compte, on demande seulement un mail et un mot de passe.
                Le mot de passe est enregistré sous forme chiffrée (haché), jamais en clair.
                Les communes suivies et les besoins (PMR, enfants, animaux) servent uniquement
                à adapter les alertes et la recherche.
            </p>

            <h2 className="h5 mt-4">Vos droits</h2>
            <p>
                Vous pouvez demander la suppression de votre compte à tout moment.
                Les comptes inactifs depuis plus de 3 ans sont anonymisés.
            </p>
        </div>
    )
}
