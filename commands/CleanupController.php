<?php

namespace app\commands;

use app\jobs\DeleteFilesJob;
use yii\console\Controller;

class CleanupController extends Controller
{
    /**
     * Mette in coda il job per l'eliminazione dei file orfani.
     */
    public function actionQueueFileDeletion()
    {
        // Questo comando istruisce il componente della coda (Redis)
        // ad accettare e processare il job DeleteFilesJob.
        \Yii::$app->queue->push(new DeleteFilesJob());

        $this->stdout("✅ Job 'DeleteFilesJob' inviato alla coda per l'esecuzione giornaliera.\n");
        
        return self::EXIT_CODE_NORMAL;
    }
}