<?php

use app\assets\AppAsset;
use app\widgets\Alert;
use yii\bootstrap5\Breadcrumbs;
use yii\bootstrap5\Html;
use app\models\User;
use yii\bootstrap5\Modal;
use yii\helpers\Url;

AppAsset::register($this);

$this->registerCsrfMetaTags();
$this->registerMetaTag(['charset' => Yii::$app->charset], 'charset');
$this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1, shrink-to-fit=no']);
$this->registerMetaTag(['name' => 'description', 'content' => $this->params['meta_description'] ?? '']);
$this->registerMetaTag(['name' => 'keywords', 'content' => $this->params['meta_keywords'] ?? '']);
$this->registerLinkTag(['rel' => 'icon', 'type' => 'image/x-icon', 'href' => Yii::getAlias('@web/favicon.ico')]);

$item = [];
$username = [];
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100">

<head>
  <title><?= Html::encode($this->title) ?></title>
  <?php $this->head() ?>
</head>

<body class="d-flex flex-column h-100">
  <?php $this->beginBody() ?>

  <header id="header">
    <nav class="navbar-expand-md navbar-dark fixed-top py-3 px-5 rounded-5 shadow-lg" id="primary-nav">
      <div class="collapse navbar-collapse">
        <?php if (Yii::$app->session->has('user_id') && Yii::$app->session->get('user_id') >= 0) : ?>
          <span class="ms-5">
            <?= (Yii::$app->session->get("role") !== 'superadmin') ? $this->render("../user/storage-widget.php") : null ?>
          </span>
        <?php endif; ?>
        <ul class="navbar-nav ms-auto position-relative translate-middle-x">
          <li class="nav-item">
            <a class="navbar-brand fs-4 text-decoration-none" href="<?= Url::to("/site/logout") ?>">Portal</a>
          </li>
        </ul>
        <?php if (Yii::$app->session->has('user_id') && Yii::$app->session->get('user_id') >= 0) : ?>
          <ul class="navbar-nav ms-auto nav">
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle text-uppercase" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <?= User::find()->select('username')->where(['id' => Yii::$app->session->get('user_id')])->One()->username ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="<?= Url::to("/site/logout") ?>">Logout</a></li>
                <li><a class=" dropdown-item" href="<?= Url::to("/login/changepsw") ?>">Cambia Password</a></li>
                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#showUserInformations" id="userinformations">Modifica informazioni personali</a></li>
              </ul>
            </li>
          </ul>
        <?php else : ?>
          <ul class="navbar-nav ms-auto nav">
            <li class="nav-item">
              <a class="nav-link" href="#"></a>
            </li>
          </ul>
        <?php endif; ?>
      </div>
    </nav>
  </header>

  <main id="main" class="flex-shrink-0" role="main">
    <div class="container mt-3">
      <?php if (!empty($this->params['breadcrumbs'])): ?>
        <?= Breadcrumbs::widget([
          'links' => isset($this->params['breadcrumbs']) ? $this->params['breadcrumbs'] : [],
          'homeLink' => false,
        ]) ?>
      <?php endif ?>
      <?= Alert::widget() ?>
      <?= $content ?>
    </div>
  </main>
  <?php Modal::begin([
    'id' => 'showUserInformations',
    'title' => 'Visualizza le tue informazioni',
    'size' => Modal::SIZE_LARGE,
    'options' => [
      'tabindex' => false
    ]
  ]);
  ?>
  <input type="hidden"
    value="<?= Yii::$app->session->get('user_id') ?>"
    id="user_id">
  <div class="row">
    <div class="col-md-6">
      <label for="name_user">Nome</label>
      <p id="name_user"></p>
    </div>
    <div class="col-md-6 mb-3">
      <label for="surname_user">Cognome</label>
      <p id="surname_user"></p>
    </div>
  </div>
  <div class="row">
    <div class="col-md-6">
      <label for="ssid_user">Codice Fiscale</label>
      <p id="ssid_user"></p>
    </div>
  </div>
  <hr>
  <div class="row">
    <div class="col-md-6">
      <label for="email_user">Email</label>
      <p id="email_user"></p>
    </div>
    <div class="col-md-6">
      <label for="phone_user">Telefono</label>
      <input type="text" class="form-control" id="phone_user" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
    </div>
  </div>
  <hr>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label for="birth-date">Data di nascita</label>
      <p id="birth-date"></p>
    </div>
  </div>
  <div class="row">
    <div class="col-md-6">
      <label for="birth-nation">Nazione di nascita</label>
      <p id="birth-nation"></p>
    </div>
    <div class="col-md-6">
      <label for="birth-city">Città di nascita</label>
      <p id="birth-city"></p>
    </div>
  </div>
  <hr>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label for="stay-nation">Nazione di residenza</label>
      <select id="nations"
        name="stay-nation"
        class="form-control mb-3">

      </select>
      <label for="stay-region" hidden id="label-regions">Regione di residenza</label>
      <select id="regions" class="form-control mb-3" name="stay-region" hidden>
        <option value="">Seleziona regione di residenza</option>
      </select>
      <label for="stay-province" hidden id="label-provinces">Provincia di residenza</label>
      <select id="provinces"
        class="form-control mb-3"
        hidden
        name="stay-province">
        <option value="">Inserire la provincia di residenza</option>
      </select>
      <label for="stay-city" hidden id="label-select-city">Città di residenza</label>
      <select name="stay-city"
        id="select-city"
        class="form-control mb-3"
        hidden>
        <option value="">Inserire la città di residenza</option>
      </select>
      <input type="text"
        id="city-input"
        name="stay-city"
        class="form-control mb-3"
        placeholder="Inserisci città di residenza"
        hidden>
    </div>
  </div>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label for="stay-street-name">Indirizzo di residenza</label>
      <input type="text" id="stay-street-name" class="form-control" maxlength="150">
    </div>
    <div class="col-md-6 mb-3">
      <label for="stay-street-number">Numero civico</label>
      <input type="text" id="stay-street-number" class="form-control" maxlength="4">
    </div>
  </div>
  <div class="row">
    <div class="col-md-6">
      <label for="stay-postal">CAP</label>
      <input type="text" id="stay-postal" class="form-control" maxlength="6" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
    </div>
  </div>
  <hr>
  <div class="row">
    <div class="col-md-6">
      <label for="created_at">Account creato il</label>
      <p id="created_at"></p>
    </div>
    <div class="col-md-6">
      <label for="role">Ruolo</label>
      <p id="role"></p>
    </div>
  </div>
  <hr>
  <div class="row">
    <div class="col-md-6">
      <input type="submit"
        class="btn btn-primary"
        id="Aggiorna"
        value="Aggiorna">
    </div>
  </div>
  <?php
  Modal::end();
  ?>
  <!-- <footer id="footer" class="mt-auto py-3 bg-light">
    <div class="container">
        <div class="row text-muted">
            <div class="col-md-6 text-center text-md-start">&copy; My Company <?= date('Y') ?></div>
            <div class="col-md-6 text-center text-md-end"><?= Yii::powered() ?></div>
        </div>
    </div>
</footer> -->

  <?php $this->endBody() ?>
</body>

</html>
<?php $this->endPage() ?>