<?php

namespace app\assets;

use yii\web\AssetBundle;

class FolderAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/file.css',
        'css/folder.css',
        'css/trash.css',
    ];
    public $js = [
        'js/storage/StorageAPI.js',
        'js/user/DeviceDetector.js',
        'js/folder/folder.js',
        'js/folder/trash.js',
        'js/folder/trashPath.js',
        'js/folder/trashDate.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',              //jquery
        'yii\bootstrap5\BootstrapAsset', //bootstrap 5
        'yii\bootstrap5\BootstrapPluginAsset',
    ];
}
