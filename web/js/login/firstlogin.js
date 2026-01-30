$('[name="firstlogin"]').on('click', function(e){
    e.preventDefault();
    const SSID = $('[name="SSID"]').val();
    const pin = $('[name="actualpsw"]').val();
    const ajaxUrl = 'firstlogin';
    const form = $('form');

    $.ajax({
        url: ajaxUrl,
        type: 'POST',
        dataType: 'json',
        data: {
            formData: form.serialize()
        },

        success: function(Response){
            console.log(Response);
            if(Response.success){
                window.location.href = Response.url;
            }
            else{
                showError(Response.message);
            }
        },
        error: function (xhr, status, error) {
            console.error("Errore AJAX:", status, error);
          showError('Si è verificato un errore di comunicazione con il server.');
        }
    })
})