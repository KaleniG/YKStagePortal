<?php

// Il namespace deve riflettere la posizione del file (app/components)
namespace app\components;

use yii\base\Component;

class IdProtector extends Component
{
  // Variabili fisse per la sicurezza (leggi e modifica per la tua app)
  const KEY = 0x5A4C3B2B;
  const NUM_ROUNDS = 8;
  const OFFSET_SEGRETO = 987654321012345; // Molto grande
  const FATTORE_SCALA = 10000;

  protected static function feistel_f(int $right, int $key): int
  {
    return (($right >> 16) ^ ($right * $key)) & 0xFFFFFFFF;
  }

  // Funzione OPF semplificata (Order-Preserving Function)
  public static function encrypt(int $id): int
  {
    // Genera un "Rumore" imprevedibile ma Deterministo usando una Feistel
    $noise_seed = $id % 65536;

    // Cifra il seed per ottenere un rumore imprevedibile
    $impredictability_noise = (self::feistel_encrypt($noise_seed) % self::FATTORE_SCALA);

    // Applica la formula OPF
    return ($id * self::FATTORE_SCALA) + self::OFFSET_SEGRETO + $impredictability_noise;
  }

  // Funzione di Decifratura (è sufficiente la divisione intera)
  public static function decrypt(int $cipher): int
  {
    $id_senza_offset = $cipher - self::OFFSET_SEGRETO;

    // La divisione intera recupera l'ID originale senza il rumore
    return (int)floor($id_senza_offset / self::FATTORE_SCALA);
  }

  // Metodo Feistel completo, necessario per la decifratura/cifratura del rumore
  protected static function feistel_encrypt(int $id): int
  {
    $left = ($id >> 16) & 0xFFFF;
    $right = $id & 0xFFFF;

    for ($i = 0; $i < self::NUM_ROUNDS; $i++) {
      $round_key = self::KEY + $i;
      $f_result = self::feistel_f($right, $round_key);

      $new_left = $right;
      $new_right = ($left ^ $f_result) & 0xFFFF;

      $left = $new_left;
      $right = $new_right;
    }

    return (($right << 16) | $left);
  }
}
