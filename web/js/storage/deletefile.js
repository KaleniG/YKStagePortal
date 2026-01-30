$(document).ready(function () {
  $('#deleteBtn').on('click', function () {
    const fileIdsString = $('#file_id').val().trim();

    if (!fileIdsString) {
      showError('Compila tutti i campi');
      return;
    }

    const fileIds = fileIdsString.split(",").map(s => s.trim());

    StorageAPI.DeleteFiles(fileIds);
  });
});