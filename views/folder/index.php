<?php

use app\assets\FolderAsset;
use yii\helpers\Html;

FolderAsset::register($this);

$this->title = 'Cartelle di ' . Html::encode($device->name);
$this->params['breadcrumbs'][] = ['label' => 'I miei dispositivi', 'url' => ['/file/index']];
$this->params['breadcrumbs'][] = $this->title;


?>
<!-- File input -->
<input type="file" id="fileInput" hidden multiple>

<div class="container-fluid mt-3">
  <div id="fixed-file-uploaders" class="badge fs-6 shadow rounded-2" style="display:none;">
    <span class="main-header-title">Caricamenti in Coda (0)</span>
    <button type="button" class="bi bi-chevron-down mt-2 see-more-btn">

    </button>
    <button type="button" class="close-btn">
      &times; <!-- Icona 'X' di chiusura standard HTML -->
    </button>
    <div id="uploads">
    </div>
    <div class="upload-track-global" style="display:none;">
      <div class="upload-progress-global"></div>
    </div>
  </div>
  <?php echo $this->render('upload-file-widget.php'); ?>

  
  <div id="fixed-file-downloaders" class="badge fs-6 shadow rounded-2" style="display:none;">
    <span class="main-header-title">Download in Coda (0)</span>
    <button type="button" class="bi bi-chevron-down mt-2 see-more-btn">

    </button>
    <button type="button" class="close-btn">
      &times; <!-- Icona 'X' di chiusura standard HTML -->
    </button>
    <div id="downloads">
    </div>
    <div class="download-track-global" style="display:none;">
      <div class="download-progress-global"></div>
    </div>
  </div>
  <?php echo $this->render('download-file-widget.php'); ?>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?php echo Html::encode($this->title); ?></h4>
  </div>

  <div class="row">


    <!-- COLONNA SINISTRA -->

    <div class="col-md-3 border-end">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="text-secondary mb-0">📂 Root</h6>
      </div>

      <div id="left-folders" class="list-group" style="min-height: 300px;">
        <?php foreach ($rootFolders as $folder): ?>
          <?php if ($folder['deleted']): ?>
            <a href="#" class="list-group-item folder-item deleted d-none" data-id="<?= $folder['id'] ?>">
              <?= $folder['name'] ?>
            </a>
          <?php endif; ?>
          <?php if (!$folder['deleted']): ?>
            <a href="#" class="list-group-item folder-item" data-id="<?= $folder['id'] ?>">
              <?= $folder['name'] ?>
            </a>
          <?php endif; ?>
        <?php endforeach; ?>

      </div>
    </div>




    <!-- COLONNA DESTRA -->

    <div class="col-md-9">
      <div class="d-flex mb-3 align-items-center text-center">
        <?php if (Yii::$app->session->get('role') === 'admin'): ?>
          <?= Html::a(
            '← Admin',
            ['admin/groups'],
            ['class' => 'btn btn-primary me-2']
          ) ?>
        <?php endif; ?>
        <button class="btn btn-success me-2" id="view-delete" style="display: none;">Visualizza eliminati</button>
        <button class="btn btn-success me-2" id="view-not-delete" style="display: none;">Nascondi eliminati</button>
        <a href="trash?id=<?= $device->id ?>"
          class="btn btn-danger me-2" title="Sezione Cestino">
          Val al Cestino 🗑️
        </a>
      </div>
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h6 id="right-title" class="mb-0 text-secondary">Cliccare su una cartella</h6>
          <div id="breadcrumb" class="small text-muted mt-1"></div>
        </div>

        <div class="d-flex align-items-center">
          <div>
            <button class="btn btn-success me-2" id="rename" style="display: none;" title="Rinomina">🖋️</button>
            <button class="btn btn-success me-2" id="copy" style="display: none;" title="Copia">📄</button>
            <button class="btn btn-success me-2" id="paste" style="display: none;" title="Incolla" disabled>📃</button>
            <button id="btn-trash-file" class="btn btn-danger me-2" style="display: none" title="Sposta nel cestino">
              🗑️
            </button>
            <button id="btn-erase" class="btn btn-danger me-2" style="display: none" title="Elimina definitivamente">
              <img src="../img/delete.png">
            </button>
            <button id="btn-restore" class="btn btn-success me-2" style="display: none" title="Ripristina">
              ♻️
            </button>
            <button id="btn-download"
              type="button"
              class="btn btn-sm btn-outline-primary me-1 download"
              style="display: none;">
              <i class="bi bi-download"></i> Scarica
            </button>
            <button class="btn btn-sm btn-outline-primary me-1 versions" style="display: none;">
              Versioni
            </button>
          </div>
          <div class="vr mx-3"></div>
          <div>
            <button id="btn-add-subfolder" class="btn btn-success me-2" style="visibility:hidden;" title="Aggiungi una Cartella">
              +📁
            </button>

            <button id="btn-add-file" class="btn btn-primary me-2" style="visibility:hidden;" title="Aggiungi un File">
              +📄
            </button>
          </div>


        </div>
      </div>


      <div class="table table-responsive border rounded p-2" style="min-height: 250px;">
        <div id="loading-spinner" class="d-flex justify-content-center align-items-center d-none" style="height: 300px;">
          <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Caricamento in corso...</span>
          </div>
        </div>
        <table id="right-folders" class="table table-hover align-middle mb-0" style="display:none;">
          <thead class="table-light">
            <tr>
              <th><input type="checkbox" id="select-all"></th>
              <th>Nome</th>
              <th>Creato il</th>
              <th>Modificato il</th>
              <th>Dimensione</th>
            </tr>
          </thead>
          <tbody>
            <!-- le cartelle verranno inserite qui via JS -->
          </tbody>
        </table>
      </div>

      <div id="right-placeholder" class="text-muted text-center py-5">
        Seleziona una cartella nella colonna di sinistra per visualizzarne il contenuto.
      </div>



    </div>
  </div>
