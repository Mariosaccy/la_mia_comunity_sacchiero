<?php
// la barra di navigazione, inclusa in tutte le pagine con include "menu.php"
// prima era menu.html, ora è .php perché deve cambiare se l'utente ha fatto l'accesso oppure no
// $_SESSION funziona qui perché ogni pagina chiama session_start() prima di includere il menu
echo "<nav>";
echo "<a href='index.php'>Home</a>"; // la home la vedono tutti

// $_SESSION["id_utente"] viene salvato da accedi.php quando il login va bene
if (isset($_SESSION["id_utente"])) { // ha fatto l'accesso
    echo "<a href='inserisci.php'>Inserisci</a>";
    echo "<a href='esci.php'>Esci</a>"; // esci.php fa il logout
} else { // non ha fatto l'accesso
    echo "<a href='registrati.php'>Registrati</a>";
    echo "<a href='accedi.php'>Accedi</a>";
}
echo "</nav>";
?>
