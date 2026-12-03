<?php
require_once "Foto.php"; // include il file Foto.php per avere accesso alla classe Foto, once perché non vogliamo includerlo più volte

// un post della community, corrisponde a una riga della tabella post
// ogni post è collegato all'utente che lo ha creato, con la colonna id_utente
// le sue foto (con percorso e didascalia) sono oggetti della classe Foto, salvati in $listaFoto
class Post
{
    public $id;
    public $idUtente; // id dell'utente che ha creato il post (colonna id_utente, collegata con foreign key a utenti.id)
    public $autore;   // nome utente di chi ha creato il post, serve solo per mostrarlo nelle pagine: nel database non c'è, si legge dalla tabella utenti con la JOIN
    public $titolo;
    public $testo;
    public $data;

    // tutte le foto del post, è un array di oggetti Foto (la classe è in Foto.php)
    // parte vuoto e viene riempito da creaPost (in fondo a questo file) quando il post viene letto dal database
    public $listaFoto = array();

    // in PHP una classe può avere un solo __construct (non si possono avere due metodi con lo stesso nome)
    // per avere "due costruttori" si dà un valore di default all'ultimo parametro: $listaFoto = array()
    // così si può chiamare in due modi:
    //   new Post($id, $idUtente, $autore, $titolo, $testo, $data)             → $listaFoto diventa un array vuoto (usato da inserisci.php)
    //   new Post($id, $idUtente, $autore, $titolo, $testo, $data, $listaFoto) → il post riceve già le sue foto (usato da creaPost)
    function __construct($id, $idUtente, $autore, $titolo, $testo, $data, $listaFoto = array())
    {
        $this->id = $id;
        $this->idUtente = $idUtente;
        $this->autore = $autore;
        $this->titolo = $titolo;
        $this->testo = $testo;
        $this->data = $data;
        $this->listaFoto = $listaFoto;
    }

    // salva un nuovo post, le foto vengono salvate dopo con caricaPiuFoto
    function inserisci($pdo)
    {
        // si salva l'id dell'utente, non il suo nome: il nome si legge dalla tabella utenti quando serve
        $sql = "INSERT INTO post (id_utente, titolo, testo_post) VALUES (?, ?, ?)";
        $query = $pdo->prepare($sql); // prepara la query con i parametri

        $query->execute( // esegue la query con i valori dei parametri
            [$this->idUtente, $this->titolo, $this->testo]
        );

        // serve l'id del post appena creato per collegargli le foto
        $this->id = $pdo->lastInsertId(); // legge l'id dell'ultimo post inserito
    }

    // salva le modifiche del post (titolo e testo)
    // l'autore (id_utente) non si cambia: il post resta sempre di chi lo ha creato
    // le foto già salvate e quelle nuove vengono gestite da aggiornaFoto e caricaPiuFoto (qui sotto)
    function aggiorna($pdo)
    {
        $sql = "UPDATE post SET titolo = ?, testo_post = ? WHERE id_post = ?";
        $query = $pdo->prepare($sql);
        $query->execute([$this->titolo, $this->testo, $this->id]);
    }

    // aggiorna le foto già salvate dopo la pagina di modifica:
    // quelle rimaste ricevono la nuova didascalia, quelle tolte con la X vengono eliminate
    // $didascalie arriva da $_POST["didascalia_foto"] in modifica.php: ha come chiave l'id della foto e come valore la didascalia
    // per esempio [20 => "il mare", 21 => "la montagna"]
    // una foto tolta con la X non è più nel form, quindi il suo id non c'è tra le chiavi
    // $this->listaFoto contiene le foto che il post aveva prima della modifica (riempito da creaPost)
    function aggiornaFoto($pdo, $didascalie)
    {
        foreach ($this->listaFoto as $foto) { // per ogni foto che il post aveva
            // isset controlla se nell'array esiste la chiave con l'id di questa foto
            if (isset($didascalie[$foto->id])) { // la foto è rimasta: salva la sua didascalia
                $foto->didascalia = $didascalie[$foto->id];
                $foto->aggiornaDidascalia($pdo); // metodo della classe Foto (in Foto.php)
            } else { // la foto è stata tolta con la X
                $foto->elimina($pdo); // metodo della classe Foto (in Foto.php): cancella il file e la riga
            }
        }
    }

