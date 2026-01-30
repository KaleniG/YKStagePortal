<?php

namespace app\assets;

use yii\web\AssetBundle;

class LoginAsset extends AssetBundle
{
  public $basePath = '@webroot';
  public $baseUrl = '@web';
  public $js = [
    'js/CookieManager.js',
    'js/login/changepsw.js',
    'js/login/login.js',
    'js/login/firstlogin.js',
    'js/login/resetpsw.js',
    'js/login/setnewpsw.js',
  ];
  public $depends = [
    'yii\web\YiiAsset',
    'yii\bootstrap5\BootstrapAsset'
  ];
}
