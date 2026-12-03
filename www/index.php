<?php
session_start(); // avvia la sessione, serve al menu (menu.php) per sapere se l'utente ha fatto l'accesso
require_once "connessione.php"; // include il file connessione.php per avere accesso alla variabile $pdo, once perché non vogliamo includerlo più volte
require_once "Post.php"; // include la classe Post e le funzioni per leggere i post (Post.php a sua volta include Foto.php)

// la home mostra i post di tutti gli utenti, anche a chi non ha fatto l'accesso
// leggiPost è in Post.php, $pdo arriva da connessione.php
// $posts è un array di oggetti Post, ognuno ha in $listaFoto tutte le sue foto
$posts = leggiPost($pdo);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>La mia community</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <?php include "menu.php"; // la barra di navigazione, cambia se si è fatto l'accesso oppure no ?>

    <h1>La mia community di fotografia</h1>

    <?php
    if (count($posts) === 0) {
        echo "<p>Nessun post presente.</p>";
    } else {
        echo "<table>";
        echo "<tr><th>Foto</th><th>Titolo</th><th>Autore</th><th>Testo</th><th>Data</th></tr>";

        foreach ($posts as $post) {
            echo "<tr>";
            echo "<td>";
            // $post->listaFoto è l'array di oggetti Foto riempito da creaPost (in Post.php)
            // se il post non ha foto l'array è vuoto e il foreach non fa niente
            foreach ($post->listaFoto as $foto) { // per ogni foto del post
                // $foto->percorso è il percorso salvato nel database, per esempio img/6b0c4a1f746ce_mare.jpg
                // htmlspecialchars con ENT_QUOTES trasforma anche gli apici in testo, così non chiudono per sbaglio src='...'
                echo "<img src='" . htmlspecialchars($foto->percorso, ENT_QUOTES) . "' alt='" . htmlspecialchars($post->titolo, ENT_QUOTES) . "'>";
                // ogni foto ha la sua didascalia, scritta subito sotto la foto
                echo "<span class='didascalia'>" . htmlspecialchars($foto->didascalia) . "</span>";
            }
            echo "</td>";
            echo "<td>" . htmlspecialchars($post->titolo) . "</td>";
            echo "<td>" . htmlspecialchars($post->autore) . "</td>"; // il nome dell'utente che ha creato il post, letto dalla tabella utenti con la JOIN (in Post.php)
            echo "<td class='testo'>" . htmlspecialchars($post->testo) . "</td>";
            echo "<td>" . htmlspecialchars($post->data) . "</td>";
            echo "</tr>";
        }

        echo "</table>";
    }
    ?>
</body>
</html>