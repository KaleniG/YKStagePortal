<?php

namespace app\assets;

use yii\web\AssetBundle;

class AgencyAsset extends AssetBundle
{
  public $basePath = '@webroot';
  public $baseUrl = '@web';
  public $js = [
    'js/CodiceFiscaleValidator.js',
    'js/admin/agencies/RightClick.js',
    'js/admin/agencies/Agencies.js',
    'js/admin/agencies/AddAgency.js',
  ];
  public $depends = [
    'yii\web\YiiAsset',
    'yii\bootstrap5\BootstrapAsset'
  ];
}
