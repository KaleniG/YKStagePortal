<?php

use app\components\BytesConverter; 
use app\assets\StorageWidgetAsset;

StorageWidgetAsset::register($this);
?>

<div class="fixed-storage-indicator">
  <span class="badge bg-primary fs-6 shadow p-3 rounded-5">
    <?= (Yii::$app->session->get("storage_used") !== 0 ? BytesConverter::fromBytes(Yii::$app->session->get("storage_used")) : '0 MB') . ' / ' . (Yii::$app->session->get("storage_size") !== 0 ? BytesConverter::fromBytes(Yii::$app->session->get("storage_size")) : '0 MB') ?>
  </span>
</div>