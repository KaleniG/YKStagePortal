<?php

use app\assets\LoginAsset;
use yii\helpers\Html;

LoginAsset::register($this);

$this->title = 'First Login';
$this->params['breadcrumbs'][] = ['label' => 'Login', 'url'=>['site/index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="site-first-login">
    <h1 class="mb-4"><?= Html::encode($this->title) ?></h1>

    <div class="row">
        <div class="col-lg-5">
            <?= HTML::beginForm() ?>
            <input type="text"
            name="SSID"
            placeholder="Inserire Codice Fiscale"
            class="form-control mb-3"
            maxlength="16"
            oninput="this.value = this.value.toUpperCase()"
            >
            <div class="input-group mb-3">
                <input
                type="password"
                name="pin"
                placeholder="Inserire il pin (6 cifre)"
                pattern="\d{6}"
                maxlength="6"
                onkeypress="return event.charCode >= 48 && event.charCode <= 57"
                required
                class="form-control">

                <button class="btn btn-outline-secondary" type="button" id="togglePasswordactual">
                    👁️
                </button>
            </div>
            <input
                type="submit"
                name="firstlogin"
                value="Login"
                class="btn btn-primary btn-lg mt-4">
            <?= HTML::endForm() ?>
        </div>
    </div>
</div>