<?php
// pagina riservata: controllo_accesso.php avvia la sessione e, se non si è fatto l'accesso, manda ad accedi.php
require_once "controllo_accesso.php";
require_once "connessione.php"; // include il file connessione.php per avere accesso alla variabile $pdo, once perché non vogliamo includerlo più volte
require_once "Post.php";

// in questa pagina si vedono solo i post dell'utente che ha fatto l'accesso, così può modificare o eliminare solo i suoi
// i post di tutti si vedono invece nella home (index.php)
$posts = leggiPostDaUtente($pdo, $_SESSION["id_utente"]); // leggiPostDaUtente è in Post.php, $pdo arriva da connessione.php
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione dei post</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <?php include "menu.php"; // la barra di navigazione, cambia se si è fatto l'accesso oppure no ?>

    <h1>Gestione dei post</h1>

    <?php
    if (count($posts) === 0) {
        echo "<p>Nessun post presente.</p>";
    } else {
        echo "<table>";
        echo "<tr><th>Titolo</th><th>Autore</th><th>Azioni</th></tr>";

        foreach ($posts as $post) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($post->titolo) . "</td>";
            echo "<td>" . htmlspecialchars($post->autore) . "</td>";
            echo "<td class='azioni'>";
            echo "<form method='get' action='modifica.php'>";
            echo "<input type='hidden' name='id' value='" . $post->id . "'>";
            echo "<button type='submit'>Modifica</button>";
            echo "</form>";
            echo "<form method='get' action='elimina.php'>";
            echo "<input type='hidden' name='id' value='" . $post->id . "'>";
            echo "<button type='submit'>Elimina</button>";
            echo "</form>";
            echo "</td>";
            echo "</tr>";
        }

        echo "</table>";
    }
    ?>
</body>
</html>
