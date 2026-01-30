let foldersDeletedArray = {};
let filesDeletedArray = {};
$(document).ready(function () {
    let current_folder = $('#current-folder-id');
    path = false
    loadNormalErase();
    $(document).on('click', '#view-path', function (e) {
        $('#btn-restore-file').hide();
        $('#erase-selected').hide();
        foldersDeletedArray = {};
        filesDeletedArray = {};
        filesSelected = {};
        foldersSelected = {};
        path = true;
        $(this).hide();
        $('#view-no-path').show();
        loadPathErase();
    });

    $(document).on('click', '#view-no-path', function (e) {
        $('#btn-restore-file').hide();
        $('#erase-selected').hide();
        foldersDeletedArray = {};
        filesDeletedArray = {};
        filesSelected = {};
        foldersSelected = {};
        path = false;
        $(this).hide();
        $('#view-path').show();
        loadNormalErase();
    });

    function loadFiles() {
        filesDeletedArray = {};
        const state = {
            isLoading: false,
            isLastPage: false,
            currentPage: 1
        };
        loadData(
            state,
            './get-file-erased',
            {device_id: $('#device-id').val()},
            5,
            renderOnlyFiles,
            [filesDeletedArray],
            false,
            ['filesErased'],
            filesDeletedArray
        );
    }

    function loadFolders(folder_id) {
        const state = {
            isLoading: false,
            isLastPage: false,
            currentPage: 1
        };

        loadData(
            state,
            './get-folder-erased',
            { 'device_id': $('#device-id').val(), 'folder_id': folder_id },
            5,
            renderTrashPanel,
            [filesDeletedArray, foldersDeletedArray],
            false,
            ['foldersErased'],
            foldersDeletedArray
        );
    }

    function loadFilesErased(folder_id) {
        const state = {
            isLoading: false,
            isLastPage: false,
            currentPage: 1
        };
        loadData(
            state,
            './get-file-erased-path',
            { 'device_id': $('#device-id').val(), 'folder_id': folder_id },
            5,
            renderTrashPanel,
            [filesDeletedArray, foldersDeletedArray],
            false,
            ['filesErased'],
            filesDeletedArray
        );
    }

    function loadNormalErase() {
        let trashBody = $('#trash-body');
        trashBody.empty();
        $('#breadcrumb-trash').empty();
        loadFiles();
    }

    function loadPathErase(folder_id = null) {
        filesDeletedArray = {};
        foldersDeletedArray = {};
        let device_id = $('#device-id').val();
        loadFilesErased(folder_id);
        loadFolders(folder_id);
        updateBreadcrumb(folder_id, device_id);
    }

    function renderOnlyFiles(files){
        let trashBody = $('#trash-body');
        trashBody.empty();
        for (key in files) {
            let file = files[key];
            let deleted_at = new Date(file.deleted_at);

            year = deleted_at.getFullYear();
            month = deleted_at.getMonth() + 1;
            day = deleted_at.getDate();

            hours = deleted_at.getHours();
            minutes = deleted_at.getMinutes();
            seconds = deleted_at.getSeconds();

            deleted_at = `${day}-${month}-${year}, ${hours}:${minutes}:${seconds}`;
            const deletedat = deleted_at ? deleted_at : '—';
            trashBody.append(`
                    <tr class="trash-file-item" data-id="${file.id}">
                    <td><input type="checkbox" class="select-file"></td>
                    <td>📄 ${file.name}</td>
                    <td>${deletedat}</td>
                    <td>${fromBytes(file.size)}</td>
                    </tr>
                    `
            );
        }
    }
    function renderFiles(files) {
        let trashBody = $('#trash-body');
        const existingFiles = trashBody.find('tr.trash-folder-item');
        const newFilesIds = Object.keys(files);

        existingFiles.each(function () {
            const filesId = $(this).data('id').toString();
            // Se l'ID non è nell'array dei nuovi dati E non è un file
            if (!newFilesIds.includes(filesId)) {
                $(this).remove();
            }
        });
        for (key in files) {
            let file = files[key];
            let deleted_at = new Date(file.deleted_at);

            year = deleted_at.getFullYear();
            month = deleted_at.getMonth() + 1;
            day = deleted_at.getDate();

            hours = deleted_at.getHours();
            minutes = deleted_at.getMinutes();
            seconds = deleted_at.getSeconds();

            deleted_at = `${day}-${month}-${year}, ${hours}:${minutes}:${seconds}`;
            const deletedat = deleted_at ? deleted_at : '—';
            trashBody.append(`
                    <tr class="trash-file-item" data-id="${file.id}">
                    <td><input type="checkbox" class="select-file"></td>
                    <td>📄 ${file.name}</td>
                    <td>${deletedat}</td>
                    <td>${fromBytes(file.size)}</td>
                    </tr>
                    `
            );
        }
    }

    function renderFolders(folders = null) {
        let trashBody = $('#trash-body');
        const existingFolders = trashBody.find('tr.trash-folder-item');
        const newFolderIds = Object.keys(folders);

        existingFolders.each(function () {
            const folderId = $(this).data('id').toString();
            // Se l'ID non è nell'array dei nuovi dati E non è un file
            if (!newFolderIds.includes(folderId)) {
                $(this).remove();
            }
        });
        for (key in folders) {
            let folder = folders[key];
            let deleted_at = new Date(folder.deleted_at);

            year = deleted_at.getFullYear();
            month = deleted_at.getMonth() + 1;
            day = deleted_at.getDate();

            hours = deleted_at.getHours();
            minutes = deleted_at.getMinutes();
            seconds = deleted_at.getSeconds();

            deleted_at = `${day}-${month}-${year}, ${hours}:${minutes}:${seconds}`;
            const deletedat = deleted_at ? deleted_at : '—';

            trashBody.prepend(`
                    <tr class="trash-folder-item" data-id="${folder.id}">
                    <td><input type="checkbox" class="select-folder"></td>
                    <td>📁 ${folder.name}</td>
                    <td>${deletedat}</td>
                    <td>-</td>
                    </tr>
                    `
            );
        }
    }

    function renderTrashPanel(files, folders = null) {
        let trashBody = $('#trash-body');
        trashBody.empty();
        renderFiles(files),
        renderFolders(folders);
    }


    $(document).on('dblclick', '.trash-folder-item', function (e) {
        e.preventDefault();
        let folder_id = $(this).data('id');
        let device_id = $('#device-id').val();
        loadPathErase(folder_id);
        updateBreadcrumb(folder_id, device_id);
    });

    // FUNZIONE: aggiorna l'intestazione per la vista Cestino
    // FUNZIONE: aggiorna il breadcrumb cliccabile (stile coerente con Root) per il Cestino
    function updateBreadcrumb(folderId, deviceId) {
        $.ajax(
            {
                // L'URL deve puntare a un nuovo endpoint backend che gestisce il percorso degli elementi eliminati
                url: './trash-breadcrumb',
                type: 'POST',
                dataType: 'json',
                data: { folder_id: folderId, device_id: deviceId },
                success: function (response) {
                    if (!response.success) return;

                    const container = $('#breadcrumb-trash');
                    container.empty();

                    const breadcrumbHTML = $('<div>')
                        .addClass('d-flex align-items-center flex-wrap mb-2');




                    // --- 2. PERCORSO DINAMICO (CARTELLE ELIMINATE) ---
                    // Si assume che response.path contenga le cartelle genitore eliminate (esclusa la Root)
                    response.path.forEach((p, i) => {
                        const isLast = i === response.path.length - 1;
                        if ((p.name).includes('root')) {
                            p.name = "Root";
                        }
                        if (isLast) {
                            // Ultimo elemento (cartella corrente all'interno del Cestino)
                            breadcrumbHTML.append(`
                            <h6 class="text-secondary mb-0">
                                📁 ${p.name}
                            </h6>
                        `);
                        }
                        else {
                            // Elementi precedenti (cliccabili)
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

    $(document).on('click', '.breadcrumb-part', function () {
        const folderId = $(this).data('id');

        loadPathErase(folderId);
    });
});