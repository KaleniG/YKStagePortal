$(document).ready(function () {
  const fileId = $("#file_id").val();

  $(".download-version-btn").on("click", function () {
    const row = $(this).closest("tr");
    const versionId = row.data("version-id");
    StorageAPI.DownloadFile(fileId, versionId);
  });

  $(".delete-version-btn").on("click", function () {
    const row = $(this).closest("tr");
    const versionId = row.data("version-id");

    Swal.fire({
      title: "Eliminare questa versione?",
      text: "Questa azione è irreversibile.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
      confirmButtonText: "Elimina",
      cancelButtonText: "Annulla"
    }).then((result) => {
      if (result.isConfirmed) {

        let result = StorageAPI.DeleteVersions([versionId]);
        if (result) {
          row.remove();

          $(".version-number").each(function (index) {
            $(this).text(index + 1);
          });

          const table = $("#versions-table");
          const wrapper = table.closest(".table-responsive");

          if (table.find("tbody tr").length === 0) {
            table.hide();
            wrapper.hide();

            if ($(".no-versions").length === 0) {
              $(".card-body").append(
                '<div class="text-center py-3 text-muted no-versions">Nessuna versione precedente trovata.</div>'
              );
            }
          }

          updateStorageWidget();
        }
      }
    });
  });
});