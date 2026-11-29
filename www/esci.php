<?php
// logout: chiude la sessione dell'utente
session_start(); // riprende la sessione attuale, altrimenti PHP non sa quale chiudere
session_destroy(); // cancella dal server tutti i dati della sessione ($_SESSION["id_utente"] e $_SESSION["username"])

header("Location: index.php"); // torna alla home, dove ora si vedono di nuovo Registrati e Accedi
exit;
?>
