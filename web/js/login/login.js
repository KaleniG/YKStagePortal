$('[name="Login"]').on('click', function (e) {
    e.preventDefault();
    const username = $('[name="username"]').val();
    const password = $('[name="password"]').val();
    let ajaxUrl = ''
    if (window.location.href == '/stage/web/') {
        ajaxUrl = ['login/login'];
    }
    else {
        ajaxUrl = ['../login/login'];
    }
    $.ajax({
        url: ajaxUrl,
        type: "POST",
        dataType: 'json',
        data:
        {
            username: username,
            password: password
        },

        success: function (Response) {
            if (Response.success) {
                if (Response.url == 'file/index') {
                    window.location.href = ['../file/index'];
                }
                if (Response.url == 'admin/index') {
                    window.location.href = ['../admin/index'];
                }
                if (Response.url == 'admin/groups') {
                    window.location.href = ['../admin/groups'];
                }
            }
            else {
              showError(Response.message);
            }
        },
        error: function (xhr, status, error) {
            console.error("Errore AJAX:", status, error);
          showError('Si è verificato un errore di comunicazione con il server.');
        }
    });
})