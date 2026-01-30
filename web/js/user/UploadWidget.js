var uploadContainer = $('#fixed-file-uploaders');
var uploadsDiv = $('#uploads');
var uploadElement = $('.upload-progress-wrap').first();
var uploadProgressGlobal = $('.upload-progress-global');
let uploadCount = 0;
var uploadShown = true;
let uploadPercentages = {};
let uploadAverage = 0;
let onRevertCallback = null;

uploadContainer.on('click', 'button.see-more-btn', function (e) {
    e.preventDefault();
    uploadShown = !uploadShown; //inverte ogni volta il valore
    uploadContainer.find('.upload-progress-wrap').toggle(uploadShown);

    if (uploadCount > 0) {
        uploadProgressGlobal.closest('.upload-track-global').toggle(!uploadShown);
        // Aggiorna la larghezza solo se è visibile, altrimenti la barra è nascosta

    }
    var button = uploadContainer.find('button.see-more-btn')

    if (button.prop('class').includes('bi-chevron-down')) {
        button.removeClass('bi-chevron-down');
        button.addClass('bi-chevron-up');
    } else if (button.prop('class').includes('bi-chevron-up')) {
        button.removeClass('bi-chevron-up');
        button.addClass('bi-chevron-down');
    } else {
        console.error('bottone con frecce senza classi')
    }
});

uploadContainer.find('> .close-btn').first().on('click', async function (e) { //applico l'eventListener solo al quel bottone in modo che non interferisca con le altre x
    e.preventDefault();

    uploadContainer.find('.upload-progress-wrap').remove();    
    uploadCount = 0;
    result = await StorageAPI.RevertAllFilesUpload();
    console.log(result);
    uploadContainer.hide();
    updateTotUploaded(uploadCount);
})

uploadContainer.on('click', '.upload-progress-wrap .close-btn', function (e) {
    e.preventDefault();
    e.stopPropagation();
    let id = parseInt($(e.target).closest('.upload-progress-wrap').attr('id'), 10);
    response = StorageAPI.RevertFileUpload(id);
    delete uploadPercentages[id];
    updateGlobalUpdateProgress();
    //logica per terminare un singolo upload

});

function addUploadedFile(fileName, fileId, onRevert = null) {
    if (uploadCount < 0) uploadCount = 0;
    uploadContainer.show();
    var uploadElem = uploadElement.clone();
    uploadElem.attr('id', fileId);
    uploadElem.find('.file-name').text('📄 ' + fileName);
    if (uploadShown) uploadElem.show();
    uploadsDiv.append(uploadElem);
    uploadPercentages[fileId] = 0;
    updateGlobalUpdateProgress()
    uploadCount++;
    updateTotUploaded(uploadCount);
    onRevertCallback = onRevert;
}

function removeUpload(fileId, finished = false) {
    // 1. TROVA L'ELEMENTO PRIMA DI RIMUOVERLO
    const fileElement = uploadContainer.find('.upload-progress-wrap#' + fileId);
    console.log(fileElement);

    fileElement.remove();

    uploadCount--;
    console.log(uploadCount);
    if (uploadCount <= 0) {
        uploadContainer.hide();
        uploadCount = 0;
        uploadPercentages = {};
    }
    updateTotUploaded(uploadCount);
}

function updateUploadedFileProgress(fileId, progressPercentage) {
    fileElement = uploadContainer.find('.upload-progress-wrap#' + fileId);

    fileElement.find('.upload-progress').css({ width: progressPercentage + '%' });


    uploadPercentages[fileId] = parseInt(progressPercentage);
    updateGlobalUpdateProgress()

}

function updateTotUploaded(uploadCount) {
    titleElement = uploadContainer.find('.main-header-title');
    titleElement.text('Caricamenti in Coda (' + uploadCount + ')')
}

function updateGlobalUpdateProgress() {
    uploadAverage = calcUploadAveragePercentage();
    uploadProgressGlobal.css({ width: uploadAverage + '%' });
}

function calcUploadAveragePercentage() {
    let sum = 0;
    let counter = 0;

    for (id in uploadPercentages) {
        percentage = uploadPercentages[id];
        sum += percentage;
        counter++;
    }

    return sum / counter;
}