</div>


<!-- MODALE CREAZIONE CARTELLA -->

<div class="modal fade" id="addFolderModal" tabindex="-1" aria-labelledby="addFolderLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="addFolderLabel">Crea nuova cartella</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Chiudi"></button>
      </div>
      <div class="modal-body">
        <form id="add-folder-form">
          <input type="hidden" id="device-id" value="<?php echo $device->id; ?>">
          <input type="hidden" id="selected-folder-id">
          <input type="hidden" id="root-id" value="<?php echo $root ? $root->id : 0; ?>">

          <div class="mb-3">
            <label for="folder-name" class="form-label">Nome cartella</label>
            <input type="text" class="form-control" id="folder-name" required>
          </div>

          <button type="submit" class="btn btn-primary">Crea</button>
        </form>
      </div>
    </div>
  </div>
</div>


<!-- MENU CONTESTUALE CARTELLE -->
<ul id="folder-context-menu" class="dropdown-menu"
  style="position: absolute; display: none; z-index: 1050;">

  <li>
    <a class="dropdown-item" href="#" id="context-view-folder">
      Visualizza contenuto
    </a>
  </li>

  <li>
    <a class="dropdown-item" href="#" id="context-add-subfolder">
      Aggiungi sottocartella
    </a>
  </li>

  <li>
    <a class="dropdown-item" href="#" id="context-rename-folder">
      Rinomina cartella
    </a>
  </li>

  <li>
    <hr class="dropdown-divider">
  </li>
  <li>
    <a class="dropdown-item disabled" href="#" id="context-paste-file">Incolla</a>
  </li>
  <li>
    <hr class="dropdown-divider">
  </li>
  <li>
    <a class="dropdown-item text-danger" href="#" id="context-move-folder-trash">
      Sposta nel cestino
    </a>
  </li>

</ul>


<!-- MENU CONTESTUALE FILE -->
<ul id="file-context-menu" class="dropdown-menu"
  style="position:absolute; display:none; z-index:1050;">
  <li>
    <a class="dropdown-item" href="#" id="context-copy-file">Copia</a>
  </li>
  <li>
    <a class="dropdown-item" href="#" id="context-rename-file">Rinomina</a>
  </li>
  <li>
    <a href="#" class="dropdown-item" id="download">Scarica</a>
  </li>
  <li>
    <hr class="dropdown-divider">
  </li>
  <li>
    <a class="dropdown-item text-danger " href="#" id="context-move-to-trash">
      Sposta nel cestino
    </a>
  </li>
</ul>

<ul id="folder-context-menu-deleted" class="dropdown-menu" style="position:absolute; display:none; z-index:1050;">
  <li>
    <a href="#" class="dropdown-item" id="revert-folder">Ripristina</a>
  </li>
  <hr class="dropdown-divider">
  <li>
    <a href="#" class="dropdown-item text-danger" id="erase-folder">Elimina definitivamente</a>
  </li>
</ul>

<ul id="file-context-menu-deleted" class="dropdown-menu" style="position:absolute; display:none; z-index:1050;">
  <li>
    <a href="#" class="dropdown-item" id="revert-file">Ripristina</a>
  </li>
  <hr class="dropdown-divider">
  <li>
    <a href="#" class="dropdown-item text-danger" id="erase-file">Elimina definitivamente</a>
  </li>
</ul>