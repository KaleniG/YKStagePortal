/**
 * Classe statica per determinare il tipo di dispositivo (PC o smartphone/tablet).
 */
class DeviceDetector {

    /**
     * Esegue l'analisi combinata per classificare il dispositivo.
     * @returns {string} Ritorna 'smartphone/tablet' o 'pc/desktop'.
     */
    static getType() {
        const userAgent = navigator.userAgent || navigator.vendor || window.opera;
        
        // 1. Controllo User Agent per SO Mobile
        const isMobileUA = /android|ipad|iphone|ipod|windows phone/i.test(userAgent);

        // 2. Controllo Dimensioni dello Schermo (Breakpoint comune per dispositivi portatili)
        // Usiamo un breakpoint di 1024px per includere molti tablet in modalità verticale.
        const isSmallScreen = window.innerWidth <= 1024;

        // 3. Controllo Touch (indica un dispositivo portatile, escludendo potenziali desktop UA spoofing)
        // Controlla se il touch è supportato e se il dispositivo NON è in grado di gestire un hover preciso (tipico dei dispositivi mobili).
        const hasCoarseTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
        
        // La logica combinata: è un dispositivo mobile se ha l'UA mobile E (è uno schermo piccolo OPPURE ha il touch).
        if (isMobileUA && (isSmallScreen || hasCoarseTouch)) {
            return 'smartphone/tablet';
        }

        return 'pc/desktop';
    }
    
    /**
     * Determina se il dispositivo è classificato come mobile.
     * @returns {boolean}
     */
    static isMobile() {
        return this.getType() === 'smartphone/tablet';
    }
}