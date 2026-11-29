<?php
// un utente della community, corrisponde a una riga della tabella utenti
// la tabella ha le colonne: id, username (univoco, non possono esserci due utenti con lo stesso nome) e password_hash
class Utente
{
    public $id;
    public $username;

    // NON è la password scritta dall'utente, ma il suo hash creato da password_hash (in registrati.php)
    // l'hash è una stringa tipo $2y$10$Kq3... da cui non si può risalire alla password originale
    public $passwordHash;

    function __construct($id, $username, $passwordHash)
    {
        $this->id = $id;
        $this->username = $username;
        $this->passwordHash = $passwordHash;
    }

    // salva un nuovo utente nella tabella utenti (viene usata da registrati.php)
    function inserisci($pdo)
    {
        $sql = "INSERT INTO utenti (username, password_hash) VALUES (?, ?)";
        $query = $pdo->prepare($sql); // prepare perché username arriva dall'utente
        $query->execute([$this->username, $this->passwordHash]);

        $this->id = $pdo->lastInsertId(); // legge l'id dell'utente appena inserito
    }

    // controlla se la password scritta nel form di accesso è quella giusta (viene usata da accedi.php)
    // password_verify è una funzione di PHP: prende la password scritta e l'hash salvato nel database
    // e restituisce true se corrispondono, false se no
    // non serve (e non si può) "decifrare" l'hash: password_verify rifà i calcoli sulla password scritta e confronta
    function verificaPassword($password)
    {
        return password_verify($password, $this->passwordHash);
    }
}

// cerca un utente per nome utente e restituisce un oggetto Utente, oppure null se non esiste
// viene usata da registrati.php (per vedere se il nome è già preso) e da accedi.php (per trovare l'utente)
function leggiUtenteDaUsername($pdo, $username)
{
    $query = $pdo->prepare("SELECT * FROM utenti WHERE username = ?");
    $query->execute([$username]);
    $riga = $query->fetch(PDO::FETCH_OBJ); // fetch legge una sola riga, se non la trova restituisce false

    if (!$riga) { // se l'utente non esiste
        return null;
    }
    // i nomi dopo -> sono le colonne della tabella utenti
    return new Utente($riga->id, $riga->username, $riga->password_hash);
}
?>
