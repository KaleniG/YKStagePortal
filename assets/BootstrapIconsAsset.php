<?php

namespace app\assets;

use yii\web\AssetBundle;

class BootstrapIconsAsset extends AssetBundle
{
  public $sourcePath = '@npm/bootstrap-icons/font'; 

    // Opzioni di pubblicazione: specifichiamo cosa copiare dalla $sourcePath 
    // alla cartella web/assets per renderlo accessibile dal browser.
    public $publishOptions = [
        'forceCopy' => YII_ENV_DEV
    ];

    // L'unico file CSS da includere (percorso relativo alla $sourcePath)
    public $css = [
        'bootstrap-icons.css',
    ];

    public $js = [];
    
    // Le icone non hanno dipendenze immediate, quindi lasciamo l'array vuoto (o lo omettiamo).
    public $depends = [
        'yii\bootstrap5\BootstrapAsset',
    ];
}
