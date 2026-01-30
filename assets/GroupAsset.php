<?php

namespace app\assets;

use yii\web\AssetBundle;

class GroupAsset extends AssetBundle
{
  public $basePath = '@webroot';
  public $baseUrl = '@web';
  public $css = [
    'css/user/admin/admin.css',
  ];
  public $js = [
    'js/admin/groups/SeeInGroups.js',
    'js/admin/groups/Groups.js',
    'js/admin/groups/RightClick.js',
    'js/admin/groups/ChangeGroup.js',
    'js/CodiceFiscaleValidator.js',
    'js/admin/groups/AddGroup.js',
    'js/admin/groups/AddUser.js',
  ];
  public $depends = [
    'yii\web\YiiAsset',
    'yii\bootstrap5\BootstrapAsset'
  ];
}
