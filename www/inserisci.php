<?php
require_once "connessione.php"; // include il file connessione.php per avere accesso alla variabile $pdo, once perché non vogliamo includerlo più volte
require_once "Post.php";

// esegue il codice quando viene inviato il form
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $post = new Post(
        null,
        $_POST["autore"] ?? "",
        $_POST["titolo"] ?? "",
        $_POST["testo"] ?? "",
        null,
        "",
        $_POST["didascalia"] ?? ""
    );
    // prima si salva il post, così ha un id a cui collegare le foto
    $post->inserisci($pdo);
    // le foto caricate non arrivano in $_POST ma in $_FILES
    $post->caricaPiuFoto($pdo, $_FILES["foto_in"] ?? null);

    header("Location: index.php");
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
    <?php readfile("menu.html"); ?>

    <h1>Inserisci un post</h1>

    <form method="post" action="inserisci.php" enctype="multipart/form-data">
        <label for="autore">Autore</label>
        <input type="text" id="autore" name="autore" maxlength="50" required>

        <label for="titolo">Titolo</label>
        <input type="text" id="titolo" name="titolo" maxlength="150" required>

        <label for="testo">Testo</label>
        <textarea id="testo" name="testo" rows="5" required></textarea>

        <!-- la foto è facoltativa, quindi non è required -->
        <label>Foto (facoltative)</label>
        <div class="foto-lista" id="fotoLista">
            <label class="foto-plus" for="foto_in">+</label>
        </div>
        <input type="file" id="foto_in" name="foto_in[]" accept="image/*" multiple hidden>

        <label for="didascalia">Didascalia</label>
        <input type="text" id="didascalia" name="didascalia" maxlength="200">

        <button type="submit">Invia</button>
    </form>

    <form method="get" action="gestione.php">
        <button type="submit">Elimina o modifica elementi</button>
    </form>

    <!-- la parte di JavaScript: serve per vedere le foto prima di inviare il form, PHP lavora solo dopo l'invio -->
    <script>
        // l'input che contiene le foto scelte
        const input = document.getElementById("foto_in");

        // il contenitore delle miniature e del +
        const lista = document.getElementById("fotoLista");

        // il + che serve per aprire la finestra di selezione delle foto
        const plus = lista.querySelector(".foto-plus");

        // contiene tutte le foto scelte, perché l'input da solo ricorda solo l'ultima selezione
        // il tipo DataTransfer serve per simulare un input di tipo file, così possiamo aggiungere e rimuovere foto
        const fotoScelte = new DataTransfer();

        // quando si scelgono delle foto con il + vengono aggiunte a quelle già scelte
        // addEventListener("change") viene eseguito quando si selezionano le foto nella finestra di dialogo
        // change serve perché l'evento click sul + non funziona se si selezionano le stesse foto di prima
        input.addEventListener("change", function () {
            for (const file of input.files) { // per ogni foto scelta
                fotoScelte.items.add(file);
            }
            mostraFoto(); // ridisegna le miniature a sinistra del +
        });

        // ridisegna le miniature a sinistra del +
        function mostraFoto() {
            input.files = fotoScelte.files; // prende le foto scelte e le mette nell'input

            // toglie le miniature vecchie (il + resta)
            for (const vecchia of lista.querySelectorAll(".foto-item")) {
                vecchia.remove();
            }

            // aggiunge le miniature delle foto scelte
            for (let i = 0; i < fotoScelte.files.length; i++) { // per ogni foto scelta
                const riquadro = document.createElement("div"); // crea un div che contiene la foto e il pulsante di eliminazione
                riquadro.className = "foto-item"; // gli assegna la classe foto-item così il CSS lo mette in riga con le altre miniature

                const img = document.createElement("img"); // crea un elemento img per la miniatura
                img.src = URL.createObjectURL(fotoScelte.files[i]); // assegna la foto scelta come sorgente dell'immagine

                
                const elimina = document.createElement("button"); // crea un pulsante per eliminare la foto
                elimina.type = "button"; // assegna type="button" così il click non invia il form
                elimina.textContent = "×"; // assegna la croce come testo del pulsante
                elimina.addEventListener("click", function () { // se si clicca sul pulsante di eliminazione
                    fotoScelte.items.remove(i); // rimuove la foto dall'array delle foto scelte
                    mostraFoto(); // ridisegna le miniature a sinistra del +
                });

                riquadro.append(img, elimina); // aggiunge l'immagine e il pulsante di eliminazione al div
                lista.insertBefore(riquadro, plus); // aggiunge il div prima del + così le miniature stanno a sinistra del +
            }
        }
    </script>
</body>
</html>
