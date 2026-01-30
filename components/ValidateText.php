<?php

namespace app\components;

class ValidateText
{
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
}
