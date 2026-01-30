<?php

use app\assets\StorageAsset;

StorageAsset::register($this);

$this->title = "Elimina File";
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
        <div class="invalid-feedback">Inserisci un ID file valido.</div>
      </div>

      <div class="d-flex justify-content-between">
        <button type="button" id="deleteBtn" class="btn btn-primary px-4">
          <i class="bi bi-delete me-1"></i> Elimina
        </button>
      </div>
    </div>
  </div>
</div>