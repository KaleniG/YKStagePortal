$(document).ready(function () {
  $('#moveBtn').on('click', function () {
    const fileInput = $('#file_id');
    const folderInput = $('#folder_id');

    if (!fileInput.val().trim() || !folderInput.val().trim()) {
      showError('Compila tutti i campi');
      return;
    }

    if (!isOnlyDigits(folderInput.val().trim())) {
      showError('Invalido ID della Cartella');
      return;
    }

    const fileIdsString = fileInput.val().trim();
    const fileIds = fileIdsString.split(",").map(s => s.trim());

    StorageAPI.MoveFiles(fileIds, folderInput.val().trim());
  });
});