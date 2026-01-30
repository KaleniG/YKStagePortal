<?php

namespace app\models;

use yii\db\ActiveRecord;

class Nation extends ActiveRecord {
  public static function tableName()
  {
    return 'nations';
  }
}
