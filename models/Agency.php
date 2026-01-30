<?php

namespace app\models;

use yii\db\ActiveRecord;

class Agency extends ActiveRecord
{
  public static function tableName()
  {
    return 'agencies';
  }

  public function rules()
  {
    return [
      // 'integer' verifica che il valore sia un numero intero (senza decimali o caratteri speciali)
      [['storage_size'], 'integer', 'message' => 'Il campo quota di archiviazione deve contenere solo numeri interi.'],
      [['name'], 'unique', 'message' => 'Il nome inserito è già utilizzato'],
      [['ssid'], 'unique', 'message' => 'Il codice fiscale inserito è già utilizzato'],
      [['iva'], 'unique', 'message' => 'L\'IVA inserita è già utilizzata'],
    ];
  }
}
