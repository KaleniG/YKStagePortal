<?php

use app\assets\AdminAsset;
use app\assets\UserAsset;
use app\assets\AgencyAsset;
use yii\helpers\Html;
use app\components\BytesConverter;
use yii\bootstrap5\Modal;

UserAsset::register($this);
AdminAsset::register($this);
AgencyAsset::register($this);

$this->title = "Sezione Utente";
$this->params['breadcrumbs'][] = ['label' => 'Sezione Admin'];

$unitaBytes = [];
$data_file_path = __DIR__ . '/../../components/units_data.php';
if (!file_exists($data_file_path)) {
    // Gestione di un errore critico: il file degli errori non è stato trovato.
    throw new \Exception("Error data file not found at: " . $data_file_path);
}

// Carica l'array ritornato dal file PHP
$unitaBytes = require $data_file_path;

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
    <div class="admin-index container">
        
        <div class="header d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Sezione Admin <?= Html::encode(Yii::$app->session->get("username")) ?></h3>

            <div class="d-flex align-items-center">
                <?= Html::a('aggiungi azienda', ["#"], ["class" => "btn btn-success me-2", "data-bs-toggle" => "modal", "data-bs-target" => "#addAgencyModal"]) ?>
                <?= (Yii::$app->session->get("role") !== 'superadmin') ? Html::a("vai ai file", ["file/index"], ["id" => "goto_file", "class" => "btn btn-primary me-2"]) : null ?>
            </div>
        </div>

        <div class="table">
            <table class="table table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Azienda</th>
                        <th scope="col">Quota</th>
                        <th scope="col">Descrizione</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($agencies)): ?>
                        <?php foreach ($agencies as $agency): ?>
                            <tr id="<?= $agency->id ?>" <?php if (!$agency->enabled)
                                    echo disable() ?>>
                                    <td <?php if (!$agency->enabled) echo disable() ?>>
                                    <?= Html::encode($agency->name) ?>
                                </td>
                                <td <?php if (!$agency->enabled) echo disable() ?>>
                                    <?= Html::encode(BytesConverter::fromBytes($agency->storage_used) ?: "0 MB") . " / " . Html::encode(BytesConverter::fromBytes($agency->storage_size) ?: "0 MB"); ?>
                                </td>
                                <td <?php if (!$agency->enabled) echo disable() ?>>
                                    <?= Html::encode($agency->description) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td>Nessun' azienda presente</td>
                        </tr>
                    <?php endif;?>
                </tbody>
            </table>
        </div>

    </div>

    <div id="context-menu" class=" shadow rounded" data-target-id="">
        <?= Html::a('Vedi dettagli', ['#'], ['class' => 'dropdown-item menu-item', 'id' => 'see-more']); ?>
        <?= Html::a('Disabilita Azienda', ['#'], ['class' => 'dropdown-item menu-item text-danger', 'id' => '', 'data-action' => '']); ?>
    </div>
    <?php
    // 2. Definizione del Widget Modal
    Modal::begin([
        'id' => 'addAgencyModal', // ID del Modal
        'title' => '<h2>Aggiungi Nuova Azienda</h2>',
        'size' => Modal::SIZE_LARGE, // Aumento la dimensione della modale a Large per ospitare 2 colonne
        'options' => [
            // Puoi impostare qui attributi aggiuntivi per il contenitore principale della modal
            'tabindex' => false // Utile per prevenire conflitti di focus
        ],
    ]);
    ?>


    <div class="agency-form">
        <?php
        echo Html::beginForm(['add-agency'], null, ['id' => 'agency-add-form']);


        ?>

        <div class="row">
            <div class="row name">
                <div class="col-md-12 mb-3" id="name-add">
                    <label for="agency-name-add" class="form-label">Nome Azienda</label>
                    <?= Html::textInput('Agency[name]', null, [
                        'class' => 'form-control',
                        'id' => 'agency-name-add',
                        'maxlength' => 255,
                        'required' => true
                    ]) ?>
                </div>
            </div>

            <div class="row id">
                <div class="col-md-6 mb-3" id="ssid-add">
                    <label for="agency-ssid-add" class="form-label">Codice Fiscale</label>
                    <?= Html::textInput('Agency[ssid]', null, [
                        'class' => 'form-control',
                        'id' => 'agency-ssid-add',
                        'maxlength' => 11,
                        'required' => true
                    ]) ?>
                </div>

                <div class="col-md-6 mb-3" id="iva-add">
                    <label for="agency-iva-add" class="form-label">Iva</label>
                    <?= Html::textInput('Agency[iva]', null, [
                        'class' => 'form-control',
                        'id' => 'agency-iva-add',
                        'maxlength' => 11,
                        'required' => true
                    ]) ?>
                </div>
            </div>

            <div class="position">

                <div class="row nation">

                    <div class="col-md-6 mb-3" id="nation-add">
                        <label for="agency-nation-add" class="form-label">Nazione</label>
                        <?= Html::textInput('Agency[nation]', null, [
                            'class' => 'form-control',
                            'id' => 'agency-nation-add',
                            'maxlength' => 255,
                            'required' => true
                        ]) ?>
                    </div>
                </div>

                <div class="row city">

                    <div class="col-md-6 mb-3" id="city-add">
                        <label for="agency-city-add" class="form-label">Città</label>
                        <?= Html::textInput('Agency[city]', null, [
                            'class' => 'form-control',
                            'id' => 'agency-city-add',
                            'maxlength' => 255,
                            'required' => true
                        ]) ?>
                    </div>

                    <div class="col-md-6 mb-3" id="postal-add">
                        <label for="agency-postal-add" class="form-label">CAP</label>
                        <?= Html::textInput('Agency[postal]', null, [
                            'class' => 'form-control',
                            'id' => 'agency-postal-add',
                            'maxlength' => 6,
                            'required' => true
                        ]) ?>
                    </div>
                </div>

                <div class="row street">

                    <div class="col-md-6 mb-3" id="street-name-add">
                        <label for="agency-street-name-add" class="form-label">Via</label>
                        <?= Html::textInput('Agency[street_name]', null, [
                            'class' => 'form-control',
                            'id' => 'agency-street-name-add',
                            'maxlength' => 255,
                            'required' => true
                        ]) ?>
                    </div>

                    <div class="col-md-6 mb-3" id="street-number-add">
                        <label for="agency-street-number-add" class="form-label">Numero Civico</label>
                        <?= Html::textInput('Agency[street_number]', null, [
                            'class' => 'form-control',
                            'id' => 'agency-street-number-add',
                            'maxlength' => 255,
                            'required' => true
                        ]) ?>
                    </div>
                </div>

            </div>

            <div class="row description">
                <div class="col-md-12 mb-3" id="description-add">
                    <label for="agency-description-add">Descrizione</label>
                    <?= Html::textArea('Agency[description]', null, [
                        'class' => 'form-control',
                        'id' => 'agency-description-add',
                        'maxlength' => 300,
                        'required' => true
                    ]) ?>
                </div>
            </div>

            <div class="storage">
                <div class=" row storage-size">
                    <div class="col-md-6 mb-3" id="storage-size-add">
                        <label for="agency-storage-size-add">Quota massima</label>
                        <?= Html::input("text", "Agency[storage_size]", null, [
                            'class' => 'form-control',
                            'id' => 'agency-storage-size-add',
                            'maxlength' => 3,
                            'required' => true
                        ]) ?>
                    </div>
                    <div class="col-md-4 mb-3" id="unit-add">
                        <label for="agency-spazio-add">Unità Misura</label>
                        <?= Html::dropDownList(
                            'Agency[unit]',
                            null, // Valore selezionato di default
                            $unitaBytes, // I dati per il drop-down
                            [
                                'class' => 'form-select',
                                'id' => 'agency-spazio-add',
                                'required' => true
                            ]
                        ) ?>
                    </div>
                </div>
            </div>
        </div>
        <!-- Fine della riga -->

        <div class="form-group">
            <?= Html::submitButton('Salva Azienda', [
                'class' => 'btn btn-primary',
                'id' => 'submit-add-agency'
            ]) ?>
        </div>

        <?= Html::endForm(); ?>
    </div>

    <?php Modal::end(); ?>


    <?php
    Modal::begin([
        'id' => 'addAdminModal', // ID del Modal
        'title' => '<h2>Aggiungi primo admin</h2>',
        'size' => Modal::SIZE_LARGE, // Aumento la dimensione della modale a Large per ospitare 2 colonne
        'options' => [
            // Puoi impostare qui attributi aggiuntivi per il contenitore principale della modal
            'tabindex' => false // Utile per prevenire conflitti di focus
        ],
    ]);
    ?>

    <div class="admin-form">
        <?= Html::beginForm(['add-agency'], null, ['id' => 'admin-add-form']) ?>
        <div class="row">
            <div class="row name">
                <div class="col-md-6 mb-3" id="admin-name-add">
                    <label for="agency-admin-name-add">Nome</label>
                    <?= Html::input("text", "Agency[admin_name]", null, [
                        'class' => 'form-control',
                        'id' => 'agency-admin-name-add',
                        'maxlength' => 70,
                        'required' => true
                    ]) ?>
                </div>

                <div class="col-md-6 mb-3" id="admin-surname-add">
                    <label for="agency-admin-surname-add">Cognome</label>
                    <?= Html::input("text", "Agency[admin_surname]", null, [
                        'class' => 'form-control',
                        'id' => 'agency-admin-surname-add',
                        'maxlength' => 70,
                        'required' => true
                    ]) ?>
                </div>

            </div>
            <div class="row id">
                <div class="col-md-6 mb-3" id="admin-ssid-add">
                    <label for="agency-admin-ssid-add">Codice Fiscale</label>
                    <?= Html::input("text", "Agency[admin_ssid]", null, [
                        'class' => 'form-control',
                        'id' => 'agency-admin-ssid-add',
                        'maxlength' => 16,
                        'required' => true
                    ]) ?>
                </div>
            </div>

            <div class="row email">
                <div class="col-md-6 mb-3" id="admin-email-add">
                    <label for="agency-admin-email-add">Email</label>
                    <?= Html::input("email", "Agency[admin_email]", null, [
                        'class' => 'form-control',
                        'id' => 'agency-admin-email-add',
                        'maxlength' => 30,
                        'required' => true
                    ]) ?>
                </div>
            </div>

            <div class="row storage">
                <div class=" row storage-size">
                    <div class="col-md-6 mb-3" id="admin-storage-size-add">
                        <label for="agency-admin-storage-size-add">Quota massima</label>
                        <?= Html::input("text", "Agency[admin_storage_size]", null, [
                            'class' => 'form-control',
                            'id' => 'agency-admin-storage-size-add',
                            'maxlength' => 3,
                            'required' => true
                        ]) ?>
                    </div>
                    <div class="col-md-4 mb-3" id="admin-unit-add">
                        <label for="agency-admin-spazio-add">Unità Misura</label>
                        <?= Html::dropDownList(
                            'Agency[admin_unit]',
                            null, // Valore selezionato di default
                            $unitaBytes, // I dati per il drop-down
                            [
                                'class' => 'form-select',
                                'id' => 'agency-admin-spazio-add',
                                'required' => true
                            ]
                        ) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-group">
            <?= Html::submitButton('Salva Admin', [
                'class' => 'btn btn-primary',
                'id' => 'submit-add-admin'
            ]) ?>
        </div>

        <?= Html::endForm(); ?>
    </div>
    <?php Modal::end(); ?>




    <?php
    // 2. Definizione del Widget Modal
    Modal::begin([
        'id' => 'agencyModal', // ID del Modal
        'title' => '<h2>Informazioni Azienda</h2>',
        'size' => Modal::SIZE_LARGE, // Aumento la dimensione della modale a Large per ospitare 2 colonne
        'options' => [
            // Puoi impostare qui attributi aggiuntivi per il contenitore principale della modal
            'tabindex' => false // Utile per prevenire conflitti di focus
        ],
    ]);
    ?>
    <div class="row">
        <div class="row name">
            <div class="col-md-8 mb-3" id="name">
                <label for="agency-name" class="form-label">Nome Azienda</label>
                <p id="agency-name"></p>
            </div>
        </div>

        <div class="row id">
            <div class="col-md-6 mb-3" id="ssid">
                <label for="agency-ssid" class="form-label">Codice Fiscale</label>
                <p id="agency-ssid"></p>
            </div>

            <div class="col-md-6 mb-3" id="iva">
                <label for="agency-iva" class="form-label">Iva</label>
                <p id="agency-iva"></p>
            </div>
        </div>

        <div class="position">

            <div class="row nation">

                <div class="col-md-6 mb-3" id="nation">
                    <label for="agency-nation" class="form-label">Nazione</label>
                    <p id="agency-nation"></p>
                </div>
            </div>

            <div class="row city">

                <div class="col-md-6 mb-3" id="city">
                    <label for="agency-city" class="form-label">Città</label>
                    <p id="agency-city"></p>
                </div>

                <div class="col-md-6 mb-3" id="postal">
                    <label for="agency-postal" class="form-label">CAP</label>
                    <p id="agency-postal"></p>
                </div>
            </div>

            <div class="row street">

                <div class="col-md-6 mb-3" id="street-name">
                    <label for="agency-street-name" class="form-label">Via</label>
                    <p id="agency-street-name"></p>
                </div>

                <div class="col-md-6 mb-3" id="street-number">
                    <label for="agency-street-number" class="form-label">Numero Civico</label>
                    <p id="agency-street-number"></p>
                </div>
            </div>

        </div>

        <div class="row description">
            <div class="col-md-12 mb-3" id="description">
                <label for="agency-description">Descrizione</label>
                <p id="agency-description"></p>
            </div>
        </div>

        <hr>
        <?php echo Html::beginForm(null, null, ['id' => 'storage-change-form']); ?>
            <div class="row storage d-flex align-items-end"> 
                
                <div class="col-md-2 mb-3">
                    <br>
                    <label for="user-storage-used" class="form-label">Quota</label>
                    <p id="agency-storage-used">0 B</p> 
                </div> 
                
                <div class="col-md-1 mb-4">
                    <p class="m-0">/</p> 
                </div>
                
                <div class="col-md-2 mb-3">
                    <label for="agency-storage-size">Quota massima</label>
                    <?php echo Html::input('text', 'Agency[storage_size]', null, [
                        'class' => 'form-control is-valid',
                        'id' => 'agency-storage-size',
                        'maxlength' => 3,
                        'required' => true,
                    ]); ?>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label for="agency-spazio">Unità Misura</label>
                    <?php echo Html::dropDownList(
                        'Agency[unit]',
                        null,
                        $unitaBytes,
                        [
                            'class' => 'form-select',
                            'id' => 'agency-spazio',
                            'required' => true,
                        ]
                    ); ?>
                </div>
                
                <div class="col-md-3 mb-3">
                    <?php echo Html::submitButton('Aggiorna Quota', [
                        'class' => 'btn btn-primary w-100',
                        'id' => 'btn-change-storage-size',
                    ]); ?>

                </div>

            </div>
        <?php echo Html::endForm(); ?>
    </div>
    <?php Modal::end() ?>


</body>
<script>
    document.addEventListener('DOMContentLoaded', () => {
            const admin_cf_input = $('[name="Agency[admin_ssid]"]')
            const input = admin_cf_input;

            const admin_name_input = $('[name="Agency[admin_name]"]')

            const admin_surname_input = $('[name="Agency[admin_surname]"]')

            const adminNamesInputs = admin_name_input.add(admin_surname_input);

            input.on('input', (e) => {
                const cf = $(e.target).val().toUpperCase().trim();
                name = admin_name_input.val();
                surname = admin_surname_input.val();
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
        });
</script>

</html>