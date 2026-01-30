<?php

namespace app\models;

use app\components\ExtendedException;
use DateTime;
use GetErrors;
use yii\db\ActiveRecord;

/**
 * Summary of Folder
 * @property int $id
 * @property string $name
 * @property string $path
 * @property boolean $is_root
 * @property boolean $deleted
 * @property DateTime $created_at
 * @property DateTime $deleted_at
 * @property DateTime $restored_at
 * @property int $parent_id
 * @property int $device_id
 * @property int $user_id
 */
class Folder extends ActiveRecord
{

  public static function tableName()
  {
    return 'folders';
  }

  public function rules()
  {
    return [
      // name è obbligatorio e deve essere una stringa tra 1 e 100 caratteri
      ['name', 'required'],
      ['name', 'string', 'min' => 1, 'max' => 100],

      // device_id, user_id e parent_id devono essere numerici e presenti
      [['device_id', 'user_id', 'parent_id'], 'required'],
      [['device_id', 'user_id', 'parent_id'], 'integer'],

      // campi booleani
      [['is_root', 'deleted'], 'boolean'],

      // campi opzionali
      [['created_at', 'deleted_at'], 'safe'],
    ];
  }

  public function getParent()
  {
    return Folder::find()->where(['id' => $this->parent_id])->one();
  }

  public function getDevice()
  {
    return Device::find()->where(['id' => $this->device_id])->one();
  }

  public function getUser()
  {
    return User::find()->where(['id' => $this->user_id])->one();
  }

  public static function createRootFolder($deviceId, $userId)
  {
    $folder = new self([
      'name'       => 'root_' . $deviceId, //nome univoco
      'is_root'    => true,
      'deleted'    => false,
      'device_id'  => $deviceId,
      'user_id'    => $userId,
      'parent_id'  => 0, //coerente col vincolo NOT NULL
    ]);

    if(!$folder->save()) throw new ExtendedException('3004');
    $folder->path = '0/'.$folder->id;
    if(!$folder->save()) throw new ExtendedException('3004');
    
  }

  //Recupera tutte le cartelle figlie di un determinato parent_id (oppure della root se non specificato)
  public static function getFoldersByDevice($deviceId, $parentId = 0)
  {
    //se non è passato un parentId allora prendi la root di quel device
    if ($parentId === 0) {
      $root = self::findOne(['device_id' => $deviceId, 'is_root' => true]);
      if (!$root) return [];
      $parentId = $root->id;
    }

    //seleziona tutte tutte le figlie dirette di quella root 
    return self::find()
      ->where([
        'device_id' => $deviceId,
        'parent_id' => $parentId,
      ])
      ->orderBy(['name' => SORT_ASC])
      ->asArray()
      ->all();
  }

  // Crea una nuova cartella o sottocartella
  public static function create($deviceId, $parentId, $name, $userId)
  {

    $folderParent = Folder::findOne($parentId);
    if(!$folderParent){
      throw new ExtendedException('');
    }

    $folder = new self([
      'name' => $name,
      'device_id' => $deviceId,
      'user_id' => $userId,
      'parent_id' => $parentId,
    ]);

    if (!$folder->save()) {
      $errorDetail = GetErrors::GetClearErrors($folder);
      throw new ExtendedException('3001', $errorDetail);
    }
    $folder->path = $folderParent->path.'/'.$folder->id;
    if(!$folder->save()){
      $errorDetail = GetErrors::GetClearErrors($folder);
      throw new ExtendedException('3001', $errorDetail);
    }
    return $folder;
  }

  public static function getAllDescendants($path, $deleted = false )
  {
    $path = trim($path);
    $children = self::find()
      ->select(['id'])
      ->where(['like', 'path', $path.'%', false])
      ->orderBy('LENGTH(path) DESC')
      ->column();

    $ids = [];
    foreach ($children as $id) {
      $ids[] = $id;
    }

    return $ids;
  }

  public static function getTrashedChildren($folderId, $deviceId, $userId)
  {
    return Folder::find()->where(['parent_id' => $folderId, 'device_id' => $deviceId, 'user_id'   => $userId, 'deleted'   => true])->orderBy(['name' => SORT_ASC])->all();
  }


}
