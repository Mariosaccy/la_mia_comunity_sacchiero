<?php
// connessione al database: i dati arrivano dal file compose.yaml
// in questo modo non è necessario modificare il codice per cambiare i dati di connessione
$pdo = new PDO( // crea un oggetto PDO per connettersi al database, i parametri arrivano dalle variabili d'ambiente definite in compose.yaml
    "mysql:host=" . getenv("DB_HOST") . ";dbname=" . getenv("DB_NAME") . ";charset=utf8mb4",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);
?>
