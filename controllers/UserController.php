<?php

namespace app\controllers;

use yii\base\Controller;

class UserController extends Controller
{
  function actionStorageWidget()
  {
    return $this->render("storage-widget");
  }
}
