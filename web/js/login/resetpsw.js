$('[name="resetpsw"]').on('click', function(e){
    e.preventDefault();
    const email = $('[name="email"').val();
    const pin = $('[name="pin"]').val();
    const ajaxUrl = 'sendmail';
    $.ajax({
        url: ajaxUrl,
        type: 'POST',
        dataType: 'json',
        data: {
            email: email,
            pin: pin
        },

        success: function(Response){
            if(Response.success){
              showSuccess('è stata inviata una mail al tuo indirizzo per reimpostare la password');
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
})