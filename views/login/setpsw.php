<?php

use yii\helpers\Html;
use app\assets\LoginAsset;

LoginAsset::register($this);

$this->title = 'Set Password';
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    <div class="setpsw">
        <h1><?= $this->title ?></h1>
        <div class="row mt-4">
            <div class="col-lg-5">
                <?= Html::beginForm('', 'post', ['id' => 'setpsw']) ?>

                <div class="input-group mb-3">
                    <input type="password"
                    name="psw"
                    placeholder="Inserisci la nuova password"
                    class="form-control">
                    
                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                        👁️
                    </button>
                </div>
                <div class="input-group mb-3">
                    <input type="password"
                        name="pswconfirm"
                        placeholder="Conferma la nuova password"
                        class="form-control">
                    
                    <button class="btn btn-outline-secondary" type="button" id="togglePasswordConf">
                        👁️
                    </button>
                </div>

                <input type="submit"
                    name="setnewpsw"
                    value="Invia"
                    class="btn btn-primary btn-lg mt-4">
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</body>

</html>