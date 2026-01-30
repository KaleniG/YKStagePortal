// ====================================================================
// Variabili Globali e Selettori
// ====================================================================

const birth_city = $('[name="birth-city"]');
const birth_date = $('[name="birth-date"]');

const stay_nation = $('[name="stay-nation"]');
const stay_city = $('[name="stay-city"]');
const stay_street_name = $('[name="stay-street-name"]');
const stay_street_number = $('[name="stay-street-number"]');
const stay_postal = $('[name="stay-postal"]');

const username = $('[name="username"]');
const password = $('[name="password"]');
const password_confirm = $('[name="password-confirm"]');

const phone = $('[name="phone"]');
const form = $('#registrationForm');
const errorElement = $('#password-error'); // Elemento dove mostrare gli errori

var nations = $('#nations');
var selectRegions = $('#regions');
var selectProvinces = $('#provinces');
var selectCities = $('#select-city');

var labelRegions = $('#label-regions');
var labelProvinces = $('#label-provinces');
var labelCities = $('#label-select-city');
let cf = '';
let optionbirth_date = '';
let optionbirth_city = '';

// ====================================================================
// 🛠️ FUNZIONI DI UTILITY
// ====================================================================

/**
 * 💡 Funzione centralizzata per mostrare o nascondere i campi Regione/Provincia/Città 
 * in base alla Nazione selezionata ('Italia' o altro).
 * * @param {jQuery} $nationSelect - Il selettore della select Nazione (es. nations).
 * @param {jQuery} $regionSelect - Il selettore della select Regione (es. selectRegions).
 * @param {jQuery} $provinceSelect - Il selettore della select Provincia (es. selectProvinces).
 * @param {jQuery} $citySelect - Il selettore della select/input Città (es. birth_city).
 * @param {jQuery} $cityInputForeign - L'input di testo per la città Estera (es. $('#city-input')).
 * @param {string} selectedNationValue - Il valore della nazione selezionata.
 */
function updateLocationFields($nationSelect, $regionSelect, $provinceSelect, $citySelect, $cityInputForeign, selectedNationValue) {
    const isItalia = selectedNationValue === 'Italia';

    // Per Nazioni:
    if (isItalia) {
        // Mostra i selettori per il flusso Italia
        $regionSelect.prop('hidden', false);
        labelRegions.prop('hidden', false);

        // Se è Italia e abbiamo già un valore di regione, mostriamo i successivi.
        // Altrimenti, li nascondiamo in attesa della selezione.
        if ($regionSelect.val()) {
            $provinceSelect.prop('hidden', false);
            labelProvinces.prop('hidden', false);
            if ($provinceSelect.val()) {
                $citySelect.prop('hidden', false);
                labelCities.prop('hidden', false);
            } else {
                $citySelect.prop('hidden', true);
                labelCities.prop('hidden', true);
            }
        } else {
            $provinceSelect.prop('hidden', true);
            labelProvinces.prop('hidden', true);
            $citySelect.prop('hidden', true);
            labelCities.prop('hidden', true);
        }

        // Nasconde l'input generico della città straniera
        if ($cityInputForeign.attr('id') === 'city-input') {
            $cityInputForeign.prop('hidden', true); // Per la sezione Nascita
        }
        else {
            $cityInputForeign.prop('hidden', true); // Per la sezione Residenza
        }

    } else {
        // Nasconde tutti i selettori Italia
        $regionSelect.prop('hidden', true);
        $provinceSelect.prop('hidden', true);
        $citySelect.prop('hidden', true);

        labelRegions.prop('hidden', true);
        labelProvinces.prop('hidden', true);
        labelCities.prop('hidden', true);

        // Mostra l'input generico della città straniera
        $cityInputForeign.prop('hidden', false);
    }
}

// Funzioni di pulizia (invariate)
function removeEmojis(str) {
    const emojiRegex = /(\u00a9|\u00ae|[\u2000-\u3300]|\ud83c[\ud000-\udfff]|\ud83d[\ud000-\udfff]|\ud83e[\ud000-\udfff])/g;
    return str.replace(emojiRegex, '');
}
function cleanUsername(str) {
    const alphaNumericRegex = /[^a-zA-Z0-9\u00C0-\u00FF]/g;
    return str.replace(alphaNumericRegex, '');
}
function getCsrfData() {
    const csrfParam = $('meta[name="csrf-param"]').attr('content');
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    return { csrfParam, csrfToken };
}


// ====================================================================
// 🚀 INIZIALIZZAZIONE E AJAX (CODICE FORNITO/CORRETTO)
// ====================================================================

