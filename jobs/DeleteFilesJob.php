<?php

namespace app\jobs;

use app\components\ExtendedException;
use app\controllers\StorageController;
use app\models\File;
use app\models\Folder;
use DateInterval;
use DateTime;
use Throwable;
use yii\base\BaseObject;
use yii\queue\JobInterface;
use Yii;
use app\models\User;

class DeleteFilesJob extends BaseObject implements JobInterface
{
    public function execute($queue)
    {

        try {

            $allUsers = User::find()->all();

            foreach ($allUsers as $user) {
                $dateToCheck = new DateTime();
                $months = $user->interval_delete;
                $dateToCheck->sub(new DateInterval('P' . $months . 'M'));
                $thresholdDate = $dateToCheck->format('Y-m-d H:i:s');


                Yii::info("Avvio DeleteFilesJob. Soglia data: {$thresholdDate}.", __METHOD__);

                $filesQuery = File::find()
                    ->where(['deleted' => true, 'user_id' => $user->id])
                    ->andWhere(['<=', 'deleted_at', $thresholdDate]);


                $foldersQuery = Folder::find()->where(['deleted'=>true, 'user_id'=>$user->id])
                ->andWhere(['<=', 'deleted_at', $thresholdDate]);
                // Utilizziamo batch() per recuperare i record in blocchi di 100
                // Questo ottimizza la memoria e previene l'errore di each()
                foreach ($filesQuery->batch(100) as $filesBatch) {

                    // Iteriamo su ogni record all'interno del blocco di 100
                    foreach ($filesBatch as $file) {
                        /* @var $file File */
                        try {
                            // 1. Tenta l'eliminazione
                            StorageController::DeleteFile($file->id);
                        } catch (ExtendedException $e) {

                            if (!$e->isSuccessful()) {
                                // 3. Registra l'ERRORE nel singolo file
                                Yii::error(
                                    "Errore nell'eliminazione del File ID {$file->id}. Messaggio: " . $e->getMessage(),
                                    __METHOD__
                                );
                            } else {
                                // 2. REGISTRA IL SUCCESSO SOLO SE NESSUNA ECCEZIONE È STATA LANCIATA
                                Yii::info("File ID {$file->id} eliminato con successo.", __METHOD__);
                            }

                            // 4. Se vuoi registrare che il processo è continuato, usa un log meno ambiguo
                            // Esempio: Yii::warning("Processo continuato dopo errore File ID {$file->id}.", __METHOD__);

                            // 5. RIMUOVI la riga logica errata: Yii::info("File eliminato con successo {$file->id}.");
                        }
                    }
                }
                foreach($foldersQuery->batch(100) as $foldersBatch){

                    foreach($foldersBatch as $folder){
                        try{
                            if(!$folder->delete()){
                                throw new ExtendedException('3002', ' per la cartella '.$folder->name);
                            }
                            else{
                                throw new ExtendedException('3500', '', ['success'=>true]);
                            }
                            
                        }
                        catch(ExtendedException $e){
                            if(!$e->isSuccessful()){
                                Yii::error($e->getMessage(), __METHOD__);
                            }
                            else{
                                Yii::info($e->getMessage(), __METHOD__);
                            }
                        }
                    }

                }
            }


            Yii::info("DeleteFilesJob completato con successo.", __METHOD__);
        } catch (Throwable $e) {
            // Errore critico: registrato e rilanciato
            Yii::error(
                "ERRORE CRITICO nell'esecuzione del Job. Messaggio: " . $e->getMessage(),
                __METHOD__
            );
            throw $e;
        }
    }
}
