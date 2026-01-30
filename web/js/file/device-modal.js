

$(document).ready(function () {
    let element = null;
    console.log('device-modal.js caricato');
    //imposto il token csrf per tutte le chiamate ajax
    $.ajaxSetup(
        {
            headers:
            {
                'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content')
            }
        });

    $('#add-device-form').on('submit', function (e) {
        e.preventDefault();

        const name = $('#device-name').val();
        const description = $('#device-description').val();

        //spostare in funzione di validazioni esterne
        if (name.length === 0) {
            showError('Il nome del device è obbligatorio.');
            return;
        }

        if (name.length > 100) {
            showError('Il nome del device non può superare i 100 caratteri.');
            return;
        }

        $.ajax({
            url: 'create-device',
            type: 'POST',
            dataType: 'json',
            data: { name: name, description: description },
            success: function (response) {
                if (response.success) {
                    //chiudi la modale:
                    const modal = bootstrap.Modal.getInstance(document.getElementById('addDeviceModal'));
                    modal.hide();

                    //pulisci form:
                    $('#device-name').val('');
                    $('#device-description').val('');

                    //aggiungi la nuova riga nella tabella
                    const newRow = `
                        <tr class="device-row" data-id="${response.device.id}" style="cursor:pointer;">
                            <td class="text-primary">${response.device.name}</td>
                            <td>${response.device.description || '—'}</td>
                        </tr>`;
                    $('#device-table-body').append(newRow);

                }
                else {
                    showError('Errore: ' + response.message);
                }
            },
            error: function () {
                showError('Errore di connessione con il server.');
            }
        });
    });



    //gestisce il doppio click su una riga della tabella per aprire le cartelle del device
    $(document).on('dblclick', '.device-row:not(.disabled)', function () {
        const deviceId = $(this).data('id');

        if (!deviceId) {
            console.error('ID del device non trovato');
            return;
        }

        //redirect alla pagina delle cartelle del device
        window.location.href = '../folder/index?id=' + deviceId;
    });



    // MENU CONTESTUALE (clic destro)
    let selectedDeviceId = null;

    $(document).on('contextmenu', '.device-row:not(.disabled)', function (e) {
        e.preventDefault();

        const deviceId = $(this).data('id');
        element = $(this);
        selectedDeviceId = deviceId;
        $('#device-disabled-context-menu').hide();
        //posiziona il menu vicino al cursore
        $('#device-context-menu')
            .css({
                top: e.pageY + 'px',
                left: e.pageX + 'px',
                display: 'block'
            });
    });


    //chiude il menu se clicchi altrove
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#device-context-menu').length) {
            $('#device-context-menu').hide();
        }
        if (!$(e.target).closest('#device-disabled-context-menu').length) {
            $('#device-disabled-context-menu').hide();
        }
    });


    //click sulla voce "Visualizza cartelle"
    $('#context-view-folders').on('click', function (e) {
        e.preventDefault();
        if (selectedDeviceId) {
            window.location.href = '../folder/index?id=' + selectedDeviceId;
        }
    });

    $('#context-delete-device').on('click', function (e) {
        e.preventDefault();
        Swal.fire({
            title: "Sei sicuro di voler eliminare il device?",
            text: "quest'azione è irreversibile",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Elimina",
            cancelButtonText: "Annulla"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: './delete-device',
                    type: 'POST',
                    dataType: 'json',
                    data: { device_id: selectedDeviceId },

                    success: function (response) {
                        if (!response.success) {
                            showError(response.message);
                        }
                        element.remove();
                        updateStorageWidget();
                    }
                })
            }
        })
    })


    // CLICK su una riga device -> evidenzia selezionato
    $(document).on('click', '.device-row:not(.disabled)', function (e) {
        e.preventDefault();

        const $this = $(this);

        // Se è già selezionato, deseleziona
        if ($this.hasClass('active')) {
            $this.removeClass('active');
        }
        else {
            // Rimuovi attivo da tutti e aggiungi a quello cliccato
            $('.device-row').removeClass('active');
            $this.addClass('active');
        }
    });

    $(document).on('contextmenu', '.device-row.disabled', function (e) {
        e.preventDefault();
        const deviceId = $(this).data('id');
        element = $(this);
        selectedDeviceId = deviceId;

        //posiziona il menu vicino al cursore
        $('#device-disabled-context-menu')
            .css({
                top: e.pageY + 'px',
                left: e.pageX + 'px',
                display: 'block'
            });
    })



    //deseleziona il device se clicchi altrove nella pagina
    $(document).on('click', function (e) {
        //se il click NON è su una .device-row o dentro di essa
        if (!$(e.target).closest('.device-row').length) {
            $('.device-row').removeClass('active');
        }
    });

    $(document).on('dblclick', '.device-row.disabled', function (e) {
        e.preventDefault();
        showError('Questo device è disabilitato, abilitalo per aprirlo');
    });

    $('#context-disable-device').on('click', function (e) {
        e.preventDefault();
        $('#device-context-menu').hide();
        $.ajax({
            url: './disable-device',
            type: 'POST',
            dataType: 'json',
            data: { 'device_id': selectedDeviceId },
            success: function (response) {
                if (!response.success) {
                    showError(response.message);
                    return;
                }
                element.addClass('table-secondary disabled');
            }
        })
    });


    $('#context-enable-device').on('click', function (e) {
        e.preventDefault();
        $('#device-disabled-context-menu').hide();
        $.ajax({
            url: './enable-device',
            type: 'POST',
            dataType: 'json',
            data: { 'device_id': selectedDeviceId },

            success: function (response) {
                if (!response.success) {
                    showError(response.message);
                    return;
                }
                element.removeClass('table-secondary disabled');
            }
        })
    });

});
