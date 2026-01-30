<?php

use app\assets\UploadWidgetAsset;

UploadWidgetAsset::register($this);
?>

<div class="upload-progress-wrap badge fs-6 shadow rounded-2 mt-2" style="display: none;">
  <button type="button" class="close-btn">&times;</button>

  <span class="file-content">
    <p class="file-name mt-2">📄 pane.txt</p>
  </span>

  <div class="upload-track">
    <div class="upload-progress"></div>
  </div>
  <br>
</div>