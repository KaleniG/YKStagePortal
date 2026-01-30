<?php

namespace app\controllers;

use app\components\BytesConverter;
use app\components\ExtendedException;
use app\components\SessionUtilities;
use app\components\Validator;
use app\models\Agency;
use app\models\Group;
use app\models\User;
use Yii;
use yii\data\Pagination;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\Response;

class AdminController extends Controller
{
    public function actionIndex()
    {
        SessionUtilities::setSession(
            'user_id',
            ['name', 'surname', 'ssid', 'role', 'username', 'storage_used', 'storage_size', 'agency_id', 'storage_dynamic'],
            function ($id) {
                return User::findOne($id);
            },
            function ($path) {
                return $this->redirect($path);
            },
            '/site/logout'
        );
        $role = Yii::$app->session->get('role');
        switch ($role) {
            case 'superadmin':
                break;
            case 'admin':
                $this->redirect('/admin/groups');
                break;
            case 'user':
                $this->redirect('/file/index');
                break;
            default:
                $this->redirect('/site/logout');
        }

        $Agencies = Agency::find()
            ->where('id!=0')
            ->all();

        return $this->render('index', [
            'agencies' => $Agencies,
        ]);
    }

    /**
     * Aggiorna lo storage_used di un Group o Agency.
     *
     * @throws ExtendedException in caso di fallimento del salvataggio
     */
    public function actionAddAgency()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $unitaBytes = [];
            $data_file_path = __DIR__.'/../components/units_data.php';
            if (!file_exists($data_file_path)) {
                // Gestione di un errore critico: il file degli errori non è stato trovato.
                throw new ExtendedException('4009', $data_file_path);
            }

            // Carica l'array ritornato dal file PHP
            $unitaBytes = require $data_file_path;

            // 1. Controllo base della richiesta
            if (!Yii::$app->request->isAjax) {
                throw new ExtendedException('0004'); // Richiesta non Ajax
            }
            if (!Yii::$app->request->isPost) {
                throw new ExtendedException('0003'); // Richiesta non POST
            }

            parse_str(Yii::$app->request->post('formdata'), $params);

            $params = $params['Agency']; // setta params uguale ai dati delle aziende e basta

            Validator::validateAddAgency($params);

            $storage_size = $params['storage_size'];
            $storage_unit = $params['unit'];
            $storage_tot = $params['storage_size'].$storage_unit;
            $params['storage_size'] = BytesConverter::toBytes($storage_tot);


            $params['ssid'] = strtoupper($params['ssid']);
            $params['iva'] = strtoupper($params['iva']);

            $agency = new Agency();

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $agency->setAttributes($params, false);

                // 3. Validazione e Salvataggio
                if (!$agency->save()) {
                    throw new ExtendedException('0005');
                }
                $pin = random_int(0, 999999);
                $pin = str_pad($pin, 6, '0', STR_PAD_LEFT); // fa in modo che il numero sia lungo sempre 6 caratteri aggiungendo degli 0 all'inizio

                Validator::validateAddUser(['name' => $params['admin_name'], 'surname' => $params['admin_surname'], 'ssid' => $params['admin_ssid'], 'email' => $params['admin_email'], 'group_id' => 0,'unit' => $params['admin_unit'], 'storage_size' => $params['admin_storage_size'], 'role' => 'admin']);

                $storage_size_admin = $params['admin_storage_size'];

                $storage_unit = $params['admin_unit'];
                $storage_tot_admin = $storage_size_admin.$storage_unit;
                $storage_tot_admin = BytesConverter::toBytes($storage_tot_admin);
                try {
                    $this->addUser($params['admin_name'], $params['admin_surname'], $params['admin_ssid'], $params['admin_email'], $pin, 'admin', $storage_tot_admin, $agency->id, 0);
                } catch (ExtendedException $e) {
                    $result_user = $e->getData();
                    if (!$e->isSuccessful()) {
                        throw $e;
                    }
                }