// 1. CHIAMATA AJAX PER CF (Invariata, solo aggiunto CSRF se necessario)
const csrfData = getCsrfData();
const ajaxDataCf = {};
if (csrfData.csrfParam && csrfData.csrfToken) {
    ajaxDataCf[csrfData.csrfParam] = csrfData.csrfToken;
}

$.ajax({
    url: 'getcf',
    type: 'POST',
    dataType: 'json',
    data: ajaxDataCf, // Aggiunto il token
    success: function (Response) {
        // ... Logica Codice Fiscale (invariata) ...
        if (Response.success) {
            cf = Response.cf;
            const cfValidation = CodiceFiscaleValidator.isValid(cf);
            if (cfValidation) {
                optionbirth_date = CodiceFiscaleValidator.getBirthDate(cf);
                optionbirth_city = CodiceFiscaleValidator.getCityCode(cf);

                // Imposta data di nascita (invariata)
                if (optionbirth_date) {
                    const year = optionbirth_date.getFullYear();
                    const month = String(optionbirth_date.getMonth() + 1).padStart(2, '0');
                    const day = String(optionbirth_date.getDate()).padStart(2, '0');
                    birth_date.val(`${year}-${month}-${day}`);
                }

                // Chiamata per la città (modificata per usare updateLocationFields)
                if (optionbirth_city) {
                    const ajaxDataCityCode = { city_code: optionbirth_city };
                    if (csrfData.csrfParam && csrfData.csrfToken) {
                        ajaxDataCityCode[csrfData.csrfParam] = csrfData.csrfToken;
                    }
                    $.ajax({
                        url: '/registration/getcitynamebycode',
                        type: 'POST',
                        dataType: 'json',
                        data: ajaxDataCityCode,
                        success: function (Response) {
                            if (Response.success) {
                                $('#nations').val('Italia');

                                // Aggiorna la visibilità subito dopo aver impostato la nazione a 'Italia'
                                updateLocationFields(nations, selectRegions, selectProvinces, selectCities, $('#city-input'), 'Italia');

                                const cityName = Response.city.name;
                                // La logica di impostare la città è spostata all'evento change della provincia
                                selectProvinces.on('change', function () {
                                    labelCities.prop('hidden', false);
                                    birth_city.prop('hidden', false);
                                    $('#city-input').prop('hidden', true);
                                    birth_city.val(cityName);
                                });
                            }
                        }
                    });
                }
            }
        }
    }
});


// 2. CARICAMENTO COOKIE DI NASCITA (LOGICA RIVISTA)
if (CookieManager.exists('birth-nation') && CookieManager.exists('birth-city') && CookieManager.exists('birth-date')) {
    // 2.1 Popolamento iniziale
    const birthNationCookie = CookieManager.get('birth-nation');
    const birthRegionCookie = CookieManager.get('birth-region');
    const birthProvinceCookie = CookieManager.get('birth-province');
    const birthCityCookie = CookieManager.get('birth-city');

    // Assicuriamo che l'opzione Nazione sia presente e selezionata (come faceva il tuo codice)
    const option_nations = $('<option></option>')
        .attr('value', birthNationCookie)
        .text(birthNationCookie)
        .prop('selected', true);
    $('[name="birth-nation"]').append(option_nations).val(birthNationCookie);

    // Assicuriamo che l'opzione Regione sia presente e selezionata
    const regionSelectBirth = $('[name="birth-region"]');
    if (birthRegionCookie) {
        regionSelectBirth.append($('<option></option>').attr('value', birthRegionCookie).text(birthRegionCookie).prop('selected', true)).val(birthRegionCookie);
    }

    // Assicuriamo che l'opzione Provincia sia presente e selezionata
    const provinceSelectBirth = $('[name="birth-province"]');
    if (birthProvinceCookie) {
        provinceSelectBirth.append($('<option></option>').attr('value', birthProvinceCookie).text(birthProvinceCookie).prop('selected', true)).val(birthProvinceCookie);
    }

    // Assicuriamo che l'opzione Città sia presente e selezionata
    const citySelectBirth = $('[name="birth-city"]');
    if (birthCityCookie) {
        citySelectBirth.append($('<option></option>').attr('value', birthCityCookie).text(birthCityCookie).prop('selected', true)).val(birthCityCookie);
    }

    // 2.2 Imposta la visibilità tramite la funzione centralizzata
    updateLocationFields(
        $('[name="birth-nation"]'),
        regionSelectBirth,
        provinceSelectBirth,
        citySelectBirth,
        $('#city-input'),
        birthNationCookie
    );

    // 2.3 Imposta i valori finali (invariato)
    birth_date.val(CookieManager.get('birth-date'));
}

