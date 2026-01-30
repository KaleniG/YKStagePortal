<?php

namespace app\assets;

use yii\web\AssetBundle;

class StorageWidgetAsset extends AssetBundle
{
  public $basePath = '@webroot';
  public $baseUrl = '@web';
  public $js = [
    'js/user/StorageWidget.js',
    'js/user/DeletedStorageWidget.js',
  ];

}
