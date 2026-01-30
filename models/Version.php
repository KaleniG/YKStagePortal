<?php

namespace app\models;

use app\components\ExtendedException;
use yii\db\ActiveRecord;

class Version extends ActiveRecord
{
  public static function tableName()
  {
    return 'versions';
  }

  public function rules()
  {
    return [
      [['size', 'parts', 'file_id'], 'required'],
      [['size', 'parts', 'file_id'], 'integer'],
      [['registered_at'], 'safe']
    ];
  }

  public function getFile()
  {
    return File::find()->where(['id' => $this->file_id])->one();
  }

  public function getLinks()
  {
    return Link::find()->where(['version_id' => $this->id])->orderBy(['part' => SORT_ASC])->all();
  }

  public function getChunks()
  {
    $links = $this->getLinks();
    $chunks = [];
    foreach ($links as $link) {
      $chunk = $link->chunk;
      if (!$chunk) {
        throw new ExtendedException(4044);
      }
      $chunks[] = $chunk;
    }
    return $chunks;
  }
}
