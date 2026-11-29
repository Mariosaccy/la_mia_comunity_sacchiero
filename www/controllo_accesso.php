<?php
// questo file va incluso in cima alle pagine riservate a chi ha fatto l'accesso:
// inserisci.php, modifica.php, elimina.php e gestione.php
session_start(); // riprende la sessione, così possiamo leggere $_SESSION

// $_SESSION["id_utente"] viene salvato da accedi.php quando il login va bene
// se non c'è vuol dire che l'utente non ha fatto l'accesso (o ha fatto logout con esci.php)
if (!isset($_SESSION["id_utente"])) {
    header("Location: accedi.php"); // lo manda alla pagina di accesso
    exit; // exit ferma la pagina, così il resto del codice (e del form) non viene eseguito
}
?>
