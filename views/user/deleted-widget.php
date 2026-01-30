<?php

use app\components\BytesConverter; 
use app\assets\StorageWidgetAsset;

StorageWidgetAsset::register($this);
?>

<div class="deleted-storage-indicator">
  <span class="badge bg-primary fs-6 shadow p-3 rounded-5">
    <span id="deleted-storage"></span>
  </span>
</div>