<?php

use app\assets\StorageAsset;

StorageAsset::register($this);

$this->title = "Carica File";
?>

<div class="container mt-3">
  <div class="col-12 col-md-4 p-0">
    <h2 class="mb-3 text-light"><?= $this->title ?></h2>

    <div id="dropZone" class="drop-zone mb-3">
      <input id="fileInput" type="file" multiple>
      <div>
        <h6 class="fw-semibold">Trascina qui il file</h6>
        <small class="text-secondary">oppure clicca per selezionarlo</small>
      </div>
    </div>

    <div class="mb-3">
      <label for="folderId" class="form-label">ID Cartella</label>
      <input type="text" class="form-control bg-secondary text-light border-0" id="folderId" placeholder="Inserisci l'ID della cartella" required>
      <div class="invalid-feedback">Inserisci un ID cartella valido.</div>
    </div>

    <div id="previews" class="d-flex flex-wrap gap-2 mb-3"></div>

    <div class="d-flex gap-2">
      <button id="cancelAllBtn" type="button" class="btn btn-primary" disabled>Cancella Tutti</button>
    </div>

    <div class="mb-3">
      <label for="file_id" class="form-label">ID File</label>
      <input type="text" class="form-control bg-secondary text-light border-0" id="file_id" name="file_id" placeholder="Inserisci l'ID del file" required>
      <div class="invalid-feedback">Inserisci un ID file valido.</div>
    </div>

    <div id="progressWrap" class="mb-3 d-none">
      <div class="progress">
        <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated"
          role="progressbar" style="width: 0%">0%</div>
      </div>
    </div>

    <div class="d-flex align-items-center gap-3">
      <button type="button" id="downloadBtn" class="btn btn-primary px-4">
        <i class="bi bi-download me-1"></i> Scarica
      </button>
      <small id="fileUrl" class="text-info d-none"></small>
    </div>

    <div class="d-flex gap-2">
      <button id="stopDownloadBtn" type="button" class="btn btn-primary" disabled>Ferma il download</button>
    </div>
  </div>
</div>