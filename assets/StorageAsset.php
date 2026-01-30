<?php

namespace app\assets;

use yii\web\AssetBundle;

class StorageAsset extends AssetBundle
{
  public $basePath = '@webroot';
  public $baseUrl = '@web';
  public $css = [
    'css/storage.css'
  ];
  public $js = [
    'js/storage/crypto-js.min.js', // EXTERNAL LIBRARY
    'js/storage/StorageAPI.js',
    'js/storage/uploadfile.js',
    'js/storage/renamefile.js',
    'js/storage/copyfile.js',
    'js/storage/movefile.js',
    'js/storage/downloadfile.js',
    'js/storage/manageversions.js',
    'js/storage/deletefile.js',
  ];
  public $depends = [
    'yii\web\YiiAsset',
    'yii\bootstrap5\BootstrapAsset'
  ];
}
