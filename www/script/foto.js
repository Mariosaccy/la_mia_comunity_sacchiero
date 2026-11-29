// la parte di JavaScript per scegliere le foto, è usata sia da inserisci.php che da modifica.php
// le pagine la includono con <script src="script/foto.js"></script>, come si fa con il CSS
// serve per vedere le foto prima di inviare il form, PHP lavora solo dopo l'invio
// la pagina deve avere: l'input con id="foto_in", il div con id="fotoLista" e dentro il + con class="foto-plus"

// l'input che contiene le foto scelte
const input = document.getElementById("foto_in");

// il contenitore delle miniature e del +
const lista = document.getElementById("fotoLista");

// il + che serve per aprire la finestra di selezione delle foto
const plus = lista.querySelector(".foto-plus");

// contiene tutte le foto scelte, perché l'input da solo ricorda solo l'ultima selezione
// il tipo DataTransfer serve per simulare un input di tipo file, così possiamo aggiungere e rimuovere foto
const fotoScelte = new DataTransfer();

// la didascalia scritta sotto ogni foto nuova, nello stesso ordine di fotoScelte
// serve perché mostraFoto ricrea le miniature da zero, e senza questo array il testo già scritto si perderebbe
const didascalie = [];

// quando si scelgono delle foto con il + vengono aggiunte a quelle già scelte
// addEventListener("change") viene eseguito quando si selezionano le foto nella finestra di dialogo
// change serve perché l'evento click sul + non funziona se si selezionano le stesse foto di prima
input.addEventListener("change", function () {
    for (const file of input.files) { // per ogni foto scelta
        fotoScelte.items.add(file);
        didascalie.push(""); // ogni foto nuova parte con la didascalia vuota, push aggiunge in fondo all'array
    }
    mostraFoto(); // ridisegna le miniature a sinistra del +
});

// ridisegna le miniature a sinistra del +
function mostraFoto() {
    input.files = fotoScelte.files; // prende le foto scelte e le mette nell'input

    // toglie le miniature vecchie delle foto nuove (il + resta)
    // si cercano solo quelle con la classe foto-nuova, così in modifica.php le foto già salvate non vengono toccate
    for (const vecchia of lista.querySelectorAll(".foto-nuova")) {
        vecchia.remove();
    }

    // aggiunge le miniature delle foto scelte
    for (let i = 0; i < fotoScelte.files.length; i++) { // per ogni foto scelta
        const riquadro = document.createElement("div"); // crea un div che contiene la foto, il pulsante di eliminazione e la didascalia
        // foto-item serve al CSS per metterlo in riga con le altre miniature,
        // foto-nuova serve a mostraFoto per riconoscere le foto scelte adesso con il +
        riquadro.className = "foto-item foto-nuova";

        const img = document.createElement("img"); // crea un elemento img per la miniatura
        img.src = URL.createObjectURL(fotoScelte.files[i]); // assegna la foto scelta come sorgente dell'immagine

        const elimina = document.createElement("button"); // crea un pulsante per eliminare la foto
        elimina.type = "button"; // assegna type="button" così il click non invia il form
        elimina.textContent = "×"; // assegna la croce come testo del pulsante
        elimina.addEventListener("click", function () { // se si clicca sul pulsante di eliminazione
            fotoScelte.items.remove(i); // rimuove la foto dall'array delle foto scelte
            didascalie.splice(i, 1); // rimuove anche la sua didascalia: splice(i, 1) toglie 1 elemento dalla posizione i
            mostraFoto(); // ridisegna le miniature a sinistra del +
        });

        // campo di testo per la didascalia di questa foto
        // name="didascalia_nuova[]": in PHP arriva in $_POST["didascalia_nuova"], un array nello stesso ordine delle foto
        const testo = document.createElement("input");
        testo.type = "text";
        testo.name = "didascalia_nuova[]";
        testo.maxLength = 200; // come la colonna didascalia della tabella foto
        testo.placeholder = "Didascalia"; // testo grigio che si vede quando il campo è vuoto
        testo.value = didascalie[i]; // rimette il testo già scritto prima che la miniatura venisse ricreata
        testo.addEventListener("input", function () { // ogni volta che si scrive nel campo
            didascalie[i] = testo.value; // salva il testo nell'array
        });

        riquadro.append(img, elimina, testo); // aggiunge l'immagine, il pulsante di eliminazione e la didascalia al div
        lista.insertBefore(riquadro, plus); // aggiunge il div prima del + così le miniature stanno a sinistra del +
    }
}
