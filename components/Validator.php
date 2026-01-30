<?php

namespace app\components;

use yii\web\UploadedFile;

class Validator
{
  public const TYPE_NUMBER = 1;
  public const TYPE_STRING = 2;
  public const TYPE_BOOL = 3;

  public static function CheckRegisterFilesRequest($folder_id, $files, $attempts, bool $returns = false)
  {
    if (
      is_null($folder_id) ||
      !is_numeric($folder_id) ||
      empty($files) ||
      !is_array($files) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4077, null, ["type" => "logic"]);
    }

    foreach ($files as $file) {
      if (
        empty($file["name"]) ||
        !is_string($file["name"]) ||
        empty($file["size"]) ||
        !is_numeric($file["size"]) ||
        empty($file["parts"]) ||
        !is_numeric($file["parts"]) ||
        empty($file["modified_at"]) ||
        !is_numeric($file["modified_at"]) // This is NOT a date string, not ISO, not human-readable — just a number
      ) {
        if ($returns) return false;
        throw new ExtendedException(4078, null, ["type" => "logic"]);
      }
    }

    if ($returns) return true;
  }

  public static function CheckUploadChunkRequest($version_id, $part, $chunk, $attempts, bool $returns = false)
  {
    if (
      is_null($version_id) ||
      !is_numeric($version_id) ||
      is_null($part) ||
      !is_numeric($part) ||
      is_null($chunk) ||
      !($chunk instanceof UploadedFile) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4053, null, ["type" => "logic"]);
    }

    if ($returns) return true;
  }

  public static function CheckUploadFileRequest($file, $version_id, $attempts, bool $returns = false)
  {
    if (
      is_null($file) ||
      !($file instanceof UploadedFile) ||
      is_null($version_id) ||
      !is_numeric($version_id) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4115, null, ["type" => "logic"]);
    }
  }

  public static function CheckValidateUploadsRequest($files, $attempts, bool $returns = false)
  {
    if (
      empty($files) ||
      !is_array($files) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4087, null, ["type" => "logic"]);
    }

    foreach ($files as $file) {
      if (
        is_null($file["version_id"]) ||
        !is_numeric($file["version_id"])
      ) {
        if ($returns) return false;
        throw new ExtendedException(4088, null, ["type" => "logic"]);
      }
    }

    if ($returns) return true;
  }

  public static function CheckRevertFileUploadsRequest($version_ids, $attempts, bool $returns = false)
  {
    if (
      empty($version_ids) ||
      !is_array($version_ids) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4092, null, ["type" => "logic"]);
    }

    foreach ($version_ids as $version_id) {
      if (
        is_null($version_id) ||
        !is_numeric($version_id)
      ) {
        if ($returns) return false;
        throw new ExtendedException(4093, null, ["type" => "logic"]);
      }
    }

    if ($returns) return true;
  }

  public static function CheckRenameFileRequest($file_id, $name, $attempts, bool $returns = false)
  {
    if (
      is_null($file_id) ||
      !is_numeric($file_id) ||
      empty($name) ||
      !is_string($name) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4114, null, ["type" => "logic"]);
    }

    // Forbidden characters for Windows/Linux/macOS
    if (preg_match('/[\\\\\/:\*\?"<>\|]/', $name) || preg_match('/[\x00-\x1F\x7F]/u', $name)) {
      if ($returns) return false;
      throw new ExtendedException(4122, null, ["type" => "logic"]);
    }

    // Windows: cannot end with dot or space
    if (preg_match('/[\. ]$/', $name)) {
      if ($returns) return false;
      throw new ExtendedException(4123, null, ["type" => "logic"]);
    }

    if ($returns) return true;
  }

  public static function CheckMoveFilesRequest($file_ids, $folder_id, $attempts, bool $returns = false)
  {
    if (
      empty($file_ids) ||
      !is_array($file_ids) ||
      is_null($folder_id) ||
      !is_numeric($folder_id) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4096, null, ["type" => "logic"]);
    }

    foreach ($file_ids as $file_id) {
      if (
        is_null($file_id) ||
        !is_numeric($file_id)
      ) {
        if ($returns) return false;
        throw new ExtendedException(4097, null, ["type" => "logic"]);
      }
    }

    if ($returns) return true;
  }

  public static function CheckCopyFilesRequest($file_ids, $folder_id, $attempts, bool $returns = false)
  {
    if (
      empty($file_ids) ||
      !is_array($file_ids) ||
      is_null($folder_id) ||
      !is_numeric($folder_id) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4100, null, ["type" => "logic"]);
    }

    foreach ($file_ids as $file_id) {
      if (
        is_null($file_id) ||
        !is_numeric($file_id)
      ) {
        if ($returns) return false;
        throw new ExtendedException(4101, null, ["type" => "logic"]);
      }
    }

    if ($returns) return true;
  }

  public static function CheckDeleteFilesRequest($file_ids, $attempts, bool $returns = false)
  {
    if (
      empty($file_ids) ||
      !is_array($file_ids) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4104, null, ["type" => "logic"]);
    }

    foreach ($file_ids as $file_id) {
      if (
        is_null($file_id) ||
        !is_numeric($file_id)
      ) {
        if ($returns) return false;
        throw new ExtendedException(4105, null, ["type" => "logic"]);
      }
    }

    if ($returns) return true;
  }

  public static function CheckDeleteVersionsRequest($version_ids, $attempts, bool $returns = false)
  {
    if (
      empty($version_ids) ||
      !is_array($version_ids) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4108, null, ["type" => "logic"]);
    }

    foreach ($version_ids as $version_id) {
      if (
        is_null($version_id) ||
        !is_numeric($version_id)
      ) {
        if ($returns) return false;
        throw new ExtendedException(4109, null, ["type" => "logic"]);
      }
    }

    if ($returns) return true;
  }

  public static function CheckGetFileInfoRequest($file_id, $version_id, $attempts, bool $returns = false)
  {
    if (
      is_null($file_id) ||
      !is_numeric($file_id) ||
      (!is_null($version_id) && !is_numeric($version_id)) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4112, null, ["type" => "logic"]);
    }

    if ($returns) return true;
  }

  public static function CheckDownloadChunkRequest($file_id, $version_id, $part, $attempts, bool $returns = false)
  {
    if (
      is_null($file_id) ||
      !is_numeric($file_id) ||
      (!is_null($version_id) && !is_numeric($version_id)) ||
      is_null($part) ||
      !is_numeric($part) ||
      is_null($attempts) ||
      !is_numeric($attempts)
    ) {
      if ($returns) return false;
      throw new ExtendedException(4113, null, ["type" => "logic"]);
    }

    if ($returns) return true;
  }

  public static function validateStorageUsed($attribute, $model)
  {
    if ($model->$attribute < 0) {
      throw new ExtendedException('0014');
    }
  }

  public static function validateFirstLogin($formData = null, $user = null)
  {
    if ($formData) {
      if (!isset($formData['SSID']) || !isset($formData['pin'])) {
        throw new ExtendedException('0002', ' nel primo login', $formData);
      }
    }
    if ($user) {
      if (!empty($user->username) && !(empty($user->password))) {
        throw new ExtendedException('1002');
      }
    }
  }

  public static function cleanUtf8String($str)
  {
    // 1. Rimuove le emoji e altri simboli complessi (Unicode range)
    $str = preg_replace('/[^\x{0009}\x{000a}\x{000d}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $str);

    // 2. Rimuove i caratteri di controllo non stampabili
    $str = preg_replace('/[\x00-\x1F\x7F]/', '', $str);

    // 3. (Opzionale, ma consigliato) Normalizza la stringa
    if (function_exists('normalizer_normalize')) {
      $str = normalizer_normalize($str);
    }

    return $str;
  }

  public static function validatePassword($password, $newpsw)
  {
    if ($password !== $newpsw) {
      throw new ExtendedException('1201');
    }
    if (strlen($password) < 8 || strlen($password) > 20) {
      throw new ExtendedException('1202');
    }
  }
  public static function validateAddUser($params)
  {
    $Name = $params['name'];

    $Surname = $params['surname'];

    $Ssid = $params['ssid'];

    $Email = $params['email'];
    $Group_id = is_numeric($params['group_id']) ? $params['group_id'] : intval($params['group_id']);

    $storage_size = is_numeric($params['storage_size']) ? $params['storage_size'] : intval($params['storage_size']);
    $Unit = $params['unit'];
    self::validateStorage($storage_size, $Unit);

    $Storage_tot = BytesConverter::toBytes($storage_size . $Unit);

    $Role = $params['role'];
    self::validateName($Name);
    self::validateSurname($Surname);
    self::validateType($Ssid, self::TYPE_STRING, 'Codice fiscale');
    self::validateType($Email, self::TYPE_STRING, 'Email');
    self::validateType($Group_id, self::TYPE_NUMBER, 'Id gruppo');
    self::validateType($Storage_tot, self::TYPE_NUMBER, 'Quota totale');
    self::validateType($Role, self::TYPE_STRING, 'Ruolo');

    self::validateLength($Ssid, 16, 'Codice fiscale');
    self::validateLength($Email, 30, 'Email');
    self::validateLength($Group_id, 20, 'Id gruppo');
    self::validateLength($Storage_tot, 16, 'Quota totale');
    self::validateLength($Role, 5, 'Ruolo');
  }

  public static function validateAddGroup($params) {}

  public static function validateAddAgency($params)
  {
    $name = $params['name'];

    $ssid = strtoupper($params['ssid']);

    $iva = strtoupper($params['iva']);

    $nation = $params['nation'];

    $city = $params['city'];

    $postal = $params['postal'];

    $street_name = $params['street_name'];

    $street_number = $params['street_number'];

    $description = $params['description'];

    $storage_size = $params['storage_size'];
    $storage_unit = $params['unit'];
    self::validateStorage($storage_size, $storage_unit);

    $storage_tot = BytesConverter::toBytes($params['storage_size'] . $storage_unit);

    self::validateName($name);
    self::validateType($ssid, self::TYPE_STRING, 'Codice Fiscale');
    self::validateType($iva, self::TYPE_STRING, 'IVA');
    self::validateType($nation, self::TYPE_STRING, 'Stato');
    self::validateType($city, self::TYPE_STRING, 'Città');
    self::validateType($postal, self::TYPE_STRING, 'CAP');
    self::validateType($street_name, self::TYPE_STRING, 'Via');
    self::validateType($street_number, self::TYPE_STRING, 'Numero Civico');
    self::validateType($description, self::TYPE_STRING, 'Descrizione');
    self::validateType($storage_tot, self::TYPE_NUMBER, 'Quota totale');


    self::validateLength($ssid, 11, 'Codice Fiscale');
    self::validateLength($iva, 11, 'IVA');
    self::validateLength($nation, 255, 'Stato');
    self::validateLength($city, 255, 'città');
    self::validateLength($postal, 6, 'CAP');
    self::validateLength($street_name, 255, 'Via');
    self::validateLength($street_number, 255, 'Numero Civico');
    self::validateLength($description, 300, 'Descrizione');
    self::validateLength($storage_tot, 16, 'Quota totale');
  }

  public static function validateAddFolder($device_id, $name)
  {
    if (!$device_id) {
      throw new ExtendedException('0002', ': device_id');
    }
    if ($name === '') {
      throw new ExtendedException('0002', ': il nome della folder non può essere vuoto');
    }
    self::validateLength($name, 30, 'Nome Cartella');
  }

  public static function validateMoveFolder($originFolder, $toFolder)
  {
    if (!$originFolder || !$toFolder) {
      throw new ExtendedException('0002', ' nello spostamento di una cartella');
    }
    if ($originFolder->id === $toFolder->id) {
      throw new ExtendedException('3005');
    }
    if($originFolder->parent_id === $toFolder->id){
      throw new ExtendedException('3007');
    }
    if($originFolder->id === $toFolder->parent_id){
      throw new ExtendedException('3006');
    }
  }

  public static function validateId($id) {}

  public static function validateName($name)
  {
    self::validateType($name, self::TYPE_STRING, 'Nome');
    self::validateLength($name, 255, 'Nome');
  }

  public static function validateSurname($surname)
  {
    self::validateType($surname, self::TYPE_STRING, 'Cognome');
    self::validateLength($surname, 255, 'Cognome');
  }

  public static function validateStorage($storage, $unit)
  {
    self::validateType($storage, self::TYPE_NUMBER, 'Quota Inserita');
    self::validateLength($storage, 3, 'Quota Inserita');

    self::validateType($unit, self::TYPE_STRING, 'Unità quota');
    self::validateLength($unit, 2, 'Unità quota');
  }

  public static function validateLength($attribute, $maxLength, $attributeName)
  {
    if (strlen($attribute) > $maxLength) {
      throw new ExtendedException('0009', " del(la){$attributeName} (max {$maxLength})", ['length' => strlen($attribute)]);
    }
  }

  public static function validateType($attribute, $type, $attributeName)
  {

    switch ($type) {
      case 1:
        if (!is_numeric($attribute)) {
          throw new ExtendedException('0012');
        }
        break;
      case 2:
        if (!is_string($attribute)) {
          throw new ExtendedException('0012');
        }
        break;
      case 3:
        if (!is_bool($attribute)) {
          throw new ExtendedException('0012');
        }
        break;
    }
  }
}
