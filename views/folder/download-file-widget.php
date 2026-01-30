<?php

use app\assets\DownloadWidgetAsset;

DownloadWidgetAsset::register($this);
?>

<div class="download-progress-wrap badge fs-6 shadow rounded-2 mt-2" style="display: none;">
  <button type="button" class="close-btn">&times;</button>

  <span class="file-content">
    <p class="file-name mt-2">📄 pane.txt</p>
  </span>

  <div class="download-track">
    <div class="download-progress"></div>
  </div>
  <br>
</div>