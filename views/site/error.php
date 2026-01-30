<?php

use yii\helpers\Html;

$this->title = $name;
?>

<div class="container py-5">

  <div class="row justify-content-center">
    <div class="col-md-8 text-center">

      <h1 class="display-4 mb-4">
        <?= Html::encode($this->title) ?>
      </h1>

      <p class="lead mb-4">
        <?= nl2br(Html::encode($message)) ?>
      </p>

      <?php if (YII_DEBUG): ?>
        <div class="alert alert-warning text-start">
          <strong>Error Details (Debug Mode):</strong><br><br>
          <pre class="mb-0" style="white-space: pre-wrap;"><?= Html::encode($exception) ?></pre>
        </div>
      <?php else: ?>
        <p class="text-muted">
          Si è verificato un errore durante l'elaborazione della richiesta.
        </p>
      <?php endif; ?>

      <a href="<?= Yii::$app->homeUrl ?>" class="btn btn-primary mt-4">
        Torna alla Home
      </a>

    </div>
  </div>

</div>