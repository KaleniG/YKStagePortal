<?php

namespace app\components;

use Exception;

class Errors
{
  /** @var array L'array di tutti gli errori caricati dal file di configurazione. */
  private static $errors = null;

  private static function initializeErrors(): void
  {
    if (self::$errors === null) {
      $data_file_path = __DIR__ . '/errors_data.php';
      if (!file_exists($data_file_path)) {
        // Gestione di un errore critico: il file degli errori non è stato trovato.
        throw new Exception("Error data file not found at: " . $data_file_path);
      }

      // Carica l'array ritornato dal file PHP
      self::$errors = require $data_file_path;
    }
  }

  /**
   * Function that given a code returns the corresponding error
   * @param int $code the number of the error
   * @return string the description of the error
   */
  public static function getErrors(string $code): string
  {
    self::initializeErrors();

    // 2. Controlla se il codice esiste per evitare un errore fatale se non c'è
    if (!isset(self::$errors[$code])) {
      return 'Errore non trovato '.$code;
    }

    return self::$errors[$code];
  }
}
