$(document).ready(function () {
  const progressWrap = $('#progressWrap');
  const progressBar = $('#progressBar');
  const stopDownloadBtn = $('#stopDownloadBtn');
  const fileUrl = $('#fileUrl');

  fileUrl.empty().addClass('d-none');

  stopDownloadBtn.on('click', async function () {
    const fileId = $('#file_id').val().trim();

    fileUrl.addClass('d-none');

    if (!fileId) {
      progressWrap.addClass('d-none');
      progressBar.css('width', '0%').text('0%');
      showError('Compila tutti i campi');
      return;
    }
    if (!isOnlyDigits(fileId)) {
      progressWrap.addClass('d-none');
      progressBar.css('width', '0%').text('0%');
      showError('Invalido ID del File');
      return;
    }

    stopDownloadBtn.attr("disabled", true);
    progressWrap.addClass('d-none');
    progressBar.css('width', '0%').text('0%');
    StorageAPI.StopFileDownload(fileId);
  });

  $('#downloadBtn').on('click', function () {
    const fileId = $('#file_id').val().trim();

    fileUrl.addClass('d-none');

    if (!fileId) {
      progressWrap.addClass('d-none');
      progressBar.css('width', '0%').text('0%');
      showError('Compila tutti i campi');
      return;
    }
    if (!isOnlyDigits(fileId)) {
      progressWrap.addClass('d-none');
      progressBar.css('width', '0%').text('0%');
      showError('Invalido ID del File');
      return;
    }

    stopDownloadBtn.attr("disabled", false);
    StorageAPI.DownloadFile(fileId, null,
      function (show, percentage) {
        if (show) {
          progressWrap.removeClass('d-none');
        } else {
          progressWrap.addClass('d-none');
        }
        progressBar.css('width', percentage).text(percentage);
      },
      function (url, name, timeout) {
        if (url) {
          fileUrl
            .removeClass('d-none')
            .html(`<a href="${url}" download="${name}" class="text-decoration-underline text-info">${name}</a>`);

          setTimeout(function () {
            fileUrl
              .html(`<a class="text-decoration-underline text-info" href="#">${name}</a>`)
              .off('click')
              .on('click', function (e) {
                e.preventDefault();
                showError("Il file non è più disponibile");
              });
          }, timeout);
          stopDownloadBtn.attr("disabled", true);
        }
      });
  });
});
