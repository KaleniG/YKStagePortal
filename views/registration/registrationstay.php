<?php

use app\assets\RegistrationAsset;
use yii\helpers\Html;

RegistrationAsset::register($this);

$this->title = 'Registrazione dati di residenza';
$this->params['breadcrumbs'][] = ['label'=>'Registrazione nascita', 'url'=>'registrationbirth'];
$this->params['breadcrumbs'][] = ['label'=>$this->title];
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrati</title>
</head>
<body>
    <div class="site-registration-stay">
        <div class="row">
            <div class="col-lg-5">
                <h1 class="mb-4"><?=$this->title ?></h1>
                <?= Html::beginForm()?>
                    <label for="stay-nations" id="label-nations">Nazione di residenza</label>
                <select id="nations"
                    name="stay-nation"
                    class="form-control mb-3"
                    required>
                    <option value="">Seleziona nazione di residenza</option>
                </select>
                <label for="stay-region" hidden id="label-regions">Regione di residenza</label>
                <select id="regions" class="form-control mb-3" name="stay-region" hidden required>
                    <option value="">Seleziona regione di residenza</option>
                </select>
                <label for="stay-province" hidden id="label-provinces">Provincia di residenza</label>
                <select id="provinces"
                    class="form-control mb-3"
                    hidden
                    required
                    name="stay-province">
                    <option value="">Inserire la provincia di residenza</option>
                </select>
                <input type="text"
                    id="city-input"
                    name="stay-city"
                    class="form-control mb-3"
                    placeholder="Inserisci città di residenza"
                    required
                    hidden>
                <label for="stay-city" hidden id="label-select-city">Città di residenza</label>
                <select name="stay-city"
                    id="select-city"
                    class="form-control mb-3 registration-stay-city"
                    required
                    hidden>
                    <option value="">Inserire la città di residenza</option>
                </select>
                    <input type="text"
                        name="stay-street-name"
                        placeholder="Inserire indirizzo di residenza"
                        class="form-control mb-3"
                        maxlength="150"
                        required
                    >
                    <input type="text"
                        name="stay-street-number"
                        placeholder="Inserire numero civico"
                        class="form-control mb-3"
                        required
                        maxlength="4"
                    >
                    <input type="text"
                        name="stay-postal"
                        placeholder="Inserire il CAP"
                        class="form-control mb-3"
                        required
                        maxlength="6"
                    >
                    <input type="submit"
                        value="Avanti"
                        name="stay-submit"
                        class="btn btn-primary mt-4"
                        required
                    >
                <?= Html::endForm()?>
            </div>
        </div>
    </div>
</body>
</html>