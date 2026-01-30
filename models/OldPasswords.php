<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id,
 * @property string $password,
 * @property int $user_id
 */
class OldPasswords extends ActiveRecord
{
  public static function tableName()
  {
    return 'old_passwords';
  }

  public function getUser()
  {
    return User::find()->where(['id' => $this->user_id])->one();
  }
}
