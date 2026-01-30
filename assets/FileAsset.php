<?php

namespace app\assets;

use yii\web\AssetBundle;

class FileAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/file.css',
        'css/folder.css',
        'css/trash.css',
    ];
    public $js = [
       'js/file/device-modal.js',
       'js/folder/folder.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',              //jquery
        'yii\bootstrap5\BootstrapAsset', //bootstrap 5
        'yii\bootstrap5\BootstrapPluginAsset',
    ];
}