    // controlla se il post è stato creato dall'utente con questo id (viene usata da modifica.php ed elimina.php)
    // restituisce true se il post è suo, false se è di un altro utente
    // si usa == e non === perché l'id letto dal database e quello salvato nella sessione possono essere uno una stringa e l'altro un numero
    // il controllo !== null serve per i post vecchi senza utente: non sono di nessuno, quindi nessuno li può modificare o eliminare
    function appartieneA($idUtente)
    {
        return $this->idUtente !== null && $this->idUtente == $idUtente;
    }

    // elimina il post e tutte le sue foto
    function elimina($pdo)
    {
        // prima elimina ogni foto, così vengono cancellati anche i file nella cartella img
        foreach ($this->listaFoto as $foto) {
            $foto->elimina($pdo); // metodo della classe Foto (in Foto.php)
        }

        $query = $pdo->prepare("DELETE FROM post WHERE id_post = ?");
        $query->execute([$this->id]);
    }

    // salva tutte le foto scelte nel form, ognuna è un oggetto Foto collegato a questo post
    // con name="foto_in[]" PHP mette ogni dato in un array: $files["name"][0], $files["name"][1], ...
    // $didascalie arriva da $_POST["didascalia_nuova"]: le didascalie delle foto nuove, nello stesso ordine delle foto
    // quindi la didascalia della foto $i è $didascalie[$i]
    function caricaPiuFoto($pdo, $files, $didascalie)
    {
        if (!$files) { // se non ci sono foto caricate, esce subito
            return;
        }

        for ($i = 0; $i < count($files["name"]); $i++) { // per ogni foto caricata
            // ricostruisce i dati di una sola foto, come li vuole il metodo carica di Foto
            $file = [
                "name" => $files["name"][$i], // nome file
                "tmp_name" => $files["tmp_name"][$i], // nome file temporaneo, serve per spostare il file nella cartella img
                "error" => $files["error"][$i] // codice di errore, serve per controllare se il file è stato caricato correttamente
            ];

            // ?? "" serve se per qualche motivo la didascalia di questa foto non è arrivata
            $didascalia = $didascalie[$i] ?? "";

            // crea un oggetto Foto con id null perché non esiste ancora,
            // id_post è l'id di questo post (appena creato in inserisci.php, o già esistente in modifica.php),
            // percorso_file è vuoto perché verrà scritto da carica, didascalia è quella scritta sotto questa foto
            $foto = new Foto(null, $this->id, "", $didascalia);
            if ($foto->carica($file)) { // sposta la foto nella cartella img e scrive il percorso nell'oggetto, ritorna true se tutto ok
                $foto->inserisci($pdo); // solo se il caricamento è andato bene, salva la foto nella tabella foto
            }
        }
    }
}

// le funzioni qui sotto servono a LEGGERE i post dal database:
// leggiPost, leggiPostDaUtente e leggiPostDaId fanno la query sulla tabella post (unita alla tabella utenti, vedi QUERY_POST),
// poi passano ogni riga trovata a creaPost, che la trasforma in un oggetto Post con le sue foto

// la parte della query uguale per tutte e tre le funzioni di lettura
// nella tabella post c'è solo id_utente (un numero), il nome utente è nella tabella utenti:
// con la JOIN si uniscono le due tabelle, attaccando a ogni post la riga dell'utente con utenti.id = post.id_utente
// LEFT JOIN (invece di JOIN) tiene anche i post vecchi, creati prima di collegare i post agli utenti (id_utente NULL), in quel caso username è NULL
// post.* prende tutte le colonne di post, utenti.username prende solo il nome (la password_hash non serve e non va letta)
const QUERY_POST = "SELECT post.*, utenti.username FROM post LEFT JOIN utenti ON post.id_utente = utenti.id";

