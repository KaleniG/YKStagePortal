<?php

namespace app\models;

use yii\db\ActiveRecord;

class Token extends ActiveRecord
{
  public static function tableName()
  {
    return 'tokens';
  }

  public function getUser()
  {
    return User::find()->where(['id' => $this->user_id])->one();
  }
}
