<?php

use app\assets\BootstrapIconsAsset;
use app\assets\StorageAsset;
use app\components\BytesConverter;

StorageAsset::register($this);
BootstrapIconsAsset::register($this);

$this->title = 'Versioni di ' . $file->name;
$this->params['breadcrumbs'][] = ['label' => 'I miei dispositivi', 'url' => ['/file/index']];
$this->params['breadcrumbs'][] = ['label' => $device->name, 'url' => ['/folder/index', "id" => $device->id]];
$this->params['breadcrumbs'][] = $this->title;
?>

<h2 class="mb-3">Gestione versioni</h2>


<div class="card-body">
  <input type="hidden" id="file_id" value="<?= $file->id ?>">

  <div class="mb-3 p-3 bg-light border rounded-3">
    <h5 class="mb-1"><?= htmlspecialchars($file->name) ?></h5>
    <div class="small">
      <span class="me-3"><strong>Tipo:</strong> <?= $file->type->description ?></span>
      <span class="me-3"><strong>Status:</strong> <?= ($file->complete) ? "Completo" : "Incompleto" ?></span>
      <span class="me-3"><strong>Dimensioni:</strong> <?= BytesConverter::fromBytes($file->size) ?></span>
      <span class="me-3"><strong>Ultima Modifica:</strong> <?= Yii::$app->formatter->asDatetime($file->modified_at, 'php:d/m/Y H:i:s') ?></span>
      <span class="me-3"><strong>Caricato:</strong> <?= Yii::$app->formatter->asDatetime($file->uploaded_at, 'php:d/m/Y H:i:s') ?></span>
    </div>
  </div>

  <?php if (count($versions) > 1): ?>
    <div class="table-responsive border rounded p-2" style="min-height: 250px;">
      <table id="versions-table" class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Versione</th>
            <th>Modificato</th>
            <th>Caricato</th>
            <th>Dimensioni</th>
            <th>Status</th>
            <th>Operazioni</th>
          </tr>
        </thead>
        <tbody>
          <?php for ($i = 1; $i < count($versions); $i++): ?>
            <tr data-version-id="<?= $versions[$i]->id ?>">
              <td><?= $i ?></td>
              <td><?= Yii::$app->formatter->asDatetime($versions[$i]->modified_at, 'php:d/m/Y H:i:s') ?></td>
              <td><?= Yii::$app->formatter->asDatetime($versions[$i]->uploaded_at, 'php:d/m/Y H:i:s') ?></td>
              <td><?= BytesConverter::fromBytes($versions[$i]->size) ?></td>
              <td><?= ($versions[$i]->complete) ? "Completo" : "Incompleto" ?></td>
              <td>
                <?php if ($versions[$i]->complete): ?>
                  <button type="button" class="btn btn-sm btn-outline-primary me-1 download-version-btn">
                    <i class="bi bi-download"></i> Scarica
                  </button>
                <?php else: ?>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-primary me-1"
                    disabled>
                    <i class="bi bi-download"></i> Scarica
                  </button>
                <?php endif; ?>

                <button type="button" class="btn btn-sm btn-outline-danger delete-version-btn">
                  <i class="bi bi-trash"></i> Elimina
                </button>
              </td>
            </tr>
          <?php endfor; ?>
        </tbody>
      </table>
    <?php else: ?>
      <div class="text-center py-3 text-muted">
        Nessuna versione precedente trovata.
      </div>
    </div>
  <?php endif; ?>
</div>