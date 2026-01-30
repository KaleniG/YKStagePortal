const queryString = window.location.search;
const urlParams = new URLSearchParams(queryString);
const token = urlParams.get('token');

const formsetpsw = $('#setpsw');
const errorElementpsw = $('#password-error'); // Elemento dove mostrare gli errori

const toggleButtonpsw = $('#togglePassword');
const toggleButtonpswConf = $('#togglePasswordConf');

const psw = $('[name="psw"]');
const pswconf = $('[name="pswconfirm"]');
/**
 * Rimuove le emoji da una stringa.
 * @param {string} str La stringa da pulire.
 * @returns {string} La stringa senza emoji.
 */
function removeEmojis(str) {
    // Espressione regolare per identificare la maggior parte delle emoji
    const emojiRegex = /(\u00a9|\u00ae|[\u2000-\u3300]|\ud83c[\ud000-\udfff]|\ud83d[\ud000-\udfff]|\ud83e[\ud000-\udfff])/g;
    return str.replace(emojiRegex, '');
}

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


// --- TOGGLE PASSWORD (Invariato) ---
toggleButtonpsw.on('click', function () {
    const currentType = psw.attr('type');
    const newType = currentType === 'password' ? 'text' : 'password';

    psw.attr('type', newType);
    this.textContent = (currentType === 'password' ? '🔒' : '👁️');
});

toggleButtonpswConf.on('click', function () {
    const currentType = pswconf.attr('type');
    const newType = currentType === 'password' ? 'text' : 'password';

    pswconf.attr('type', newType);
    this.textContent = (currentType === 'password' ? '🔒' : '👁️');
});

formsetpsw.on('submit', function (e) {
    e.preventDefault();

    const passwordValue = psw.val();
    const confirmValue = pswconf.val();

    let isValid = true;
    let errorMessage = '';

    psw.removeClass('is-invalid is-valid');
    pswconf.removeClass('is-invalid is-valid');
    errorElement.text('');

    // Controllo Lunghezza (8 - 20 caratteri)
    if (passwordValue.length < 8 || passwordValue.length > 20) {
        errorMessage += 'La password deve avere tra 8 e 20 caratteri. ';
        isValid = false;
    }

    // Controllo Caratteri (Pattern Regex)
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
        // Blocco l'invio
        const finalMessage = errorMessage.trim();
        errorElement.text(finalMessage);
        psw.addClass('is-invalid');
        pswconf.addClass('is-invalid');
      showError('Errore di validazione:\n' + finalMessage);
        return;
    } else {
        // Eseguo la chiamata AJAX se valida
        psw.addClass('is-valid');
        pswconf.addClass('is-valid');

        const ajaxUrl = window.location.href;

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                password: passwordValue,
                passwordconf: confirmValue
            },

            success: function(Response){
                if (Response.success){
                    window.location.href = '../site/index';
                }
                else{
                  showError(Response.message);
                }
            },

            error: function (xhr, status, error) {
                console.error("Errore AJAX:", status, error);
              showError('Si è verificato un errore di comunicazione con il server.');
            }
        });
    }
});