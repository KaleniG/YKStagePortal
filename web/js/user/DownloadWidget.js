var downloadContainer = $('#fixed-file-downloaders');
var downloadsDiv = $('#downloads');
var downloadElement = $('.download-progress-wrap').first();
var downloadProgressGlobal = $('.download-progress-global');
let downloadCount = 0;
var downloadShown = true;
let downloadPercentages = {};
let downloadAverage = 0;
let fileIdInDownloading = [];

downloadContainer.on('click', 'button.see-more-btn', function(e) {
    e.preventDefault();
    downloadShown = !downloadShown; //inverte ogni volta il valore
    downloadContainer.find('.download-progress-wrap').toggle();
    
    if (downloadCount > 0) {
        downloadProgressGlobal.closest('.download-track-global').toggle(!downloadShown);
        // Aggiorna la larghezza solo se è visibile, altrimenti la barra è nascosta

    }

    var button = downloadContainer.find('button.see-more-btn')

    if(button.prop('class').includes('bi-chevron-down')) {
        button.removeClass('bi-chevron-down');
        button.addClass('bi-chevron-up');
    } else if(button.prop('class').includes('bi-chevron-up')) {
        button.removeClass('bi-chevron-up');
        button.addClass('bi-chevron-down');  
    } else {
        console.error('bottone con frecce senza classi')
    }
});

downloadContainer.find('.close-btn').on('click', async function(e) { //applico l'eventListener solo al quel bottone in modo che non interferisca con le altre x
    e.preventDefault();

    downloadContainer.find('.download-progress-wrap').remove();
    result = StorageAPI.StopAllFilesDownloads();
    downloadContainer.hide();
    downloadCount = 0;
    updateTotDownloaded(downloadCount);
});

downloadContainer.on('click', '.download-progress-wrap .close-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();
    let id = $(e.target).closest('.download-progress-wrap').attr('id')
    response = StorageAPI.StopFileDownload(id);
    delete downloadPercentages[id];
    updateGlobalDownloadProgress();
    //logica per terminare un singolo upload
});

function addDownloadedFile(fileName, fileId) {
    if(downloadCount < 0) downloadCount = 0;
    downloadContainer.show();
    fileIdInDownloading.push(fileId);
    var downloadElem = downloadElement.clone();
    downloadElem.attr('id', fileId);
    downloadElem.find('.file-name').text('📄 ' + fileName);
    if(downloadShown) downloadElem.show();
    downloadsDiv.append(downloadElem);
    downloadPercentages[fileId] = 0;
    updateGlobalDownloadProgress()
    downloadCount++;
    updateTotDownloaded(downloadCount);
}

function removeDownload(fileId) {
    fileElement = downloadContainer.find('.download-progress-wrap#' + fileId);
    
    fileElement.remove();

    downloadCount--;
    let index = fileIdInDownloading.findIndex(idArray => idArray === fileId);
    fileIdInDownloading.splice(index, 1)
    if(downloadCount <= 0) {
        downloadContainer.hide();
        downloadCount = 0;
        downloadPercentages = {};
    }
    updateTotDownloaded(downloadCount);
}

function updateDownloadedFileProgress(fileId, progressPercentage) {
    fileElement = downloadContainer.find('.download-progress-wrap#' + fileId);
    fileElement.find('.download-progress').css({width: progressPercentage + '%'});
    downloadPercentages[fileId] = parseInt(progressPercentage);
    updateGlobalDownloadProgress();
}


function updateTotDownloaded(downloadCount) {
    titleElement = downloadContainer.find('.main-header-title');
    titleElement.text('Download in Coda (' + downloadCount +')')
}

function updateGlobalDownloadProgress() {
    downloadAverage = calcDownloadAveragePercentage();
    console.log(downloadAverage);
    downloadProgressGlobal.css({ width: downloadAverage + '%' });
}

function calcDownloadAveragePercentage() {
    let sum = 0;
    let counter = 0;

    for (id in downloadPercentages) {
        percentage = downloadPercentages[id];
        sum += percentage;
        counter++;
    }

    return sum / counter;
}