<?php

use app\assets\GroupAsset;
use app\components\BytesConverter;
use yii\bootstrap5\Modal;
use yii\helpers\Html;

GroupAsset::register($this);

$this->title = 'Gruppi Azienda '.$agency->name;
if (Yii::$app->session->get('role') === 'superadmin') {
    $this->params['breadcrumbs'][] = ['label' => 'Sezione Admin', 'url' => 'index'];
} // porta alla pagina del superadmin solo se l'utente è un superadmin
$this->params['breadcrumbs'][] = ['label' => 'Gruppi Azienda '.$agency->name];

$unitaBytes = [];
$data_file_path = __DIR__.'/../../components/units_data.php';
if (!file_exists($data_file_path)) {
    // Gestione di un errore critico: il file degli errori non è stato trovato.
    throw new Exception('Error data file not found at: '.$data_file_path);
}

// Carica l'array ritornato dal file PHP
$unitaBytes = require $data_file_path;

$roles = [];

$data_file_path = __DIR__.'/../../components/roles.php';
if (!file_exists($data_file_path)) {
    // Gestione di un errore critico: il file degli errori non è stato trovato.
    throw new Exception('Error data file not found at: '.$data_file_path);
}

// Carica l'array ritornato dal file PHP
$roles = require $data_file_path;

function disable()
{
    return 'class="table-secondary text-muted"';
}

?>