                try {
                    $this->addGroup('Primo', "primo gruppo dell'azienda (generato automaticamente)", 0, true, 0, $agency->id);
                } catch (ExtendedException $e) {
                    $result_group = $e->getData();
                    if (!$e->isSuccessful()) {
                        // dd('aiuto gruppo');
                        throw $e;
                    }
                }
            } catch (ExtendedException $e) {
                $transaction->rollback();
                throw $e;
            }
            $transaction->commit();
            throw new ExtendedException('1650', null, ['success' => true, 'agency' => $agency->getAttributes(), 'storage_size' => $storage_size, 'storage_unit' => $storage_unit, 'storage_tot' => $storage_tot]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e];
        }
    }

    public function actionGetAgencies()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $agencies = Agency::find()
                ->where('id!=0')
                ->all();

            // Indicizza l'array risultante usando l'ID come chiave
            $agencies = ArrayHelper::index($agencies, 'id');

            throw new ExtendedException('1651', null, ['success' => true, 'data' => $agencies]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e];
        }
    }

    public function actionDisableAgency()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $id = Yii::$app->request->post('id');

            if (!is_numeric($id)) {
                throw new ExtendedException('0012');
            }

            $agency = Agency::findOne($id);
            $Groups = Group::find()->where(['agency_id' => $id, 'enabled' => true])->all(); // se un gruppo era disabilitato già prima di disabilitare l'azienda non lo prendo per non riabilitarlo quando riabilito l'azienda
            $Users = User::find()->where(['agency_id' => $id, 'enabled' => true])->all(); // se un' utente era disabilitato già prima di disabilitare l'azienda non lo prendo per non riabilitarlo quando riabilito l'azienda
            if ($agency === null) {
                throw new ExtendedException('1600');
            }

            $dateTime = new \DateTime();
            $dateTime = $dateTime->format('Y-m-d H:i:s.u');

            $transaction = Yii::$app->db->beginTransaction();
            try {
                if ($agency->enabled) { // evito di fare una query ridondante
                    $agency->enabled = false;
                    $agency->disabled_at = $dateTime;

                    if (!$agency->save()) {
                        throw new ExtendedException('0005');
                    }
                } else {
                    throw new ExtendedException('1601');
                }
                try {
                    $this->disable($Groups, 'gruppo', $dateTime);
                } catch (ExtendedException $e) {
                    $result = $e->getData();
                    if (!$e->isSuccessful()) {
                        return $result;
                    }
                }

                try {
                    $this->disable($Users, 'utente', $dateTime);
                } catch (ExtendedException $e) {
                    $result = $e->getData();
                    if (!$e->isSuccessful()) {
                        return $result;
                    }
                }
            } catch (ExtendedException $e) {
                $transaction->rollback();
                throw new ExtendedException('1604');
            }

            $transaction->commit();
            throw new ExtendedException('1652', null, ['success' => true]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e];
        }
    }

    public function actionEnableAgency(): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $id = Yii::$app->request->post('id');

            $agency = Agency::findOne($id);
            if ($agency === null) {
                throw new ExtendedException('1600');
            }
            $disabled_at = $agency->disabled_at;

            $Groups = Group::find()->where(['agency_id' => $id, 'disabled_at' => $disabled_at])->all();
            $Users = User::find()->where(['agency_id' => $id, 'disabled_at' => $disabled_at])->all();

            $transaction = Yii::$app->db->beginTransaction();
            try {
                if (!$agency->enabled) {
                    $agency->enabled = true;
                    if (!$agency->save()) {
                        throw new ExtendedException('0005');
                    }
                } else {
                    throw new ExtendedException('1602');
                }
                try {
                    $this->enable($Groups, 'gruppo');
                } catch (ExtendedException $e) {
                    $result = $e->getData();
                    if (!$e->isSuccessful()) {
                        return $result;
                    }
                }

                try {
                    $this->enable($Users, 'utente');
                } catch (ExtendedException $e) {
                    $result = $e->getData();
                    if (!$e->isSuccessful()) {
                        return $result;
                    }
                }
            } catch (ExtendedException $e) {
                $transaction->rollback();
                throw new ExtendedException('1604');
            }

            $transaction->commit();
            throw new ExtendedException('1653', null, ['success' => true]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e];
        }
    }

    public function actionChangeUserGroup()
    {
        try {
            $transaction = Yii::$app->db->beginTransaction();
            Yii::$app->response->format = Response::FORMAT_JSON;

            // prendo le variabili che mi servono dall'ajax
            $id = Yii::$app->request->post('id');
            $group_id = Yii::$app->request->post('group_id');
            $item_type = Yii::$app->request->post('item_type');

            if (!is_numeric($id)) {
                throw new ExtendedException('0012');
            }

            if (!is_numeric($group_id)) {
                throw new ExtendedException('0012');
            }

            if (!is_string($item_type)) {
                throw new ExtendedException('0012');
            }

            $storageLog = [];
            if ($id === null || !$group_id === null || !$item_type === null) {
                throw new ExtendedException('0002');
            }
            if ($item_type === 'user') {
                $user = User::findOne($id);

                // controllo che effettivamente esista l'utente
                if (!$user) {
                    throw new ExtendedException('1000', 'per spostarlo');
                }


                if($user->role === 'admin'){
                    throw new ExtendedException('1706');
                }

                if ($user->group_id == $group_id) {
                    throw new ExtendedException('1008', 'per lo spostamento di un utente');
                }
                // mi prendo il gruppo d'origine dell'utente (se ha id 0 mi prendo l'agenzia)
                $previous_group = $user->group_id !== 0 ? Group::findOne($user->group_id) : Agency::findOne(Yii::$app->session->get('agency_id'));

                // mi prendo il nuovo gruppo
                $new_group = intval($group_id) !== 0 ? Group::findOne($group_id) : Agency::findOne(Yii::$app->session->get('agency_id'));

                // controllo che il gruppo di partenza esista
                if (!$previous_group) {
                    throw new ExtendedException('1702', 'per il gruppo di partenza');
                }

                // blocco di codice per spostamento utenti
                if ($item_type === 'user') {
                    // devo controllare che se l'utente che sto spostando è un admin ed è l'unico nel gruppo non posso spostarlo

                    // mi prendo tutti gli admin del gruppo

                    if ($user->role === 'admin') {
                        $AdminUsers = User::find()->where(['role' => 'admin', 'group_id' => $user->group_id])->all();

                        // controllo se c'è solo un admin
                        $counter = 0;
                        $adminObject = null;
                        foreach ($AdminUsers as $admin) {
                            ++$counter;
                            $adminObject = $admin;
                        }

                        if ($counter === 1) {
                            if ($user === $adminObject) {
                                throw new ExtendedException('1009', "per l'utente {$user->name}");
                            }
                        }
                    }

                    // se l'utente non ha storage dinamico
                    if (!$user->storage_dynamic) {
                        // sottraggo lo storage size dell'utente allo storage labeled del gruppo
                        $previous_group->storage_labeled -= $user->storage_size;

                        if (!$previous_group->save()) {
                            $modelErrors = $previous_group->getErrors();
                            // Formattta gli errori per un messaggio chiaro
                            $errorDetail = '';
                            foreach ($modelErrors as $attribute => $errors) {
                                $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                            }
                            throw new ExtendedException('1703', 'nel cambio dello storage labeled del vecchio gruppo: '.$errorDetail);
                        }

                        // aggiungo lo storage size dell'utente allo storage labeled del nuovo gruppo
                        $new_group->storage_labeled += $user->storage_size;

                        // controllo che lo storage labeled non abbia superato lo storage size del gruppo
                        if ($new_group->storage_labeled > $new_group->storage_size) {
                            throw new ExtendedException('1701', ' per lo scambio di un utente nel gruppo '.$new_group->name);
                        }

                        if (!$new_group->save()) {
                            $modelErrors = $new_group->getErrors();
                            // Formattta gli errori per un messaggio chiaro
                            $errorDetail = '';
                            foreach ($modelErrors as $attribute => $errors) {
                                $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                            }
                            throw new ExtendedException('1703', 'nel cambio dello storage labeled del nuovo gruppo: '.$errorDetail);
                        }

                        // imposto lo spazio a tutti gli utenti del gruppo precedente che hanno storage dinamico
                        self::SetStorageSizeUser0($previous_group->id);

                        // imposto lo spazio a tutti gli utenti del nuovo gruppo che hanno storage dinamico
                        self::SetStorageSizeUser0($group_id);

                        $storageLog['previous_group_before_deduction'] = $this->GetAncestorsStorageLog($previous_group);
                        // diminuisco lo storage size del vecchio gruppo e dei suoi antenati
                        if ($previous_group instanceof Agency) { // se è un'agenzia deve farlo una volta sola
                            $this->ChangeStorageUsed($previous_group, -$user->storage_used);
                        } else { // deve farlo ricorsivamente
                            $this->ChangeStorageUsedRecursevly($previous_group, -$user->storage_used);
                        }
                        $storageLog['previous_group_after_deduction'] = $this->GetAncestorsStorageLog($previous_group);

                        $storageLog['new_group_before_deduction'] = $this->GetAncestorsStorageLog($new_group);
                        // aumento lo storage size del nuovo gruppo e tutti i suoi antenati
                        if ($new_group instanceof Agency) {
                            $this->ChangeStorageUsed($new_group, $user->storage_used);
                        } else {
                            $this->ChangeStorageUsedRecursevly($new_group, $user->storage_used);
                        }
                        $storageLog['new_group_after_deduction'] = $this->GetAncestorsStorageLog($new_group);
                    } else {
                        // imposto la nuova size dinamica dell'utente, per farlo devo prendermi anche tutte le storage size degli utenti con quota 0 di quel gruppo
                        $users0 = User::find()->where(['storage_dynamic' => true, 'group_id' => $new_group->id])->all();
                        $AllStorageUsed = 0;
                        if ($users0) {
                            foreach ($users0 as $user0) {
                                $AllStorageUsed += $user0->storage_used;
                            }
                        }
                        $user->storage_size = $new_group->storage_size - $new_group->storage_labeled - $AllStorageUsed;
                        if ($user->storage_used > $user->storage_size) {
                            throw new ExtendedException('1006', 'per l\'utente '.$user->name);
                        }

                        // imposto lo spazio a tutti gli utenti del gruppo precedente che hanno storage dinamico
                        self::SetStorageSizeUser0($previous_group->id);

                        // imposto lo spazio a tutti gli utenti del nuovo gruppo che hanno storage dinamico
                        self::SetStorageSizeUser0($group_id);

                        $storageLog['previous_group_before_deduction'] = $this->GetAncestorsStorageLog($previous_group);
                        // diminuisco lo storage size del vecchio gruppo e dei suoi antenati
                        if ($previous_group instanceof Agency) { // se è un'agenzia deve farlo una volta sola
                            $this->ChangeStorageUsed($previous_group, -$user->storage_used);
                        } else { // deve farlo ricorsivamente
                            $this->ChangeStorageUsedRecursevly($previous_group, -$user->storage_used);
                        }
                        $storageLog['previous_group_after_deduction'] = $this->GetAncestorsStorageLog($previous_group);

                        $storageLog['new_group_before_deduction'] = $this->GetAncestorsStorageLog($new_group);
                        // aumento lo storage size del nuovo gruppo e tutti i suoi antenati
                        if ($new_group instanceof Agency) {
                            $this->ChangeStorageUsed($new_group, $user->storage_used);
                        } else {
                            $this->ChangeStorageUsedRecursevly($new_group, $user->storage_used);
                        }
                        $storageLog['new_group_after_deduction'] = $this->GetAncestorsStorageLog($new_group);
                    }
                    // aggiorno il group id dell'utente
                    $user->group_id = $group_id;
                    if (!$user->save()) {
                        $modelErrors = $user->getErrors();

                        // Formattta gli errori per un messaggio chiaro
                        $errorDetail = '';
                        foreach ($modelErrors as $attribute => $errors) {
                            $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                        }
                        throw new ExtendedException('1004', ' nello spostamento dell\'utente: '.$errorDetail);
                    }
                }
            } else {
                // prendo il gruppo dal suo id
                $group = Group::findOne($id);

                // prendo il nuovo gruppo dal suo id
                $new_group = $group_id === 0 ? Agency::findOne(Yii::$app->session->get('agency_id')) : Group::findOne($group_id);

                // controllo di non star spostando un gruppo in sé stesso
                if ($group->parent_id === $new_group->id) {
                    throw new ExtendedException('1704');
                }

                // se è un'agenzia non deve fare il controllo sottostante
                if (!$new_group instanceof Agency) {
                    // controllo di non star spostando il gruppo in un suo sottogruppo
                    if ($new_group->parent_id === $group->id) {
                        throw new ExtendedException('1008', 'per il gruppo '.$group->name);
                    }
                }
                // prendo il gruppo precedente allo spostamento
                $previous_group = $group->parent_id === 0 ? Agency::findOne(Yii::$app->session->get('agency_id')) : Group::findOne($group->parent_id);

                // diminuisco la storage labeled del gruppo precedente allo spostamento con la storage size del gruppo che ho spostato solo se il gruppo precedente non è l'agenzia
                if (!$previous_group instanceof Agency) {
                    $previous_group->storage_labeled -= $group->storage_size;
                }

                // sottraggo alla storage_used del gruppo precedente, quella del gruppo che ho spostato
                $this->ChangeStorageUsedRecursevly($previous_group, -$group->storage_used);

                // faccio il salvataggio del gruppo precedente
                if (!$previous_group->save()) {
                    $modelErrors = $previous_group->getErrors();

                    // Formatta gli errori per un messaggio chiaro
                    $errorDetail = '';
                    foreach ($modelErrors as $attribute => $errors) {
                        $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                    }
                    throw new ExtendedException('1703', " nel vecchio gruppo per lo spostamento del\'gruppo {$group->name}:".$errorDetail);
                }

                // aggiorno la storage size di tutti gli utenti con quota 0 del gruppo precedente
                self::SetStorageSizeUser0($previous_group->id);

                // aggiungo alla storage labeled del nuovo gruppo
                $new_group->storage_labeled += $group->storage_size;

                // controllo che la labeled non sia maggiore della storage_size del gruppo
                if ($new_group->storage_labeled > $new_group->storage_size) {
                    throw new ExtendedException('1701', " Nel nuovo gruppo per lo spostamento del gruppo {$group->name}");
                }

                // faccio il salvataggio del nuovo gruppo
                if (!$new_group->save()) {
                    $modelErrors = $new_group->getErrors();
                    // Formattta gli errori per un messaggio chiaro
                    $errorDetail = '';
                    foreach ($modelErrors as $attribute => $errors) {
                        $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                    }
                    throw new ExtendedException('1703', " nello spostamento del\'gruppo {$group->name}:".$errorDetail);
                }

                // aggiungo alla storage size del nuovo gruppo, quella del gruppo che ho spostato
                $this->ChangeStorageUsedRecursevly($new_group, $group->storage_used);

                // aggiorno la storage size di tutti gli utenti con quota 0 del nuovo gruppo
                self::SetStorageSizeUser0($new_group->id);

                // aggiorno il parent_id del gruppo con l'id del gruppo in cui deve andare
                $group->parent_id = $new_group->id;
                $group->tree = $new_group->tree .',' .$group->id;

                // faccio il salvataggio del gruppo
                if (!$group->save()) {
                    $modelErrors = $group->getErrors();
                    $errorDetail = '';
                    foreach ($modelErrors as $attribute => $errors) {
                        $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                    }
                    throw new ExtendedException('1703', " nello spostamento del\'gruppo {$group->name}:".$errorDetail);
                }
            }
            $transaction->commit();
            $users = User::find()->where('id!=0 and agency_id = '.Yii::$app->session->get('agency_id'))->all();

            return [
                'success' => true,
                'users' => ArrayHelper::index($users, 'id'),
                'storage_log' => $storageLog,
            ];
        } catch (ExtendedException $e) {
            $transaction->rollBack();

            return $e->getMessageArray();
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e];
        }
    }

    public function actionGroups()
    {
        // il group id messo in sessione deve l'id oltre il quale l'admin non può salire e sarà anceh quello da cui partirà e nel quale creerà i gruppi di base nella sezione a sinistra
        SessionUtilities::setSession(
            'user_id',
            ['name', 'surname', 'ssid', 'role', 'username', 'storage_used', 'storage_size', 'agency_id', 'group_id', 'storage_dynamic'],
            function ($id) {
                return User::findOne($id);
            },
            function ($path) {
                return $this->redirect($path);
            },
            '/site/logout'
        );
        $Agency_id = null;

        switch (Yii::$app->session->get('role')) {
            case 'superadmin':
                $Agency_id = Yii::$app->request->get('id'); // se un superadmin accede ai gruppi i primi gruppi che vede sono i main dell'azienda
                break;
            case 'admin':
                $Agency_id = Yii::$app->session->get('agency_id');
                break;
            case 'user':
                $this->redirect('/file/index');

                return;
            default:
                $this->redirect('/site/logout');

                return;
        }
        $Agency = Agency::findOne($Agency_id);
        Yii::$app->session->set('agency_id', $Agency_id);

        $Groups = Group::findAll(['agency_id' => $Agency_id]);
        $Groups = ArrayHelper::index($Groups, 'id'); // rimappa l'array in modo da avere l'id come chaive di ogni elemento

        $Users = User::findAll(['agency_id' => $Agency_id]);
        $Users = ArrayHelper::index($Users, 'id'); // rimappa l'array in modo da avere l'id come chaive di ogni elemento

        return $this->render('groups', ['agency' => $Agency, 'groups' => $Groups, 'users' => $Users]);
    }

    public function actionAddGroup()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            parse_str(Yii::$app->request->post()['formdata'], $params);
            $params = $params['Group'];
            $Name = $params['name'];
            $Description = $params['description'];
            $storage_size = intval($params['storage_size']);

            if (!is_string($Name)) {
                throw new ExtendedException('0012');
            }
            if (!is_string($Description)) {
                throw new ExtendedException('0012');
            }
            if (!is_numeric($storage_size)) {
                throw new ExtendedException('0012');
            }

            if (strlen($storage_size) > 3) {
                throw new ExtendedException('0009', ' della quota massima del gruppo(massimo 3)', ['length' => strlen($storage_size)]);
            }
            $Unit = $params['unit'];
            $Storage_tot = BytesConverter::toBytes($storage_size.$Unit);
            $IsMain = $params['is_main'];

            $Agency_id = Yii::$app->session->get('agency_id');
            $Parent_id = intval($params['parent_id']);

            $storage_size_admin = $params['admin_storage_size'];

            if (strlen($storage_size_admin) > 3) {
                throw new ExtendedException('0009', ' della quota massima dell\'admin(massimo 3)', ['length' => strlen($storage_size_admin)]);
            }

            $storage_unit = $params['admin_unit'];
            $storage_tot_admin = $storage_size_admin.$storage_unit;
            $storage_tot_admin = BytesConverter::toBytes($storage_tot_admin);

            if ($storage_tot_admin > $Storage_tot) {
                throw new ExtendedException('1005');
            }
            $transaction = Yii::$app->db->beginTransaction();
            try {
                try {
                    $this->addGroup($Name, $Description, $Storage_tot, $IsMain, $Parent_id, $Agency_id);
                } catch (ExtendedException $e) {
                    $ResultGroup = $e->getData();
                    if (!$e->isSuccessful()) {
                        throw $e;
                    }
                }

                $pin = random_int(0, 999999);
                $pin = str_pad($pin, 6, '0', STR_PAD_LEFT); // fa in modo che il numero sia lungo sempre 6 caratteri aggiungendo degli 0 all'inizio

                $Group_id = $ResultGroup['group']->id;
                try {
                    $this->addUser($params['admin_name'], $params['admin_surname'], $params['admin_ssid'], $params['admin_email'], $pin, 'admin', $storage_tot_admin, $Agency_id, $Group_id);
                } catch (ExtendedException $e) {
                    $ResultAdmin = $e->getData();
                    if (!$e->isSuccessful()) {
                        throw $e;
                    }
                }
            } catch (ExtendedException $e) {
                $transaction->rollback();
                throw $e;
            }
            $transaction->commit();
            throw new ExtendedException('1750', null, $ResultAdmin + ['group' => $ResultGroup['group'], 'success' => true]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage(), 'file' => $e->getFile(),'line' => $e->getLine()];
        }
    }

    public function actionGetGroups()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $page = Yii::$app->request->post('page');
            $perPage = Yii::$app->request->post('perPage');

            if (!is_numeric($page)) {
                throw new ExtendedException('0012');
            }

            if (!is_numeric($perPage)) {
                throw new ExtendedException('0012');
            }

            $groups = Group::find()
                ->where('agency_id='.Yii::$app->session->get('agency_id').' and id != 0')
                ->all();

            // Indicizza l'array risultante usando l'ID come chiave
            $groups = ArrayHelper::index($groups, 'id');

            $usersQuery = User::find()
                ->where('id!=0 and agency_id='.Yii::$app->session->get('agency_id'));

            $countQuery = clone $usersQuery;
            $totalUsers = $countQuery->count();

            $pagination = new Pagination([
                'totalCount' => $totalUsers,
                'pageSize' => $perPage,
                'page' => $page - 1, // Yii usa indice base zero
            ]);

            $users = $usersQuery->offset($pagination->offset)
                ->limit($pagination->limit)
                ->orderBy('id')
                ->all();
            $users = ArrayHelper::index($users, 'id');

            throw new ExtendedException(1751, null, ['success' => true, 'data' => ['groups' => $groups, 'users' => $users + ['user_id' =>  Yii::$app->session->get('user_id')]], 'pagination' => ['currentPage' => (int)$page, 'pageCount' => (int)$pagination->getPageCount(), 'totalCount' => (int)$totalUsers, 'perPage' => (int)$perPage]]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function actionDisableGroup()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $id = Yii::$app->request->post('id');

            if (!is_numeric($id)) {
                throw new ExtendedException('0012');
            }

            $dateTime = new \DateTime();
            $dateTime = $dateTime->format('Y-m-d H:i:s.u');
            $this->disableGroupsRecursevly($id, $dateTime);

            throw new ExtendedException('1754', null, ['success' => true]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e];
        }
    }

    public function actionEnableGroup()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $id = Yii::$app->request->post('id');

            if (!is_numeric($id)) {
                throw new ExtendedException('0012');
            }

            $Group = Group::findOne($id);
            $disabled_at = $Group->disabled_at;
            $this->enableGroupsRecursevly($id, $disabled_at);

            throw new ExtendedException('1755', null, ['success' => true]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        }
    }

    public function actionAddUser()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            parse_str(Yii::$app->request->post()['formdata'], $params);
            $params = $params['User'];
            $Name = $params['name'];
            $Surname = $params['surname'];
            $Ssid = $params['ssid'];
            $Email = $params['email'];
            $storage_size = intval($params['storage_size']);
            $Group_id = intval($params['group_id']);
            $Unit = $params['unit'];
            $Storage_tot = BytesConverter::toBytes($storage_size.$Unit);
            $Role = $params['role'];

            $Agency_id = Yii::$app->session->get('agency_id');

            Validator::validateAddUser($params);

            $Group = Group::findOne($Group_id);
            $Group_storage_tot = $Group->storage_size - $Group->storage_labeled;

            if ($Storage_tot > $Group_storage_tot) {
                throw new ExtendedException('1005');
            }

            $pin = random_int(0, 999999);
            $pin = str_pad($pin, 6, '0', STR_PAD_LEFT); // fa in modo che il numero sia lungo sempre 6 caratteri aggiungendo degli 0 all'inizio

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $this->addUser($Name, $Surname, $Ssid, $Email, $pin, $Role, $Storage_tot, $Agency_id, $Group_id);
            } catch (ExtendedException $e) {
                if (!$e->isSuccessful()) {
                    $transaction->rollback();
                    
                } else {
                    $transaction->commit(); 
                }
                throw $e;
            }

            
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        }
    }

    public function actionGetUser()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $id = Yii::$app->request->post('user_id');

            if (!is_numeric($id)) {
                throw new ExtendedException('0012');
            }

            if (!isset($id)) {
                throw new ExtendedException('0011', ' id: '.$id);
            }
            $user = User::find()
                ->where('id='.$id)
                ->all();

            // Indicizza l'array risultante usando l'ID come chiave
            $user = ArrayHelper::index($user, 'id');

            throw new ExtendedException('1051', null, ['success' => true, 'data' => $user]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        }
    }

    public function actionDisableUser()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $id = Yii::$app->request->post('id');

            if (!is_numeric($id)) {
                throw new ExtendedException('0012');
            }

            $User = User::findOne($id);
            $dateTime = new \DateTime();
            $dateTime = $dateTime->format('Y-m-d H:i:s.u');

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $this->disable([$User], 'users', $dateTime);
            } catch (ExtendedException $e) {
                $result = $e->getData();
                if (!$e->isSuccessful()) {
                    $transaction->rollback();

                    return $result;
                }
            }

            $transaction->commit();
            throw new ExtendedException('1052', null, ['success' => true]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        }
    }

    public function actionEnableUser()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $id = Yii::$app->request->post('id');

            if (!is_numeric($id)) {
                throw new ExtendedException('0012');
            }

            $User = User::findOne($id);

            $transaction = Yii::$app->db->beginTransaction();
            try {
                $this->enable([$User], 'users');
            } catch (ExtendedException $e) {
                $result = $e->getData();
                if (!$e->isSuccessful()) {
                    $transaction->rollback();

                    return $result;
                }
            }

            $transaction->commit();
            throw new ExtendedException('1053', null, ['success' => true]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        }
    }

    public function actionChangeRole()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $id = Yii::$app->request->post('id');

            if (!is_numeric($id)) {
                throw new ExtendedException('0012');
            }

            if ($id == Yii::$app->session->get('user_id')) {
                throw new ExtendedException('1010');
            }
            $changerUser = User::findOne(Yii::$app->session->get('user_id')); // prende l'utente che sta facendo le modifiche
            $role = Yii::$app->request->post('role');

            if (!is_string($role)) {
                throw new ExtendedException('0012');
            }

            $user = User::findOne($id);

            if ($role == 'user') {
                if ($user->group_id === $changerUser->group_id) {
                    throw new ExtendedException('1011');
                }
                $countAdmin = User::find()->where('group_id = '.$user->group_id)->count();
                if ($countAdmin <= 1) {
                    throw new ExtendedException('1705');
                }
            }
            $user->role = $role;
            if (!$user->save()) {
                $modelErrors = $user->getErrors();

                // Formattta gli errori per un messaggio chiaro
                $errorDetail = '';
                foreach ($modelErrors as $attribute => $errors) {
                    $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                }

                throw new ExtendedException('0005', " dell'utente $user->id. Dettagli: {$errorDetail}, username: {$user->username}");
            }
            throw new ExtendedException('1057', null, ['success' => true]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        }
    }

    public function actionGetStorageUsed()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $user_id = Yii::$app->session->get('user_id');
            $user = User::findOne($user_id);
            if (!$user) {
                throw new ExtendedException('1000');
            }

            $storage_used = $user->storage_used;
            throw new ExtendedException('1051', null, ['success' => true, 'storage_used' => $storage_used]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        }
    }

    public function actionChangeStorage()
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            parse_str(Yii::$app->request->post('formdata'), $params);
            $id = intval($params['id']);

            if (!is_numeric($id)) {
                throw new ExtendedException('0012');
            }
            if($id == Yii::$app->session->get('user_id')) { // se l'utente sta provando a cambiarsi la quota da solo
                throw new ExtendedException('1012');
            }

            $type = $params['type'];

            if (!is_string($type)) {
                throw new ExtendedException('0012');
            }

            $type = ucfirst($type);

            $params = $params[$type]; // setta params uguale ai dati dell'utente e basta

            $storageUnit = $params['unit'];

            if (!is_string($storageUnit)) {
                throw new ExtendedException('0012');
            }

            $storage_tot = intval($params['storage_size']).$storageUnit;
            $storage_size = BytesConverter::toBytes($storage_tot);     
            if($storage_size < 0) {
                throw new ExtendedException('1013');
            }

            switch ($type) {
                case 'User':
                    $entity = User::findOne($id);
                    $group = Group::findOne($entity->group_id);
                    if($storage_size > 0) {
                        $entity->storage_dynamic = false;
                    } else {
                        $entity->storage_dynamic = true;
                    }
                    break;
                case 'Group':
                    $entity = Group::findOne($id);
                    $group = Group::findOne($entity->parent_id);
                    $storage_labeled = $entity->storage_labeled;
                    break;
                case 'Agency':
                    $entity = Agency::findOne($id);
                    $storage_labeled = $entity->storage_labeled;
                    break;
                default:
                    throw new ExtendedException('0013');
            }

            if (!$entity) {
                throw new ExtendedException('1000');
            }

            $storage_used = $entity->storage_used;

            if ($storage_size < $storage_used) { // se si sta provando a cambiare la quota totale in un valore minore alla quota utilizzata
                throw new ExtendedException('1006');
            }

            if ($type !== 'Agency' && ($storage_size + ($group->storage_labeled - $entity->storage_size) > $group->storage_size)) { // se la nuova storage_size + la storage_labeled del gruppo senza la vecchia storage_size supera la storage_size del group non va bene
                throw new ExtendedException('1005');
            }
            if ($type !== 'User' && $storage_size < $storage_labeled) {
                throw new ExtendedException('1701');
            }

            $entity->storage_size = $storage_size;

            if (!$entity->save(true, ['storage_size', 'storage_dynamic'])) {
                $modelErrors = $entity->getErrors();

                // Formattta gli errori per un messaggio chiaro
                $errorDetail = '';
                foreach ($modelErrors as $attribute => $errors) {
                    $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                }

                throw new ExtendedException('0005', " dell'utente $entity->id. Dettagli: {$errorDetail}, username: {$entity->username}");
            }
            if(!($entity instanceof Agency)){
                $this->SetStorageSizeUser0(($entity instanceof Group)? $entity->parent_id : $entity->group_id);
            }
            throw new ExtendedException('1058', null, ['success' => true, 'storage_size' => $storage_size]);
        } catch (ExtendedException $e) {
            return $e->getMessageArray();
        }
    }

    public function disable(array $Records, $tableName, $dateTime)
    {
        foreach ($Records as $Record) {
            $Record->enabled = false;
            $Record->disabled_at = $dateTime;

            if (!$Record->save()) {
                // Ottieni tutti gli errori di validazione del modello
                $modelErrors = $Record->getErrors();

                // Formattta gli errori per un messaggio chiaro
                $errorDetail = '';
                foreach ($modelErrors as $attribute => $errors) {
                    $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                }

                throw new ExtendedException('0005', " del $tableName $Record->id. Dettagli: {$errorDetail}, username: {$Record->username}");
            }
        }

        throw new ExtendedException('1052', null, ['success' => true]);
    }

    public function enable(array $Records, $tableName)
    {
        foreach ($Records as $Record) {
            $Record->enabled = true;
            if (!$Record->save()) {
                $modelErrors = $Record->getErrors();

                // Formattta gli errori per un messaggio chiaro
                $errorDetail = '';
                foreach ($modelErrors as $attribute => $errors) {
                    $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                }

                throw new ExtendedException('0005', " del $tableName $Record->id. Dettagli: {$errorDetail}, username: {$Record->username}");
            }
        }

        throw new ExtendedException('1053', null, ['success' => true]);
    }

    public function addGroup(string $name, string $description, int $storage_size, bool $isMain, int $parent_id, int $agency_id)
    {
        try {

            $parent = $parent_id === 0 ? Agency::findOne($parent_id) : Group::findOne($parent_id);
            
            $group = new Group();
            $group->name = $name;
            $group->description = $description;
            $group->storage_used = 0;
            $group->storage_size = $storage_size;
            $group->is_main = $isMain;
            $group->parent_id = $parent_id;
            $group->agency_id = $agency_id;
            

            if (!$group->save(true, ['name', 'description', 'storage_size', 'is_main', 'parent_id', 'agency_id'])) {
                $modelErrors = $group->getErrors();

                // Formattta gli errori per un messaggio chiaro
                $errorDetail = '';
                foreach ($modelErrors as $attribute => $errors) {
                    $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                }

                // Restituisci il messaggio di errore più dettagliato
                throw new ExtendedException('0005', " della tabella groups. Dettagli: {$errorDetail}, name: {$group->name} ");
            }

            $group->tree = ($parent_id === 0 ? '0' : $parent->tree) .',' .$group->id;

            if (!$group->save(true, ['tree'])) {
                $modelErrors = $group->getErrors();

                // Formattta gli errori per un messaggio chiaro
                $errorDetail = '';
                foreach ($modelErrors as $attribute => $errors) {
                    $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                }

                // Restituisci il messaggio di errore più dettagliato
                throw new ExtendedException('0005', " della tabella groups. Dettagli: {$errorDetail}, name: {$group->name} ");
            }
            
            $parent->storage_labeled = $parent->storage_labeled + $group->storage_size;

            if (!$parent->save(true, ['storage_labeled'])) {
                $modelErrors = $group->getErrors();

                // Formattta gli errori per un messaggio chiaro
                $errorDetail = '';
                foreach ($modelErrors as $attribute => $errors) {
                    $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                }

                // Restituisci il messaggio di errore più dettagliato
                throw new ExtendedException('0005', " della tabella groups. Dettagli: {$errorDetail}, name: {$group->name} ");
            }

            $id = $group->id;
            $group = Group::findOne($id);

            throw new ExtendedException('1750', null, ['success' => true, 'group' => $group]);
        } catch (ExtendedException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ExtendedException('0005', ' della tabella groups', ['group' => $group, 'from' => 'try-catch', 'error' => $e->getMessage()]);
        }
    }

    // In AdminController.php, sostituisci la funzione addUser:

    public function addUser(string $name, string $surname, string $ssid, string $email, string $pin, string $role, int $storage_size, int $agency_id, int $group_id)
    {
        try {
            $user = new User();
            $user->enabled = true;
            $user->name = $name;
            $user->surname = $surname;
            $user->ssid = strtoupper($ssid);
            $user->email = $email;
            $user->pin = $pin;
            $user->role = $role;
            $user->storage_used = 0;
            $user->agency_id = $agency_id;
            $user->group_id = $group_id;

            $user->storage_dynamic = $storage_size === 0 || $storage_size === '';

            // 1. TROVA IL GENITORE (Agenzia se group_id=0, Gruppo altrimenti)
            $parent = $group_id === 0 ? Agency::findOne($agency_id) : Group::findOne($group_id);
            if ($parent === null) {
                throw new ExtendedException('1600', ' del gruppo/agenzia genitore');
            }

            if ($user->storage_dynamic) {
                $user->storage_size = 0; // La quota dinamica inizia a 0 e sarà ricalcolata
            } else {
                $user->storage_size = $storage_size;
                // 2. CONTROLLO QUOTA (Utente con quota fissa)
                $available_labeled_space = $parent->storage_size - $parent->storage_labeled;
                if ($user->storage_size > $available_labeled_space) {
                    throw new ExtendedException('1005', ' La quota fissa dell\'utente ('.BytesConverter::fromBytes($user->storage_size).') supera lo spazio etichettato disponibile nel gruppo/Agenzia genitore ('.BytesConverter::fromBytes($available_labeled_space).').');
                }
            }

            // Le chiamate a SetStorageSizeUser0 qui sono state rimosse.
            
            // 3. SALVA IL NUOVO UTENTE
            $transaction = Yii::$app->db->beginTransaction();

            try {
                if (!$user->save(true, ['name', 'surname', 'ssid', 'email', 'pin', 'role', 'storage_size', 'agency_id', 'group_id', 'storage_dynamic'])) {
                    $modelErrors = $user->getErrors();
                    $errorDetail = '';
                    foreach ($modelErrors as $attribute => $errors) {
                        $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
                    }
                    throw new ExtendedException('0005', " della tabella users. Dettagli: {$errorDetail}, codice fiscale: {$user->ssid} ");
                }

                // 4. AGGIORNA QUOTA ETICHETTATA DEL GENITORE (SOLO per utenti con quota fissa)
                if (!$user->storage_dynamic) {
                    $parent->storage_labeled = $parent->storage_labeled + $user->storage_size;

                    if (!$parent->save(true, ['storage_labeled'])) {
                        // In un ambiente reale, qui dovrebbe esserci un rollback della transazione.
                        throw new ExtendedException('0005', 'della tabella users. Dettagli: Errore nell\'aggiornamento della quota etichettata del genitore.');
                    }
                }

                // 5. RICALCOLA QUOTE DEGLI UTENTI DINAMICI (Deve essere l'ultima operazione)
                // SetStorageSizeUser0 ora usa il valore aggiornato di $parent->storage_labeled.
                self::SetStorageSizeUser0($user->group_id);
            } catch (ExtendedException $e) {
                if (!$e->isSuccessful()) {
                    $transaction->rollback();
                    throw $e;
                }
            }

            $transaction->commit();
            Yii::$app->mailer->compose()
                ->setFrom('no-reply@gmail.com')
                ->setTo($email)
                ->setSubject('Invio Pin per primo login')
                ->setTextBody('Questo è il suo pin per effetturare il primo login: '.$pin)
                ->send();

            throw new ExtendedException('1054', 'all riga: '.__LINE__, ['success' => true, 'user' => $user]);
        } catch (ExtendedException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ExtendedException('0005', 'della tabella users', ['model' => $user, 'from' => 'try-catch', 'error' => $e]);
        }
    }

    public function disableGroupsRecursevly($id, $dateTime, $first = false)
    {
        $Group = Group::findOne($id);
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $this->disable([$Group], 'groups', $dateTime);

            $Users = User::find()->where(['group_id' => $id, 'enabled' => true])->all();
            $this->disable($Users, 'users', $dateTime);

            $Groups = Group::find()->where(['parent_id' => $id, 'enabled' => true])->all();
            foreach ($Groups as $Group) {
                $this->disableGroupsRecursevly($Group->id, $dateTime);
            }
        } catch (ExtendedException $e) {
            if (!$e->isSuccessful()) {
                $transaction->rollback();
            }
        }

        $transaction->commit();
    }

    public function enableGroupsRecursevly($id, $disabled_at)
    {
        $transaction = Yii::$app->db->beginTransaction();
        $Group = Group::findOne($id);
        try {
            $this->enable([$Group], 'groups');

            $Users = User::find()->where(['group_id' => $id, 'enabled' => false, 'disabled_at' => $disabled_at])->all();
            $this->enable($Users, 'users');

            $Groups = Group::find()->where(['parent_id' => $id, 'enabled' => false, 'disabled_at' => $disabled_at])->all();
            foreach ($Groups as $Group) {
                $this->enableGroupsRecursevly($Group->id, $disabled_at);
            }
        } catch (ExtendedException $e) {
            if (!$e->isSuccessful()) {
                $transaction->rollback();
                throw $e;
            }
        }

        $transaction->commit();
    }

    public function ChangeStorageUsed($group, $offset)
    {
        $new_storage_used = $group->storage_used + $offset;

        // Protezione: impedisce di salvare un valore negativo (Vincolo check_agency_storage_used)
        if ($new_storage_used < 0) {
            $group->storage_used = 0;
        } else {
            $group->storage_used = $new_storage_used;
        }

        if (!$group->save()) {
            $modelErrors = $group->getErrors();

            // Formattta gli errori per un messaggio chiaro
            $errorDetail = '';
            foreach ($modelErrors as $attribute => $errors) {
                $errorDetail .= " [{$attribute}: ".implode(', ', $errors).']';
            }
            throw new ExtendedException('0005', 'Dettagli: '.$errorDetail);
        }
    }

    public function ChangeStorageUsedRecursevly($group, $offset)
    {
        $currentGroup = $group;
        $initialGroup = $group; // Conserviamo il gruppo di partenza per l'agency_id

        // Risali la gerarchia dei Group finché non si raggiunge la radice (parent_id = 0)
        while ($currentGroup instanceof Group) {
            // 1. Aggiorna e salva storage_used per il gruppo attuale (chiamando ChangeStorageUsed)
            $this->ChangeStorageUsed($currentGroup, $offset);

            // 2. Esci se raggiunto il gruppo radice
            if ($currentGroup->parent_id === 0) {
                break;
            }

            // 3. Passa al genitore
            $currentGroup = Group::findOne($currentGroup->parent_id);
            if ($currentGroup === null) {
                // Interrompi se il genitore non è stato trovato (anomalia)
                break;
            }
        }
    }

    public static function SetStorageSizeUser0($id_group)
    {
        $group = $id_group !== 0 ? Group::findOne($id_group) : Agency::findOne(Yii::$app->session->get('agency_id'));
        if (!$group) {
            throw new ExtendedException('1702', 'Dettagli: Gruppo non trovato per l\'assegnazione della quota dinamica');
        }
        $AllStorageUsed = 0;
        $user0 = User::findAll(['storage_dynamic' => true, 'group_id' => $id_group]);
        if (!$user0) {
            return;
        }
        foreach ($user0 as $user) {
            $AllStorageUsed += $user->storage_used;
        }
        foreach ($user0 as $user) {
            $user->storage_size = $group->storage_size - $group->storage_labeled - ($AllStorageUsed - $user->storage_used);
            if ($user->storage_size < $user->storage_used) {
                throw new ExtendedException('1007', 'per l\'utente '.$user->username.'');
            }
            if (!$user->save()) {
                throw new ExtendedException('0005', 'Dettagli: Errore durante l\'aggiornamento dell\'utente per l\'assegnazione della quota');
            }
        }
    }

    private function GetAncestorsStorageLog($group)
    {
        // Ricarico l'oggetto per assicurarmi di avere i dati più freschi dal DB
        if ($group instanceof Group) {
            $current = Group::findOne($group->id);
        } elseif ($group instanceof Agency) {
            $current = Agency::findOne($group->id);
        } else {
            return [];
        }

        $log = [];
        $initialGroup = $current;
        $agency = null;

        // 1. Risali la gerarchia dei Group
        while ($current instanceof Group) {
            // Registra lo stato corrente del Gruppo
            $log[] = [
                'id' => $current->id,
                'name' => $current->name,
                'type' => 'Group',
                'storage_used' => (int) $current->storage_used,
                'storage_used_readable' => BytesConverter::fromBytes($current->storage_used),
                'parent_id' => $current->parent_id,
            ];

            if ($current->parent_id === 0) {
                // Se raggiunge la radice dei gruppi, cerca l'agenzia
                $agency = Agency::findOne($current->agency_id);
                break;
            }

            // Passa al genitore e ricarica il modello dal DB
            $current = Group::findOne($current->parent_id);
            if ($current === null) {
                break; // Anomalia o fine della catena
            }
        }

        // 2. Aggiungi l'Agenzia, se non è il gruppo di partenza
        if ($initialGroup instanceof Agency) {
            $agency = $initialGroup;
        }

        if ($agency) {
            $log[] = [
                'id' => $agency->id,
                'name' => 'Agency (ID: '.$agency->id.')',
                'type' => 'Agency',
                'storage_used' => (int) $agency->storage_used,
                'storage_used_readable' => BytesConverter::fromBytes($agency->storage_used),
                'parent_id' => null, // L'Agenzia è la radice
            ];
        }

        // Ordina dall'Agenzia (radice) fino al gruppo di partenza
        return array_reverse($log);
    }
}
