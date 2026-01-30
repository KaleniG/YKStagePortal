<?php

namespace app\assets;

use yii\web\AssetBundle;

class DownloadWidgetAsset extends AssetBundle
{
  public $basePath = '@webroot';
  public $baseUrl = '@web';
  public $css = [
    'css/download-widget.css',
  ];
  public $js = [
    'js/user/DownloadWidget.js',
  ];
  public $depends = [
    'yii\web\YiiAsset',
    'yii\bootstrap5\BootstrapAsset',
    'app\assets\BootstrapIconsAsset' 
  ];
}
