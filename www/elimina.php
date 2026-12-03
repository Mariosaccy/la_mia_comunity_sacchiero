<?php
// pagina riservata: controllo_accesso.php avvia la sessione e, se non si è fatto l'accesso, manda ad accedi.php
require_once "controllo_accesso.php";
require_once "connessione.php"; // include il file connessione.php per avere accesso alla variabile $pdo, once perché non vogliamo includerlo più volte
require_once "Post.php";

// l'id arriva dal pulsante Elimina (get) o dalla conferma (post)
$id = $_POST["id"] ?? $_GET["id"] ?? "";
$post = leggiPostDaId($pdo, $id); // legge il post dal database, se l'id non esiste torna null

// se l'id non esiste, oppure il post non è dell'utente che ha fatto l'accesso, torna a gestione.php
// il controllo serve perché l'id si può scrivere a mano nell'indirizzo (elimina.php?id=5)
// appartieneA è un metodo di Post (in Post.php)
if (!$post || !$post->appartieneA($_SESSION["id_utente"])) {
    header("Location: gestione.php");
    exit;
}

// esegue il codice quando viene premuto Sì, elimina
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $post->elimina($pdo);

    header("Location: gestione.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elimina un post</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <?php include "menu.php"; // la barra di navigazione, cambia se si è fatto l'accesso oppure no ?>

    <h1>Elimina un post</h1>

    <p>Vuoi davvero eliminare il post "<?php echo htmlspecialchars($post->titolo); ?>"?</p>

    <div class="azioni">
        <form method="post" action="elimina.php">
            <input type="hidden" name="id" value="<?php echo $post->id; ?>">
            <button type="submit">Sì, elimina</button>
        </form>
        <form method="get" action="gestione.php">
            <button type="submit">No, annulla</button>
        </form>
    </div>
</body>
</html>