// 3. CARICAMENTO COOKIE DI RESIDENZA (LOGICA RIVISTA)
if (CookieManager.exists('stay-nation') && CookieManager.exists('stay-city') && CookieManager.exists('stay-street-name') && CookieManager.exists('stay-street-number') && CookieManager.exists('stay-postal')) {
    // 3.1 Popolamento iniziale
    const stayNationCookie = CookieManager.get('stay-nation');
    const stayRegionCookie = CookieManager.get('stay-region');
    const stayProvinceCookie = CookieManager.get('stay-province');
    const stayCityCookie = CookieManager.get('stay-city');

    // Assicuriamo che l'opzione Nazione sia presente e selezionata (come faceva il tuo codice)
    const option_nations = $('<option></option>')
        .attr('value', stayNationCookie)
        .text(stayNationCookie)
        .prop('selected', true);
    $('[name="stay-nation"]').append(option_nations).val(stayNationCookie);

    // Assicuriamo che l'opzione Regione sia presente e selezionata
    const regionSelectStay = $('[name="stay-region"]');
    if (stayRegionCookie) {
        regionSelectStay.append($('<option></option>').attr('value', stayRegionCookie).text(stayRegionCookie).prop('selected', true)).val(stayRegionCookie);
    }

    // Assicuriamo che l'opzione Provincia sia presente e selezionata
    const provinceSelectStay = $('[name="stay-province"]');
    if (stayProvinceCookie) {
        provinceSelectStay.append($('<option></option>').attr('value', stayProvinceCookie).text(stayProvinceCookie).prop('selected', true)).val(stayProvinceCookie);
    }

    // Assicuriamo che l'opzione Città sia presente e selezionata
    const citySelectStay = $('[name="stay-city"]');
    if (stayCityCookie) {
        citySelectStay.append($('<option></option>').attr('value', stayCityCookie).text(stayCityCookie).prop('selected', true)).val(stayCityCookie);
    }

    // 3.2 Imposta la visibilità tramite la funzione centralizzata
    updateLocationFields(
        $('[name="stay-nation"]'),
        regionSelectStay,
        provinceSelectStay,
        citySelectStay,
        citySelectStay, // stay_city è l'input/select, lo usiamo come input straniero
        stayNationCookie
    );

    // 3.3 Imposta i valori finali (invariato)
    stay_street_name.val(CookieManager.get('stay-street-name'));
    stay_street_number.val(CookieManager.get('stay-street-number'));
    stay_postal.val(CookieManager.get('stay-postal'));
}


// --- NUOVE FUNZIONI DI CONTROLLO CARATTERI (invariato) ---
// ... (removeEmojis, cleanUsername, on('input') handlers)

$('input[type="text"]').on('input', function () {
    let currentValue = $(this).val();
    let newValue = removeEmojis(currentValue);
    if (currentValue !== newValue) {
        $(this).val(newValue);
    }
});

$('input[type="password"]').on('input', function () {
    let currentValue = $(this).val();
    let newValue = removeEmojis(currentValue);
    if (currentValue !== newValue) {
        $(this).val(newValue);
    }
});

username.on('input', function () {
    let currentValue = $(this).val();
    let newValue = cleanUsername(currentValue);
    newValue = removeEmojis(newValue);
    if (currentValue !== newValue) {
        $(this).val(newValue);
    }
});


// 4. GESTORI SUBMIT (invariati, ma si basano sui selettori ora corretti)
$('[name="birth-submit"]').on('click', function (e) {
    e.preventDefault();
    CookieManager.set('birth-nation', nations.val(), 1);

    if (nations.val() === 'Italia') {
        CookieManager.set('birth-region', selectRegions.val(), 1);
        CookieManager.set('birth-province', selectProvinces.val(), 1);
        CookieManager.set('birth-city', selectCities.val(), 1);
    } else {
        CookieManager.set('birth-city', birth_city.val(), 1);
        CookieManager.remove('birth-region');
        CookieManager.remove('birth-province');
    }

    CookieManager.set('birth-date', birth_date.val(), 1);

    // Validazione età (invariata)
    const dateBirth_date = new Date(birth_date.val());
    const today = new Date();
    const limit = new Date(today.getFullYear() - 18, today.getMonth(), today.getDate());
    if (dateBirth_date > limit) {
        showError('Devi avere almeno 18 anni per procedere con la registrazione.');
        return;
    }

    window.location.href = 'registrationstay';
});

