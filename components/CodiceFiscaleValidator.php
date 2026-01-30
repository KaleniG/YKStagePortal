<?php

namespace app\components;

use yii\validators\Validator;

class CodiceFiscaleValidator extends Validator
{

  private $oddMap = [
      '0' => 1,
      '1' => 0,
      '2' => 5,
      '3' => 7,
      '4' => 9,
      '5' => 13,
      '6' => 15,
      '7' => 17,
      '8' => 19,
      '9' => 21,
      'A' => 1,
      'B' => 0,
      'C' => 5,
      'D' => 7,
      'E' => 9,
      'F' => 13,
      'G' => 15,
      'H' => 17,
      'I' => 19,
      'J' => 21,
      'K' => 2,
      'L' => 4,
      'M' => 18,
      'N' => 20,
      'O' => 11,
      'P' => 3,
      'Q' => 6,
      'R' => 8,
      'S' => 12,
      'T' => 14,
      'U' => 16,
      'V' => 10,
      'W' => 22,
      'X' => 25,
      'Y' => 24,
      'Z' => 23
    ];

    private $evenMap = [
      '0' => 0,
      '1' => 1,
      '2' => 2,
      '3' => 3,
      '4' => 4,
      '5' => 5,
      '6' => 6,
      '7' => 7,
      '8' => 8,
      '9' => 9,
      'A' => 0,
      'B' => 1,
      'C' => 2,
      'D' => 3,
      'E' => 4,
      'F' => 5,
      'G' => 6,
      'H' => 7,
      'I' => 8,
      'J' => 9,
      'K' => 10,
      'L' => 11,
      'M' => 12,
      'N' => 13,
      'O' => 14,
      'P' => 15,
      'Q' => 16,
      'R' => 17,
      'S' => 18,
      'T' => 19,
      'U' => 20,
      'V' => 21,
      'W' => 22,
      'X' => 23,
      'Y' => 24,
      'Z' => 25
    ];

    private $vowels = 'AEIOU';
    private $consonants = 'QWRTYPSDFGHJKLZXCVBNM';

  /**
   * @inheritdoc
   */
  public function validateAttribute($model, $attribute)
  {
    $value = strtoupper(trim($model->$attribute));

    if (empty($value)) {
      return; // Se il campo non è obbligatorio
    }

    if (!$this->isValidCodiceFiscale($value)) {
      $this->addError($model, $attribute, $this->message ?: 'Il Codice Fiscale non è valido.');
    }
  }

  /**
   * Controllo formale e del carattere di controllo del Codice Fiscale
   */
  private function isValidCodiceFiscale(string $cf, string $name = '', string $surname = ''): bool
  { 
    $cf = strtoupper($cf);
    $name = strtoupper($name);
    $surname = strtoupper($surname);
    // 1. Lunghezza
    if (strlen($cf) !== 16) {
      return false;
    }

    // 2. Pattern formale (struttura base del CF)
    if (!preg_match('/^[A-Z]{6}[0-9LMNPQRSTUV]{2}[A-EHLMPRST][0-9LMNPQRSTUV]{2}[A-Z][0-9LMNPQRSTUV]{3}[A-Z]$/', $cf)) {
      return false;
    }

    if($name && $surname) {
      $nameCodeGen = $this->genNamesCode(name, true);
      $surnameCodeGen = $this->genNamesCode(surname, false);

      $nameCode = $this->getNameCode(cf);
      $surnameCode = $this->getSurnameCode(cf);

      if(nameCodeGen != nameCode || surnameCodeGen != surnameCode) return false;
    }

    // 3. Calcolo del carattere di controllo
    

    

    // Stringa standard del carattere di controllo (A-Z)
    $checkChars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    $sum = 0;
    for ($i = 0; $i < 15; $i++) {
      $c = $cf[$i];
      // Posizioni dispari (1,3,5...) hanno indice $i pari (0-based)
      $sum += ($i % 2 === 0) ? $this->oddMap[$c] : $this->evenMap[$c];
    }

    $expectedCheck = $checkChars[$sum % 26];
    $actualCheck = $cf[15];

    return $expectedCheck === $actualCheck;
  }

  public function genNamesCode($name, $isName) {
    $code = '';
    $name = str_split(strtoupper($name));

    $cons = $this->getConsonants($name);

    $vow = $this->getVowels($name);

    for($i = 0;$i < count($cons);$i++ ) { //prende le prime tre consonanti
      if(count($code) >= 3) break;
      if($isName && count($cons) > 3 && $i == 1) continue; //se il nome ha quattro consonanti o più vengono prese la prima la terza e la quarta
      $code += $cons[$i];
    }
    if(count($vow) >= 3 - count($code) - 1) {
      for($i = 0; $i < 3 - (count($code) - 1); $i++) { //se non ci sono abbastanza consonanti prende le vocali rimanenti
        if(count($code) >= 3) break;
        $code += $vow[i];
      }
    }
    for($i = 0; $i < 3 - (count($code) - 1); $i++) { //se ancora non ci sono abbastanza caratteri aggiunge delle X alla fine
      if(count($code) >= 3) break;
      $code += 'X';
    }

    return $code;
  }

  public function getConsonants($text) {
    $cons = array_filter($text, fn($char) => str_contains($this->consonants, $char));
    return array_values($cons);
  }

  public function getVowels($text) {
    $vow = array_filter($text, fn($char) => str_contains($this->vowels, $char));
    return array_values($vow);
  }

  public function getSurnameCode(string $cf): string
    {
        // substr(string, start, length)
        return substr($cf, 0, 3);
    }

    /**
     * Estrae il codice del nome (i caratteri dalla 4ª alla 6ª posizione) dal CF.
     * @param string $cf - Codice Fiscale
     * @return string
     */
    public function getNameCode(string $cf): string
    {
        // substr(string, start, length)
        return substr($cf, 3, 3);
    }
}
