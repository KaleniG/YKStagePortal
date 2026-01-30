<?php

namespace app\components;

class BytesConverter
{
  private static $units;

  private static function loadUnits()
  {
      if (!self::$units) {
          self::$units = require __DIR__ . '/units_data.php';
          self::$units = array_keys(self::$units); //mi prendo solo le chiavi dell'array associativo B => Bytes in modo da potervi accedere nelle funzioni della classe
      }
  }

  static function fromBytes($number = 0, int $precision = 1)
  {

    self::loadUnits();

    //il numero passato deve essere intero
    if (!is_numeric($number)) {
      return false;
    }
    if($number === 0) {
      $unit = 'B';
      return number_format($number) . ' ' . $unit;
    }

    // Calcolo Logaritmico per trovare a quanto bisogna elevare 1024 per arrivare il più possibile vicino al numero inserito
    $exp = floor(log($number) / log(1024));
    $exp = $exp > ( count(self::$units) - 2)? ( count(self::$units) - 2) : $exp; // se la potenza è maggiore del numero di potenze tranne eleveto alla 0 (il primo) e elevato all 1(il secondo)

    $value = $number / 1024 ** $exp;

    return number_format($value, $precision) . ' ' . trim(self::$units[$exp]);
  }

  static function toBytes(string $number)
  {

    self::loadUnits();

    $unit = trim(substr($number, -2));
    $number =  substr($number, 0, -2);

    if (!is_numeric($number)) {
      return false;
    }

    for($exp = 0; $exp < count(self::$units); $exp++) {
      if($unit == trim(self::$units[$exp])) {
            return $number * (1024 ** $exp);
      }
    }

    return false;
  }
}
