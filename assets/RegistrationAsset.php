<?php

namespace app\assets;

use yii\web\AssetBundle;

class RegistrationAsset extends AssetBundle
{
  public $basePath = '@webroot';
  public $baseUrl = '@web';
  public $js = [
    'js/CookieManager.js',
    'js/CodiceFiscaleValidator.js',
    'js/registration/registration.js',
  ];
  public $depends = [
    'yii\web\YiiAsset',
    'yii\bootstrap5\BootstrapAsset'
  ];
}
