<?php

namespace app\models;

use yii\db\ActiveRecord;

class FileType extends ActiveRecord
{
  public static function tableName()
  {
    return "file_types";
  }
}
