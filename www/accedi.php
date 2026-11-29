<?php
// session_start avvia (o riprende) la sessione
// la sessione è uno spazio sul server dove PHP ricorda dei dati tra una pagina e l'altra
// il browser riceve solo un cookie con il codice della sessione, i dati veri restano sul server
// si usa con l'array $_SESSION, che rimane uguale in tutte le pagine finché non si fa logout
session_start();

require_once "connessione.php"; // include il file connessione.php per avere accesso alla variabile $pdo
require_once "Utente.php"; // include la classe Utente e la funzione leggiUtenteDaUsername

$errore = ""; // messaggio da mostrare se il login non va a buon fine

// esegue il codice quando viene premuto Accedi
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = $_POST["username"] ?? "";
    $password = $_POST["password"] ?? "";

    $utente = leggiUtenteDaUsername($pdo, $username); // funzione in Utente.php, restituisce null se l'utente non esiste

    // l'utente deve esistere E la password deve corrispondere all'hash salvato
    // verificaPassword è un metodo della classe Utente (in Utente.php) che usa password_verify
    if ($utente && $utente->verificaPassword($password)) {
        // cambia il codice della sessione dopo il login, così un codice vecchio non può essere riusato da altri
        session_regenerate_id(true);

        // salva nella sessione chi ha fatto l'accesso: da qui in poi tutte le pagine lo sanno
        $_SESSION["id_utente"] = $utente->id;
        $_SESSION["username"] = $utente->username;

        header("Location: index.php"); // accesso fatto, torna alla home
        exit;
    } else {
        // non diciamo se è sbagliato il nome o la password, così chi prova a indovinare non sa quale dei due esiste
        $errore = "Nome utente o password sbagliati.";
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accedi</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <?php include "menu.php"; ?>

    <h1>Accedi</h1>

    <?php
    if ($errore !== "") { // se c'è un errore lo mostra sopra il form
        echo "<p class='errore'>" . htmlspecialchars($errore) . "</p>";
    }
    ?>

    <form method="post" action="accedi.php">
        <label for="username">Nome utente</label>
        <input type="text" id="username" name="username" maxlength="50" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Accedi</button>
    </form>

    <!-- collegamento alla pagina di registrazione -->
    <p>Non hai un account? <a href="registrati.php">Registrati</a></p>
</body>
</html>
