let foldersArray = {};
let filesArray = {};
let filesUploading = {};
let idFilesStopUpload = [];
let storageUsed = 0;
let counter = 0;
let counterVisual = 0;
let foldersToDelete = {};
let filesToDelete = {};
let currentFolder = null;
let isPanelLoading = false;
// Variabili di stato per la paginazione
let fileState = { currentPage: 1, isLastPage: false, isLoading: false };
let folderState = { currentPage: 1, isLastPage: false, isLoading: false };



// Contatore per sincronizzare il rendering
let completedRequests = 0;
const TOTAL_REQUESTS = 2; // Dobbiamo attendere File e Cartelle
$(document).ready(function () {
    let folderId;
    let actualName = null;
    let actualExtension = null;
    let file_id = null;
    let tr_dragged = null;
    let element = null;
    let show_deleted = false;

    let filesCopied = [];
    let filesToMove = {};
    let foldersToMove = {};




    // CARICA automaticamente la ROOT all'apertura della pagina
    const rootId = $('#root-id').val();
    const deviceId = $('#device-id').val();

    // Mostra nella parte destra le cartelle figlie e i file della root
    if (rootId) {
        //mostra subito i pulsanti per la root
        $('#btn-add-subfolder')
            .css('visibility', 'visible')
            .attr('data-id', rootId);
        $('#btn-add-file').css('visibility', 'visible');
        $('#view-delete').show();
        //imposta la root come cartella selezionata
        $('#selected-folder-id').val(rootId);

        // Carica nella parte destra le cartelle figlie e i file della root
        loadRightPanel(rootId, 'Root', deviceId);
    }

    $(document).on('click', '.select', function (e) {
        e.stopImmediatePropagation();
    })

    //logica per drag and drop dei file direttamente sul tbody
    $('div.table').on('dragover', function (e) {
        e.preventDefault();
        if (element) {
            return;
        }
        $('table').css('border', '2px dashed #65aefcff');
    });

    $('div.table').on('dragleave', function (e) {
        e.preventDefault();
        $('table').css('border', '');
    });

    $('div.table').on('drop', async function (e) {
        e.preventDefault();
        $('table').css('border', '');
        folderId = $('#selected-folder-id').val();
        const files = Array.from(e.originalEvent.dataTransfer.files);
        await handleFileUpload(files);
    });

    //al dragstart di un file mi prendo il suo id e cambio lo stile del tr
    $('tbody').on('dragstart', '.file-item:not(.deleted)', function (e) {
        element = $(this).closest('tr');
        let originFolderId = $('#selected-folder-id').val();
        if (Object.entries(filesSelected).length > 0) {
            filesToMove = filesSelected;
            for (key in filesToMove) {
                let tr = filesToMove[key];
                tr.css('opacity', '0.5').css('border', '2px dashed #000');
            }
        }
        else {
            tr_dragged = element;
            file_id = tr_dragged.data('id');

            tr_dragged.css('opacity', '0.5').css('border', '2px dashed #000');
        }

        $('.folder-item').attr('dropzone', true);
        $('.folder-item[data-id="' + originFolderId + '"').attr('dropzone', false);
        $('[dropzone="true"]').css('border', '2px dashed #65aefcff');
    });



    let folder_id = null;
    let validFolders = {};
    $(document).on('dragstart', '.folder-item:not(.deleted)', function (e) {
        element = $(this);
        folder_id = element.data('id');
        tr_dragged = element;
        validFolders = Object.fromEntries(
            // 🚨 CORREZIONE SINTASSI: Usare la destrutturazione ([key, folder])
            Object.entries(foldersArray).filter(([key, folder]) => {

                const isChildOfDragged = folder.parent_id == folder_id;
                const isSelf = folder.id == folder_id;
                return !isChildOfDragged && !isSelf;
            })
        );
        $('.folder-item').attr('dropzone', false);
        for (key in validFolders) {
            let folder = validFolders[key];
            $(`.folder-item[data-id="${folder.id}"]`).attr('dropzone', true);
        }

        $('.folder-item').attr('dropzone', true);
        $(`.folder-item[data-id="${folder_id}"]`).attr('dropzone', false);

        $('[dropzone="true"]').css('border', '2px dashed #65aefcff');
        element.css('opacity', '0.5').css('border', '2px dashed #000');
    });

    $(document).on('dragend', function (e) {
        e.preventDefault();
        $('.file-item:not(.deleted)').css('opacity', '1');

        // Azzerare tutti i bordi applicati, inclusi quelli laterali/superiori
        $('.file-item:not(.deleted)').css('border', '');

        $('.folder-item:not(.deleted)').css('opacity', '1').css('border', '');

        $('[dropzone="true"]').css('border', '');
        filesToMove = {};
        foldersToMove = {};
        element = null;

    });

    $(document).on('drag', '.file-item:not(.deleted)', function (e) {
        e.preventDefault();
    });
    $(document).on('dragover', '[dropzone="true"]', function (e) {
        e.preventDefault();
    })

    $(document).on('drop', '.folder-item:not(.deleted)', async function (e) {
        e.preventDefault();
        if (element.hasClass('folder-item')) {
            let toFolderId = $(this).data('id');

            $.ajax({
                url: './move-folders',
                type: 'POST',
                dataType: 'json',
                data: {
                    'folder_id': folder_id,
                    'toFolderId': toFolderId,
                    'device_id': deviceId
                },

                success: function (response) {
                    if (!response.success) {
                        showError(response.message);
                        return;
                    }
                    showSuccess('cartella spostata con successo');
                    if (response.is_root) {
                        appendLeftPanel(response.folder);
                    }
                    else {
                        $(`.list-group-item.folder-item[data-id="${response.folder.id}"]`).remove();
                    }
                    loadRightPanel($('#selected-folder-id').val(), null, deviceId);
                }
            })

        }
        else {
            let folder_id = $(this).data('id');
            let files_id = [];
            if (Object.entries(filesToMove).length > 0) {
                for (key in filesToMove) {
                    let file = filesToMove[key];
                    file_id = file.data('id');
                    files_id.push(file_id);
                }
            }
            else {
                files_id.push(file_id);
            }
            let result = await StorageAPI.MoveFiles(files_id, folder_id);
            if (result) {
                showSuccess('File spostato con successo');
                loadRightPanel($('#selected-folder-id').val(), null, deviceId);
            }
        }

    });



    $(document).on('dblclick', '.folder-item.deleted', function (e) {
        e.preventDefault();
        $('#btn-add-file').addClass('disabled');
        $('#btn-add-subfolder').addClass('disabled');
    });
    $(document).on('click', '#left-folders .folder-item.deleted', function (e) {
        e.preventDefault();
        $('#btn-add-file').addClass('disabled');
        $('#btn-add-subfolder').addClass('disabled');
    })

    // CLICK su una cartella nella colonna sinistra -> mostra il bottone + e carica le sottocartelle a destra
    $(document).on('click', '#left-folders .folder-item', function (e) {
        e.preventDefault();

        const $this = $(this);
        folderId = $this.data('id');
        const folderName = $this.text().trim();
        const deviceId = $('#device-id').val();

        //evidenzia solo la cartella cliccata
        $('#left-folders .folder-item').removeClass('active');
        $this.addClass('active');

        $('#right-folders .file-item').removeClass('active');

        //mostra il bottone sottocartella e imposta il parent selezionato
        $('#btn-add-subfolder')
            .css('visibility', 'visible')
            .attr('data-id', folderId);
        $('#btn-add-file').css('visibility', 'visible');
        $('#selected-folder-id').val(folderId);

        //carica le sottocartelle di questa cartella nella colonna destra
        loadRightPanel(folderId, folderName, deviceId);
    });

    $('#btn-add-file').on('click', function () {
        $('#fileInput').click();
        folderId = $('#selected-folder-id').val();
    })

    let filesToUpload = [];

    async function handleFileUpload(files) {
        if (files.length === 0) {
            return;
        }

        const filesToRegister = [];

        // 1. Verifica dei duplicati prima della registrazione
        files.forEach(file => {
            if (filesToUpload.includes(file.name)) {
                showError(`Errore: Il file "${file.name}" è già in fase di caricamento.`);
            } else {
                filesToRegister.push(file);
            }
        });

        if (filesToRegister.length === 0) {
            // Se tutti i file erano duplicati
            return;
        }

        filesToRegister.forEach(file => {
            filesToUpload.push(file.name);
        });

        const specs = await StorageAPI.RegisterFiles(folderId, filesToRegister);
        let result = null;
        if (specs) {
            let specsCopy = { ...specs }
            for (let i = 0; i < specs.data.length; i++) {
                let name = filesToRegister[i].name;
                let id = specs.data[i].version_id;
                addUploadedFile(name, id, function () {
                    renderFiles(filesArray);
                });
            }
            performance.mark("start");
            if (DeviceDetector.isMobile()) {
                result = await StorageAPI.UploadUnitaryFiles(specs, filesToRegister, function (files_progress) {
                    for (let i = 0; i < specsCopy.data.length; i++) {
                        const progressObj = files_progress.find(f => f.version_id === specsCopy.data[i].version_id);
                        if (progressObj) {
                            updateUploadedFileProgress(specsCopy.data[i].version_id, `${progressObj.progress.toFixed(0)}`);
                            if (progressObj.progress.toFixed() == 100) {
                                removeUpload(specsCopy.data[i].version_id, true);
                                const finishedFile = specsCopy.data.splice(i, 1)[0];
                                i--;
                                const index = filesToUpload.indexOf(finishedFile.name);
                                if (index > -1) {
                                    filesToUpload.splice(index, 1);
                                }
                            }
                        } else {
                            removeUpload(specsCopy.data[i].version_id, true);
                            const errorFile = specsCopy.data.splice(i, 1)[0];
                            i--;
                            const index = filesToUpload.indexOf(errorFile.name);
                            if (index > -1) {
                                filesToUpload.splice(index, 1);
                            }
                        }
                    }
                });
            }
            else {
                result = await StorageAPI.UploadMultipartFiles(specs, filesToRegister, function (files_progress) {
                    for (let i = 0; i < specsCopy.data.length; i++) {
                        const progressObj = files_progress.find(f => f.version_id === specsCopy.data[i].version_id);
                        if (progressObj) {
                            updateUploadedFileProgress(specsCopy.data[i].version_id, `${progressObj.progress.toFixed(0)}`);
                            if (progressObj.progress.toFixed() == 100) {
                                removeUpload(specsCopy.data[i].version_id, true);
                                const finishedFile = specsCopy.data.splice(i, 1)[0];
                                i--;
                                const index = filesToUpload.indexOf(finishedFile.name);
                                if (index > -1) {
                                    filesToUpload.splice(index, 1);
                                }
                            }
                        } else {
                            removeUpload(specsCopy.data[i].version_id, true);
                            const errorFile = specsCopy.data.splice(i, 1)[0];
                            i--;
                            const index = filesToUpload.indexOf(errorFile.name);
                            if (index > -1) {
                                filesToUpload.splice(index, 1);
                            }
                        }
                    }
                });
            }
            performance.mark("end");
            performance.measure("myFunc duration", "start", "end");
            console.log(performance.getEntriesByName("myFunc duration")[0].duration, "ms");
            performance.clearMarks();
            performance.clearMeasures();
            if (result) {
                if (uploadCount == 0) {
                    loadRightPanel(folderId, null, deviceId);
                    renderFiles(filesArray);
                    updateStorageWidget();
                }
            }

        }
        else {
            filesToUpload = [];
        }
    }


    $('#fileInput').on('change', async function (e) {
        const files = Array.from(e.target.files);
        await handleFileUpload(files);
        // Pulisci l'input dopo l'elaborazione (importante per ri-selezioni dello stesso file)
        $('#fileInput').val('');
    });


    $(document).on('dblclick', '.folder-item:not(.deleted)', function (e) {
        e.preventDefault();

        $('#btn-add-file').removeClass('disabled');
        $('#btn-add-subfolder').removeClass('disabled');
    });
    $(document).on('click', 'span.folder-item:not(.deleted)', function (e) {
        e.preventDefault();

        $('#btn-add-file').removeClass('disabled');
        $('#btn-add-subfolder').removeClass('disabled');
    });
    $(document).on('click', 'span.folder-item.deleted', function (e) {
        e.preventDefault();
        $('#btn-add-file').addClass('disabled');
        $('#btn-add-subfolder').addClass('disabled');
    })
    $(document).on('click', '#left-folders .folder-item:not(.deleted)', function (e) {
        e.preventDefault();

        $('#btn-add-file').removeClass('disabled');
        $('#btn-add-subfolder').removeClass('disabled');
    })

    // DOPPIO CLICK, mostra a destra contenuto cartella 

    $(document).on('dblclick', '.folder-item', function (e) {
        e.preventDefault();

        const folderId = $(this).data('id');
        const folderName = $(this).text();
        const deviceId = $('#device-id').val();

        loadRightPanel(folderId, folderName, deviceId);
    });




    // CLICK SU + SOTTOCARTELLA (DESTRA)
    $('#btn-add-subfolder').on('click', function () {
        const rootId = $('#root-id').val();
        let parentId = $('#selected-folder-id').val();

        // Se non c’è selezione, usa la cartella aperta; fallback = root
        if (!parentId) {
            parentId = currentFolder ? currentFolder.id : rootId;
            $('#selected-folder-id').val(parentId);
        }

        // Apre la modale di creazione cartella
        $('#folder-name').val('');
        $('#addFolderModal').modal('show');
    });




    // ---------------- FUNZIONI DI VALIDAZIONE ----------------

    // Controlla se il nome è valido (non vuoto e < 100 caratteri)
    function validateFolderName(name) {
        if (name.length === 0) {
            showError('Inserisci un nome valido per la cartella.');
            return false;
        }
        if (name.length > 100) {
            showError('Il nome della cartella non può superare 100 caratteri.');
            return false;
        }
        return true;
    }

    //Controlla se esiste già una cartella con lo stesso nome nello stesso livello
    function isDuplicateFolderName(name, parentId) {
        let duplicateFound = false;
        const rootId = $('#root-id').val();
        const normalizedName = name.toLowerCase();

        if (parentId == rootId || parentId == 0) {
            // Controllo nella colonna sinistra (root)
            $('#left-folders .folder-item').each(function () {
                if ($(this).text().trim().toLowerCase() === normalizedName) {
                    duplicateFound = true;
                    return false; // interrompe il ciclo
                }
            });
        }
        else {
            // Controllo nella colonna destra (sottocartelle)
            $('#right-folders .folder-item td:first-child').each(function () {
                const folderName = $(this).text().replace('📁', '').trim().toLowerCase();
                if (folderName === normalizedName) {
                    duplicateFound = true;
                    return false;
                }
            });
        }

        if (duplicateFound) {
            showError('Esiste già una cartella con questo nome in questa posizione.');
        }

        return duplicateFound;
    }




    // Aggiunge la nuova cartella nel DOM (sinistra o destra)
    function appendNewFolder(response, parentId) {
        const rootId = $('#root-id').val();

        // Rimuovi eventuali placeholder ("nessun elemento")
        $('#right-folders tbody .no-items-row').remove();
        $('#right-folders tbody tr td').each(function () {
            if ($(this).text().trim() === 'Nessun elemento presente') {
                $(this).closest('tr').remove();
            }
        });
        $('#left-folders .no-root-folders').remove();
        $('#left-folders').find('.text-muted:contains("Nessuna cartella presente")').remove();

        let createdAt = new Date();
        year = createdAt.getFullYear();
        month = createdAt.getMonth() + 1;
        day = createdAt.getDate();

        hours = createdAt.getHours();
        minutes = createdAt.getMinutes();
        seconds = createdAt.getSeconds();

        createdAt = `${day}-${month}-${year}, ${hours}-${minutes}-${seconds}`;


        foldersArray[response.folder.id] = response.folder;
        // CASO 1: la nuova cartella è figlia della root
        if (parentId == rootId || parentId == 0) {
            // Aggiungi nella colonna sinistra


            $('#left-folders').append(`
                <a href="#" class="list-group-item folder-item" data-id="${response.folder.id}">
                    ${response.folder.name}
                </a>
            `);

            // Aggiungi anche nella colonna destra (duplicata della root)
            $('#right-folders tbody').prepend(`
                <tr class="folder-item" data-id="${response.folder.id}" style="cursor:pointer;" draggable="true">
                    <td class="select"><input type="checkbox" class="select-folder"></td>
                    <td class="text-primary fw-semibold">📁 <input type="text" class="form-control input-inline-rename rename" hidden> <span class="nameText">${response.folder.name}</span></td>
                    <td>${createdAt}</td>
                    <td>—</td>
                    <td>—</td>
                </tr>
            `);
        }
        //CASO 2: la nuova cartella è figlia di una sottocartella
        else if (currentFolder && currentFolder.id == parentId) {
            // Aggiungi nella colonna destra
            $('#right-folders tbody').append(`
                <tr class="folder-item" data-id="${response.folder.id}" style="cursor:pointer;" draggable="true">
                    <td class="select"><input type="checkbox" class="select-folder"></td>
                    <td class="text-primary fw-semibold">📁 ${response.folder.name}</td>
                    <td>${createdAt}</td>
                    <td>—</td>
                    <td>—</td>
                </tr>
            `);

            // Se la cartella corrente è la root, aggiungi anche a sinistra
            if (currentFolder.id == rootId) {
                $('#left-folders').append(`
                    <a href="#" class="list-group-item folder-item" data-id="${response.folder.id}">
                        ${response.folder.name}
                    </a>
                `);
            }
        }
    }


    function appendLeftPanel(folder) {
        const rootId = $('#root-id').val();
        // Rimuovi eventuali placeholder ("nessun elemento")
        $('#right-folders tbody .no-items-row').remove();
        $('#right-folders tbody tr td').each(function () {
            if ($(this).text().trim() === 'Nessun elemento presente') {
                $(this).closest('tr').remove();
            }
        });
        $('#left-folders .no-root-folders').remove();
        $('#left-folders').find('.text-muted:contains("Nessuna cartella presente")').remove();




        if (folder.parent_id == rootId) {
            if (folder.deleted) {
                if (show_deleted) {
                    style_deleted = '';
                    class_deleted = ' bg-secondary text-white deleted';
                }
                else {
                    style_deleted = ' display: none;';
                    class_deleted = '';
                }
            }
            else {
                style_deleted = '';
                class_deleted = '';
            }

            $('#left-folders').append(`
                <a href="#" class="list-group-item folder-item ${class_deleted}" data-id="${folder.id}" style="${style_deleted}">
                    ${folder.name}
                </a>
            `);
        }

    }


    // ---------------- EVENTO SUBMIT DEL FORM ----------------

    $('#add-folder-form').on('submit', function (e) {
        e.preventDefault();

        const name = $('#folder-name').val().trim();
        const parentId = $('#selected-folder-id').val();
        const deviceId = $('#device-id').val();

        //Validazione nome
        if (!validateFolderName(name)) return;

        //Controllo duplicati
        if (isDuplicateFolderName(name, parentId)) return;

        //Se tutto è ok, invia AJAX
        $.ajax(
            {
                url: './create',
                type: 'POST',
                dataType: 'json',
                data: { name, parent_id: parentId, device_id: deviceId },
                success: function (response) {
                    if (!response.success) {
                        showError('Errore: ' + response.message);
                        return;
                    }

                    appendNewFolder(response, parentId);

                    // Chiudi la modale e pulisci il campo
                    $('#addFolderModal').modal('hide');
                    $('#folder-name').val('');
                },
                error: function () {
                    showError('Errore di connessione col server.');
                }
            });
    });


    /**
 * Avvia il caricamento paginato dei FILE.
 */
    function loadFiles(folderId, deviceId) {
        const state = {
            isLoading: false,
            isLastPage: false,
            currentPage: 1
        };


        loadData(
            state,
            './get-files',
            { 'folder_id': folderId, 'device_id': deviceId },
            5,              // perPage
            renderAll,
            [foldersArray, filesArray],
            false,
            ['files'],
            filesArray
        );
    }



    /**
     * Avvia il caricamento paginato delle CARTELLE.
     */
    function loadFolders(folderId, deviceId) {
        const state = {
            isLoading: false,
            isLastPage: false,
            currentPage: 1
        };

        loadData(
            state,
            './get-folders',
            { 'folder_id': folderId, 'device_id': deviceId },
            5,
            renderAll,
            [foldersArray, filesArray],
            false,
            ['folders'],
            foldersArray
        );
    }

    function renderAll(foldersArray, filesArray) {
        renderFiles(filesArray);
        renderFolders(foldersArray);
    }







    function loadRightPanel(folderId, folderName, deviceId) {
        if (!isPanelLoading) {
            isPanelLoading = true;
        }


        updateBreadcrumb(folderId, deviceId);

        filesArray = {};
        foldersArray = {};
        completedRequests = 0;

        currentFolder = { id: folderId, name: folderName };

        // Avvio fetch
        loadFiles(folderId, deviceId);
        loadFolders(folderId, deviceId);
    }


    /**
 * Esegue il setup iniziale della UI e resetta lo stato di selezione.
 */
    function renderRightPanelInitialSetup() {
        // Reset dello stato di selezione globale
        $('#select-all').prop('checked', false);
        $('.select-file').prop('checked', false);
        $('.select-folder').prop('checked', false);
        filesToDelete = {};
        filesSelected = {};
        foldersToDelete = {};
        foldersSelected = {};

        // Nascondi tutti i pulsanti operativi
        $('#paste').hide();
        $('#copy').hide();
        $('#rename').prop('hidden', true);
        $('#btn-trash-file').hide();
        $('#btn-erase').hide();
        $('#btn-restore').hide();
        $('#btn-download').hide();

        // Imposta il titolo e i pulsanti di base
        $('#right-title').hide();
        $('#btn-add-subfolder').removeClass('d-none');

        // Imposta la cartella corrente
        $('#selected-folder-id').val(currentFolder.id);

        // Mostra la tabella principale e nasconde il placeholder
        $('#right-placeholder').hide();
        $('#right-folders').show();

    }


    /**
     * Renderizza le cartelle applicando l'aggiornamento incrementale (diffing).
     * @param {object} folders - Oggetto delle cartelle da renderizzare.
     */
    function renderFolders(folders) {
        // 1. Setup iniziale e reset della UI (una sola volta)
        renderRightPanelInitialSetup();
        const tbody = $('#right-folders tbody');
        const existingFolders = tbody.find('tr.folder-item');
        const newFolderIds = Object.keys(folders);

        // 1. Rimuovi le Cartelle non più presenti nei dati (Deleted)
        existingFolders.each(function () {
            const folderId = $(this).data('id').toString();
            // Se l'ID non è nell'array dei nuovi dati E non è un file
            if (!newFolderIds.includes(folderId)) {
                $(this).remove();
            }
        });

        // 2. Aggiungi/Aggiorna le Cartelle
        let fragments = [];
        let noContent = true;

        for (const key in folders) {
            noContent = false;
            const folder = folders[key];
            const folderId = folder.id.toString();
            const existingRow = tbody.find(`tr.folder-item[data-id="${folderId}"]`);

            let style_deleted = '';
            let class_deleted = '';

            // Determina classi e stili
            if (folder.deleted) {
                // Logica per le cartelle cancellate (show_deleted deve essere definita nello scope)
                if (typeof show_deleted !== 'undefined' && show_deleted) {
                    class_deleted = ' table-secondary deleted';
                } else {
                    style_deleted = ' display: none;';
                }
            }

            // Conversione data
            const created_at_date = new Date(folder.created_at);
            const created_at = `${created_at_date.getDate()}-${created_at_date.getMonth() + 1}-${created_at_date.getFullYear()}, ${created_at_date.getHours()}-${created_at_date.getMinutes()}-${created_at_date.getSeconds()}`;
            const createdAt = created_at ? created_at : '—';

            if (existingRow.length) {
                // AGGIORNAMENTO: Se la riga esiste, aggiorna solo le classi e i testi
                existingRow
                    .removeClass('table-secondary deleted')
                    .addClass(class_deleted.trim())
                    .attr('style', `cursor:pointer; ${style_deleted}`)
                    .find('td:nth-child(3)').text(createdAt); // Aggiorna la data (se necessario)

            } else {
                // AGGIUNGI: Se la riga è nuova, crea il frammento HTML
                fragments.push(`
                <tr class="folder-item ${class_deleted}" data-id="${folder.id}" style="cursor:pointer; ${style_deleted}" draggable="true">
                    <td class="select"><input type="checkbox" class="select-folder"></td>
                    <td class="text-primary fw-semibold">📁 <input type="text" class="form-control input-inline-rename rename" hidden> <span class="nameText">${folder.name}</span></td>
                    <td>${createdAt}</td>
                    <td>—</td>
                    <td>—</td>
                </tr>
            `);
            }
        }

        // Aggiungi tutti i nuovi elementi in un'unica operazione
        if (fragments.length > 0) {
            // Inserisce i nuovi elementi all'inizio della tabella (prima dei file)
            tbody.prepend(fragments.join(''));
        }

        // 3. Gestisci lo stato "Nessun elemento"
        if (noContent && tbody.find('tr.file-item').length === 0) {
            tbody.empty().append(`
            <tr id="no-content-row">
                <td colspan="5" class="text-muted text-center small">
                    Nessun elemento presente
                </td>
            </tr>
        `);
        } else if (!noContent && tbody.find('#no-content-row').length) {
            tbody.find('#no-content-row').remove();
        }
    }


    /**
     * Renderizza i file applicando l'aggiornamento incrementale (diffing).
     * @param {object} files - Oggetto dei file da renderizzare.
     */
    function renderFiles(files) {
        // 1. Setup iniziale e reset della UI (una sola volta)
        renderRightPanelInitialSetup();
        const tbody = $('#right-folders tbody');
        const existingFiles = tbody.find('tr.file-item');
        const newFileIds = Object.keys(files);
        let noContent = true;

        // 1. Rimuovi i File non più presenti nei dati (Deleted)
        existingFiles.each(function () {
            const fileId = $(this).data('id').toString();
            // Se l'ID non è nell'array dei nuovi dati E non è una cartella
            if (!newFileIds.includes(fileId)) {
                $(this).remove();
            }
        });

        // 2. Aggiungi/Aggiorna i File
        let fragments = [];

        for (const key in files) {
            noContent = false;
            const file = files[key];
            const fileId = file.id.toString();
            const existingRow = tbody.find(`tr.file-item[data-id="${fileId}"]`);

            let style_deleted = '';
            let class_deleted = '';
            let className = file.complete ? '' : ' table-danger';

            // Determina classi e stili
            if (file.deleted) {
                if (typeof show_deleted !== 'undefined' && show_deleted) {
                    class_deleted = ' table-secondary deleted';
                    button_disabled = ' disabled';
                } else {
                    style_deleted = ' display: none;';
                }
            }

            // Conversione data
            const created_at_date = new Date(file.created_at);
            const created_at = `${String(created_at_date.getDate()).padStart(2, '0')}-${String(created_at_date.getMonth() + 1).padStart(2, '0')}-${created_at_date.getFullYear()}, ${String(created_at_date.getHours()).padStart(2, '0')}:${String(created_at_date.getMinutes()).padStart(2, '0')}:${String(created_at_date.getSeconds()).padStart(2, '0')}`;
            const modified_at_date = new Date(file.modified_at);
            const modifiedAt = `${String(modified_at_date.getDate()).padStart(2, '0')}-${String(modified_at_date.getMonth() + 1).padStart(2, '0')}-${modified_at_date.getFullYear()}, ${String(modified_at_date.getHours()).padStart(2, '0')}:${String(modified_at_date.getMinutes()).padStart(2, '0')}:${String(modified_at_date.getSeconds()).padStart(2, '0')}`;
            const sizeDisplay = fromBytes(file.size);
            const fileData = separateExtension(file.name);

            if (existingRow.length) {
                // AGGIORNAMENTO: Se la riga esiste, aggiorna solo le celle che potrebbero cambiare
                existingRow
                    .removeClass('table-secondary deleted table-danger')
                    .addClass(`${className.trim()} ${class_deleted.trim()}`)
                    .attr('style', `cursor:pointer; ${style_deleted}`)
                    .find('.nameText').text(fileData['name']);
                existingRow.find('.extension').text(fileData['extension']);
                existingRow.find('td:nth-child(3)').text(created_at);
                existingRow.find('td:nth-child(4)').text(modifiedAt);
                existingRow.find('.size').text(sizeDisplay);

            } else {
                // AGGIUNGI: Se la riga è nuova, crea il frammento HTML
                fragments.push(`
                <tr class="file-item${className} ${class_deleted}" data-id="${file.id}" style="cursor:pointer; ${style_deleted}" draggable="true" dropzone="false">
                    <td class="select"><input type="checkbox" class="select-file"></td>
                    <td class="name">📄<input type="text" class="form-control input-inline-rename rename" hidden><span class="nameText">${fileData['name']}</span><span class="extension">${fileData['extension']}</span></td>
                    <td>${created_at}</td>
                    <td>${modifiedAt}</td>
                    <td class="size">${sizeDisplay}</td>
                </tr>
            `);
            }
        }

        // 3. Aggiungi tutti i nuovi file in un'unica operazione (dopo tutte le cartelle)
        if (fragments.length > 0) {
            tbody.append(fragments.join(''));
        }

        // 4. Gestisci lo stato "Nessun elemento"
        if (noContent && tbody.find('tr.folder-item').length === 0) {
            tbody.empty().append(`
            <tr id="no-content-row">
                <td colspan="5" class="text-muted text-center small">
                    Nessun elemento presente
                </td>
            </tr>
        `);
        } else if (!noContent && tbody.find('#no-content-row').length) {
            tbody.find('#no-content-row').remove();
        }
    }



    function separateExtension(fileName) {
        let lastDotIndex = fileName.lastIndexOf('.');
        let name = fileName.slice(0, lastDotIndex);
        let extension = fileName.slice(lastDotIndex);
        return {
            name: name,
            extension: extension
        }
    }

    $('#rename').on('click', function (e) {
        e.preventDefault();
        $('.rename').prop('hidden', true);
        $('.nameText').show();
        let tr = element.closest('tr');
        let file_id = tr.data('id');
        let nameText = tr.find('.nameText');
        let name = nameText.text();
        let extension = tr.find('.extension');
        actualName = nameText;
        actualExtension = extension;
        let rename = tr.find('.rename');
        nameText.hide();
        rename.val(name);
        rename.prop('hidden', false);
        rename.focus();
        rename.select();
        rename.data('id', file_id);
        element = null;
    })

    $('#context-rename-file').on('click', function (e) {
        e.preventDefault();
        $('#file-context-menu').hide();
        $('.rename').prop('hidden', true);
        $('.nameText').show();
        let tr = element.closest('tr');
        let file_id = tr.data('id');
        let nameText = tr.find('.nameText');
        let name = nameText.text();
        let extension = tr.find('.extension');
        actualName = nameText;
        actualExtension = extension;
        let rename = tr.find('.rename');
        nameText.hide();
        rename.val(name);
        rename.prop('hidden', false);
        rename.focus();
        rename.select();
        rename.data('id', file_id);
        rename.data('is-folder', false);
    });

    $('#context-rename-folder').on('click', function (e) {
        e.preventDefault();
        $('#folder-context-menu').hide();
        $('.rename').prop('hidden', true);
        $('.nameText').show();
        let tr = element.closest('tr');
        let folder_id = tr.data('id');
        let nameText = tr.find('.nameText');
        let name = nameText.text();
        let extension = tr.find('.extension');
        actualName = nameText;
        actualExtension = extension;
        let rename = tr.find('.rename');
        nameText.hide();
        rename.val(name);
        rename.prop('hidden', false);
        rename.focus();
        rename.select();
        rename.data('id', folder_id);
        rename.data('is-folder', true);
    });


    $('tbody').on('blur', '.rename', function (e) {
        e.preventDefault();
        let input = $(this);
        let id = input.data('id');
        if (input.data('is-folder')) {
            let folderName = input.val();
            $.ajax({
                url: './rename-folder',
                type: 'POST',
                dataType: 'json',
                data: {
                    folder_id: id,
                    new_name: folderName,
                    device_id: $('#device-id').val()
                },
                success: function (response) {
                    if (!response.success) {
                        showError('Errore: ' + response.message);
                        return;
                    }
                    actualName.text(input.val());
                    input.prop('hidden', true);
                    actualName.show();
                }
            });

        }
        else {
            let fileName = input.val() + actualExtension.text();
            result = StorageAPI.RenameFile(id, fileName);
            if (result) {
                actualName.text(input.val());
                input.prop('hidden', true);
                actualName.show();
            }
        }
    });



    $(document).on('click', '#download', async function (e) {
        e.preventDefault();
        $('#file-context-menu').hide();
        let file_id = element.data('id');
        let name = element.find('span.nameText').text() + element.find('span.extension').text();
        if (fileIdInDownloading.includes(file_id)) {
            showError('Impossibile scaricare contemporaneamente due volte lo stesso file');
            return;
        }
        addDownloadedFile(name, file_id);
        await StorageAPI.DownloadFile(file_id, null, (show, percentage) => {
            updateDownloadedFileProgress(file_id, percentage);
        });
        fileIdInDownloading.splice(file_id, 1);
        removeDownload(file_id);
    })



    $(document).on('click', '.versions', function (e) {
        e.stopPropagation();
        let file_id = element.data('id');

        location.href = '/storage/versions/file/' + file_id;
    });








    // SELEZIONE UNICA SU DESTRA: cartelle e file
    $(document).on('click', '#right-folders tbody tr[data-id]', function (e) {
        const $row = $(e.target).closest('tr');
        element = $row;
        if (currentFolder) {
            $('#selected-folder-id').val(currentFolder.id);
        }

        // Se era già selezionato -> deseleziona
        if ($row.hasClass('active')) {
            $row.removeClass('active');
            updateTrashButton();
            updateActionButtons();
            return;
        }

        // Altrimenti selezione unica
        $('#right-folders .folder-item, #right-folders .file-item').removeClass('active');
        $('#left-folders .folder-item').removeClass('active');

        $row.addClass('active');
        if ($row.hasClass('deleted')) {
            $row.removeClass('active');
        }
        if ($row.hasClass('folder-item')) {
            updateActionButtons(true);
        }
        else {
            updateActionButtons(false);
        }
        updateTrashButton();

    });

    function updateActionButtons(IsFolder) {
        if (element.hasClass('active')) {
            if (!IsFolder) {
                $('#rename').show();
                $('#copy').show();
                $('#paste').hide();
                $('#btn-download').show();
                $('.versions').show();
            }
            else {
                $('#rename').hide();
                $('#copy').hide();
                $('#paste').show();
                $('#btn-download').hide();
                $('.versions').hide();
            }
        }
        else {
            $('#rename').hide();
            $('#copy').hide();
            $('#paste').hide();
            $('#btn-download').hide();
            $('.versions').hide();
        }
    }

    //AZIONE PULSANTE CESTINA FILE
    $('#btn-trash-file').on('click', async function () {
        const file = $('#right-folders .file-item.active');
        const folder = $('#right-folders .folder-item.active');

        const deviceId = $('#device-id').val();
        const parentId = currentFolder ? currentFolder.id : $('#root-id').val();

        await Swal.fire({
            title: "Vuoi spostare tutto quello selezionato nel cestino?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Elimina",
            cancelButtonText: "Annulla"
        }).then((result) => {
            if (result.isConfirmed) {
                //se è selezionato un FILE -> cestina file
                if (file.length > 0) {
                    const fileId = file.data('id');



                    $.ajax(
                        {
                            url: './move-to-trash',
                            type: 'POST',
                            dataType: 'json',
                            data: {
                                file_id: fileId,
                                device_id: deviceId,
                            },
                            success: function (response) {
                                if (!response.success) {
                                    showError("Errore: " + response.message);
                                    return;
                                }
                                filesArray[fileId].deleted = true;
                                renderFiles(filesArray);
                            }
                        });
                }

                //se è selezionata una CARTELLA -> cestina cartella
                if (folder.length > 0) {
                    const folderId = folder.data('id');

                    $.ajax(
                        {
                            url: './move-to-trash-folder',
                            type: 'POST',
                            dataType: 'json',
                            data: {
                                folder_id: folderId,
                                device_id: deviceId,
                                _csrf: yii.getCsrfToken()
                            },
                            success: function (response) {
                                if (!response.success) {
                                    alert("Errore: " + response.message);
                                    return;
                                }
                                foldersArray[folderId].deleted = true;
                                renderFolders(foldersArray);
                                for (key in foldersArray) {
                                    let folder = foldersArray[key];
                                }
                            }
                        });
                }

                //se ci sono file nell'array
                if (Object.keys(filesSelected).length > 0) {
                    let counterFileToDelete = 0;
                    let counterFileDeleted = 0;
                    for (key in filesSelected) {
                        counterFileToDelete++;
                        fileSelected = filesSelected[key];
                        let fileId = fileSelected.data('id');

                        $.ajax(
                            {
                                url: './move-to-trash',
                                type: 'POST',
                                dataType: 'json',
                                data: {
                                    file_id: fileId,
                                    device_id: deviceId,
                                },
                                success: function (response) {
                                    if (!response.success) {
                                        counterFileDeleted++;
                                        alert("Errore: " + response.message);
                                        return;
                                    }
                                    counterFileDeleted++;
                                    filesArray[fileId].deleted = true;
                                    renderFiles(filesArray);

                                }
                            });
                    }

                }

                if (Object.keys(foldersSelected).length > 0) {
                    let counterFolderToDelete = 0;
                    let counterFolderDeleted = 0;
                    for (key in foldersSelected) {
                        counterFolderToDelete++;
                        let folder = foldersSelected[key];
                        let folderId = folder.data('id');
                        $.ajax(
                            {
                                url: './move-to-trash-folder',
                                type: 'POST',
                                dataType: 'json',
                                data: {
                                    folder_id: folderId,
                                    device_id: deviceId,
                                    _csrf: yii.getCsrfToken()
                                },
                                success: function (response) {
                                    if (!response.success) {
                                        alert("Errore: " + response.message);
                                        return;
                                    }
                                    counterFolderDeleted++;
                                    if (show_deleted) {
                                        $(`.list-group-item.folder-item[data-id="${folderId}"]`).addClass('deleted bg-secondary text-white').removeClass('d-none');
                                    }
                                    else {
                                        $(`.list-group-item.folder-item[data-id="${folderId}"]`).addClass('deleted bg-secondary text-white d-none');
                                    }
                                    foldersArray[folderId].deleted = true;;
                                    renderFolders(foldersArray);

                                }
                            });


                    }
                }
            }
        })



    });











    // FUNZIONE: aggiorna il breadcrumb cliccabile (stile coerente con Root)
    function updateBreadcrumb(folderId, deviceId) {
        $.ajax(
            {
                url: './breadcrumb',
                type: 'POST',
                dataType: 'json',
                data: { folder_id: folderId, device_id: deviceId },
                success: function (response) {
                    if (!response.success) return;

                    const container = $('#breadcrumb');
                    container.empty();

                    // Wrapper visuale (simile a "Root")
                    const breadcrumbHTML = $('<div>')
                        .addClass('d-flex align-items-center flex-wrap mb-2');

                    response.path.forEach((p, i) => {
                        const isLast = i === response.path.length - 1;

                        // Se è l’ultimo (cartella corrente), allora grigio e non cliccabile
                        if (isLast) {
                            breadcrumbHTML.append(`
                            <h6 class="text-secondary mb-0">
                                📁 ${p.name}
                            </h6>
                        `);
                        }
                        else {
                            // Cliccabile: blu, come link
                            breadcrumbHTML.append(`
                            <h6 class="mb-0 me-1">
                                <span class="breadcrumb-part folder-item text-primary fw-semibold" 
                                    data-id="${p.id}" 
                                    style="cursor:pointer;">
                                    📁 ${p.name}
                                </span>
                                <span class="text-muted"> > </span>
                            </h6>
                        `);
                        }
                    });

                    container.append(breadcrumbHTML);
                }
            });
    }



    // CLICK SU UN ELEMENTO DEL BREADCRUMB: come doppio click
    $(document).on('click', '.breadcrumb-part', function () {
        const folderId = $(this).data('id');
        const folderName = $(this).text();
        const deviceId = $('#device-id').val();

        loadRightPanel(folderId, folderName, deviceId);
    });

    // CLICK su "Root" nei breadcrumb -> deseleziona tutte le cartelle di sinistra
    $(document).on('click', '#breadcrumb h6:contains("Root"), #breadcrumb span:contains("Root")', function (e) {
        e.preventDefault();
        $('#left-folders .folder-item').removeClass('active');
    });




    // MENU CONTESTUALE (clic destro su una cartella, sia a sinistra che a destra)
    let selectedFolderId = null;
    let selectedFolderName = null;

    $(document).on('contextmenu', '.folder-item', function (e) {
        e.preventDefault();
        $('#file-context-menu').hide();
        $('#folder-context-menu').hide();
        $('#folder-context-menu-deleted').hide();
        $('#file-context-menu-deleted').hide();
        selectedFolderId = $(this).data('id');
        selectedFolderName = $(this).text().trim();
        element = $(this);

        // Posiziona il menu accanto al cursore
        $('#folder-context-menu')
            .css({
                top: e.pageY + 'px',
                left: e.pageX + 'px',
                display: 'block'
            });
    });



    // Chiudi menu se clicchi fuori
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#folder-context-menu').length) {
            $('#folder-context-menu').hide();
        }
    });



    // CLICK su “Visualizza contenuto”
    $('#context-view-folder').on('click', function (e) {
        e.preventDefault();
        $('#folder-context-menu').hide();

        if (selectedFolderId && selectedFolderName) {
            const deviceId = $('#device-id').val();
            loadRightPanel(selectedFolderId, selectedFolderName, deviceId);
        }
    });


    // CLICK su “Aggiungi sottocartella”
    $('#context-add-subfolder').on('click', function (e) {
        e.preventDefault();
        $('#folder-context-menu').hide();

        if (!selectedFolderId) return;

        // imposta il parent selezionato come cartella cliccata col destro
        $('#selected-folder-id').val(selectedFolderId);

        // pulisci input nome e mostra la modale
        $('#folder-name').val('');
        $('#addFolderModal').modal('show');
    });






    // Chiudi menu se clicchi fuori
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#folder-context-menu').length) {
            $('#folder-context-menu').hide();
        }
    });

    // Click su “Visualizza contenuto”
    $('#context-view-folder').on('click', function (e) {
        e.preventDefault();

        if (selectedFolderId && selectedFolderName) {
            const deviceId = $('#device-id').val();
            loadRightPanel(selectedFolderId, selectedFolderName, deviceId);
            $('#folder-context-menu').hide();
        }
    });



    // MENU CONTESTUALE FILE

    let selectedFileId = null;

    $(document).on('contextmenu', '.file-item', function (e) {
        e.preventDefault();

        selectedFileId = $(this).data('id');
        element = $(this);
        // mostra menu file
        $('#file-context-menu')
            .css({
                top: e.pageY + 'px',
                left: e.pageX + 'px',
                display: 'block'
            });

        // nascondi quello delle cartelle se aperto
        $('#folder-context-menu').hide();
        $('#folder-context-menu-deleted').hide();
        $('#file-context-menu-deleted').hide();
    });

    // chiudi menu se clicchi fuori
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#file-context-menu').length) {
            $('#file-context-menu').hide();
        }
        if (!$(e.target).closest('#folder-context-menu').length) {
            $('#folder-context-menu').hide();
        }
        if (!$(e.target).closest('#folder-context-menu-deleted').length) {
            $('#folder-context-menu-deleted').hide();
        }
        if (!$(e.target).closest('#file-context-menu-deleted').length) {
            $('#file-context-menu-deleted').hide();
        }
    });

    //copia file
    $('#copy').on('click', function (e) {
        e.preventDefault();
        $('#context-paste-file').removeClass('disabled');
        $('#paste').prop('disabled', false);
        $('#file-context-menu').hide();
        if (Object.entries(filesSelected).length > 0) {
            for (key in filesSelected) {
                let file = filesSelected[key];
                filesCopied.push(file.data('id'));
            }
        }
        else {
            filesCopied = [];
            selectedFileId = element.data('id');
        }



    })

    $('#context-copy-file').on('click', function (e) {
        e.preventDefault();
        $('#context-paste-file').removeClass('disabled');
        $('#paste').prop('disabled', false);
        $('#file-context-menu').hide();
        selectedFileId = element.data('id');
    });

    $('#paste').on('click', async function (e) {
        e.preventDefault();
        $('#folder-context-menu').hide();
        if (filesCopied.length > 0) {
            result = await StorageAPI.CopyFiles(filesCopied, selectedFolderId);
            if (result) {
                showSuccess('File copiati con successo');
                updateStorageWidget();
            }
        }
        else {
            result = await StorageAPI.CopyFiles([selectedFileId], selectedFolderId);
            if (result) {
                showSuccess('File copiato con successo');
                updateStorageWidget();
            }
        }
    });

    $('#context-paste-file').on('click', async function (e) {
        e.preventDefault();
        $('#folder-context-menu').hide();
        if (filesCopied.length > 0) {
            result = await StorageAPI.CopyFiles(filesCopied, selectedFolderId);
            if (result) {
                showSuccess('File copiati con successo');
                updateStorageWidget();
            }
        }
        else {
            result = await StorageAPI.CopyFiles([selectedFileId], selectedFolderId);
            if (result) {
                showSuccess('File copiato con successo');
                updateStorageWidget();
            }
        }
    })
    //CLICK SU SPOSTA NEL CESTINO

    $('#context-move-to-trash').on('click', function (e) {
        e.preventDefault();
        $('#file-context-menu').hide();
        $('#folder-context-menu').hide();
        $('#folder-context-menu-deleted').hide();

        if (!selectedFileId) return;

        const deviceId = $('#device-id').val();
        const folderId = currentFolder ? currentFolder.id : $('#root-id').val();

        Swal.fire({
            title: "Sei sicuro di voler spostare il file nel cestino?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Elimina",
            cancelButtonText: "Annulla"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax(
                    {
                        url: './move-to-trash',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            file_id: selectedFileId,
                            device_id: deviceId
                        },
                        success: function (response) {
                            if (!response.success) {
                                showError("Errore: " + response.message);
                                return;
                            }

                            filesArray[selectedFileId].deleted = true;

                            renderFiles(filesArray);
                        },
                        error: function () {
                            showError('Errore di connessione col server.');
                        }
                    });
            }
        });


    });




    // FUNZIONE: Abilita / disabilita pulsante cestino
    function updateTrashButton() {
        const hasFile = $('#right-folders .file-item.active').length > 0;
        const hasFolder = $('#right-folders .folder-item.active').length > 0;

        // si abilita se c'è o un file o una cartella selezionata
        if (hasFile || hasFolder) {
            $('#btn-trash-file').show();
        }
        else {
            $('#btn-trash-file').hide();
        }
    }






    // CLICK su “Sposta nel cestino” (menu cartelle)
    $('#context-move-folder-trash').on('click', function (e) {
        e.preventDefault();
        $('#folder-context-menu').hide();

        if (!selectedFolderId) return;

        Swal.fire({
            title: "Vuoi spostare questa cartella e tutto il suo contenuto nel cestino?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Elimina",
            cancelButtonText: "Annulla"
        }).then((result) => {
            if (result.isConfirmed) {
                const deviceId = $('#device-id').val();

                $.ajax(
                    {
                        url: './move-to-trash-folder',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            folder_id: selectedFolderId,
                            device_id: deviceId,
                            _csrf: yii.getCsrfToken()
                        },
                        success: function (response) {
                            if (!response.success) {
                                showError("Errore: " + response.message);
                                return;
                            }

                            foldersArray[selectedFolderId].deleted = true;
                            if (!show_deleted) {
                                $(`.list-group-item.folder-item[data-id="${selectedFolderId}"]`).addClass('deleted bg-secondary text-white d-none');
                            }
                            else {
                                $(`.list-group-item.folder-item[data-id="${selectedFolderId}"]`).addClass('deleted bg-secondary text-white').removeClass('d-none');
                            }

                            renderFolders(foldersArray);

                        },
                        error: function () {
                            alert('Errore di connessione col server.');
                        }
                    });
            }
        });
    });

    $(document).on('click', '#view-delete', function (e) {
        e.preventDefault();
        show_deleted = true;
        renderFiles(filesArray);
        renderFolders(foldersArray);
        for (key in foldersArray) {
            let folder = foldersArray[key];
            if (folder.deleted) {
                $(`.list-group-item.folder-item[data-id="${folder.id}"]`).addClass('deleted bg-secondary text-white').removeClass('d-none');
            }
        }

        $(this).hide();
        $('#view-not-delete').show();
    });
    $(document).on('click', '#view-not-delete', function (e) {
        e.preventDefault();
        show_deleted = false;
        renderFiles(filesArray);
        renderFolders(foldersArray);
        for (key in foldersArray) {
            let folder = foldersArray[key];
            if (folder.deleted) {
                $(`.list-group-item.folder-item[data-id="${folder.id}"]`).addClass('deleted bg-secondary text-white d-none');
            }

        }
        $(this).hide();
        $('#view-delete').show();
    })

    $(document).on('contextmenu', '.folder-item.deleted', function (e) {
        e.preventDefault();
        $('#file-context-menu').hide();
        $('#folder-context-menu').hide();
        $('#file-context-menu-deleted').hide();
        $('#folder-context-menu-deleted').show();
        $('#folder-context-menu-deleted').css({
            top: e.pageY + 'px',
            left: e.pageX + 'px',
            display: 'block'
        });
        element = $(this);
    });

    $('#revert-folder').on('click', function (e) {
        e.preventDefault();
        $('#folder-context-menu-deleted').hide();
        let folder_id = element.data('id');
        $.ajax({
            url: '/folder/restore-folder',
            type: 'POST',
            dataType: 'json',
            data: {
                folder_id: folder_id,
                device_id: deviceId
            },

            success: function (response) {
                if (!response.success) {
                    showError(response.message);
                }
                foldersArray[folder_id].deleted = false;
                renderFolders(foldersArray);
                for (key in foldersArray) {
                    let folder = foldersArray[key];
                    $(`.list-group-item.folder-item[data-id="${folder.id}"]`).removeClass('deleted bg-secondary text-white d-none');
                }
            }
        })
    });
    $('#erase-folder').on('click', function (e) {
        e.preventDefault();
        $('#folder-context-menu-deleted').hide();
        let folder_id = element.data('id');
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
                        folder_id: folder_id,
                        device_id: $('#device-id').val()
                    },

                    success: function (response) {
                        if (response.success) {
                            showSuccess('cartella eliminata con successo');
                            updateStorageWidget();
                            let folder = foldersArray[folder_id];
                            $(`.list-group-item.folder-item[data-id="${folder.id}"]`).remove();
                            delete foldersArray[folder_id];
                            renderFolders(foldersArray);


                        }
                        else {
                            showError(response.message);
                        }

                    }
                })
            }
        });
    })

    $(document).on('contextmenu', '.file-item.deleted', function (e) {
        $('#file-context-menu').hide();
        $('#folder-context-menu').hide();
        $('#folder-context-menu-deleted').hide();
        $('#file-context-menu-deleted').show()
            .css({
                top: e.pageY + 'px',
                left: e.pageX + 'px',
                display: 'block'
            });
        element = $(this);
    });


    $(document).on('click', '#revert-file', function (e) {
        e.preventDefault();

        $('#file-context-menu-deleted').hide();
        let selectedFileId = element.data('id');
        $.ajax({
            url: '/folder/restore-file',
            type: 'POST',
            data: { file_id: selectedFileId },
            success: function (res) {
                if (!res.success) {
                    showError(res.message);
                    return;
                }
                filesArray[selectedFileId].deleted = false;
                renderFiles(filesArray);
            }
        });
    });

    $(document).on('click', '#erase-file', function (e) {
        e.preventDefault();
        let file_id = element.data('id');
        Swal.fire({
            title: "Eliminare questo file?",
            text: "Questa azione è irreversibile.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Elimina",
            cancelButtonText: "Annulla"
        }).then(async (result) => {
            if (result.isConfirmed) {
                result = await StorageAPI.DeleteFiles([file_id]);
                if (result) {
                    showSuccess('file eliminato con successo');
                    updateStorageWidget();
                    delete filesArray[file_id];
                    renderFiles(filesArray);
                }
            }
        });
    })

    $(document).on('click', '#btn-erase', function (e) {
        e.preventDefault();
        let filesDeleting = filesToDelete;
        Swal.fire({
            title: "Eliminare questi elementi?",
            text: "Questa azione è irreversibile.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Elimina",
            cancelButtonText: "Annulla"
        }).then(async (result) => {
            if (result.isConfirmed) {
                let filesIdToDelete = [];
                for (key in filesDeleting) {
                    let file = filesDeleting[key];
                    let file_id = file.data('id');
                    filesIdToDelete.push(file_id);
                }
                if (filesIdToDelete.length > 0) {
                    result = StorageAPI.DeleteFiles(filesIdToDelete);
                    result.then(function (response) {
                        if (response) {
                            for (key in filesDeleting) {
                                let file = filesDeleting[key];
                                let file_id = file.data('id');
                                delete filesArray[file_id];
                                renderFiles(filesArray);
                                updateStorageWidget();
                            }
                        }
                    })
                }


                for (key in foldersToDelete) {
                    let folder = foldersToDelete[key];
                    let folder_id = folder.data('id');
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
                                let folder = foldersArray[folder_id];
                                $(`.list-group-item.folder-item[data-id="${folder.id}"]`).remove();
                                delete foldersArray[folder_id];
                                renderFolders(foldersArray);
                                showSuccess('cartella eliminata con successo');
                                updateStorageWidget();
                            }
                            else {
                                showError(response.message);
                                updateStorageWidget();
                            }

                        }
                    })
                }
            }
        })

    });

    $(document).on('click', '#btn-restore', async function (e) {

        for (key in filesToDelete) {
            let file = filesToDelete[key];
            let file_id = file.data('id');
            $.ajax({
                url: '/folder/restore-file',
                type: 'POST',
                data: { file_id: file_id },
                success: function (res) {
                    if (!res.success) {
                        showError(res.message);
                        return;
                    }
                    filesArray[file_id].deleted = false
                    renderFiles(filesArray);
                }
            });
        }

        for (key in foldersToDelete) {
            let folder = foldersToDelete[key];
            let folder_id = folder.data('id');
            $.ajax({
                url: '/folder/restore-folder',
                type: 'POST',
                dataType: 'json',
                data: {
                    folder_id: folder_id,
                    device_id: deviceId
                },

                success: function (response) {
                    if (!response.success) {
                        showError(response.message);
                    }
                    foldersArray[folder_id].deleted = false;
                    renderFolders(foldersArray);
                    $(`.list-group-item.folder-item[data-id="${folder_id}"]`).removeClass('deleted bg-secondary text-white d-none');
                }
            })
        }


    });

    $(document).on('click', '#btn-download', async function (e) {
        if (Object.entries(filesSelected).length > 0) {
            for (key in filesSelected) {
                let file = filesSelected[key];
                let file_id = file.data('id');
                let name = file.find('span.nameText').text() + file.find('span.extension').text();
                if (fileIdInDownloading.includes(file_id)) {
                    showError('Impossibile scaricare contemporaneamente due volte lo stesso file');
                    return;
                }
                addDownloadedFile(name, file_id);
                await StorageAPI.DownloadFile(file_id, null, (show, percentage) => {
                    updateDownloadedFileProgress(file_id, percentage);
                });
                removeDownload(file_id);
            }
        }

        else if (element) {
            let file_id = element.data('id');
            let name = element.find('span.nameText').text() + element.find('span.extension').text();
            if (fileIdInDownloading.includes(file_id)) {
                showError('Impossibile scaricare contemporaneamente due volte lo stesso file');
                return;
            }
            addDownloadedFile(name, file_id);
            await StorageAPI.DownloadFile(file_id, null, (show, percentage) => {
                updateDownloadedFileProgress(file_id, percentage);
            });
            removeDownload(file_id);
            fileIdInDownloading.splice(file_id, 1);
        }

    });

});
function updateTrashButtonFileManager() {
    if (Object.keys(filesSelected).length > 0 || Object.keys(foldersSelected).length > 0) {
        $('#btn-trash-file').show();
    }
    else {
        $('#btn-trash-file').hide();
    }

    if (Object.keys(filesSelected).length > 0) {
        $('#btn-download').show();
        $('#copy').show();
    }
    else {
        $('#btn-download').hide();
        $('#copy').hide();
    }
    if (Object.keys(filesSelected).length > 1) {
        $('#btn-download').hide();
    }

}
function updateEraseButtonFileManager() {
    if (Object.keys(filesToDelete).length > 0 || Object.keys(foldersToDelete).length > 0) {
        $('#btn-erase').show();
        $('#btn-restore').show();
    }
    else {
        $('#btn-erase').hide();
        $('#btn-restore').hide();
    }
}



