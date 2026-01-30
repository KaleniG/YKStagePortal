<?php

namespace app\controllers;

use app\components\ExtendedException;
use Yii;
use yii\data\Pagination;
use yii\web\Controller;
use yii\web\Response;
use app\models\Folder;
use app\models\Device;
use app\models\File;
use app\components\Errors;
use app\components\SessionUtilities;
use app\components\Validator;
use app\models\User;
use GetErrors;
use yii\helpers\ArrayHelper;

class FolderController extends Controller
{
    public function actionIndex($id)
    {
        $userId = Yii::$app->session->get('user_id');
        if (!$userId) return $this->redirect(['login/login']);

        SessionUtilities::setSession(
            'user_id',
            ['name', 'surname', 'ssid', 'role', 'username', 'storage_used', 'storage_size', 'agency_id', 'group_id', 'storage_dynamic'],
            function ($id) {
                return User::findOne($id);
            },
            function ($path) {
                return $this->redirect($path);
            },
            '/site/logout'
        );
        //cerca il device appartenete all'utente loggato
        $device = Device::findOne(['id' => $id, 'user_id' => $userId]);
        if (!$device) throw new \yii\web\NotFoundHttpException("Device non trovato");
        //gestire con error.php

        //trova la root di quel device:
        $root = Folder::findOne(['device_id' => $id, 'is_root' => true]);

        //recupera tutte le figlie dirette della root:
        $rootFolders = Folder::getFoldersByDevice($device->id);

        return $this->render('index', [
            'device' => $device,
            'root' => $root,
            'rootFolders' => $rootFolders,
        ]);
    }

    public function actionGetFiles()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $page = Yii::$app->request->post('page');
        $perPage = Yii::$app->request->post('perPage');
        $deviceId = Yii::$app->request->post('device_id');
        $parentId = Yii::$app->request->post('folder_id');


        $filesQuery = File::find()->where(['device_id' => $deviceId, 'folder_id' => $parentId]);


        $countQuery = clone $filesQuery;

        $totalFiles = $countQuery->count();



        $pagination = new Pagination([
            'totalCount' => $totalFiles,
            'pageSize' => $perPage,
            'page' => $page - 1, // Yii usa indice base zero
        ]);

        // 3. Applicare offset e limit alla query originale
        $files = $filesQuery->offset($pagination->offset)
            ->limit($pagination->limit)
            ->orderBy('id')
            ->all();

        $files = ArrayHelper::index($files, 'id');

