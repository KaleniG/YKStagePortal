<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\models\Device;
use app\components\Errors;
use app\components\ExtendedException;
use app\models\User;
use app\components\SessionUtilities;
use app\models\File;
use app\models\Folder;
use Exception;

class FileController extends Controller
{
  public function actionIndex()
  {
    $userId = Yii::$app->session->get('user_id');
    //recupera l'id dell'utente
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

    $data = [];



    //se l'utente arriva subito dopo la registrazione:
    if (Yii::$app->request->get('new') === '1') {
      $data = Device::createDefaultDeviceForUser($userId);
      if ($data['success'] === true) {
        return $this->redirect(['file/index']);
      } else {
        dd('Errore nella creazione del device');
      }
    }

    $devices = Device::getDevicesByUser($userId);
    //recupera i device dell'utente per passarli alla view

    return $this->render('index', [
      'devices' => $devices,
    ]);
  }



  public function actionCreateDevice()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    $userId = Yii::$app->session->get('user_id');
    if (!$userId) {
      return [
        'success' => false,
        'message' =>  Errors::getErrors(1001),
      ];
    }

    $name = Yii::$app->request->post('name');
    $description = Yii::$app->request->post('description');

    $name = trim($name);

    //controllo che il nome del device non sia vuoto:
    if (empty($name)) {
      throw new ExtendedException('0002');
    }

    $device = Device::createCustomDevice($userId, $name, $description);

    if ($device) {
      //restituisco un json al frontend per creare la riga della tab:
      return [
        'success' => true,
        'device' => [
          'id' => $device->id,
          'name' => $device->name,
          'description' => $device->description,
        ],
      ];
    }

    return [
      'success' => false,
      'message' =>  Errors::getErrors(5),

    ];
  }

  public function actionDeleteDevice()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;
    $userId = Yii::$app->session->get('user_id');
    $transaction = Yii::$app->db->beginTransaction();
    try {
      $foldersToDelete = [];
      $allFiles = [];
      $device_id = Yii::$app->request->post('device_id');
      $device = Device::findOne($device_id);
      if (!$device) {
      }
      $folders = Folder::find()->where(['device_id' => $device_id])->all();

      foreach ($folders as $folder) {
        $files = File::find()->where(['folder_id' => $folder->id])->all();
        foreach ($files as $file) {
          $allFiles[] = $file;
        }
      }

      $mainFolder = Folder::find()->where(['is_root'=>true, 'device_id'=>$device_id])->one();

      foreach ($allFiles as $file) {
        try {
          StorageController::DeleteFile($file->id);
        } catch (ExtendedException $e) {
        }
      }
      $childFoldersID = Folder::getAllDescendants($mainFolder->path);
      foreach ($childFoldersID as $folder_id) {
        $folderObject = Folder::findOne($folder_id);
        array_push($foldersToDelete, $folderObject);

      }
      foreach($foldersToDelete as $folder){
        $folder->delete();
      }

      $mainFolder->delete();

      $device->delete();


      $transaction->commit();
      throw new ExtendedException('2500', null, ['success' => true]);
    } catch (ExtendedException $e) {
      if (!$e->isSuccessful()) {
        $transaction->rollBack();
      }
      return $e->getMessageArray();
    } catch (Exception $e) {
      $transaction->rollBack();
      return $e->getMessage();
    }
  }

  public function actionDisableDevice()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;
    $device_id = Yii::$app->request->post('device_id');
    $transaction = Yii::$app->db->beginTransaction();
    try {
      $transaction->commit();
      $device = Device::findOne($device_id);
      $device->enabled = false;
      $device->disabled_at = date('Y-m-d H:i:s');
      if (!$device->save()) {
        throw new ExtendedException('2000');
      }
      return ['success' => true];
    } catch (ExtendedException $e) {
      $transaction->rollBack();
      return $e->getMessageArray();
    }
  }

  public function actionEnableDevice()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;
    $device_id = Yii::$app->request->post('device_id');
    $transaction = Yii::$app->db->beginTransaction();
    try {
      $transaction->commit();
      $device = Device::findOne($device_id);
      $device->enabled = true;
      if (!$device->save()) {
        throw new ExtendedException('2000');
      }
    } catch (ExtendedException $e) {
      $transaction->rollBack();
      return $e->getMessageArray();
    }
    return ['success' => true];
  }
  //MEGLIO CREARE UN ALTRO CONTROLLER PER QUESTE AZIONI (FileController e Rinominare l'attuale 
  // FIleController in DeviceController )
}
