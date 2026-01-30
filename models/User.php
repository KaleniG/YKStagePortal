<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use app\components\CodiceFiscaleValidator;
use app\components\Validator;

/**
 * Questo è il model di Active Record per la tabella "users".
 *
 * @property int $id
 * @property string $name
 * @property string $surname
 * @property string $ssid
 * @property string $birth_date
 * @property string $birth_city
 * @property string $birth_nation
 * @property string $stay_street_name
 * @property string $stay_street_number
 * @property string $stay_city
 * @property string $stay_postal
 * @property string $stay_nation
 * @property string $username
 * @property string $email
 * @property string $phone
 * @property string $password
 * @property string $pin
 * @property string $role
 * @property bool $enabled
 * @property int $storage_used
 * @property int $storage_size
 * @property string $created_at
 * @property string $disabled_at
 * @property int $group_id
 * @property bool $storage_dynamic
 * @property int $interval_delete
 */
class User extends ActiveRecord
{
  public static function tableName()
  {
    return 'users';
  }

  public function rules()
  {
    // Regole di validazione basate sullo schema mostrato nell'immagine
    return [
      [['name', 'surname', 'ssid', 'email', 'role', 'pin'], 'required'],
      [['id', 'storage_used', 'storage_size', 'group_id', 'agency_id'], 'integer'],
      [['name', 'surname', 'birth_city', 'birth_nation', 'stay_street_name', 'stay_street_number', 'stay_city', 'stay_postal', 'stay_nation', 'username', 'email', 'phone', 'password', 'birth_date', 'created_at', 'disabled_at'], 'safe'],
      [['enabled'], 'boolean'],
      [['ssid'], 'unique', 'message' => 'Codice fiscale già presente'],
      [['email'], 'unique', 'message' => 'Email già presente '],
      //controlloi caratteri per username e password
      [['username', 'password'], 'filter', 'filter' => 'trim'],
      [['username', 'password'], 'filter', 'filter' => function ($value) {
        // Rimuove caratteri non validi UTF-8/emoji (semplice versione)
        return preg_replace('/[^\x{0009}\x{000a}\x{000d}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);
      }],
      ['username', 'match', 'pattern' => '/^[a-zA-Z0-9]+$/', 'message' => 'L\'Username può contenere solo lettere e numeri.'],

      // Lunghezze massime definite nell'immagine
      [['ssid'], 'string', 'max' => 16],
      [['pin'], 'string', 'max' => 6],
      // 1. FILTRO: Corregge il valore di storage_used a 0 se negativo (modifica il dato prima del salvataggio).
      // Questa è la parte che esegue il "cambio dello storage_used" come richiesto.
      ['storage_used', 'filter', 'filter' => function ($value) {
        return ($value < 0) ? 0 : $value;
      }, 'skipOnEmpty' => false],

      // 2. VALIDAZIONE: Segnala l'errore se il valore era negativo, utilizzando il validatore esterno.
      [['storage_used'], function ($attribute) {
        // Richiama il validatore esterno per aggiungere un errore, se necessario.
        Validator::validateStorageUsed($attribute, $this);
      }],

      // Validatore personalizzato per il Codice Fiscale (SSID)
      ['ssid', CodiceFiscaleValidator::class, 'message' => 'Il Codice Fiscale non è valido.'],
      // Esempio di vincoli mancanti (es. Unique, che è sempre raccomandato per username/email)
      // ['username', 'unique'],
      // ['email', 'email'],
      // ['email', 'unique'],
    ];
  }

  public function getGroup()
  {
    return Group::find()->where(['id' => $this->group_id])->one();
  }

  public function getAgency()
  {
    return Agency::find()->where(['id' => $this->agency_id])->one();
  }

  public function attributeLabels()
  {
    return [
      'id' => 'ID',
      'name' => 'Nome',
      'surname' => 'Cognome',
      'ssid' => 'SSID',
      'birth_date' => 'Data di Nascita',
      'birth_city' => 'Città di Nascita',
      'birth_nation' => 'Nazione di Nascita',
      'enabled' => 'Abilitato',
      'created_at' => 'Creato Il',
    ];
  }
}
