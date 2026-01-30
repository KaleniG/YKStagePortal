<?php

namespace app\controllers;

use app\components\Errors;
use app\components\ExtendedException;
use yii\caching\TagDependency;
use yii\web\Controller;
use yii\web\Response;
use app\models\User;
use app\models\OldPasswords;
use app\models\Nation;
use app\models\Municipality;
use Yii;
use app\components\ValidateText;
use app\components\Validator;

class RegistrationController extends Controller
{
  public function beforeAction($action)
  {
    // Controlla se l'azione corrente è 'getcf'
    if (in_array($action->id, ['getcf'])) {
      // Disabilita la validazione CSRF
      $this->enableCsrfValidation = false;
    }

    // Assicurati di chiamare sempre il metodo padre
    return parent::beforeAction($action);
  }
  /**
   * Funzione che aggiorna la tabella delle ultime 5 password con la password attuale
   * @param mixed $user_id
   * @param mixed $password
   * @return void
   */
  public function SaveOldPasswords($user_id, $password)
  {
    $query = OldPasswords::find()
      ->where(['user_id' => $user_id])
      ->orderBy(['user_id' => SORT_DESC]);

    $count = $query->count();

    if ($count >= 5) {
      $oldestPassword = $query->one();

      if ($oldestPassword) {
        $oldestPassword->delete();
      }
    }
    $newOldPassword = new OldPasswords();
    $newOldPassword->user_id = $user_id;
    $newOldPassword->password = $password;

    $newOldPassword->save();
  }


  /**
   * action che fa il render della view registrationbirth
   * @return string
   */
  public function actionRegistrationbirth()
  {
    return $this->render('registrationbirth');
  }

  public function actionGetnations()
  {
    if (Yii::$app->request->isAjax) {
      Yii::$app->response->format = Response::FORMAT_JSON;
    }
    $cacheKey = 'all_nations_list';
    $nations = Yii::$app->cache->get($cacheKey);
    if($nations === false){
      $nations = Nation::find()->all();
      Yii::$app->cache->set(
        $cacheKey,
        $nations,
        86400,
        new TagDependency(['tags' => 'nations_data'])
      );
    }
    if ($nations) {
      return [
        'success' => true,
        'nations' => $nations
      ];
    } else {
      return [
        'success' => false,
        'message' => 'Nazioni non trovate'
      ];
    }
  }

  public function actionGetallmunicipalities()
  {
    if (Yii::$app->request->isAjax) {
      Yii::$app->response->format = Response::FORMAT_JSON;
    }
    $cacheKey = 'all_municipalities_list';
    $municipalities = Yii::$app->cache->get($cacheKey);
    if($municipalities === false){
      $municipalities = Municipality::find()->all();
      Yii::$app->cache->set(
        $cacheKey,
        $municipalities,
        86400,
        new TagDependency(['tags' => 'municipalities_data'])
      );
    }
    if ($municipalities) {
      return [
        'success' => true,
        'municipalities' => $municipalities
      ];
    } else {
      return [
        'success' => false,
        'message' => 'Comuni non trovati'
      ];
    }
  }
  public function actionGetcf()
  {
    if (Yii::$app->request->isAjax) {
      Yii::$app->response->format = Response::FORMAT_JSON;
    }
    $id = Yii::$app->session->get('id');
    $user = User::find()->where(['id' => $id])->one();
    if ($user) {
      return [
        'success' => true,
        'cf' => $user->ssid
      ];
    } else {
      return [
        'success' => false,
        'message' => 'Utente non trovato'
      ];
    }
  }
  public function actionGetcitynamebycode()
  {
    if (Yii::$app->request->isAjax) {
      Yii::$app->response->format = Response::FORMAT_JSON;
    }
    $name_code = Yii::$app->request->post('city_code');
    $city = Municipality::find()->where(['code' => $name_code])->one();
    if ($city) {
      return [
        'success' => true,
        'city' => $city
      ];
    } else {
      return [
        'success' => false,
        'message' => 'Città non trovata'
      ];
    }
  }
  /**
   * action che fa il render della view registrationstay
   * @return string
   */
  public function actionRegistrationstay()
  {
    return $this->render('registrationstay');
  }
  /**
   * action che fa l'update dell'utente dopo la registrazione, fa l'hash della password e aggiorna le ultime 5 password con quella attuale e
   * fa il render della view registrationuser
   * @return mixed{message: string, success: bool|array{success: bool}|string}
   */
  public function actionRegistrationuser()
  {
    $id = Yii::$app->session->get('id');

    if (Yii::$app->request->post()) {
      if (Yii::$app->request->isAjax) {
        Yii::$app->response->format = Response::FORMAT_JSON;
      }

      $formData = Yii::$app->request->post();

      // Pulisci l'username: solo alfanumerici e rimuovi emoji (coerente con il JS)
      $usernameValue = Validator::cleanUtf8String($formData['username']);
      $usernameValue = preg_replace('/[^a-zA-Z0-9]/', '', $usernameValue); // Solo alfanumerici
      $formData['username'] = $usernameValue;

      $user = User::find()->where(['username' => $formData['username']])->all();
      if ($user) {
        throw new ExtendedException('1003');
      }



      // Pulisci la password per rimuovere eventuali emoji/caratteri di controllo prima dell'hashing
      $formData['password'] = Validator::cleanUtf8String($formData['password']);
      // Validazione Lunghezza Password
      

      Validator::validatePassword($formData['password'], $formData['password_confirm']);



      $formData['password'] = strtoupper(sha1($formData['password']));
      $user = User::findOne($id);

      if ($user === null) {
        throw new ExtendedException('1001');
      }
      $birth_date = new \DateTime($formData['birth_date']);
      $today = new \DateTime();
      $diff = $birth_date->diff($today);

      if ($diff->y < 18) {
        throw new ExtendedException('1204');
      }

      $user->setAttributes($formData, false);

      if ($user->validate() && $user->save()) {
        $this->SaveOldPasswords($user->id, $formData['password']);
        if (Yii::$app->session->get('id')) Yii::$app->session->remove('id');
        Yii::$app->session->set('user_id', $user->id);
        return [
          'success' => true
        ];
      } else {

        Yii::error("Errore di salvataggio utente: " . print_r($user->errors, true), __METHOD__);
        throw new ExtendedException('1200');
      }
    }
    return $this->render('registrationuser');
  }
}
