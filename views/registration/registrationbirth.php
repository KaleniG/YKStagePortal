<?php

use app\assets\RegistrationAsset;
use yii\helpers\Html;

RegistrationAsset::register($this);

$this->title = 'Registrazione dati di nascita';
$this->params['breadcrumbs'][] = ['label' => $this->title];
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrati</title>
</head>

<body>
    <div class="site-registration-birth">
        <div class="row">
            <div class="col-lg-5">
                <h1 class="mb-4"><?= $this->title ?></h1>
                <?= Html::beginForm() ?>
                <label for="birth-nations" id="label-nations">Nazione di nascita</label>
                <select id="nations"
                    name="birth-nation"
                    class="form-control mb-3"
                    required>
                    <option value="" >Seleziona nazione di nascita</option>
                </select>
                <label for="birth-region" hidden id="label-regions">Regione di nascita</label>
                <select id="regions" class="form-control mb-3" name="birth-region" hidden required>
                    <option value="" >Seleziona regione di nascita</option>
                </select>
                <label for="birth-province" hidden id="label-provinces">Provincia di nascita</label>
                <select id="provinces"
                    class="form-control mb-3"
                    hidden
                    required
                    name="birth-province">
                    <option value="" >Inserire la provincia di nascita</option>
                </select>
                <input type="text"
                    id="city-input"
                    name="birth-city"
                    class="form-control mb-3"
                    placeholder="Inserisci città di nascita"
                    required
                    hidden>
                <label for="birth-city" hidden id="label-select-city">Città di nascita</label>
                <select name="birth-city"
                    id="select-city"
                    class="form-control mb-3"
                    required
                    hidden>
                    <option value="">Inserire la città di nascita</option>
                </select>
                <label for="birth-date">Data di nascita</label>
                <input type="date"
                    name="birth-date"
                    class="form-control mb-3"
                    required>
                <input type="submit"
                    name="birth-submit"
                    value="Avanti"
                    class="btn btn-primary mt-4">
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</body>

</html>