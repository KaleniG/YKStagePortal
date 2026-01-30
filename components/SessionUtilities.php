<?php

namespace app\components;

use Yii;

class SessionUtilities
{

  /**
   * Summary of setSession
   * @param string $id stringa contenente il nome del campo contentente l'id in sessione
   * @param array $toCheck l'array con il nome dei campi nel db di cui bisogna controllare la presenza in sessione (se non presenti in sessione vengono aggiunti)
   * @param callable $findOne il callback alla funzione findOne() del model che si vuole usare
   * @param callable $redirect il callback alla funzione redirect del controller
   * @param string $redirectPath il path a cui bisogna fare il redirect
   * @return void
   */

  public static function setSession($id, $toCheck, $findOne, $redirect, $redirectPath)
  {
    if (!self::sessionIsset($id)) {
      call_user_func($redirect, $redirectPath);
      return;
    }
    $User_id = Yii::$app->session->get($id);
    if (($User = call_user_func($findOne, $User_id)) === null) {
      call_user_func($redirect, $redirectPath);
      return;
    }
    foreach ($toCheck as $field) {
      //se in sessione non ci sono i dati dell'utente
        Yii::$app->session->set($field, $User->{$field});
    }
  }

  public static function sessionIsset(string $key)
  {
    if (Yii::$app->session->has($key) && Yii::$app->session->get($key) !== null) return true;
    return false;
  }
}
