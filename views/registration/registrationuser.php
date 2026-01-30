<?php

use app\assets\RegistrationAsset;
use yii\helpers\Html;

RegistrationAsset::register($this);

$this->title = 'Registrazione username e password';
$this->params['breadcrumbs'][] = ['label' => 'Registrazione Nascita', 'url' => 'registrationbirth'];
$this->params['breadcrumbs'][] = ['label' => 'Registrazione Residenza', 'url' => 'registrationstay'];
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
    <div class="site-registration-stay">
        <div class="row">
            <div class="col-lg-5">
                <h1 class="mb-4"><?= $this->title ?></h1>
                <?= Html::beginForm('', 'post', ['id' => 'registrationForm']) ?>
                <input type="text"
                    name="username"
                    placeholder="Inserire Username"
                    class="form-control mb-3"
                    required>
                <input type="text"
                    name="phone"
                    placeholder="Inserire numero di telefono"
                    class="form-control mb-3"
                    maxlength="10"
                    required>
                <div class="input-group mb-3">
                    <input type="password"
                        class="form-control"
                        name="password"
                        placeholder="Inserisci Password">

                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                        👁️
                    </button>
                </div>
                <div class="input-group mb-3">
                    <input type="password"
                        name="password-confirm"
                        placeholder="Conferma Password"
                        class="form-control"
                        required>

                    <button class="btn btn-outline-secondary" type="button" id="togglePasswordConf">
                        👁️
                    </button>
                </div>
                <input type="submit"
                    name="registration"
                    class="btn btn-primary mt-4"
                    value="Invia">
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</body>

</html>