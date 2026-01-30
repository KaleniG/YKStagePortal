<?php

use yii\helpers\Html;
use app\assets\LoginAsset;

LoginAsset::register($this);

$this->title = 'Reimposta Password';
$this->params['breadcrumbs'][] = ['label' => 'Login', 'url' => ['site/index']];
$this->params['breadcrumbs'][] = ['label' => $this->title];
?>

<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reimposta Password</title>
</head>

<body>
    <div class="site-reimpostapsw">
        <h1>Reimposta Password</h1>
        <div class="row mt-4">
            <div class="col-lg-5">
                <?= Html::beginForm() ?>
                <input type="email"
                    class="form-control mb-3"
                    name="email"
                    required
                    placeholder="Inserisci email">
                <input type="password"
                    placeholder="Inserire il pin (6 cifre)"
                    class="form-control mb-3"
                    pattern="\d{6}"
                    maxlength="6"
                    onkeypress="return event.charCode >= 48 && event.charCode <= 57"
                    name="pin"
                    required>
                <input type="submit"
                    name="resetpsw"
                    value="Reimposta Password"
                    class="btn btn-primary btn-lg mt-4">
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</body>

</html>