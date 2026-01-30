<?php

use app\assets\StorageAsset;

StorageAsset::register($this);

$this->title = "Copia File";
?>

<div class="container mt-3">
  <h2 class="mb-3 text-light"><?= $this->title ?></h2>
  <div class="card bg-dark text-light shadow border-0 rounded-3">
    <div class="card-header text-center border-0 bg-transparent">
    </div>
    <div class="card-body">
      <div class="mb-3">
        <label for="file_id" class="form-label">ID File</label>
        <input type="text" class="form-control bg-secondary text-light border-0" id="file_id" name="file_id" placeholder="Inserisci l'ID del file" required>
      </div>

      <div class="mb-3">
        <label for="folder_id" class="form-label">ID Cartella Destinazione</label>
        <input type="text" class="form-control bg-secondary text-light border-0" id="folder_id" name="folder_id" placeholder="Inserisci l'ID della cartella di destinazione" required>
      </div>

      <div class="d-flex justify-content-between">
        <button type="button" id="copyBtn" class="btn btn-primary px-4">
          <i class="bi bi-files me-1"></i> Copia
        </button>
      </div>
    </div>
  </div>
</div>