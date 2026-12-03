<?php
// pagina riservata: controllo_accesso.php avvia la sessione e, se non si è fatto l'accesso, manda ad accedi.php
require_once "controllo_accesso.php";
require_once "connessione.php"; // include il file connessione.php per avere accesso alla variabile $pdo, once perché non vogliamo includerlo più volte
require_once "Post.php";

// l'id arriva dal pulsante Modifica (get) o dal form di questa pagina (post)
$id = $_POST["id"] ?? $_GET["id"] ?? "";
$post = leggiPostDaId($pdo, $id);

// se il post non esiste, oppure non è dell'utente che ha fatto l'accesso, torna a gestione.php
// il controllo serve anche se gestione.php mostra solo i propri post:
// l'id si può scrivere a mano nell'indirizzo (modifica.php?id=5) e così si potrebbe modificare il post di un altro
// appartieneA è un metodo di Post (in Post.php)
if (!$post || !$post->appartieneA($_SESSION["id_utente"])) {
    header("Location: gestione.php");
    exit;
}

// esegue il codice quando viene premuto Salva
// si modificano solo titolo, testo e foto: l'autore non si cambia, il post resta di chi lo ha creato
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $post->titolo = $_POST["titolo"] ?? "";
    $post->testo = $_POST["testo"] ?? "";
    $post->aggiorna($pdo); // salva titolo e testo (metodo di Post, in Post.php)

    // $_POST["didascalia_foto"] contiene le didascalie delle foto già salvate che non sono state tolte con la X
    // arrivano dai campi con name="didascalia_foto[id della foto]" che ci sono nel form qui sotto
    // se sono state tolte tutte non arriva niente, quindi ?? array() lo fa diventare un array vuoto
    $post->aggiornaFoto($pdo, $_POST["didascalia_foto"] ?? array());

    // salva le foto nuove scelte con il + e le loro didascalie, come in inserisci.php
    $post->caricaPiuFoto($pdo, $_FILES["foto_in"] ?? null, $_POST["didascalia_nuova"] ?? array());

    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica un post</title>
    <link rel="stylesheet" href="style/style.css">
    <script src="script/foto.js" defer></script> <!-- script per aggiungere le didascalie alle foto nuove e per il + -->
</head>
<body>
    <?php include "menu.php"; // la barra di navigazione, cambia se si è fatto l'accesso oppure no ?>

    <h1>Modifica un post</h1>

    <!-- enctype="multipart/form-data" serve per inviare le foto nuove, altrimenti non arrivano in $_FILES -->
    <form method="post" action="modifica.php" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo $post->id; ?>">

        <label for="titolo">Titolo</label>
        <input type="text" id="titolo" name="titolo" maxlength="150" value="<?php echo htmlspecialchars($post->titolo); ?>" required>

        <label for="testo">Testo</label>
        <textarea id="testo" name="testo" rows="5" required><?php echo htmlspecialchars($post->testo); ?></textarea>

        <!-- stessa interfaccia di inserisci.php: prima le foto già salvate, poi quelle nuove, poi il + -->
        <label>Foto (facoltative)</label>
        <div class="foto-lista" id="fotoLista">
            <?php
            // $post->listaFoto è l'array di oggetti Foto del post, riempito da creaPost (in Post.php)
            foreach ($post->listaFoto as $foto) { // per ogni foto già salvata
                echo "<div class='foto-item'>";
                echo "<img src='" . htmlspecialchars($foto->percorso, ENT_QUOTES) . "' alt=''>";
                // la X toglie dalla pagina il div della foto (this è il pulsante, parentElement è il div che lo contiene)
                // insieme al div sparisce anche il campo della didascalia, così l'id non viene inviato e la foto verrà eliminata
                echo "<button type='button' onclick='this.parentElement.remove()'>×</button>";
                // campo con la didascalia della foto, l'id della foto è scritto tra le [] del name
                // così in PHP $_POST["didascalia_foto"] diventa per esempio [20 => "il mare", 21 => "la montagna"]
                echo "<input type='text' name='didascalia_foto[" . $foto->id . "]' maxlength='200' placeholder='Didascalia' value='" . htmlspecialchars($foto->didascalia, ENT_QUOTES) . "'>";
                echo "</div>";
            }
            ?>
            <label class="foto-plus" for="foto_in">+</label>
        </div>
        <!-- le foto nuove, come in inserisci.php: name="foto_in[]" perché possono essere più di una -->
        <input type="file" id="foto_in" name="foto_in[]" accept="image/*" multiple hidden>

        <button type="submit">Salva</button>
    </form>
</body>
</html>