// crea un oggetto Post da una riga letta con QUERY_POST, leggendo anche le sue foto
// $pdo arriva da connessione.php, $riga è una riga letta da leggiPost, leggiPostDaUtente o leggiPostDaId (qui sotto)
function creaPost($pdo, $riga)
{
    // leggiFotoDelPost è definita in Foto.php (incluso in cima a questo file con require_once)
    // restituisce un array di oggetti Foto, vuoto se il post non ha foto
    $listaFoto = leggiFotoDelPost($pdo, $riga->id_post);

    // crea l'oggetto Post con i dati della riga, i nomi dopo -> sono le colonne lette dalla query
    $post = new Post(
        $riga->id_post,
        $riga->id_utente,
        $riga->username ?? "sconosciuto", // ?? serve per i post vecchi senza utente, dove username è NULL
        $riga->titolo,
        $riga->testo_post,
        $riga->data_pubblicazione,
        $listaFoto
    );

    return $post;
}

// restituisce tutti i post come array di oggetti Post, dal più recente
// viene usata da index.php (la home), che mostra i post di tutti gli utenti
function leggiPost($pdo)
{
    // query senza ? perché non ci sono dati che arrivano dall'utente, quindi basta query() invece di prepare()
    // ORDER BY post.id_post DESC mette prima i post con l'id più alto, cioè i più recenti
    $query = $pdo->query(QUERY_POST . " ORDER BY post.id_post DESC");
    $righe = $query->fetchAll(PDO::FETCH_OBJ); // legge tutte le righe trovate in un array di oggetti

    $posts = array(); // array vuoto in cui mettere i post
    foreach ($righe as $riga) { // per ogni riga trovata
        $posts[] = creaPost($pdo, $riga); // la trasforma in un oggetto Post (con le sue foto) e la aggiunge in fondo all'array
    }
    return $posts;
}

// restituisce solo i post creati da un utente, dal più recente
// viene usata da gestione.php con l'id dell'utente che ha fatto l'accesso, così si vedono solo i propri post
function leggiPostDaUtente($pdo, $idUtente)
{
    // l'id arriva dalla sessione, ma si usa comunque prepare() perché è un valore messo dentro la query:
    // prepare() protegge da SQL injection, perché il valore viene passato come parametro al posto del ?
    $query = $pdo->prepare(QUERY_POST . " WHERE post.id_utente = ? ORDER BY post.id_post DESC");
    $query->execute([$idUtente]); // esegue la query con l'id al posto del ?
    $righe = $query->fetchAll(PDO::FETCH_OBJ); // legge tutte le righe trovate in un array di oggetti

    $posts = array(); // array vuoto in cui mettere i post
    foreach ($righe as $riga) { // per ogni riga trovata
        $posts[] = creaPost($pdo, $riga); // la trasforma in un oggetto Post (con le sue foto) e la aggiunge in fondo all'array
    }
    return $posts;
}

// restituisce un solo post cercandolo per id, oppure null se non esiste
// viene usata da modifica.php ed elimina.php, che ricevono l'id dal pulsante premuto in gestione.php
// questa funzione non controlla di chi è il post: lo controllano modifica.php ed elimina.php con appartieneA
function leggiPostDaId($pdo, $id)
{
    // qui serve prepare() perché l'id arriva dall'utente (dall'indirizzo della pagina o dal form)
    $query = $pdo->prepare(QUERY_POST . " WHERE post.id_post = ?");
    $query->execute([$id]); // esegue la query con l'id al posto del ?
    $riga = $query->fetch(PDO::FETCH_OBJ); // fetch legge una sola riga, se non la trova restituisce false

    if (!$riga) { // se il post non esiste
        return null;
    }
    return creaPost($pdo, $riga); // trasforma la riga in un oggetto Post
}
?>
