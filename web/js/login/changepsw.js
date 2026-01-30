const formchangepsw = $('#changepswform');
const errorElementnewpsw = $('#password-error'); // Elemento dove mostrare gli errori

const toggleButtonactualpsw = $('#togglePasswordactual');
const toggleButtonpswnew = $('#togglePasswordnew');
const toggleButtonpswnewconf = $('#togglePasswordnewconf');

const actualpsw = $('input[type="password"]');
const newpsw = $('[name="newpsw"]');
const newpswconfirm = $('[name="newpswconfirm"]')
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
toggleButtonactualpsw.on('click', function () {
    const currentType = actualpsw.attr('type');
    const newType = currentType === 'password' ? 'text' : 'password';

    actualpsw.attr('type', newType);
    this.textContent = (currentType === 'password' ? '🔒' : '👁️');
});

toggleButtonpswnew.on('click', function () {
    const currentType = newpsw.attr('type');
    const newType = currentType === 'password' ? 'text' : 'password';

    newpsw.attr('type', newType);
    this.textContent = (currentType === 'password' ? '🔒' : '👁️');
});

toggleButtonpswnewconf.on('click', function () {
    const currentType = newpswconfirm.attr('type');
    const newType = currentType === 'password' ? 'text' : 'password';

    newpswconfirm.attr('type', newType);
    this.textContent = (currentType === 'password' ? '🔒' : '👁️');
});

formchangepsw.on('submit', function (e) {
    e.preventDefault();
    const passwordactualValue = actualpsw.val();
    const passwordValue = newpsw.val();
    const confirmValue = newpswconfirm.val();

    let isValid = true;
    let errorMessage = '';

    newpsw.removeClass('is-invalid is-valid');
    newpswconfirm.removeClass('is-invalid is-valid');
    errorElementnewpsw.text('');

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
        errorElementnewpsw.text(finalMessage);
        newpsw.addClass('is-invalid');
        newpswconfirm.addClass('is-invalid');
      showError('Errore di validazione:\n' + finalMessage);
        return;
    } else {
        // Eseguo la chiamata AJAX se valida
        newpsw.addClass('is-valid');
        newpswconfirm.addClass('is-valid');

        const ajaxUrl = 'changepsw';

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                password: passwordactualValue,
                newpsw: passwordValue,
                pswconfirm: confirmValue
            },

            success: function(Response){
                if (Response.success){
                  showSuccess('Password reimpostata con successo');
                    window.location.href = '../site/logout';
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