<?php

namespace app\models;

use yii\db\ActiveRecord;

class Municipality extends ActiveRecord {
  public static function tableName()
  {
    return 'municipalities';
  }
}
