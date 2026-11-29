<?php
// un post della community con la sua foto
// la foto viene salvata nella cartella img e nel database viene salvato il percorso relativo alla cartella img
class Post
{
    public $id;
    public $autore;
    public $titolo;
    public $testo;
    public $data;
    public $foto;
    public $didascalia;

    function __construct($id, $autore, $titolo, $testo, $data, $foto, $didascalia)
    {
        $this->id = $id;
        $this->autore = $autore;
        $this->titolo = $titolo;
        $this->testo = $testo;
        $this->data = $data;
        $this->foto = $foto;
        $this->didascalia = $didascalia;
    }

    // salva un nuovo post e la sua foto
    function inserisci($pdo)
    {
        $sql = "INSERT INTO post (nome_autore, titolo, testo_post) VALUES (?, ?, ?)";
        $query = $pdo->prepare($sql);
        $query->execute(
            [$this->autore, $this->titolo, $this->testo]
        );

        // serve l'id del post appena creato per collegargli la foto
        $this->id = $pdo->lastInsertId(); // legge l'id dell'ultimo post inserito
        $this->inserisciFoto($pdo);
    }

    // salva le modifiche del post e sostituisce la sua foto
    function aggiorna($pdo)
    {
        $sql = "UPDATE post SET nome_autore = ?, titolo = ?, testo_post = ? WHERE id_post = ?";
        $query = $pdo->prepare($sql);
        $query->execute([$this->autore, $this->titolo, $this->testo, $this->id]);

        $query = $pdo->prepare("DELETE FROM foto WHERE id_post = ?");
        $query->execute([$this->id]);
        $this->inserisciFoto($pdo);
    }

    // elimina il post, la foto viene cancellata dal database con ON DELETE CASCADE
    function elimina($pdo)
    {
        // elimina la foto dal filesystem se esiste
        if ($this->foto !== "" && file_exists(__DIR__ . "/" . $this->foto)) {
            unlink(__DIR__ . "/" . $this->foto);
        }
        $query = $pdo->prepare("DELETE FROM post WHERE id_post = ?");
        $query->execute([$this->id]);
    }

    // sposta la foto caricata dal form nella cartella img e ne salva il percorso in $this->foto
    // $file è l'elemento di $_FILES, se non è stata caricata nessuna foto non fa niente
    function caricaFoto($file)
    {
        if (!$file || $file["error"] !== UPLOAD_ERR_OK) {
            return;
        }

        // sono accettate solo immagini, così non si possono caricare file .php da eseguire sul server
        $estensione = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        if (!in_array($estensione, ["jpg", "jpeg", "png", "gif", "webp"])) {
            return;
        }

        // il nome è generato con uniqid, così due foto con lo stesso nome non si sovrascrivono
        $percorsoDestinazione = "img/" . uniqid() . "." . $estensione;
        if (move_uploaded_file($file["tmp_name"], __DIR__ . "/" . $percorsoDestinazione)) {
            $this->foto = $percorsoDestinazione;
        }
    }

    // salva tutte le foto scelte nel form, ognuna nella cartella img e nella tabella foto
    // con name="foto_in[]" PHP mette ogni dato in un array: $files["name"][0], $files["name"][1], ...
    function caricaPiuFoto($pdo, $files)
    {
        if (!$files) {
            return;
        }

        for ($i = 0; $i < count($files["name"]); $i++) {
            // ricostruisce i dati di una sola foto, come li vuole caricaFoto
            $file = [
                "name" => $files["name"][$i],
                "tmp_name" => $files["tmp_name"][$i],
                "error" => $files["error"][$i]
            ];

            $this->foto = "";
            $this->caricaFoto($file);
            $this->inserisciFoto($pdo);
        }
    }

    // salva nel database il percorso della foto, la foto è facoltativa
    function inserisciFoto($pdo)
    {
        if ($this->foto !== "") {
            $sql = "INSERT INTO foto (id_post, percorso_file, didascalia) VALUES (?, ?, ?)";
            $query = $pdo->prepare($sql);
            $query->execute([$this->id, $this->foto, $this->didascalia]);
        }
    }
}

// crea un oggetto Post da una riga della tabella post, leggendo anche la sua foto
function creaPost($pdo, $riga)
{
    $query = $pdo->prepare("SELECT percorso_file, didascalia FROM foto WHERE id_post = ?");
    $query->execute([$riga->id_post]);
    $foto = $query->fetch(PDO::FETCH_OBJ);

    $percorsoFoto = "";
    $didascalia = "";
    if ($foto) {
        $percorsoFoto = $foto->percorso_file;
        $didascalia = $foto->didascalia ?? "";
    }

    return new Post(
        $riga->id_post,
        $riga->nome_autore,
        $riga->titolo,
        $riga->testo_post,
        $riga->data_pubblicazione,
        $percorsoFoto,
        $didascalia
    );
}

// restituisce tutti i post, dal più recente
function leggiPost($pdo)
{
    $query = $pdo->query("SELECT * FROM post ORDER BY id_post DESC");
    $righe = $query->fetchAll(PDO::FETCH_OBJ); // legge tutte le righe della tabella post in un array di oggetti
    // PDO::FETCH_OBJ

    $posts = array();
    foreach ($righe as $riga) {
        $posts[] = creaPost($pdo, $riga);
    }
    return $posts;
}

// restituisce un solo post, oppure null se non esiste
function leggiPostDaId($pdo, $id)
{
    $query = $pdo->prepare("SELECT * FROM post WHERE id_post = ?");
    $query->execute([$id]);
    $riga = $query->fetch(PDO::FETCH_OBJ);

    if (!$riga) {
        return null;
    }
    return creaPost($pdo, $riga);
}
?>
