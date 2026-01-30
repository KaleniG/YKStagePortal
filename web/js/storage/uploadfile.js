$(document).ready(function () {
  let loadedFiles = [];
  let uploadingFiles = [];
  let existingFiles = [];

  const fileInput = $("#fileInput");
  const dropZone = $("#dropZone");
  const folderIdInput = $("#folderId");
  const previews = $("#previews");
  const cancelAllBtn = $("#cancelAllBtn");

  // FILE INPUT HANDLING
  {
    dropZone.on("dragenter dragover", function (e) {
      e.preventDefault();
      e.stopPropagation();
      $(this).addClass("dragover");
    });

    dropZone.on("dragleave drop", function (e) {
      e.preventDefault();
      e.stopPropagation();
      $(this).removeClass("dragover");
    });

    dropZone.on("drop", function (e) {
      const files = e.originalEvent.dataTransfer.files;
      if (files.length) UploadFiles(files);
    });

    fileInput.on("change", function () {
      if (this.files.length) UploadFiles(this.files);
    });
  }

  // FILE PREVIEW HANDLING
  function AddFilePreview(file, upload_data) {
    const div = $("<div class='thumb position-relative'></div>");

    const icon = $("<div class='thumb-icon'></div>");
    if (file.type.startsWith("image/")) {
      const reader = new FileReader();
      const img = $("<img>");
      reader.onload = e => img.attr("src", e.target.result);
      reader.readAsDataURL(file);
      icon.append(img);
    } else {
      icon.html("<div style='font-size:2rem'>📄</div>");
    }

    const name = $(`<div class="thumb-name">${file.name}</div>`);
    const size = $(`<div class="thumb-size">${Math.round(file.size / 1024)} KB</div>`);

    const removeBtn = $("<button type='button' class='remove-file'>&times;</button>");
    removeBtn.css({
      position: "absolute",
      top: "2px",
      right: "2px",
      border: "none",
      background: "rgba(0,0,0,0.5)",
      color: "#fff",
      "border-radius": "50%",
      width: "20px",
      height: "20px",
      cursor: "pointer",
      padding: "0",
      "line-height": "18px",
      "text-align": "center",
      "font-size": "16px"
    });

    removeBtn.on("click", async function () {
      div.remove();
      StorageAPI.RevertFileUpload(upload_data.version_id);
    });

    const suspendBtn = $("<button type='button' class='suspend-file'>⏸</button>").css({
      position: "absolute",
      top: "2px",
      right: "24px",
      border: "none",
      background: "rgba(0,0,0,0.5)",
      color: "#fff",
      "border-radius": "50%",
      width: "20px",
      height: "20px",
      cursor: "pointer",
      padding: "0",
      "line-height": "18px",
      "text-align": "center",
      "font-size": "14px"
    });

    suspendBtn.on("click", async function () {
      if ($(this).text() === "⏸") {
        $(this).text("▶");

        StorageAPI.StopFileUpload(upload_data.version_id);

      } else {
        $(this).text("⏸");

        const folderId = folderIdInput.val().trim();
        if (!folderId) {
          showError("Invalid folder ID");
          fileInput.val('');
          return;
        }

        const specs = await StorageAPI.RegisterFiles(folderId, [file]);

        if (specs) {
          cancelAllBtn.attr("disabled", false);

          await StorageAPI.UploadFiles(specs, [file], function (files_progress) {
            const progressObj = files_progress.find(f => f.version_id === upload_data.version_id);
            if (progressObj) {
              progressWrap.find(".progress-bar").css('width', `${progressObj.progress.toFixed(0)}%`).text(`${progressObj.progress.toFixed(0)}%`)
            } else {
              progressWrap.hide()
            }
          });
        }
      }
    });

    const progressWrap = $(`
    <div class="progress-wrap progress thumb-progress">
      <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%">0%</div>
    </div>`);

    div.append(icon, name, size, progressWrap, removeBtn, suspendBtn);
    previews.append(div);

    // returning an object that can be used to manage the progressbar trough functions
    return {
      progressBar: {
        setVisible: (visible) => visible ? progressWrap.show() : progressWrap.hide(),
        setProgress: (percent) => progressWrap.find(".progress-bar").css('width', percent).text(percent)
      },
      suspendButton: {
        setVisible: (visible) => visible ? suspendBtn.show() : suspendBtn.hide(),
      },
      close: () => div.remove()
    }
  }

  // CANCEL ALL BUTTON HANDLING
  {
    cancelAllBtn.on("click", async function () {
      previews.empty();
      StorageAPI.RevertAllFilesUpload();
      $(this).attr("disabled", true);
    });
  }

  // FILE UPLOADING
  async function UploadFiles(files) {
    const folderId = folderIdInput.val().trim();
    if (!folderId) {
      showError("Invalid folder ID");
      fileInput.val('');
      return;
    }

    files = Array.isArray(files) ? files : Array.from(files);
    const specs = await StorageAPI.RegisterFiles(folderId, files);

    if (specs) {
      cancelAllBtn.attr("disabled", false);
      let previews_added = [];
      for (let i = 0; i < files.length; i++) {
        previews_added.push(AddFilePreview(files[i], specs.data[i]));
        previews_added[i].progressBar.setVisible(true);
      }

      await StorageAPI.UploadMultipartFiles(specs, files, function (files_progress) {
        for (let i = 0; i < specs.data.length; i++) {
          const progressObj = files_progress.find(f => f.version_id === specs.data[i].version_id);
          if (progressObj) {
            previews_added[i].progressBar.setProgress(`${progressObj.progress.toFixed(0)}%`);
          } else {
            previews_added[i].progressBar.setVisible(false);
          }
        }
      });
    }
  }
});