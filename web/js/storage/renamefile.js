$(document).ready(function () {
  $('#renameBtn').on('click', function () {
    const fileInput = $('#file_id');
    const newNameInput = $('#new_name');

    if (!fileInput.val().trim() || !newNameInput.val().trim()) {
      showError('Compila tutti i campi');
      return;
    }

    if (!isOnlyDigits(fileInput.val().trim())) {
      showError('Invalido ID della Cartella');
      return;
    }

    StorageAPI.RenameFile(fileInput.val().trim(), newNameInput.val().trim());
  });
});