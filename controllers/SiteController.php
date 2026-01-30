<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;

class SiteController extends Controller
{

  public function actionIndex()
  {
    if (Yii::$app->session->get('user_id')) {
      return $this->redirect(['logout']);
    }
    return $this->render('index');
  }

  public function actionLogout()
  {
    // Opzione A: Rimuove i dati, mantiene l'oggetto sessione attivo
    Yii::$app->session->removeAll();
    return $this->redirect(['site/index']);
  }

  public function actionError()
  {
    $exception = Yii::$app->errorHandler->exception;

    if ($exception !== null) {
      if ($exception->statusCode == 404) {
        return $this->render('404');
      }

      return $this->render('error', [
        'exception' => $exception,
      ]);
    }
  }
}
