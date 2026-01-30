const units = ['B', 'KB', 'MB', 'GB', 'TB'];

function fromBytes(bytes, precision = 1) {
    // 1. Validazione e conversione
    const numberBytes = Number(bytes);
    if (typeof numberBytes !== 'number' || isNaN(numberBytes) || numberBytes < 0) {
        return 'Invalid input'; // Gestione input non validi
    }

    // Unità Binarie standard (IEC)


    // Se i byte sono zero, torna 0 B
    if (numberBytes === 0) {
        return '0 B';
    }

    // Calcolo Logaritmico per trovare a quanto bisogna elevare 1024 per arrivare il più possibile vicino al numero inserito
    let exp = Math.floor(Math.log(numberBytes) / Math.log(1024));
    exp = exp > ( units.length - 2)? ( units.length - 2) : exp; // se la potenza è maggiore del numero di potenze tranne eleveto alla 0 (il primo) e elevato all 1(il secondo)
    // 3. Calcolo del valore e applicazione della precisione
    // Calcola il valore diviso per la potenza di 1024 corretta
    const value = numberBytes / 1024 ** exp;

    // Formatta il valore con la precisione richiesta (toFixed gestisce l'arrotondamento)
    const formattedValue = value.toFixed(precision);

    // 4. Restituzione del risultato
    return formattedValue + ' ' + units[exp];
}

function toBytes(number) {
    if (typeof(number) !== 'string' || number.length < 3) {
        // Se la stringa non è valida, ritorna false
        return false; 
    }

    // Estrae l'unità (gli ultimi due caratteri, es. "TB", "MB")
    // Assumiamo che il formato sia sempre "NUMEROUNITÀ", quindi l'unità è agli indici n-2 e n-1
    const unit = getUnitPart(number).trim();

    // Estrae il numero (rimuove gli ultimi 2 caratteri)
    const numberPart = getNumericPart(number);
    
    // Converte la parte numerica in un float per supportare valori decimali, se necessario
    number = parseFloat(numberPart);

    // Controlla se il parsing del numero è andato a buon fine
    if (isNaN(number)) {
        return false;
    }

    for(let exp = 0; exp < units.length; exp++) {
        if(unit == units[exp]) {
            return number * (1024 ** exp);
        }
    }
    return false;
}

function getUnitPart(number) {
  return number.substring(number.length - 2).toUpperCase().trim() === "B" ? number.substring(number.length - 2).toUpperCase().trim() + " " : number.substring(number.length - 2).toUpperCase().trim()
}

function getNumericPart(number) {
  return number.substring(0, number.length - 2).trim()
}