        // 4. Restituire i dati
        return [
            'success' => true,
            'data' => ['files' => $files],
            'pagination' => [
                'currentPage' => (int)$page, // Assicurati che sia un intero
                'pageCount' => (int)$pagination->getPageCount(), // Restituisce il conteggio corretto
                'totalCount' => (int)$totalFiles,
                'perPage' => (int)$perPage
            ]
        ];
    }

    public function actionGetFolders()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $page = Yii::$app->request->post('page');
        $perPage = Yii::$app->request->post('perPage');
        $deviceId = Yii::$app->request->post('device_id');
        $parentId = Yii::$app->request->post('folder_id');
        $foldersQuery = Folder::find()->where(['device_id' => $deviceId, 'parent_id' => $parentId]);
        $countQuery = $foldersQuery->count();
        $totalFolders = $countQuery;
        $pagination = new Pagination([
            'totalCount' => $totalFolders,
            'pageSize' => $perPage,
            'page' => $page - 1, // Yii usa indice base zero
        ]);

        $folders = $foldersQuery->offset($pagination->offset)
            ->limit($pagination->limit)
            ->orderBy('id')
            ->all();

        $folders = ArrayHelper::index($folders, 'id');

        return [
            'success' => true,
            'data' => ['folders' => $folders],
            'pagination' => ['currentPage' => $page, 'pageCount' => $pagination->getPageCount(), 'totalCount' => $totalFolders, 'perPage' => $perPage]
        ];
    }

    /**
     * restituisce le sottocartelle di una cartella in JSON e i file contenuti
     */
    public function actionChildren()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $deviceId = Yii::$app->request->post('device_id');
        $parentId = Yii::$app->request->post('parent_id');
        $userId = Yii::$app->session->get('user_id');

        //recupera le sottocartelle 
        $folders = Folder::getFoldersByDevice($deviceId, $parentId);

        //recupera i file in quella cartella
        $files = File::getFilesByFolder($parentId, $deviceId, $userId);

        return [
            'success' => true,
            'folders' => $folders,
            'files' => $files,
        ];
    }

    /**
     * crea una nuova sottocartella
     */
    public function actionCreate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        try {
            $deviceId = Yii::$app->request->post('device_id');
            $parentId = Yii::$app->request->post('parent_id');
            $user_id = Yii::$app->session->get('user_id');
            $name = trim(Yii::$app->request->post('name'));



            Validator::validateAddFolder($deviceId, $name);

            // se parent_id non è passato, usa la root come padre
            if (!$parentId) {
                $root = Folder::findOne(['device_id' => $deviceId, 'is_root' => true]);
                if (!$root) throw new ExtendedException('3000');

                $parentId = $root->id;
            }

            $folder = Folder::create($deviceId, $parentId, $name, $user_id);


            $Newfolder = Folder::findOne($folder->id);
            return [
                'success' => true,
                'folder' => $Newfolder
            ];
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        }
    }



    public function actionBreadcrumb()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $folderId = Yii::$app->request->post('folder_id');
        $deviceId = Yii::$app->request->post('device_id');

        $current = Folder::findOne(['id' => $folderId, 'device_id' => $deviceId]);
        if (!$current) {
            return ['success' => false, 'message' => Errors::getErrors(4001)];
        }

        $breadcrumb = [];
        $folder = $current;

        while ($folder) {
            // aggiungi la cartella corrente
            $breadcrumb[] = [
                'id' => $folder->id,
                'name' => $folder->name,
            ];

            // se è root -> fermati
            if ($folder->is_root || $folder->parent_id == 0) {
                break;
            }

            // passa al genitore
            $folder = Folder::findOne(['id' => $folder->parent_id, 'device_id' => $deviceId]);
        }

        // Inverti per ottenere Root -> Corrente
        $breadcrumb = array_reverse($breadcrumb);


        $breadcrumb = array_map(function ($item) {
            // Se il nome inizia con root_ -> mostra solo Root
            if (stripos($item['name'], 'root_') === 0) {
                $item['name'] = 'Root';
            }
            return $item;
        }, $breadcrumb);


        return [
            'success' => true,
            'path' => $breadcrumb,
        ];
    }

    public function actionMoveFolders()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $originFolderId = Yii::$app->request->post('folder_id');
            $toFolderId = Yii::$app->request->post('toFolderId');
            $device_id = Yii::$app->request->post('device_id');
            $is_root = false;

            $originFolder = Folder::findOne($originFolderId);
            $toFolder = Folder::findOne($toFolderId);

            Validator::validateMoveFolder($originFolder, $toFolder);


            $originFolder->parent_id = $toFolder->id;
            $root = Folder::find()->where(['is_root' => true, 'device_id' => $device_id])->one();
            if ($originFolder->parent_id === $root->id) $is_root = true;

            if (!$originFolder->save()) {
                $errorDetail = GetErrors::GetClearErrors($originFolder);
                throw new ExtendedException('1703', " nello spostamento della cartella {$originFolder->name}:" . $errorDetail);
            }
            $newFolder = Folder::findOne($originFolderId);
            $transaction->commit();
            throw new ExtendedException('3501', null, ['success' => true, 'folder' => $newFolder, 'is_root' => $is_root]);
        } catch (ExtendedException $e) {
            if (!$e->isSuccessful()) {
                $transaction->rollBack();
            }
            return $e->getMessageArray();
        }
    }


    public function actionMoveToTrash()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $fileId = Yii::$app->request->post('file_id');
        $userId = Yii::$app->session->get('user_id');

        if (!$fileId || !$userId) {
            return ['success' => false, 'message' => 'Richiesta non valida'];
        }

        $file = File::findOne(['id' => $fileId, 'user_id' => $userId]);
        if (!$file) {
            return ['success' => false, 'message' => 'File non trovato'];
        }

        //sposta nel cestino
        $file->deleted = true;
        $file->deleted_at = date('Y-m-d H:i:s');

        if (!$file->save(false)) {
            throw new ExtendedException('0005');
        }

        return ['success' => true];
    }




    public function actionMoveToTrashFolder()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $folderId = Yii::$app->request->post('folder_id');
        $deviceId = Yii::$app->request->post('device_id');
        $userId   = Yii::$app->session->get('user_id');

        if (!$folderId || !$deviceId || !$userId) {
            return ['success' => false, 'message' => 'Richiesta non valida'];
        }

        //recupera la cartella
        $folder = Folder::findOne([
            'id'        => $folderId,
            'device_id' => $deviceId,
            'user_id'   => $userId
        ]);

        if (!$folder) {
            return ['success' => false, 'message' => 'Cartella non trovata'];
        }

        $folder->deleted = true;
        $folder->deleted_at = date('Y-m-d H:i:s');
        if (!$folder->save()) {
            throw new ExtendedException('3002', 'per lo spostamento nel cestino');
        }

        //ottieni tutte le sottocartelle ricorsivamente
        $allFolderIds = Folder::getAllDescendants($folder->path);

        //segna come eliminate tutte le cartelle trovate
        Folder::updateAll(
            ['deleted' => true, 'deleted_at' => date('Y-m-d H:i:s')],
            ['id' => $allFolderIds]
        );

        //segna come eliminati TUTTI i file dentro tutte le cartelle trovate
        File::updateAll(
            ['deleted' => true, 'deleted_at' => date('Y-m-d H:i:s')],
            ['folder_id' => $allFolderIds]
        );

        return ['success' => true];
    }


    public function actionTrashChildren()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $folderId = Yii::$app->request->post('folder_id');
        $deviceId = Yii::$app->request->post('device_id');
        $userId   = Yii::$app->session->get('user_id');

        if (!$folderId || !$deviceId) {
            return ['success' => false, 'message' => 'Richiesta non valida'];
        }

        $folders = Folder::getTrashedChildren($folderId, $deviceId, $userId);
        $files   = File::getTrashedFilesByFolder($folderId, $deviceId, $userId);

        return [
            'success' => true,
            'folders' => $folders,
            'files'   => $files
        ];
    }







    public function actionTrash($id)
    {
        SessionUtilities::setSession(
            'user_id',
            ['name', 'surname', 'ssid', 'role', 'username', 'storage_used', 'storage_size', 'agency_id', 'group_id', 'storage_dynamic'],
            function ($id) {
                return User::findOne($id);
            },
            function ($path) {
                return $this->redirect($path);
            },
            '/site/logout'
        );
        $userId = Yii::$app->session->get('user_id');


        $device = Device::findOne(['id' => $id, 'user_id' => $userId]);
        if (!$device) throw new \yii\web\NotFoundHttpException("Device non trovato");

        return $this->render('trash', [
            'device'  => $device,
        ]);
    }

    public function actionGetFileErased()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $userId = Yii::$app->session->get('user_id');
        $page = Yii::$app->request->post('page');
        $perPage = Yii::$app->request->post('perPage');
        $device_id = Yii::$app->request->post('device_id');


        $filesErasedQuery = File::find()->where(['user_id' => $userId, 'device_id' => $device_id, 'deleted' => true]);


        $countQuery = clone $filesErasedQuery;

        $totalFiles = $countQuery->count();



        $pagination = new Pagination([
            'totalCount' => $totalFiles,
            'pageSize' => $perPage,
            'page' => (int)$page - 1, // Yii usa indice base zero
        ]);

        // 3. Applicare offset e limit alla query originale
        $filesErased = $filesErasedQuery->offset($pagination->offset)
            ->limit($pagination->limit)
            ->orderBy('id')
            ->all();

        $filesErased = ArrayHelper::index($filesErased, 'id');

        // 4. Restituire i dati
        return [
            'success' => true,
            'data' => ['filesErased' => $filesErased],
            'pagination' => [
                'currentPage' => (int)$page, // Assicurati che sia un intero
                'pageCount' => (int)$pagination->getPageCount(), // Restituisce il conteggio corretto
                'totalCount' => (int)$totalFiles,
                'perPage' => (int)$perPage
            ]
        ];
    }

    public function actionGetFolderErased()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $page = Yii::$app->request->post('page');
        $perPage = Yii::$app->request->post('perPage');
        $userId = Yii::$app->session->get('user_id');
        $folder_id = Yii::$app->request->post('folder_id');
        $device_id = Yii::$app->request->post('device_id');
        if (!$folder_id) {
            $root_folder = Folder::find()->where(['user_id' => $userId, 'device_id' => $device_id, 'is_root' => true])->one();

            if (!$root_folder) {
                throw new ExtendedException('3000');
            }
            $foldersQuery = Folder::find()->where(['user_id' => $userId, 'parent_id' => $root_folder->id, 'deleted' => true]);
        } else {
            $foldersQuery = Folder::find()->where(['user_id' => $userId, 'parent_id' => $folder_id, 'deleted' => true]);
        }

        $countQuery = clone $foldersQuery;
        $totalFolders = $countQuery->count();
        $pagination = new Pagination([
            'totalCount' => $totalFolders,
            'pageSize' => $perPage,
            'page' => (int)$page - 1, // Yii usa indice base zero
        ]);

        $foldersErased = $foldersQuery->offset($pagination->offset)
            ->limit($pagination->limit)
            ->orderBy('id')
            ->all();

        $foldersErased = ArrayHelper::index($foldersErased, 'id');

        // 4. Restituire i dati
        return [
            'success' => true,
            'data' => ['foldersErased' => $foldersErased],
            'pagination' => [
                'currentPage' => (int)$page, // Assicurati che sia un intero
                'pageCount' => (int)$pagination->getPageCount(), // Restituisce il conteggio corretto
                'totalCount' => (int)$totalFolders,
                'perPage' => (int)$perPage
            ]
        ];
    }


    public function actionGetFileErasedPath()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $userId = Yii::$app->session->get('user_id');
        $folder_id = Yii::$app->request->post('folder_id');
        $page = Yii::$app->request->post('page');
        $perPage = Yii::$app->request->post('perPage');
        $device_id = Yii::$app->request->post('device_id');
        if (!$folder_id) {
            $root_folder = Folder::find()->where(['user_id' => $userId, 'device_id' => $device_id, 'is_root' => true])->one();
            if (!$root_folder) {
                throw new ExtendedException('3000');
            }
            $filesQuery = File::find()->where(['user_id' => $userId, 'folder_id' => $root_folder->id, 'deleted' => true]);
        } else {
            $filesQuery = File::find()->where(['user_id' => $userId, 'folder_id' => $folder_id, 'deleted' => true]);
        }
        $countQuery = clone $filesQuery;
        $totalFiles = $countQuery->count();
        $pagination = new Pagination([
            'totalCount' => $totalFiles,
            'pageSize' => $perPage,
            'page' => (int)$page - 1, // Yii usa indice base zero
        ]);

        $filesErased = $filesQuery->offset($pagination->offset)
            ->limit($pagination->limit)
            ->orderBy('id')
            ->all();

        $filesErased = ArrayHelper::index($filesErased, 'id');

        // 4. Restituire i dati
        return [
            'success' => true,
            'data' => ['filesErased' => $filesErased],
            'pagination' => [
                'currentPage' => (int)$page, // Assicurati che sia un intero
                'pageCount' => (int)$pagination->getPageCount(), // Restituisce il conteggio corretto
                'totalCount' => (int)$totalFiles,
                'perPage' => (int)$perPage
            ]
        ];
    }


    public function actionRenameFolder()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $folderId = Yii::$app->request->post('folder_id');
        $newName = trim(Yii::$app->request->post('new_name'));
        $userId = Yii::$app->session->get('user_id');
        $device_id = Yii::$app->request->post('device_id');

        try {
            $folder = Folder::findOne($folderId);
            if (!$folder) {
                throw new ExtendedException('4001');
            }

            Validator::validateAddFolder($device_id, $newName);

            // Controlla se esiste già una cartella con lo stesso nome nello stesso percorso
            $existingFolder = Folder::findOne([
                'parent_id' => $folder->parent_id,
                'name' => $newName,
                'user_id' => $userId
            ]);

            if ($existingFolder && $existingFolder->id != $folderId) {
                throw new ExtendedException('3009');
            }

            // Aggiorna il nome della cartella
            $folder->name = $newName;
            if ($folder->save()) {
                throw new ExtendedException('3503', null, ['success' => true, 'folder' => $folder]);
            } else {
                throw new ExtendedException('0005', 'per il rinominare la cartella');
            }
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        }
    }

    public function actionTrashBreadcrumb()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $folder_id = Yii::$app->request->post('folder_id');
        $device_id = Yii::$app->request->post('device_id');
        $user_id = Yii::$app->session->get('user_id');

        $root = Folder::find()->where(['user_id' => $user_id, 'is_root' => true])->one();
        if (!$folder_id) {
            return [
                'success' => true,
                'path' => [$root]
            ];
        }

        // 1. Ottieni la cartella corrente
        $current_folder = Folder::findOne($folder_id);
        if (!$current_folder) {
            return []; // Nessuna cartella trovata
        }

        $path = [];
        // Iniziamo dal genitore della cartella corrente
        $current_parent_id = $current_folder->parent_id;

        // 2. Ciclo di risalita
        while ($current_parent_id !== null && $current_parent_id !== 0) {
            // Cerca il genitore
            $parent_folder = Folder::findOne($current_parent_id);

            if ($parent_folder) {
                // Aggiungi all'inizio dell'array (per mantenerlo ordinato dalla root)
                array_unshift($path, $parent_folder);
                // Sposta al genitore successivo
                $current_parent_id = $parent_folder->parent_id;
            } else {
                // Se non trovi il genitore (es. ID non valido), interrompi il ciclo
                break;
            }
        }

        // Aggiungi la cartella corrente alla fine del percorso
        $path[] = $current_folder;

        return [
            "success" => true,
            "path" => $path
        ];
    }


    public function actionRestoreFile()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        try {
            $transaction = Yii::$app->db->beginTransaction();
            $fileId = Yii::$app->request->post('file_id');
            $userId = Yii::$app->session->get('user_id');
            $folderToUpdate = [];

            $file = File::findOne(['id' => $fileId, 'user_id' => $userId]);
            if (!$file) throw new ExtendedException('4009');

            $file->deleted = false;
            $file->restored_at = date('Y-m-d H:i:s');

            if (!$file->save()) {
                $modelErrors = $file->getErrors();
                $errorDetail = '';
                foreach ($modelErrors as $attribute => $errors) {
                    $errorDetail .= " [{$attribute}: " . implode(', ', $errors) . ']';
                }
                throw new ExtendedException('4077', 'Dettagli' + $errorDetail);
            }
            $currentFolder = Folder::findOne($file->folder_id);

            // Continua a ciclare finché c'è una cartella E la cartella è eliminata
            while ($currentFolder && $currentFolder->deleted) {

                // Aggiungi la cartella corrente alla lista per il ripristino
                $folderToUpdate[] = $currentFolder;

                // Trova la cartella genitore
                $currentFolder = Folder::findOne($currentFolder->parent_id);

                // Se $currentFolder è NULL (raggiunta la root o genitore inesistente), il loop si ferma automaticamente.
            }
            foreach ($folderToUpdate as $folder) {
                $folder->deleted = false;
                $folder->restored_at = date('Y-m-d H:i:s');
                if (!$folder->save()) {
                    $modelErrors = $folder->getErrors();
                    $errorDetail = '';
                    foreach ($modelErrors as $attribute => $errors) {
                        $errorDetail .= " [{$attribute}: " . implode(', ', $errors) . ']';
                    }
                    throw new ExtendedException('3003', 'Dettagli' + $errorDetail);
                }
            }

            $transaction->commit();
            return ['success' => true];
        } catch (ExtendedException $e) {
            $transaction->rollBack();
            return $e->getMessageArray();
        }
    }

    public function actionRestoreFolder()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $userId = Yii::$app->session->get('user_id');
        $folderId = Yii::$app->request->post('folder_id');
        $deviceId = Yii::$app->request->post('device_id');

        if (!$folderId || !$deviceId || !$userId) {
            return ['success' => false, 'message' => 'Richiesta non valida'];
        }
        $transaction = Yii::$app->db->beginTransaction();
        try {
            //recupera la cartella
            $folder = Folder::findOne([
                'id'        => $folderId,
                'device_id' => $deviceId,
                'user_id'   => $userId
            ]);

            if (!$folder) {
                throw new ExtendedException('4000', 'nel ripristino della cartella');
            }

            //ottieni tutte le sottocartelle ricorsivamente
            $allFolderIds = Folder::getAllDescendants($folder->path);





            Folder::updateAll(
                ['deleted' => false, 'restored_at' => date('Y-m-d H:i:s')],
                ['id' => $allFolderIds]
            );

            foreach ($allFolderIds as $actualFolderId) {
                File::updateAll(
                    ['deleted' => false, 'restored_at' => date('Y-m-d H:i:s')],
                    ['folder_id' => $actualFolderId]
                );
            }
        } catch (ExtendedException $e) {
            $transaction->rollBack();
        }
        $transaction->commit();
        return [
            'success' => true
        ];
    }



    public function actionDeleteFolderPermanently()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $userId = Yii::$app->session->get('user_id');
        $folderId = Yii::$app->request->post('folder_id');
        $deviceId = Yii::$app->request->post('device_id');

        $filesToDelete = [];
        $foldersToDelete = [];
        $storageUsed = 0;
        if (!$folderId || !$deviceId || !$userId) {
            return ['success' => false, 'message' => 'Richiesta non valida'];
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $mainFolder = Folder::findOne([
                'id'        => $folderId,
                'device_id' => $deviceId,
                'user_id'   => $userId
            ]);

            if (!$mainFolder) {
                throw new ExtendedException('4000', 'Cartella non trovata o non autorizzata.');
            }



            $mainFolderFiles = File::find()->where(['folder_id' => $mainFolder->id])->all();
            $filesToDelete = array_merge($filesToDelete, $mainFolderFiles);

            $childFoldersID = Folder::getAllDescendants($mainFolder->path);
            foreach ($childFoldersID as $folder_id) {
                $folderObject = Folder::findOne($folder_id);
                array_push($foldersToDelete, $folderObject);

                $childFiles = File::find()->where(['folder_id' => $folder_id])->all();
                $filesToDelete = array_merge($filesToDelete, $childFiles);
            }



            foreach ($filesToDelete as $file) {
                try {
                    StorageController::DeleteFile($file['id']);
                } catch (ExtendedException $e) {
                    if (!$e->isSuccessful()) throw $e;
                }
                $storageUsed += $file['size'];
            }
            foreach ($foldersToDelete as $folderToDelete) {
                if (!$folderToDelete->delete()) {
                    throw new ExtendedException('3002', ' per la cartella ' . $folderToDelete->name);
                }
            }

            $transaction->commit();

            return [
                'success' => true,
                'message' => 'Cartella e contenuto eliminati permanentemente.',
                'folders' => $foldersToDelete,
                'files' => $filesToDelete,
                'storage_used' => $storageUsed
            ];
        } catch (ExtendedException $e) {
            $transaction->rollBack();
            Yii::error("Errore nell'eliminazione permanente della cartella: " . $e->getMessage());
            return $e->getMessageArray();
        }
    }

    public function actionDeletedStorage()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $user_id = Yii::$app->session->get('user_id');
        $device_id = Yii::$app->request->post('device_id');

        $files = File::find()->where(['user_id' => $user_id, 'device_id' => $device_id, 'deleted' => true])->all();
        $storageDeleted = 0;
        foreach ($files as $file) {
            $storageDeleted += $file->size;
        }

        return [
            'success' => true,
            'storage' => $storageDeleted
        ];
    }

    public function actionGetIntervalDelete()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $user_id = Yii::$app->session->get('user_id');
        $user = User::findOne($user_id);
        $intervalDelete = $user->interval_delete;

        return [
            'success' => true,
            'interval_delete' => $intervalDelete
        ];
    }
    public function actionUpdateIntervalDelete()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $user_id = Yii::$app->session->get('user_id');
        $month = Yii::$app->request->post('month');

        $user = User::findOne($user_id);
        $user->interval_delete = $month;
        if (!$user->save()) {
            throw new ExtendedException('0005');
        }
        return ['success' => true];
    }
}
