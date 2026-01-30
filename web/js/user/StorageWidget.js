
let widget = $('.fixed-storage-indicator span')
let userStorageUsed = 0;


async function updateStorageWidget() {
    await $.ajax({
    url: '/admin/get-storage-used',
    type: 'POST',
    dataType: 'json',
    data: {
        [yii.getCsrfParam()]: yii.getCsrfToken(),
    },
    success: function (Response) {
        if (Response.success) {
            userStorageUsed = Response.storage_used;
        } else {
            showError(Response.message);
        }
    },
    error: function (xhr, status, error) {
        console.error('Errore AJAX:', status, error)
        showError(
            'Impossibile caricare la quota utilizzata dall\'utente'
        )
    }
});
    sizeText = widget.text().split("/")[1];
    widget.text(( userStorageUsed == 0 ? '0 MB' : fromBytes(userStorageUsed)) + ' /' + sizeText)
}
