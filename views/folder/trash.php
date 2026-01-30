<?php

use yii\helpers\Html;
use app\assets\FolderAsset;
use app\components\BytesConverter;

FolderAsset::register($this);

$this->title = 'Cestino - ' . Html::encode($device->name);
$this->params['breadcrumbs'][] = ['label' => 'Cartelle', 'url' => ['/folder/index?id=' . $device->id]];
$this->params['breadcrumbs'][] = $this->title;
?>

<?php if (Yii::$app->session->has('user_id') && Yii::$app->session->get('user_id') >= 0) : ?>
    <span class="ms-5">
        <?= (Yii::$app->session->get("role") !== 'superadmin') ? $this->render("../user/deleted-widget.php") : null ?>
    </span>
<?php endif; ?>
<div class="container-fluid mt-3">
    <input type="text" id="device-id" hidden value="<?= $device->id ?>">
    <input type="text" id="current-folder-id" hidden>
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h4><?= Html::encode($this->title) ?></h4>
        <div class="mb-3">
            <label for="date-free-trash" class="form-label">
                Svuota cestino dopo (Mesi)
            </label>

            <div class="input-compact justify-content-between">
                <input
                    type="text"
                    class="form-control me-3"
                    id="date-free-trash"
                    name="months"
                    min="1"
                    max="12"
                    aria-describedby="monthsHelp"
                    >

                    <button class="btn btn-primary" id="submit-date">Invia</button>
            </div>

            <div id="monthsHelp" class="form-text">
                Numero di mesi di retention dei file eliminati.
            </div>
        </div>
    </div>
    <button class="btn btn-success mb-3" id="view-path">Vedi percorso dei file</button>
    <button class="btn btn-success mb-3" id="view-no-path" style="display: none;">Nascondi percorso dei file</button>
    <!-- PULSANTE A DESTRA SOPRA LA TABELLA -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div id="breadcrumb-trash" class="small text-muted mt-1 mb-3">

        </div>
        <div>
            <button id="btn-restore-file" class="btn btn-success " title="Ripristina" style="display: none;">
                ♻ Ripristina
            </button>
            <button id="erase-selected" class="btn btn-danger" title="Elimina" style="display: none;">
                🗑️ Elimina
            </button>
        </div>

    </div>

    <!-- TABELLA -->
    <div class="table-responsive border rounded p-2">
        <table class="table table-hover align-middle">

            <thead class="table-light">
                <tr>
                    <th><input type="checkbox" id="select-all"></th>
                    <th>Nome</th>
                    <th>Eliminato il</th>
                    <th>Dimensione</th>
                </tr>
            </thead>

            <tbody id="trash-body">


            </tbody>


        </table>
    </div>

</div>


<!-- MENU CONTESTUALE FILE DEL CESTINO -->
<ul id="trash-context-menu" class="dropdown-menu"
    style="position:absolute; display:none; z-index:1050;">
    <li>
        <a class="dropdown-item text-success" href="#" id="context-restore-file">
            Ripristina
        </a>
    </li>
    <li>
        <a class="dropdown-item text-success" href="#" id="context-restore-folder">
            Ripristina cartella
        </a>
    </li>
    <li>
        <a class="dropdown-item text-danger" href="#" id="context-delete-permanently">
            Elimina definitivamente
        </a>
    </li>
</ul>