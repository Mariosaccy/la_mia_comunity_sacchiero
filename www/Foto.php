<?php
// una foto di un post, corrisponde a una riga della tabella foto
// il file viene salvato nella cartella img e nel database viene salvato il percorso relativo
class Foto
{
    public $id;
    public $idPost;
    public $percorso;
    public $didascalia;

    function __construct($id, $idPost, $percorso, $didascalia)
    {
        $this->id = $id;
        $this->idPost = $idPost;
        $this->percorso = $percorso;
        $this->didascalia = $didascalia;
    }

    // sposta la foto caricata dal form nella cartella img e ne salva il percorso in $this->percorso
    // $file contiene i dati di una sola foto (name, tmp_name, error)
    // restituisce true se la foto è stata caricata, false altrimenti
    function carica($file)
    {
        if ($file["error"] !== UPLOAD_ERR_OK) { // se c'è stato un errore nel caricamento del file, ritorna false
            return false;
        }

        // sono accettate solo immagini, così non si possono caricare file .php da eseguire sul server
        $estensione = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION)); // estrae l'estensione del file e la converte in minuscolo
        if (!in_array($estensione, ["jpg", "jpeg", "png", "gif", "webp"])) { // se l'estensione non è tra quelle accettate, ritorna false
            return false;
        }

        // crea un nome unico per il file, così non si sovrascrivono file con lo stesso nome
        // uniqid() genera un id unico basato sul tempo, così anche se due file hanno lo stesso nome, il percorso sarà diverso
        $percorsoDestinazione = "img/" . uniqid() . "_" . $file["name"];

        // sposta il file dalla cartella temporanea a quella definitiva, se fallisce ritorna false
        // PHP salva le foto in una cartella temporanea che cancella alla fine della richiesta, quindi bisogna spostarle in img
        if (!move_uploaded_file($file["tmp_name"], __DIR__ . "/" . $percorsoDestinazione)) {
            return false;
        }

        // salva il percorso relativo della foto nell'oggetto, così può essere salvato nel database
        $this->percorso = $percorsoDestinazione;
        return true;
    }

    // salva la foto nella tabella foto
    function inserisci($pdo)
    {
        $sql = "INSERT INTO foto (id_post, percorso_file, didascalia) VALUES (?, ?, ?)"; // prepara la query per inserire la foto nel database
        $query = $pdo->prepare($sql); // prepara la query per l'esecuzione
        $query->execute([$this->idPost, $this->percorso, $this->didascalia]); // esegue la query con i valori dell'oggetto

        $this->id = $pdo->lastInsertId(); // legge l'id della foto appena inserita
    }

    // salva nel database la nuova didascalia di questa foto
    // viene usata da aggiornaFoto in Post.php, dopo aver messo la nuova didascalia in $this->didascalia
    function aggiornaDidascalia($pdo)
    {
        $query = $pdo->prepare("UPDATE foto SET didascalia = ? WHERE id_foto = ?");
        $query->execute([$this->didascalia, $this->id]);
    }

    // elimina la foto: cancella il file dalla cartella img e la sua riga dalla tabella foto
    // viene usata da aggiornaFoto ed elimina in Post.php
    function elimina($pdo)
    {
        // __DIR__ è la cartella di questo file, $this->percorso è per esempio img/abc_mare.jpg
        $percorsoCompleto = __DIR__ . "/" . $this->percorso;
        if (file_exists($percorsoCompleto)) { // file_exists controlla che il file ci sia davvero
            unlink($percorsoCompleto); // unlink cancella il file dal disco
        }

        // cancella solo questa foto, cercandola per il suo id
        $query = $pdo->prepare("DELETE FROM foto WHERE id_foto = ?");
        $query->execute([$this->id]);
    }
}

// legge dal database tutte le foto di un post e le restituisce come array di oggetti Foto
// è una funzione e non un metodo perché non serve un oggetto Foto già esistente per chiamarla
// $pdo arriva da connessione.php, $idPost è l'id del post di cui vogliamo le foto
// viene usata da creaPost in Post.php
function leggiFotoDelPost($pdo, $idPost)
{
    // il ? viene sostituito dall'id del post quando si esegue la query
    // ORDER BY id_foto le mette nell'ordine in cui sono state caricate
    $query = $pdo->prepare("SELECT * FROM foto WHERE id_post = ? ORDER BY id_foto");
    $query->execute([$idPost]); // esegue la query con l'id del post al posto del ?

    // fetchAll legge tutte le righe trovate (fetch invece leggerebbe solo la prima)
    // PDO::FETCH_OBJ fa diventare ogni riga un oggetto, così si scrive $riga->percorso_file invece di $riga["percorso_file"]
    $righe = $query->fetchAll(PDO::FETCH_OBJ);

    $listaFoto = array(); // array vuoto in cui mettere le foto, se il post non ha foto resta vuoto
    foreach ($righe as $riga) { // per ogni riga della tabella foto
        // trasforma la riga del database in un oggetto Foto (la classe definita qui sopra)
        // ?? "" serve perché la didascalia nel database può essere NULL, in quel caso diventa una stringa vuota
        $listaFoto[] = new Foto($riga->id_foto, $riga->id_post, $riga->percorso_file, $riga->didascalia ?? ""); // [] aggiunge in fondo all'array
    }
    return $listaFoto;
}
?>
