<?php

namespace app\components;

use Exception;
use app\components\Errors;

class ExtendedException extends Exception
{
  private ?string $details;
  private array $specialData;

  public function __construct(string $code, ?string $details = null, array $specialData = [])
  {
    $this->details = $details;
    $this->specialData = $specialData;
    $message = Errors::getErrors($code);

    parent::__construct($message, $code);
  }

  public function getMessageArray(): array
  {
    $baseMessage = $this->message;

    if ($this->details) {
      $baseMessage .= ": " . $this->details;
    }

    $response = [
      "success" => false,
      "message" => $baseMessage,
      "code" => $this->code,
    ];

    if (array_key_exists('success', $this->specialData)) {
      $response['success'] = (bool)$this->specialData['success'];
      unset($this->specialData['success']);
    }

    return array_merge($response, $this->specialData);
  }

  public function getData()
  {
    $data = $this->specialData;
    if (!empty($data["success"])) unset($data["success"]);
    return $data;
  }

  public function isSuccessful()
  {
    return (bool)($this->specialData['success'] ?? false);
  }
}
