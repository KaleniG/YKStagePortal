<?php

namespace app\models;

use yii\db\ActiveRecord;

class Chunk extends ActiveRecord
{
  public static function tableName()
  {
    return 'chunks';
  }

  public function rules()
  {
    return [
      [['hash'], 'required'],
      [['hash'], 'string', 'max' => 128],
      [['hash'], 'unique'],
      [['size'], 'integer'],
      [['size'], 'integer', 'min' => 1, 'message' => 'Chunk size must be greater than 0.']
    ];
  }

  public function getLinks()
  {
    return Link::find()->where(['chunk_id' => $this->id])->all();
  }

  public function getLinkCount()
  {
    return Link::find()->where(["chunk_id" => $this->id])->count();
  }
}