$('[name="stay-submit"]').on('click', function (e) {
    e.preventDefault();
    CookieManager.set('stay-nation', stay_nation.val(), 1);

    if (stay_nation.val() === 'Italia') {
        CookieManager.set('stay-region', $('[name="stay-region"]').val(), 1);
        CookieManager.set('stay-province', $('[name="stay-province"]').val(), 1);
        CookieManager.set('stay-city', $('.registration-stay-city').val(), 1);
    } else {
        CookieManager.set('stay-city', stay_city.val(), 1);
    }

    CookieManager.set('stay-street-name', stay_street_name.val(), 1);
    CookieManager.set('stay-street-number', stay_street_number.val(), 1);
    CookieManager.set('stay-postal', stay_postal.val(), 1);
    window.location.href = 'registrationuser'
});


// 5. VALIDAZIONE & AJAX AL SUBMIT DEL FORM (invariato)
form.on('submit', (event) => {
    event.preventDefault();

    const passwordValue = password.val();
    const confirmValue = password_confirm.val();

    let isValid = true;
    let errorMessage = '';

    password.removeClass('is-invalid is-valid');
    password_confirm.removeClass('is-invalid is-valid');
    errorElement.text('');

    // Controllo Lunghezza
    if (passwordValue.length < 8 || passwordValue.length > 20) {
        errorMessage += 'La password deve avere tra 8 e 20 caratteri. ';
        isValid = false;
    }

    // Controllo Caratteri
    if (!/(?=.*[a-z])/.test(passwordValue)) {
        errorMessage += 'Manca almeno una minuscola. ';
        isValid = false;
    }
    if (!/(?=.*[A-Z])/.test(passwordValue)) {
        errorMessage += 'Manca almeno una maiuscola. ';
        isValid = false;
    }
    if (!/(?=.*[^a-zA-Z0-9])/.test(passwordValue)) {
        errorMessage += 'Manca almeno un carattere speciale. ';
        isValid = false;
    }

    // Controllo Corrispondenza
    if (passwordValue !== confirmValue) {
        errorMessage += 'La conferma password non corrisponde. ';
        isValid = false;
    }

    if (!isValid) {
        const finalMessage = errorMessage.trim();
        errorElement.text(finalMessage);
        password.addClass('is-invalid');
        password_confirm.addClass('is-invalid');
        showError('Errore di validazione:\n' + finalMessage);
        return;
    } else {
        password.addClass('is-valid');
        password_confirm.addClass('is-valid');

        const ajaxUrl = window.location.href;
        const csrfData = getCsrfData();
        const ajaxData = {
            birth_nation: CookieManager.get('birth-nation'),
            birth_city: CookieManager.get('birth-city'),
            birth_date: CookieManager.get('birth-date'),
            stay_nation: CookieManager.get('stay-nation'),
            stay_city: CookieManager.get('stay-city'),
            stay_street_name: CookieManager.get('stay-street-name'),
            stay_street_number: CookieManager.get('stay-street-number'),
            stay_postal: CookieManager.get('stay-postal'),
            stay_region: CookieManager.get('stay-region'),
            stay_province: CookieManager.get('stay-province'),
            phone: phone.val(),
            username: username.val(),
            password: password.val(),
            password_confirm: password_confirm.val()
        };

        if (csrfData.csrfParam && csrfData.csrfToken) {
            ajaxData[csrfData.csrfParam] = csrfData.csrfToken; // Aggiunge il token CSRF
        }

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: ajaxData,
            success: function (Response) {
                // ... [Logica di rimozione cookie e reindirizzamento (invariata)] ...
                CookieManager.remove('birth-city');
                CookieManager.remove('birth-date');
                CookieManager.remove('birth-nation');
                CookieManager.remove('birth-province');
                CookieManager.remove('birth-region');
                CookieManager.remove('stay-city');
                CookieManager.remove('stay-nation');
                CookieManager.remove('stay-postal');
                CookieManager.remove('stay-province');
                CookieManager.remove('stay-region');
                CookieManager.remove('stay-street-name');
                CookieManager.remove('stay-street-number');
                if (Response.success) {
                    window.location.href = '/file/index?new=1';
                }
                else {
                    showError(Response.message);
                    if (Response.message === 'username già esistente') {
                        username.addClass('is-invalid');
                    }
                    else {
                        username.addClass('is-valid');
                    }
                }
            },

            error: function (xhr, status, error) {
                console.error("Errore AJAX:", status, error);
                showError('Si è verificato un errore di comunicazione con il server.');
            }
        });
        return;
    }
});