class CookieManager {
    /**
     * Recupera il valore di un cookie dato il suo nome.
     * @param {string} name Il nome del cookie da cercare.
     * @returns {string | null} Il valore del cookie, o null se non trovato.
     */
    static get(name) {
        const nameEQ = name + "=";
        const ca = document.cookie.split(';');

        for (let i = 0; i < ca.length; i++) {
            let c = ca[i];
            
            // Rimuove spazi bianchi iniziali
            while (c.charAt(0) === ' ') {
                c = c.substring(1);
            }

            // Verifica se la stringa del cookie inizia con il nome cercato
            if (c.startsWith(nameEQ)) {
                // Restituisce il valore (la parte successiva a nameEQ)
                return c.substring(nameEQ.length, c.length);
            }
        }
        return null;
    }

    // -------------------------------------------------------------

    /**
     * Verifica se un cookie con un dato nome esiste.
     * @param {string} name Il nome del cookie.
     * @returns {boolean} True se il cookie esiste, altrimenti False.
     */
    static exists(name) {
        // Usa il metodo get() per vedere se restituisce un valore non nullo
        return this.get(name) !== null;
    }

    // -------------------------------------------------------------

    /**
     * Imposta un nuovo cookie.
     * @param {string} name Il nome del cookie.
     * @param {string} value Il valore del cookie.
     * @param {number} days Il numero di giorni per la scadenza. Opzionale.
     * @param {string} path Il percorso del cookie. Default è '/'. Opzionale.
     */
    static set(name, value, days = null, path = '/') {
        let expires = "";
        
        if (days) {
            const date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toUTCString();
        }

        // Imposta il cookie nella proprietà document.cookie
        document.cookie = name + "=" + value + expires + "; path=" + path;
    }
    
    // -------------------------------------------------------------

    /**
     * Rimuove un cookie, impostando la sua scadenza nel passato.
     * @param {string} name Il nome del cookie da rimuovere.
     * @param {string} path Il percorso del cookie (deve corrispondere a quello usato per impostarlo). Default è '/'.
     */
    static remove(name, path = '/') {
        // Imposta la scadenza al giorno precedente
        this.set(name, "", -1, path);
    }
}