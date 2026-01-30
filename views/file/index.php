<?php

use yii\helpers\Html;
use app\assets\FileAsset;

FileAsset::register($this);

$this->title = 'I miei dispositivi';
$this->params['breadcrumbs'][] = $this->title;
?>

<?= Html::csrfMetaTags() ?>
<div class="file-index container">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3><?= Html::encode($this->title) ?></h3>

    <div class="d-flex align-items-center">

      <?php if (Yii::$app->session->get('role') === 'admin'): ?>
        <?= Html::a(
          '← Admin',
          ['admin/groups'],
          ['class' => 'btn btn-primary me-2']
        ) ?>
      <?php endif; ?>

      <!-- bottone per aprire la modale -->
      <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#addDeviceModal" title="Aggiungi un Dispositivo">
        + Device
      </button>

    </div>

  </div>

  <table class="table table-hover align-middle">

    <thead class="table-light">
      <tr>
        <th scope="col">Nome Device</th>
        <th scope="col">Descrizione</th>
      </tr>
    </thead>

    <tbody id="device-table-body">

      <?php foreach ($devices as $device): ?>
        <?php if ($device->enabled): ?>
          <tr class="device-row" data-id="<?= $device->id ?>" style="cursor:pointer;">
            <td class="text-primary"><?= Html::encode($device->name) ?></td>

            <td><?= Html::encode($device->description ?? '—') ?></td>
          </tr>
        <?php else: ?>
          <tr class="device-row table-secondary disabled" data-id="<?= $device->id ?>" style="cursor:pointer;">
            <td class="text-primary"><?= Html::encode($device->name) ?></td>

            <td><?= Html::encode($device->description ?? '—') ?></td>
          </tr>
        <?php endif; ?>

      <?php endforeach; ?>

    </tbody>

  </table>
</div>

<!--modale con bootstrap -->
<div class="modal fade" id="addDeviceModal" tabindex="-1" aria-labelledby="addDeviceLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="addDeviceLabel">Aggiungi nuovo Device</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Chiudi"></button>
      </div>
      <div class="modal-body">
        <form id="add-device-form">
          <div class="mb-3">
            <label for="device-name" class="form-label">Nome Device</label>
            <input type="text" class="form-control" id="device-name" name="name" required>
          </div>
          <div class="mb-3">
            <label for="device-description" class="form-label">Descrizione</label>
            <textarea class="form-control" id="device-description" name="description" rows="3"></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Crea</button>
        </form>
      </div>
    </div>
  </div>
</div>


<!-- MENU CONTESTUALE (nascosto di default) -->
<ul id="device-context-menu" class="dropdown-menu" style="position: absolute; display: none; z-index: 1050;">
  <li><a class="dropdown-item" id="context-view-folders"> Visualizza contenuto</a></li>
  <li>
    <hr class="dropdown-divider">
  </li>
  <li><a class="dropdown-item" id="context-disable-device"> Disabilita device </a></li>
</ul>

<ul id="device-disabled-context-menu" class="dropdown-menu" style="position: absolute; display: none; z-index: 1050;">
  <li><a class="dropdown-item" id="context-enable-device"> Abilita device </a></li>
  <li>
    <hr class="dropdown-divider">
  </li>
  <li>
    <a class="dropdown-item text-danger" id="context-delete-device">
      Elimina device
    </a>
  </li>
</ul>