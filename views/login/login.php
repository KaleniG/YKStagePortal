<?php

use app\assets\LoginAsset;
use yii\helpers\Html;

LoginAsset::register($this);

$this->title = 'Login';
$this->params['breadcrumbs'][] = ['label' => 'Login'];
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    <div class="site-login">
        <h1 class="mb-4"><?= Html::encode($this->title) ?></h1>
        <div class="col-lg-5">
            <?= Html::beginForm() ?>
            <input
                type="text"
                placeholder="Inserisci username"
                name="username"
                required
                class="form-control mb-3">
            <div class="input-group mb-3">
                <input type="password"
                    placeholder="Inserisci password"
                    name="password"
                    class="form-control">

                <button class="btn btn-outline-secondary" type="button" id="togglePasswordactual">
                    👁️
                </button>
            </div>
            <input type="submit"
                value="Login"
                name="Login"
                class="btn btn-primary btn-lg mb-4 mt-4">
            <?= Html::endForm() ?>
        </div>
    </div>
    <?= Html::a('Primo login?', ['login/firstlogin'], ['class' => 'mb-3 text-decoration-none text-primary']) ?>
    <br>
    <?= Html::a('Password dimenticata?', ['login/resetpsw'], ['class' => 'mb-3 text-decoration-none text-primary']) ?>
</body>

</html>