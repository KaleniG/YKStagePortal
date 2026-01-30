<?php

namespace app\models;

use Symfony\Component\VarDumper\Cloner\Data;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string $description
 * @property boolean $is_main
 * @property boolean $enabled
 * @property int $storage_size
 * @property int $storage_used
 * @property int $storage_labeled
 * @property Data $created_at
 * @property Data $disabled_ad
 * @property int $parent_id
 * @property int $agency_id
 */
class Group extends ActiveRecord
{
  public static function tableName()
  {
    return 'groups';
  }

  public function getParent()
  {
    return Group::find()->where(['id' => $this->parent_id])->one();
  }

  public function getAgency()
  {
    return Agency::find()->where(['id' => $this->agency_id])->one();
  }

  public function rules() {
    return [
      [['name'], 'unique', 'targetAttribute' => ['name', 'parent_id', 'agency_id'], 'message' => 'Il nome inserito per il gruppo è già presente all\'interno del gruppo in cui si è '],
    ];
  }
}
