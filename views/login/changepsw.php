<?php

use yii\helpers\Html;
use app\assets\LoginAsset;

LoginAsset::register($this);

$this->title = 'Modifica Password';
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    <div class="changepsw">
        <h1><?= $this->title ?></h1>
        <div class="row mt-4">
            <div class="col-lg-5">
                <?= Html::beginForm('', 'post', ['id' => 'changepswform']) ?>
                <div class="input-group mb-3">
                    <input type="password"
                        name="actualpsw"
                        placeholder="Inserisci la tua password"
                        class="form-control">
                    <button class="btn btn-outline-secondary" type="button" id="togglePasswordactual">
                        👁️
                    </button>
                </div>

                <div class="input-group mb-3">
                    <input type="password"
                        name="newpsw"
                        placeholder="Inserisci la nuova password"
                        class="form-control">
                    <button class="btn btn-outline-secondary" type="button" id="togglePasswordnew">
                        👁️
                    </button>
                </div>

                <div class="input-group mb-3">
                    <input type="password"
                        name="newpswconfirm"
                        placeholder="Conferma la nuova password"
                        class="form-control">
                    <button class="btn btn-outline-secondary" type="button" id="togglePasswordnewconf">
                        👁️
                    </button>
                </div>
                <input type="submit"
                    name="changepsw"
                    value="Invia"
                    class="btn btn-primary btn-lg mt-4">
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</body>

</html>