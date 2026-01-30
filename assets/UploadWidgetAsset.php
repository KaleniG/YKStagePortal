<?php

namespace app\assets;

use yii\web\AssetBundle;

class UploadWidgetAsset extends AssetBundle
{
  public $basePath = '@webroot';
  public $baseUrl = '@web';
  public $css = [
    'css/upload-widget.css',
  ];
  public $js = [
    'js/user/UploadWidget.js',
  ];
  public $depends = [
    'yii\web\YiiAsset',
    'yii\bootstrap5\BootstrapAsset',
    'app\assets\BootstrapIconsAsset' 
  ];
}