<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    
    <div class="bg-gray d-flex ">

    </div>
    <div class="admin-group container-fluid mt-3">
        <div class="header d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Sezione Admin <?php echo Html::encode(Yii::$app->session->get('username')); ?></h3>
        </div>

        <div class="row">


            <!-- COLONNA SINISTRA -->

            <div class="col-md-3 border-end">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="text-secondary mb-0" data-id="<?php echo Yii::$app->session->get('group_id'); ?>" data-user-id="<?php echo Yii::$app->session->get('id'); ?>"><?php echo Yii::$app->session->get('group_id') == 0 ? '🏭 '.$agency->name : '👥 '.$groups[Yii::$app->session->get('group_id')]->name; ?></h6>
                </div>

                <div id="left-groups" class="list-group" data-id="<?php echo Yii::$app->session->get('group_id'); ?>" style="min-height: 300px;">
                    <?php if (!empty($groups)) {
                        $counter = 0; ?>
                        <?php foreach ($groups as $group) { ?>

                            <?php if ($group->parent_id === Yii::$app->session->get('group_id')) {
                                ++$counter; ?>
                                <a href="#" class="list-group-item group-item group <?php echo $group->enabled ? null : 'list-group-item-secondary text-muted'; ?>" dropzone="true" draggable="true" data-type="group" data-id="<?php echo $group['id']; ?>">
                                    👥 <?php echo Html::encode($group['name']); ?>
                                </a>
                            <?php } ?>
                        <?php } ?>
                        <?php if ($counter === 0) { ?>
                            <div class="text-muted small">Nessun gruppo presente nell'azienda.</div>
                        <?php } ?>
                    <?php } else { ?>
                        <div class="text-muted small">Nessun gruppo presente nell'azienda.</div>
                    <?php } ?>
                </div>
            </div>


            <!-- COLONNA DESTRA -->
            <div class="col-md-9">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div id="breadcrumb" class="d-flex justify-content-between align-items-center mb-3 text-primary fw-semibold">
                            <span class="group" dropzone="true" data-id="<?php echo Yii::$app->session->get('group_id'); ?>">
                                <?php echo Yii::$app->session->get('group_id') == 0 ? '🏭' : '👥'; ?> <a href="" data-id="<?php echo Yii::$app->session->get('group_id'); ?>"><?php echo Yii::$app->session->get('group_id') == 0 ? $agency->name : $groups[Yii::$app->session->get('group_id')]->name; ?></a>
                            </span>
                        </div>
                    </div>

                    <div>
                        <button id="btn-enable" class="btn btn-danger me-2" style="display: none">Abilita</button>
                        <button id="btn-disable" class="btn btn-danger me-2" style="display: none">Disabilita</button>
                        <button id="btn-add-subgroup" class="btn btn-success me-2" data-bs-toggle="modal"
                        data-bs-target="#addGroupModal" data-parent-id="<?php echo Yii::$app->session->get('group_id'); ?>">+ 👥</button>
                        <button id="btn-add-user" class="btn btn-success me-2" data-bs-toggle="modal"
                            data-bs-target="#addUserModal" data-group-id="<?php echo Yii::$app->session->get('role') === 'superadmin' ? 0 : Yii::$app->session->get('group_id'); ?>">+ 👤</button>
                        <?php echo (Yii::$app->session->get('role') !== 'superadmin') ? Html::a('vai ai file', ['file/index'], ['id' => 'goto_file', 'class' => 'btn btn-primary me-2']) : null; ?>
                    </div>
                </div>

                <div class="table">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>
                                    <?php echo Html::checkbox('selected', false, [
                                        'value' => 0, // Valore inviato se selezionata
                                        'data-toggle' => 'tooltip',
                                        'class' => 'all-selected', // ID esplicito per l'associazione dell'etichetta
                                    ]); ?>
                            </th>
                                <th scope="col">Nome</th>
                                <th scope="col">Nome utente</th>
                                <th scope="col">Quota</th>
                                <th scope="col">ruolo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($groups)) { ?>
                                <?php foreach ($groups as $group) { ?>
                                    <?php if ($group->parent_id === (Yii::$app->session->get('role') === 'superadmin' ? 0 : Yii::$app->session->get('group_id'))) { /* se è un superadmin il primo gruppo che deev vedere è quello di base dell'azienda altrimente viene mostrato il proprio gruppo */ ?> 
                                        <tr draggable="true" dropzone="true" data-id="<?php echo $group->id; ?>" data-type="group" <?php if (!$group->enabled) {
                                            echo disable();
                                        } ?>>
                                        <td <?php if (!$group->enabled) {
                                            echo disable();
                                        } ?>>
                                                <?php echo Html::checkbox(null, false, [
                                                'data-toggle' => 'tooltip',
                                                'class' => 'group-selected', // ID esplicito per l'associazione dell'etichetta
                                            ]); ?>
                                            </td>
                                            <td <?php if (!$group->enabled) {
                                                echo disable();
                                            } ?> style="color:blue;">
                                                👥 <?php echo Html::encode($group->name); ?>
                                            </td>
                                            <td <?php if (!$group->enabled) {
                                                echo disable();
                                            } ?>>
                                                
                                            </td>
                                            <td <?php if (!$group->enabled) {
                                                echo disable();
                                            } ?>>
                                                <?php echo (BytesConverter::fromBytes($group->storage_used) ?: '0 MB').' / '.(BytesConverter::fromBytes($group->storage_size) ?: '0 MB'); ?>
                                            </td>
                                            <td <?php if (!$group->enabled) {
                                                echo disable();
                                            } ?>>
                                                gruppo
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="4">Nessun gruppo presente</td>
                                </tr>
                            <?php } ?>
                            <?php if (!empty($users)) { ?>
                                <?php foreach ($users as $user) { ?>
                                    <?php if ($user->group_id === (Yii::$app->session->get('role') === 'superadmin' ? 0 : Yii::$app->session->get('group_id'))) { /* se è un superadmin il primo gruppo che deev vedere è quello di base dell'azienda altrimente viene mostrato il proprio gruppo */ ?> 
                                        <tr draggable="true" dropzone="false" data-id="<?php echo $user->id; ?>" data-type="user" <?php if (!$user->enabled) {
                                            echo disable();
                                        } ?>>
                                        <td <?php if (!$user->enabled) {
                                            echo disable();
                                        } ?>>
                                                <?php echo Html::checkbox(null, false, [
                                                'data-toggle' => 'tooltip',
                                                'class' => 'user-selected', // ID esplicito per l'associazione dell'etichetta
                                            ]); ?>
                                            </td>
                                            <td <?php if (!$user->enabled) {
                                                echo disable();
                                            } ?>>
                                                👤 <?php echo Html::encode($user->name.' '.$user->surname); ?>
                                            </td>
                                            <td <?php if (!$user->enabled) {
                                                echo disable();
                                            } ?>>
                                                <?php echo Html::encode($user->username); ?>
                                            </td>
                                            <td <?php if (!$user->enabled) {
                                                echo disable();
                                            } ?>>
                                                <?php echo (BytesConverter::fromBytes($user->storage_used) ?: '0 MB').' / '.(BytesConverter::fromBytes($user->storage_size) ?: '0 MB'); ?>
                                            </td>
                                            <td <?php if (!$user->enabled) {
                                                echo disable();
                                            } ?>>
                                                <?php echo $user->role; ?>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="4">Nessun utente presente</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php Modal::begin([
        'id' => 'addGroupModal', // ID del Modal
        'title' => '<h2>Aggiungi Nuovo Gruppo</h2>',
        'size' => Modal::SIZE_LARGE, // Aumento la dimensione della modale a Large per ospitare 2 colonne
        'options' => [
            // Puoi impostare qui attributi aggiuntivi per il contenitore principale della modal
            'tabindex' => false, // Utile per prevenire conflitti di focus
        ],
    ]); ?>
    <?php echo Html::beginForm(['add-group'], null, ['id' => 'group-add-form', 'data-storage-size' => ($agency->storage_size - $agency->storage_labeled)]); ?>
    <div class="row">
        <div class="row name">
            <div class="col-md-12 mb-3" id="name-add">
                <label for="group-name-add" class="form-label">Nome Gruppo</label>
                <?php echo Html::textInput('Group[name]', null, [
                    'class' => 'form-control',
                    'id' => 'group-name-add',
                    'maxlength' => 255,
                    'required' => true,
                ]); ?>
            </div>
        </div>

        <div class="row description">
            <div class="col-md-12 mb-3" id="description-add">
                <label for="group-description-add" class="form-label">Descrizione Gruppo</label>
                <?php echo Html::textArea('Group[description]', null, [
                    'class' => 'form-control',
                    'id' => 'group-description-add',
                    'maxlength' => 255,
                    'required' => true,
                ]); ?>
            </div>
        </div>

        <div class="storage">
            <div class="row storage-size">
                <div class="col-md-6 mb-3" id="storage-size-add">
                    <label for="group-storage-size-add">Quota massima</label>
                    <?php echo Html::input('text', 'Group[storage_size]', null, [
                        'class' => 'form-control',
                        'id' => 'group-storage-size-add',
                        'maxlength' => 3,
                        'required' => true,
                    ]); ?>
                </div>
                <div class="col-md-4 mb-3" id="unit-add">
                    <label for="group-spazio-add">Unità Misura</label>
                    <?php echo Html::dropDownList(
                        'Group[unit]',
                        null, // Valore selezionato di default
                        $unitaBytes, // I dati per il drop-down
                        [
                            'class' => 'form-select',
                            'id' => 'group-spazio-add',
                            'required' => true,
                        ]
                    ); ?>
                </div>
            </div>
        </div>
    </div>

    <div class="form-group">
        <?php echo Html::submitButton('Salva Gruppo', [
            'class' => 'btn btn-primary',
            'id' => 'submit-add-group',
        ]); ?>
    </div>
    <?php echo Html::endForm(); ?>
    <?php Modal::end(); ?>

    <?php Modal::begin([
        'id' => 'addAdminModal', // ID del Modal
        'title' => '<h2>Aggiungi primo admin</h2>',
        'size' => Modal::SIZE_LARGE, // Aumento la dimensione della modale a Large per ospitare 2 colonne
        'options' => [
            // Puoi impostare qui attributi aggiuntivi per il contenitore principale della modal
            'tabindex' => false, // Utile per prevenire conflitti di focus
        ],
    ]);
?>

    <div class="admin-form">
        <?php echo Html::beginForm(['add-group'], null, ['id' => 'admin-add-form']); ?>
        <div class="row">
            <div class="row name">
                <div class="col-md-6 mb-3" id="admin-name-add">
                    <label for="group-admin-name-add">Nome</label>
                    <?php echo Html::input('text', 'Group[admin_name]', null, [
                        'class' => 'form-control',
                        'id' => 'group-admin-name-add',
                        'maxlength' => 70,
                        'required' => true,
                    ]); ?>
                </div>

                <div class="col-md-6 mb-3" id="admin-surname-add">
                    <label for="group-admin-surname-add">Cognome</label>
                    <?php echo Html::input('text', 'Group[admin_surname]', null, [
                        'class' => 'form-control',
                        'id' => 'group-admin-surname-add',
                        'maxlength' => 70,
                        'required' => true,
                    ]); ?>
                </div>

            </div>
            <div class="row id">
                <div class="col-md-6 mb-3" id="admin-ssid-add">
                    <label for="group-admin-ssid-add">Codice Fiscale</label>
                    <?php echo Html::input('text', 'Group[admin_ssid]', null, [
                        'class' => 'form-control',
                        'id' => 'group-admin-ssid-add',
                        'maxlength' => 16,
                        'required' => true,
                    ]); ?>
                </div>
            </div>

            <div class="row email">
                <div class="col-md-6 mb-3" id="admin-email-add">
                    <label for="group-admin-email-add">Email</label>
                    <?php echo Html::input('email', 'Group[admin_email]', null, [
                        'class' => 'form-control',
                        'id' => 'group-admin-email-add',
                        'maxlength' => 30,
                        'required' => true,
                    ]); ?>
                </div>
            </div>

            <div class="row storage">
                <div class=" row storage-size">
                    <div class="col-md-6 mb-3" id="admin-storage-size-add">
                        <label for="group-admin-storage-size-add">Quota massima</label>
                        <?php echo Html::input('text', 'Group[admin_storage_size]', null, [
                            'class' => 'form-control',
                            'id' => 'group-admin-storage-size-add',
                            'maxlength' => 3,
                            'required' => true,
                        ]); ?>
                    </div>
                    <div class="col-md-4 mb-3" id="admin-unit-add">
                        <label for="group-admin-spazio-add">Unità Misura</label>
                        <?php echo Html::dropDownList(
                            'Group[admin_unit]',
                            null, // Valore selezionato di default
                            $unitaBytes, // I dati per il drop-down
                            [
                                'class' => 'form-select',
                                'id' => 'group-admin-spazio-add',
                                'required' => true,
                            ]
                        ); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-group">
            <?php echo Html::submitButton('Salva Admin', [
                'class' => 'btn btn-primary',
                'id' => 'submit-add-admin',
            ]); ?>
        </div>

        <?php echo Html::endForm(); ?>
    </div>
    <?php Modal::end(); ?>

    <?php Modal::begin([
        'id' => 'addUserModal', // ID del Modal
        'title' => '<h2>Aggiungi utente</h2>',
        'size' => Modal::SIZE_LARGE, // Aumento la dimensione della modale a Large per ospitare 2 colonne
        'options' => [
            // Puoi impostare qui attributi aggiuntivi per il contenitore principale della modal
            'tabindex' => false, // Utile per prevenire conflitti di focus
        ],
    ]);
?>

    <div class="user-form">
        <?php
    $id = Yii::$app->session->get('group_id');
$filtered_array = array_filter(
    $groups,
    function ($groups) use ($id) {
        return $groups['id'] === $id;
    }
);

$group = array_shift($filtered_array);
$storage_size = $id === 0 ? $agency->storage_size : $group->storage_size;
$storage_labeled = $id === 0 ? $agency->storage_labeled : $group->storage_labeled;
?>
        <?php echo Html::beginForm(['add-user'], null, ['id' => 'user-add-form', 'data-storage-size' => ($storage_size - $storage_labeled)]); ?>
        <div class="row">
            <div class="row name">
                <div class="col-md-6 mb-3" id="user-name-add">
                    <label for="user-name-add">Nome</label>
                    <?php echo Html::input('text', 'User[name]', null, [
                        'class' => 'form-control',
                        'id' => 'user-name-add',
                        'maxlength' => 70,
                        'required' => true,
                    ]); ?>
                </div>

                <div class="col-md-6 mb-3" id="user-surname-add">
                    <label for="usersurname-add">Cognome</label>
                    <?php echo Html::input('text', 'User[surname]', null, [
                        'class' => 'form-control',
                        'id' => 'user-surname-add',
                        'maxlength' => 70,
                        'required' => true,
                    ]); ?>
                </div>

            </div>
            <div class="row id">
                <div class="col-md-6 mb-3" id="user-ssid-add">
                    <label for="user-ssid-add">Codice Fiscale</label>
                    <?php echo Html::input('text', 'User[ssid]', null, [
                        'class' => 'form-control',
                        'id' => 'user-ssid-add',
                        'maxlength' => 16,
                        'required' => true,
                    ]); ?>
                </div>
                <div class="invalid-feedback">
                    Codice Fiscale non valido.
                </div>
                <div class="valid-feedback">
                    Codice Fiscale valido.
                </div>
            </div>

            <div class="row email">
                <div class="col-md-6 mb-3" id="user-email-add">
                    <label for="user-email-add">Email</label>
                    <?php echo Html::input('email', 'User[email]', null, [
                        'class' => 'form-control',
                        'id' => 'user-email-add',
                        'maxlength' => 30,
                        'required' => true,
                    ]); ?>
                </div>
            </div>

            <div class="row storage">
                <div class=" row storage-size">
                    <div class="col-md-6 mb-3" id="user-storage-size-add">
                        <label for="user-storage-size-add">Quota massima</label>
                        <?php echo Html::input('text', 'User[storage_size]', null, [
                            'class' => 'form-control',
                            'id' => 'user-storage-size-add',
                            'maxlength' => 3,
                            'required' => true,
                        ]); ?>
                    </div>
                    <div class="col-md-4 mb-3" id="user-unit-add">
                        <label for="user-spazio-add">Unità Misura</label>
                        <?php echo Html::dropDownList(
                            'User[unit]',
                            null, // Valore selezionato di default
                            $unitaBytes, // I dati per il drop-down
                            [
                                'class' => 'form-select',
                                'id' => 'user-spazio-add',
                                'required' => true,
                            ]
                        ); ?>
                    </div>
                </div>
            </div>
            <div class="row role">
                <div class="col-md-4 mb-3" id="user-role-add">
                    <label for="user-role-add">Tipo utenza</label>
                    <?php echo Html::dropDownList(
                        'User[role]',
                        null, // Valore selezionato di default
                        $roles, // I dati per il drop-down
                        [
                            'class' => 'form-select',
                            'id' => 'user-role-add',
                            'required' => true,
                        ]
                    ); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <?php echo Html::submitButton('Salva Utente', [
                'class' => 'btn btn-primary',
                'id' => 'submit-add-user',
            ]); ?>
        </div>

        <?php echo Html::endForm(); ?>
    </div>
    <?php Modal::end(); ?>

    <?php Modal::begin([
        'id' => 'UserModal',
        'title' => '<h2>Visualizza le informazioni di </h2>',
        'size' => Modal::SIZE_LARGE,
        'options' => [
            'tabindex' => false,
        ],
    ]); ?>
    <div class="container-fluid">

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="user-name" class="form-label">Nome</label>
                <p id="user-name"></p>
            </div>

            <div class="col-md-6 mb-3">
                <label for="user-username" class="form-label">Username</label>
                <p id="user-username"></p>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="user-email" class="form-label">Email</label>
                <p id="user-email">samuel.rocco@datanova.it</p>
            </div>
        </div>
        
        <div class="row id d-flex align-items-center mb-4"> 
            <div class="col-md-7 mb-3">
                <label for="user-ssid" class="form-label">Codice Fiscale</label>
                <p id="user-ssid"></p>
            </div>
            <br>
            <div class="col-md-3 offset-md-1 mb-3">
                <button id="btn-change-role" class="btn btn-primary w-100">
                </button>
            </div>
        </div>

        
        <?php echo Html::beginForm(null, null, ['id' => 'user-storage-change-form']); ?>
            <hr>
            <div class="row storage d-flex align-items-end"> 
                
                <div class="col-md-2 mb-3">
                    <br>
                    <label for="user-storage-used" class="form-label">Quota</label>
                    <p id="user-storage-used"></p> 
                </div> 
                
                <div class="col-md-1 mb-4">
                    <p class="m-0">/</p> 
                </div>
                
                <div class="col-md-2 mb-3">
                    <label for="user-storage-size">Quota massima</label>
                    <?php echo Html::input('text', 'User[storage_size]', null, [
                        'class' => 'form-control is-valid',
                        'id' => 'user-storage-size',
                        'maxlength' => 3,
                        'required' => true,
                    ]); ?>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label for="user-spazio">Unità Misura</label>
                    <?php echo Html::dropDownList(
                        'User[unit]',
                        null,
                        $unitaBytes,
                        [
                            'class' => 'form-select',
                            'id' => 'user-spazio',
                            'required' => true,
                        ]
                    ); ?>
                </div>
                
                <div class="col-md-3 mb-3">
                    <?php echo Html::submitButton('Aggiorna Quota', [
                        'class' => 'btn btn-primary w-100',
                        'id' => 'user-btn-change-storage-size',
                    ]); ?>

                </div>

            </div>
        <?php echo Html::endForm(); ?>
    </div>

<?php Modal::end(); ?>

    <?php Modal::begin([
        'id' => 'GroupModal',
        'title' => '<h2>Visualizza le informazioni di </h2>',
        'size' => Modal::SIZE_LARGE,
        'options' => [
            'tabindex' => false,
        ],
    ]); ?>
    <div class="container-fluid">

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="group-name" class="form-label">Nome</label>
                <p id="group-name"></p>
            </div>
        </div>
        
        <div class="row id d-flex align-items-center mb-4 description"> 
            <label for="group-description" class="form-label">Descrizione</label>
                <p id="group-description"></p>
        </div>

        
        <?php echo Html::beginForm(null, null, ['id' => 'group-storage-change-form']); ?>
            <hr>
            <div class="row storage d-flex align-items-end"> 
                
                <div class="col-md-2 mb-3">
                    <br>
                    <label for="group-storage-used" class="form-label">Quota</label>
                    <p id="group-storage-used">0 B</p> 
                </div> 
                
                <div class="col-md-1 mb-4">
                    <p class="m-0">/</p> 
                </div>
                
                <div class="col-md-2 mb-3">
                    <label for="group-storage-size">Quota massima</label>
                    <?php echo Html::input('text', 'Group[storage_size]', null, [
                        'class' => 'form-control is-valid',
                        'id' => 'group-storage-size',
                        'maxlength' => 3,
                        'required' => true,
                    ]); ?>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label for="group-spazio">Unità Misura</label>
                    <?php echo Html::dropDownList(
                        'Group[unit]',
                        null,
                        $unitaBytes,
                        [
                            'class' => 'form-select',
                            'id' => 'group-spazio',
                            'required' => true,
                        ]
                    ); ?>
                </div>
                
                <div class="col-md-3 mb-3">
                    <?php echo Html::submitButton('Aggiorna Quota', [
                        'class' => 'btn btn-primary w-100',
                        'id' => 'group-btn-change-storage-size',
                    ]); ?>

                </div>

            </div>
        <?php echo Html::endForm(); ?>
    </div>

<?php Modal::end(); ?>

    
    <div id="context-menu" class=" shadow rounded" data-target-id="">
        <?php echo Html::a('Vedi dettagli', ['#'], ['class' => 'dropdown-item menu-item', 'id' => 'see-more']); ?>
        <?php echo Html::a('Disabilita Utente', ['#'], ['class' => 'dropdown-item menu-item text-danger', 'id' => '']); ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const cf_input = $('[name="User[ssid]"]');
            const admin_cf_input = $('[name="Group[admin_ssid]"]')
            const input = cf_input.add(admin_cf_input);

            const name_input = $('[name="User[name]"]')
            const admin_name_input = $('[name="Group[admin_name]"]')

            const surname_input = $('[name="User[surname]"]')
            const admin_surname_input = $('[name="Group[admin_surname]"]')

            const adminNamesInputs = admin_name_input.add(admin_surname_input);

            const namesInputs = name_input.add(surname_input);

            input.on('input', (e) => {
                const cf = $(e.target).val().toUpperCase().trim();
                if($(e.target).prop('name').includes('admin')) {
                    console.log(admin_name_input);
                    console.log(admin_surname_input);
                    name = admin_name_input.val();
                    surname = admin_surname_input.val();
                } else {
                    console.log('cf, name, surname');
                    name = name_input.val();
                    surname = surname_input.val();
                }
                $(e.target).val(cf);
                console.log(cf, name, surname);
                if (CodiceFiscaleValidator.isValid(cf, name, surname)) {
                    $(e.target).removeClass('is-invalid');
                    $(e.target).addClass('is-valid');
                } else {
                    $(e.target).removeClass('is-valid');
                    $(e.target).addClass('is-invalid');
                }

            })

            adminNamesInputs.on('input', (e) => {
                name = admin_name_input.val();
                surname = admin_surname_input.val();
                cf = admin_cf_input.val();

                if (CodiceFiscaleValidator.isValid(cf, name, surname)) {
                    admin_cf_input.removeClass('is-invalid');
                    admin_cf_input.addClass('is-valid');
                } else {
                    admin_cf_input.removeClass('is-valid');
                    admin_cf_input.addClass('is-invalid');
                }
            });

            namesInputs.on('input', (e) => {
                name = name_input.val();
                surname = surname_input.val();
                cf = cf_input.val();

                if (CodiceFiscaleValidator.isValid(cf, name, surname)) {
                    cf_input.removeClass('is-invalid');
                    cf_input.addClass('is-valid');
                } else {
                    cf_input.removeClass('is-valid');
                    cf_input.addClass('is-invalid');
                }
            });


        });
    </script>