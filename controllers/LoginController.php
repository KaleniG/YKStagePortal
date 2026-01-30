<?php

namespace app\controllers;

use app\components\ExtendedException;
use DateTime;
use yii\base\Controller;
use app\models\User;
use app\models\Token;
use app\models\OldPasswords;
use yii\web\Response;
use app\components\Errors;
use Yii;
use app\components\ValidateText;
use app\components\Validator;

class LoginController extends Controller
{
    /**
     * Funzione che controlla se la password inserita è diversa dalle ultime 5 dell'utente
     * @param int $user_id
     * @param string $newPassword
     * @return bool
     */
    public function isOldPassword($user_id, $newPassword)
    {
        $oldPasswords = OldPasswords::find()
            ->select(['password'])
            ->where(['user_id' => $user_id])
            ->orderBy(['id' => SORT_DESC])
            ->limit(5)
            ->column();

        if (in_array($newPassword, $oldPasswords)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Funzione che permette di aggiornare la tabella contente le ultime 5 password di qualsiasi utente
     * @param int $user_id
     * @param string $password
     * @return void
     */
    public function SaveOldPasswords($user_id, $password)
    {
        $query = OldPasswords::find()
            ->where(['user_id' => $user_id])
            ->orderBy(['id' => SORT_ASC]);

        $count = $query->count();

        if ($count >= 5) {
            $oldestPassword = $query->one(); //prende la password più vecchia

            if ($oldestPassword) {
                $oldestPassword->delete(); //la elimina
            }
        }
        $newOldPassword = new OldPasswords(); //aggiunge la nuova password
        $newOldPassword->user_id = $user_id;
        $newOldPassword->password = $password;

        $newOldPassword->save();
    }

    /**
     * action che effettua il login di un utente
     * @return mixed{message: string, success: bool|array{success: bool, url: string}|string}
     */
    public function actionLogin()
    {
        if (Yii::$app->request->post()) { //se arriva un post trasforma la risposta in json
            if (Yii::$app->request->isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
            }
            $username = Yii::$app->request->post('username');
            $password = Yii::$app->request->post('password');
            $password_hash = strtoupper(sha1($password)); //operazione per criptare la password
            $user = User::find()
                ->where([
                    'username' => $username,
                    'password' => $password_hash
                ])
                ->one();
            if ($user) {
                $url = '';
                Yii::$app->session->set('user_id', $user->id); //registra l'id dell'utente in sessione
                if ($user->role == 'superadmin') {
                    $url = 'admin/index';
                } elseif ($user->role == 'admin') { //cambio degli indirizzamenti in base al ruolo dell'utente
                    $url = 'admin/groups';
                } else {
                    $url = 'file/index';
                }
                return [
                    'success' => true,
                    'url' => $url
                ];
            } else {
                return [
                    'success' => false,
                    'message' => Errors::getErrors(1300) //username o password errati
                ];
            }
        }

        return $this->render('login');
    }
    /**
     * action che permette di effettuare l'operazione del primo login
     * @return mixed{data: array, message: string, success: bool|array{message: string, success: bool}|array{success: bool, url: string}|string}
     */

    public function actionUserinformations()
    {
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
        }
        $id = Yii::$app->session->get('user_id');
        $user_data = User::find()->where(['id' => $id])->one();
        $user_array = $user_data->toArray();
        if (count($user_array) > 0) {
            return [
                'success' => true,
                'user' => $user_array
            ];
        } else {
            return [
                'success' => false,
                'message' => Errors::getErrors(1000) //utente non trovato
            ];
        }
    }
    public function actionUserupdate()
    {
        if (Yii::$app->request->isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
        }
        $id = Yii::$app->session->get('user_id');
        $formData = Yii::$app->request->post();
        $user = User::findOne(['id' => $id]);
        if ($user) {
            $user->setAttributes($formData, false);
            if ($user->save()) {
                return [
                    'success' => true
                ];
            } else {
                return [
                    'success' => false,
                    'message' => Errors::getErrors(1004) //errore nell'aggiornamento dell'utente
                ];
            }
        } else {
            return [
                'success' => false,
                'message' => Errors::getErrors(1000) //utente non trovato
            ];
        }
    }
    public function actionFirstlogin()
    {

        $serializedData = Yii::$app->request->post('formData'); //prende tutti i dati del post
        if (isset($serializedData)) {
            if (Yii::$app->request->isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
            }
            try {
                $formData = [];

                parse_str($serializedData, $formData); //li trasforma in un array associativo

                Validator::validateFirstLogin($formData);
                $SSID = $formData['SSID'];
                $pin = $formData['pin'];
                $user = User::findOne([ //controlla che ci sia un utente con questi dati
                    'ssid' => $SSID,
                    'pin' => $pin
                ]);
                if ($user) {
                    Validator::validateFirstLogin(null, $user);
                    Yii::$app->session->set('id', $user->id); //mette l'id dell'utente temporaneamente in sessione per poter effettuare la registrazione
                    return [
                        'success' => true,
                        'url' => '/registration/registrationbirth', //url per effettuare la registrazione
                    ];
                } else {
                    throw new ExtendedException('1000');
                }
            } catch (ExtendedException $e) {
                return $e->getMessageArray();
            }
        } else return $this->render('firstlogin');
    }
    /**
     * Reindirizza alla view (resetpsw)
     * @return string
     */
    public function actionResetpsw()
    {
        return $this->render('resetpsw');
    }

    /**
     * action che permette agli utenti di modificare la propria password
     * @return mixed{message: string, success: bool|array{success: bool}|string}
     */
    public function actionChangepsw()
    {
        if (Yii::$app->request->post()) {
            if (Yii::$app->request->isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
            }
            try {
                $password = Yii::$app->request->post('password');
                $newpsw = Yii::$app->request->post('newpsw');
                $pswconfirm = Yii::$app->request->post('pswconfirm');

                $password = Validator::cleanUtf8String($password);
                $newpsw = Validator::cleanUtf8String($newpsw);
                $pswconfirm = Validator::cleanUtf8String($pswconfirm);

                $user_id = Yii::$app->session->get('user_id');
                $password_hash = strtoupper(sha1($password));
                Validator::validatePassword($newpsw, $pswconfirm);

                $user = User::find()
                    ->where([
                        'id' => $user_id,
                        'password' => $password_hash
                    ])
                    ->one();

                if ($user) {
                    $new_password_hash = strtoupper(sha1($newpsw));
                    if ($this->isOldPassword($user->id, $new_password_hash)) { //controllo per vedere se la password è presente nelle ultime 5 dell'utente
                        throw new ExtendedException('1500');
                    }
                    $user->password = $new_password_hash; //registrazione della nuova password
                    if ($user->save()) {
                        $this->SaveOldPasswords($user->id, $new_password_hash);

                        return [
                            'success' => true
                        ];
                    } else {
                        Yii::error("Errore di salvataggio password: " . print_r($user->errors, true), __METHOD__);
                    }
                } else {
                    throw new ExtendedException('1501');
                }
            } catch (ExtendedException $e) {
                return $e->getMessageArray();
            }
        } else {
            return $this->render('changepsw');
        }
    }
    /**
     * action che invia un'email all'utente per reimpostare la propria password e gestisce i token
     * @return mixed{message: string, success: bool|array{success: bool}|string}
     */
    public function actionSendmail()
    {
        if (Yii::$app->request->post()) {
            if (Yii::$app->request->isAjax) {
                Yii::$app->response->format = Response::FORMAT_JSON;
            }
            $email = Yii::$app->request->post('email');
            $pin = Yii::$app->request->post('pin');
            $user = User::find()
                ->where([
                    'email' => $email,
                    'pin' => $pin
                ])
                ->one();

            if ($user) {
                $token = bin2hex(random_bytes(32)); //generazione di un token casuale a 32 bit
                $tokenexist = Token::find()
                    ->where([
                        'user_id' => $user->id
                    ])
                    ->one();
                if ($tokenexist) { //se il token esiste faccio l'update
                    $tokenexist->setAttribute('token', $token);
                    $tokenexist->setAttribute('created_at', date('Y-m-d H:i:s')); //registro il datetime di adesso
                    if (!$tokenexist->save()) {
                        return [
                            'success' => false,
                            'message' => Errors::getErrors(1401) //errore nell'update del token
                        ];
                    }
                } else {
                    $tokennew = new Token(); //creo un nuovo token
                    $tokennew->setAttribute('user_id', $user->id); //metto l'id dell'utente come id del token
                    $tokennew->setAttribute('token', $token);
                    $tokennew->setAttribute('created_at', date('Y-m-d H:i:s'));
                    if (!$tokennew->save()) {
                        return [
                            'success' => false,
                            'message' => Errors::getErrors(1402) //errore nella generazione del token
                        ];
                    }
                }


                Yii::$app->mailer->compose() //invio la mail
                    ->setFrom('no-reply@email.com')
                    ->setTo($user->email)
                    ->setSubject('Reset Password')
                    ->setTextBody('Clicca il link per reimpostare la tua password. Se non hai richiesto tu il reset ignora questa mail')
                    ->setHtmlBody('<br><a href="https://stage-dev.babyloncloud.com/login/setpsw?token=' . $token . '">Reimposta la tua password</a>')
                    ->send();

                return [
                    'success' => true
                ];
            } else {
                return [
                    'success' => false,
                    'message' => Errors::getErrors(1350) //email o pin errati
                ];
            }
        }


        return $this->render('resetpsw');
    }

    /**
     * action che permette agli utenti di reimpostare la propria password
     * @return mixed{message: string, success: bool|array{success: bool}|string}
     */
    public function actionSetpsw()
    {
        $isAjax = Yii::$app->request->isAjax;

        // 1. Prepara la risposta JSON SOLO se è una richiesta AJAX
        if ($isAjax) {
            Yii::$app->response->format = Response::FORMAT_JSON;
        } else {
            return $this->render('setpsw');
        }
        $token = Yii::$app->request->get('token'); //prendo il token dal get

        if (!$token) {
            return $this->render('resetpsw'); //se non esiste reindirizzo su resetpsw
        }
        $tokendb = Token::find()
            ->where(['token' => $token])
            ->one();

        if ($tokendb) { //se il token è uguale a quello nel db

            $dbdate = new DateTime($tokendb->created_at); //prendo la data di generazione del token
            $expire_at = new DateTime();
            $expire_at->modify('-2 hours'); //prendo attuale e la sottraggo di 2 ore

            if ($dbdate < $expire_at) { //se il token ha una data minore di quella di scadenza, è scaduto
                return [
                    'success' => false,
                    'message' => Errors::getErrors(1404) //Token scaduto
                ];
            }
        } else {
            // Se non è AJAX, non possiamo restituire un array.
            if ($isAjax) {
                return ['success' => false, 'message' => Errors::getErrors(1403), 'token' => $token]; //token non trovato
            }
            // Se è AJAX, restituisci l'array JSON.
        }

        if (Yii::$app->request->post()) {
            $password = Yii::$app->request->post('password');
            $pswconf = Yii::$app->request->post('passwordconf');
            if (empty($password) || $password !== $pswconf) { //controllo che le password siano inserite e corrispondano
                return [
                    'success' => false,
                    'message' => Errors::getErrors(1201) //le password non corrispondono
                ];
            }
            $password = Validator::cleanUtf8String($password);


            $user = User::findOne($tokendb->user_id);
            if ($user) {
                $password_hash = strtoupper(sha1($password));
                if ($this->isOldPassword($user->id, $password_hash)) {
                    return [
                        'success' => false,
                        'message' => Errors::getErrors(1500) //inserire una password diversa dalle ultime 5
                    ];
                }
                $user->password = $password_hash;
                if ($user->save()) {
                    $this->SaveOldPasswords($user->id, $password_hash);
                    $tokendb->delete(); //se l'operazione è andata a buon fine elimino il token
                    return [
                        'success' => true
                    ];
                } else {
                    Yii::error("Errore di salvataggio password: " . print_r($user->errors, true), __METHOD__);
                }
            }
        }
    }
}
