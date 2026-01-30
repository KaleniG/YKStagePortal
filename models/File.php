<?php

namespace app\models;

use yii\db\ActiveRecord;

class File extends ActiveRecord
{
  public static function tableName()
  {
    return "files";
  }

  public function rules()
  {
    return [
      [['name'], 'required'],
      [['name'], 'string'],
      [['size', 'parts', 'type_id', 'folder_id', 'device_id', 'user_id'], 'integer'],
      [['deleted', 'is_bigdata', 'is_image'], 'boolean'],
      [['deleted', 'is_bigdata', 'is_image'], 'default', 'value' => false],
      [['uploaded_at', 'created_at', 'modified_at', 'deleted_at'], 'safe'],
      [['folder_id', 'device_id', 'user_id'], 'required'],
      [
        ['name'],
        'unique',
        'targetAttribute' => ['name', 'folder_id'],
        'filter' => ['deleted' => false],
        'message' => 'A file with this name already exists in this folder.'
      ],
    ];
  }

  public function getVersions()
  {
    return Version::find()->where(['file_id' => $this->id])->orderBy(['id' => SORT_DESC])->all();
  }

  public function getCurrentVersion()
  {
    return Version::find()->where(['file_id' => $this->id])->orderBy(['id' => SORT_DESC])->one();
  }

  public function getLinks()
  {
    return Link::find()->where(['file_id' => $this->id])->orderBy(['part' => SORT_ASC])->all();
  }

  public function getFolder()
  {
    return Folder::find()->where(['id' => $this->folder_id])->one();
  }

  public function getDevice()
  {
    return Device::find()->where(['id' => $this->device_id])->one();
  }

  public function getUser()
  {
    return User::find()->where(['id' => $this->user_id])->one();
  }

  public function getType()
  {
    return FileType::find()->where(['id' => $this->type_id])->one();
  }

  public function getVersionsSize()
  {
    return Version::find()->where(['file_id' => $this->id])->orderBy(['id' => SORT_DESC])->sum('size') - $this->size;
  }

  public static function getFilesByFolder($folderId, $deviceId, $userId)
  {
    return File::find()->where(['folder_id' => $folderId, 'device_id' => $deviceId, 'user_id' => $userId])->orderBy(['name' => SORT_ASC])->all();
  }

  public static function getTrashedFiles($deviceId, $userId)
  {
    return File::find()->where(['device_id' => $deviceId, 'user_id' => $userId, 'deleted' => true])->orderBy(['deleted_at' => SORT_DESC])->all();
  }

  public static function getTrashedFilesByFolder($folderId, $deviceId, $userId)
  {
    return File::find()->select(['id', 'name', 'size', 'deleted_at'])->where(['folder_id' => $folderId, 'device_id' => $deviceId, 'user_id'   => $userId, 'deleted' => true])->orderBy(['name' => SORT_ASC])->all();
  }

  public static function getTrashedFilesRoot($deviceId, $userId)
  {
    $root = Folder::findOne(['device_id' => $deviceId, 'is_root' => true]);
    if (!$root) return [];

    return File::getTrashedFilesByFolder($root->id, $deviceId, $userId);
  }
}
