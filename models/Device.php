<?php

namespace app\models;

use DateTime;
use Yii;
use yii\db\ActiveRecord;

/**
 * Summary of Device
 * @property string $name
 * @property string $description
 * @property bool $deleted,
 * @property DateTime $created_at
 * @property DateTime $deleted_at
 * @property DateTime $restored_at
 * @property bool $enabled
 * @property DateTime $disabled_at
 * @property int $user_id
 */
class Device extends ActiveRecord
{
  public static function tableName()
  {
    return 'devices';
  }

  public function rules()
  {
    return [
      //obbligatori:
      [['name', 'user_id'], 'required'],

      //tipi:
      [['user_id'], 'integer'],

      ['deleted', 'boolean'],
      ['deleted', 'default', 'value' => false],

      //testo:
      ['name', 'string', 'max' => 100],
      ['description', 'string'],
      [['name', 'description'], 'filter', 'filter' => 'trim'],

      //timestamp gestiti dal DB o dal codice:
      [['created_at', 'deleted_at'], 'safe'],

      //FK verso users(id):
      [
        ['user_id'],
        'exist',
        'skipOnError' => true,
        'targetClass' => User::class,
        'targetAttribute' => ['user_id' => 'id']
      ],
    ];
  }

  public function getUser()
  {
    return User::find()->where(['id' => $this->user_id])->one();
  }

  public static function getDevicesByUser($userId)
  {
    return Device::find()->where(['user_id' => $userId])->all();
  }

  public static function createDefaultDeviceForUser($userId)
  {
    $device = new self();
    $device->name = 'Device Predefinito';
    $device->description = 'Creato automaticamente al momento della registrazione';
    $device->user_id = $userId;
    if ($device->save()) {
      //crea la cartella root associata
      Folder::createRootFolder($device->id, $device->user_id);

      return [
        'success' => true,
        'device' => $device
      ];
    }

    return [
      'success' => false
    ];
  }

  public static function createCustomDevice($userId, $name, $description = null)
  {
    $device = new self();
    $device->name = $name;
    $device->description = $description;
    $device->user_id = $userId;

    if ($device->save()) {
      //crea automaticamente la cartella root per questo device
      Folder::createRootFolder($device->id, $device->user_id);
      return $device;
    }

    Yii::error("Errore creazione device: " . json_encode($device->errors), __METHOD__);
    return null;
  }
}
