let filesSelected = {};
let foldersSelected = {};
let path = false;
$(document).ready(function () {
    updateStorageDeleted();
    let selectedFileId = null;
    let selectedFolderId = null;
    let IsFolder = false;
    let element = null;
    let foldersDeleted = {};
    let filesDeleted = {};

    // CONTEXT MENU (CLICK DESTRO)

    $(document).on('contextmenu', '.trash-file-item', function (e) {
        e.preventDefault();
        $('#context-restore-file').show();
        $('#context-restore-folder').hide();
        selectedFileId = $(this).data('id');
        IsFolder = false;
        // mostra menu contestuale
        $('#trash-context-menu')
            .css({
                top: e.pageY + 'px',
                left: e.pageX + 'px',
                display: 'block'
            });

        // evidenzia il file selezionato
        $('.trash-file-item').removeClass('active');
        $(this).addClass('active');
        element = $(this);

    });

    $(document).on('contextmenu', '.trash-folder-item', function (e) {
        e.preventDefault();
        $('#context-restore-file').hide();
        $('#context-restore-folder').show();
        selectedFolderId = $(this).data('id');
        IsFolder = true;
        // mostra menu contestuale
        $('#trash-context-menu')
            .css({
                top: e.pageY + 'px',
                left: e.pageX + 'px',
                display: 'block'
            });

        // evidenzia il file selezionato
        $('.trash-folder-item').removeClass('active');
        $(this).addClass('active');
        element = $(this);

    });


    // chiudi menu se clicchi fuori
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#trash-context-menu').length) {
            $('#trash-context-menu').hide();
        }
    });


    //RIPRISTINO FILE DA MENU CONTESTUALE

    $('#context-restore-file').on('click', function (e) {
        e.preventDefault();
        $('#trash-context-menu').hide();
        IsFolder = false;
        if (!selectedFileId) return;

        $.ajax({
            url: '/folder/restore-file',
            type: 'POST',
            data: { file_id: selectedFileId },
            success: function (res) {
                if (!res.success) {
                    showError(res.message);
                    return;
                }

                element.remove();
                updateStorageDeleted();
            }
        });
    });

    $('#context-restore-folder').on('click', function (e) {
        e.preventDefault();
        $('#trash-context-menu').hide();
        if (!selectedFolderId) return;
        $.ajax({
            url: './restore-folder',
            type: 'POST',
            data: {
                folder_id: selectedFolderId,
                device_id: $('#device-id').val()
            },
            success: function (response) {
                if (!response.success) {
                    showError(response.message);
                    return;
                }
                element.remove();
                updateStorageDeleted();
            }
        });
    });


    //SELEZIONE SINGOLA (CLICK SINISTRO) 
    $(document).on('click', '.trash-file-item', function (e) {

        // evitiamo conflitto col contextmenu
        if (e.which === 3) return;

        selectedFileId = $(this).data('id');


    });

    $(document).on('click', '.trash-folder-item', function (e) {

        // evitiamo conflitto col contextmenu
        if (e.which === 3) return;

        selectedFolderId = $(this).data('id');

    });

    //DESELEZIONE CLICCANDO FUORI

    $(document).on('click', function (e) {

        // evita che il click destro deselezioni
        if ($(e.target).closest('.trash-file-item').length) return;
        if ($(e.target).closest('#trash-context-menu').length) return;
        if ($(e.target).closest('.trash-folder-item').length) return;
        $('.trash-file-item').removeClass('active');
        $('.trash-folder-item').removeClass('active');
        selectedFileId = null;
        selectedFolderId = null;
    });





    async function DeleteElement(element, id) {
        elementParent = element.parent();
        element.remove();
        await new Promise(r => setTimeout(r, 500));
        if (!(await StorageAPI.DeleteFiles(id))) {
            elementParent.append(element);
            return;
        }

    }
    $('#context-delete-permanently').on('click', async function (e) {
        e.preventDefault();
        $('#trash-context-menu').hide();

        if (!IsFolder) {
            Swal.fire({
                title: "Eliminare questo file?",
                text: "Questa azione è irreversibile.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Elimina",
                cancelButtonText: "Annulla"
            }).then((result) => {
                if (result.isConfirmed) {
                    let response = StorageAPI.DeleteFiles([selectedFileId]);
                    response.then(function (response) {
                        if (!response.success) {
                            showError(response.message);
                            return;
                        }
                        delete filesDeletedArray[selectedFileId];
                        element.remove();
                        updateStorageWidget();
                        updateStorageDeleted();
                    })
                }
            });
        }
        else {
            Swal.fire({
                title: "Eliminare questa cartella?",
                text: "Questa azione è irreversibile.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Elimina",
                cancelButtonText: "Annulla"
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: './delete-folder-permanently',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            folder_id: selectedFolderId,
                            device_id: $('#device-id').val()
                        },

                        success: function (response) {
                            if (response.success) {
                                showSuccess('cartella eliminata con successo');
                                updateStorageWidget();
                                element.remove();
                            }

                        }
                    })
                }
            });
        }
        updateStorageDeleted();
    })


    $(document).on('change', '#select-all', function (e) {
        e.preventDefault();
        let isChecked = $(this).prop('checked');
        $('.select-file').each(function () {
            $(this).prop('checked', isChecked);
            $(this).trigger('change');
        })
        $('.select-folder').each(function () {
            $(this).prop('checked', isChecked);
            $(this).trigger('change');
        })
    });

    $(document).on('change', '.select-file', function (e) {
        e.preventDefault();

        let isChecked = $(this).prop('checked');
        let tr = $(this).closest('tr');
        let file_id = tr.data('id');
        if (isChecked) {
            if (tr.hasClass('deleted')) {
                filesToDelete[file_id] = tr;
            }
            else {
                filesSelected[file_id] = tr;
            }

        }
        else {
            if (tr.hasClass('deleted')) {
                delete filesToDelete[file_id];
            }
            else {
                delete filesSelected[file_id];
            }

            const checkedCount = $('.select-file:checked').length;
            const totalCount = $('.select-file').length;
            if (checkedCount < totalCount) {
                $('#select-all').prop('checked', false);
            }
        }
        UpdateSelectAll();
    });
    $(document).on('change', '.select-folder', function (e) {
        e.preventDefault();

        let isChecked = $(this).prop('checked');
        let tr = $(this).closest('tr');
        let folder_id = tr.data('id');

        if (tr.hasClass('deleted')) {
            if (isChecked) {
                foldersToDelete[folder_id] = tr;
            }
            else {
                delete foldersToDelete[folder_id];

                const checkedCount = $('.select-folder:checked').length;
                const totalCount = $('.select-folder').length;
                if (checkedCount < totalCount) {
                    $('#select-all').prop('checked', false);
                }
            }
        }
        else {
            if (isChecked) {
                foldersSelected[folder_id] = tr;
            }
            else {
                delete foldersSelected[folder_id];

                const checkedCount = $('.select-folder:checked').length;
                const totalCount = $('.select-folder').length;
                if (checkedCount < totalCount) {
                    $('#select-all').prop('checked', false);
                }
            }
        }
        UpdateSelectAll();
    })

    function UpdateSelectAll() {
        if (Object.keys(filesSelected).length > 0 || Object.keys(foldersSelected).length > 0) {
            $('#btn-restore-file').show();
            $('#erase-selected').show();
        }
        else {
            $('#btn-restore-file').hide();
            $('#erase-selected').hide();
        }

        updateTrashButtonFileManager();
        updateEraseButtonFileManager();
    }

    $('#btn-restore-file').on('click', function () {
        Object.entries(filesSelected).forEach(async ([file_id, tr_element]) => {

            await $.ajax({
                url: '/folder/restore-file',
                type: 'POST',
                data: { file_id: file_id },
                success: function (res) {
                    if (!res.success) {
                        showError(res.message);
                        return;
                    }

                    tr_element.remove();
                    filesSelected = {};
                    $('#select-all').prop('checked', false);
                    UpdateSelectAll();
                    updateStorageDeleted();
                }
            });

        });

        Object.entries(foldersSelected).forEach(async ([folder_id, tr_element]) => {
            await $.ajax({
                url: './restore-folder',
                type: 'POST',
                data: {
                    folder_id: folder_id,
                    device_id: $('#device-id').val()
                },
                success: function (response) {
                    if (!response.success) {
                        showError(response.message);
                        return;
                    }
                    tr_element.remove();
                    updateStorageDeleted();
                    foldersSelected = {};
                }
            });
        })
    });

    $('#erase-selected').on('click', function () {
        Swal.fire({
            title: "Eliminare contenuto selezionato?",
            text: "Questa azione è irreversibile.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Elimina",
            cancelButtonText: "Annulla"
        }).then(async (result) => {
            if (result.isConfirmed) {
                let IdsArray = [];
                if (Object.entries(filesSelected).length > 0) {
                    Object.entries(filesSelected).forEach(([file_id]) => {
                        IdsArray.push(file_id);
                    });
                    let result = await StorageAPI.DeleteFiles(IdsArray);

                    if (!result) {
                        showError('Errore nell\'eliminazione dei file');
                        return;
                    }
                }

                Object.entries(filesSelected).forEach(([file_id, tr_element]) => {
                    tr_element.remove();
                });
                updateStorageDeleted();
                updateStorageWidget();



                Object.entries(foldersSelected).forEach(async ([folder_id, tr_element]) => {

                    $.ajax({
                        url: './delete-folder-permanently',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            folder_id: folder_id,
                            device_id: $('#device-id').val()
                        },

                        success: function (response) {
                            if (response.success) {
                                tr_element.remove();
                                updateStorageWidget();
                                updateStorageDeleted();
                            }

                        }
                    })
                })

                filesSelected = {};
                $('#select-all').prop('checked', false);
                $('.select-folder').prop('checked', false);
                $('.select-file').prop('checked', false);
                $('#erase-selected').hide();
                $('#btn-restore-file').hide();
                updateEraseButtonFileManager();
                updateTrashButtonFileManager();
            }
        });
    });
});
