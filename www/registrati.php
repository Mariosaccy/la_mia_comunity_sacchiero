<?php
// session_start avvia (o riprende) la sessione, serve per sapere nel menu se l'utente ha già fatto l'accesso
// va chiamata prima di scrivere qualsiasi HTML
session_start();

require_once "connessione.php"; // include il file connessione.php per avere accesso alla variabile $pdo
require_once "Utente.php"; // include la classe Utente e la funzione leggiUtenteDaUsername

$errore = ""; // messaggio da mostrare se qualcosa va storto, vuoto se va tutto bene

// esegue il codice quando viene premuto Registrati
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = $_POST["username"] ?? "";
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") { // controllo anche in PHP, perché required nel form si può aggirare
        $errore = "Scrivi nome utente e password.";
    } else if (leggiUtenteDaUsername($pdo, $username)) { // leggiUtenteDaUsername è in Utente.php, se trova qualcuno il nome è già preso
        $errore = "Questo nome utente è già usato, scegline un altro.";
    } else {
        // password_hash è una funzione di PHP che trasforma la password in un hash
        // PASSWORD_DEFAULT dice a PHP di usare l'algoritmo più sicuro che conosce
        // nel database salviamo solo l'hash, mai la password vera
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $utente = new Utente(null, $username, $hash); // id null perché verrà assegnato dal database
        $utente->inserisci($pdo); // metodo della classe Utente (in Utente.php)

        header("Location: accedi.php"); // registrazione fatta, manda alla pagina di accesso
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrati</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <?php include "menu.php"; ?>

    <h1>Registrati</h1>

    <?php
    if ($errore !== "") { // se c'è un errore lo mostra sopra il form
        echo "<p class='errore'>" . htmlspecialchars($errore) . "</p>";
    }
    ?>

    <form method="post" action="registrati.php">
        <label for="username">Nome utente</label>
        <!-- maxlength 50 come la colonna username della tabella utenti -->
        <input type="text" id="username" name="username" maxlength="50" required>

        <label for="password">Password</label>
        <!-- type="password" nasconde i caratteri mentre si scrive -->
        <input type="password" id="password" name="password" required>

        <button type="submit">Registrati</button>
    </form>

    <!-- collegamento alla pagina di accesso -->
    <p>Hai già un account? <a href="accedi.php">Accedi</a></p>
</body>
</html>
