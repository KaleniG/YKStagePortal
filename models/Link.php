<?php

namespace app\models;

use yii\db\ActiveRecord;

class Link extends ActiveRecord
{
  public static function tableName()
  {
    return 'links';
  }

  public function rules()
  {
    return [
      [['part', 'chunk_id', 'file_id', 'folder_id', 'device_id', 'user_id'], 'integer'],
      [['part'], 'integer', 'min' => 0, 'message' => 'Part count must be greater or equal to 0.'],
      [['chunk_id', 'file_id', 'folder_id', 'device_id', 'user_id'], 'required']
    ];
  }

  public function getChunk()
  {
    return Chunk::find()->where(['id' => $this->chunk_id])->one();
  }

  public function getVersion()
  {
    return Version::find()->where(['id' => $this->version_id])->one();
  }

  public function getFile()
  {
    return File::find()->where(['id' => $this->file_id])->one();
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
}
