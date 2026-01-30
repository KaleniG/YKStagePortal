<?php
$this->title = 'Page Not Found';
?>

<div class="container py-5">

  <div class="row justify-content-center">
    <div class="col-md-8 text-center">

      <h1 class="display-4 fw-bold mb-3">
        Oops! Page not found (404)
      </h1>

      <p class="lead text-muted mb-4">
        The page you are looking for doesn’t exist or has been moved.
      </p>

      <a href="<?= Yii::$app->homeUrl ?>" class="btn btn-primary">
        Back to Home
      </a>

    </div>
  </div>

</div>