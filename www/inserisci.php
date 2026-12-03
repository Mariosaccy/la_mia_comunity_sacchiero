<?php
// pagina riservata: controllo_accesso.php avvia la sessione e, se non si è fatto l'accesso, manda ad accedi.php
require_once "controllo_accesso.php";
require_once "connessione.php"; // include il file connessione.php per avere accesso alla variabile $pdo, once perché non vogliamo includerlo più volte
require_once "Post.php";

// esegue il codice quando viene inviato il form
if ($_SERVER["REQUEST_METHOD"] === "POST") { // se il metodo della richiesta è POST, significa che il form è stato inviato
    // crea un nuovo oggetto Post: l'autore arriva dalla sessione, titolo e testo dal form (se mancano si usano valori di default)
    // nel form non c'è più il campo autore: il post viene collegato in automatico all'utente che ha fatto l'accesso
    $post = new Post(
        null, // l'id è null perché non esiste ancora, verrà assegnato dal database
        $_SESSION["id_utente"], // l'autore è l'utente che ha fatto l'accesso, il suo id è salvato nella sessione da accedi.php (controllo_accesso.php garantisce che c'è)
        $_SESSION["username"] ?? "", // il nome utente, salvato anche lui nella sessione da accedi.php: nel database non si salva (si salva solo l'id), lo vuole il costruttore
        $_POST["titolo"] ?? "", // l'operatore ?? serve per usare un valore di default se la chiave non esiste in $_POST
        $_POST["testo"] ?? "",
        null // la data viene assegnata dal database, quindi non serve passarla al costruttore
    );
    // prima si salva il post, così ha un id a cui collegare le foto
    $post->inserisci($pdo); // $pdo è la connessione al database, viene passata al metodo inserisci per eseguire la query

    // le foto caricate non arrivano in $_POST ma in $_FILES
    // $_FILES è un array associativo, che viene creato automaticamente da PHP quando si invia un form con enctype="multipart/form-data"
    // $_FILES["foto_in"] fa riferimento all'input di tipo file con name="foto_in[]", che contiene tutte le foto caricate
    // $_POST["didascalia_nuova"] contiene le didascalie scritte sotto ogni foto (i campi li crea script/foto.js)
    // se non ci sono foto non arriva niente, quindi ?? array() lo fa diventare un array vuoto
    $post->caricaPiuFoto($pdo, $_FILES["foto_in"] ?? null, $_POST["didascalia_nuova"] ?? array()); // $_FILES["foto_in"] contiene le foto caricate, se non ci sono foto viene passato null

    header("Location: index.php"); // dopo aver salvato il post e le foto, reindirizza l'utente alla pagina principale
    exit;
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inserisci un post</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <?php include "menu.php"; // la barra di navigazione, cambia se si è fatto l'accesso oppure no ?>

    <h1>Inserisci un post</h1>

    <form method="post" action="inserisci.php" enctype="multipart/form-data"> <!-- enctype="multipart/form-data" serve per inviare file, altrimenti non arrivano in $_FILES -->

        <label for="titolo">Titolo</label>
        <input type="text" id="titolo" name="titolo" maxlength="150" required>

        <label for="testo">Testo</label>
        <textarea id="testo" name="testo" rows="5" required></textarea>

        <!-- la foto è facoltativa, quindi non è required -->
        <label>Foto (facoltative)</label>
        <div class="foto-lista" id="fotoLista">
            <label class="foto-plus" for="foto_in">+</label>
        </div>
        <!-- $_FILES["foto_in"] è un array di file, quindi il name deve essere foto_in[] -->
        <input type="file" id="foto_in" name="foto_in[]" accept="image/*" multiple hidden> <!-- multiple serve per selezionare più foto, hidden serve per nascondere l'input perché lo apriamo con il + --> 

        <button type="submit">Invia</button>
    </form>

    <form method="get" action="gestione.php">
        <button type="submit">Elimina o modifica elementi</button>
    </form>

    <!-- il JavaScript per scegliere le foto è nel file script/foto.js, lo usa anche modifica.php -->
    <!-- va messo in fondo, dopo il form, perché deve trovare l'input foto_in e il div fotoLista già creati -->
    <script src="script/foto.js"></script>
</body>
</html>
