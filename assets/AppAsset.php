<?php

namespace app\assets;

use yii\web\AssetBundle;

class AppAsset extends AssetBundle
{
  public $basePath = '@webroot';
  public $baseUrl = '@web';
  public $css = [
    'css/sweetalert2.min.css', // EXTERNAL LIBRARY
    'css/site.css',
    'css/user/users.css',
  ];
  public $js = [
    'js/common/sweetalert2.min.js', // EXTERNAL LIBRARY
    'js/common/alerts.js',
    'js/common/functions.js',
    'js/common/pagination.js',
    'js/login/selectlogic.js',
    'js/login/userInformations.js',
    'js/login/togglepsw.js',
    'js/admin/BytesConverter.js',
  ];
  public $depends = [
    'yii\web\YiiAsset',
    'yii\bootstrap5\BootstrapAsset'
  ];
}
