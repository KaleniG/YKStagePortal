<?php

namespace app\controllers;

use Yii;
use DateTime;
use Throwable;
use yii\db\ActiveRecord;
use yii\web\Controller;
use yii\web\Response;
use yii\web\UploadedFile;
use yii\web\NotFoundHttpException;
use app\components\ExtendedException;
use app\components\SessionUtilities;
use app\components\Validator;
use app\jobs\DeleteChunksJob;
use app\models\File;
use app\models\Version;
use app\models\Folder;
use app\models\FileType;
use app\models\Chunk;
use app\models\Link;
use app\models\User;

class StorageController extends Controller
{
  private static $baseUploadPath;

  public function __construct($id, $module, $config = [])
  {
    parent::__construct($id, $module, $config);

    StorageController::$baseUploadPath = Yii::getAlias("@www/storage");
  }

  public static function GetPathFromHash($hash)
  {
    return substr($hash, 0, 2) . "/" . substr($hash, 2, 2) . "/" . substr($hash, 4, 3);
  }

  public static function RevertVersion(Version $version)
  {
    $file = $version->file;
    if (!$file) {
      throw new ExtendedException(4009);
    }

    $links = $version->links ?? [];

    $chunkFilesToDelete = [];
    foreach ($links as $link) {
      $chunk = $link->chunk;
      if (!$chunk) {
        throw new ExtendedException(4044);
      }

      if (!$link->delete()) {
        throw new ExtendedException(4050, implode(", ", $link->getFirstErrors()));
      }

      $filepath = StorageController::$baseUploadPath . "/" . StorageController::GetPathFromHash($chunk->hash) . "/" . $chunk->hash;
      if ($filepath) {
        $chunkFilesToDelete[] = [
          "path" => $filepath,
          "hash" => $chunk->hash
        ];
      }
    }

    // Update user + group + agency
    StorageController::UpdateStorageUsed($file->user->id, -$version->size);

    // Delete version
    if (!$version->delete()) {
      throw new ExtendedException(4047, implode(", ", $version->getFirstErrors()));
    }

    // Update or remove file
    if (!$file->currentVersion) {
      if (!$file->delete()) {
        throw new ExtendedException(4062, implode(", ", $file->getFirstErrors()));
      }
    } else {
      $new = $file->currentVersion;
      $file->modified_at = $new->modified_at;
      $file->size = $new->size;
      $file->parts = $new->parts;
      $file->complete = $new->complete;

      if (
        !$file->validate(["modified_at", "size", "parts", "complete"]) ||
        !$file->save(false, ["modified_at", "size", "parts", "complete"])
      ) {
        throw new ExtendedException(4002, implode(", ", $file->getFirstErrors()));
      }
    }

    // Queue deletion
    Yii::$app->queue->push(new DeleteChunksJob([
      "files" => $chunkFilesToDelete,
    ]));
  }

  private static function UpdateStorageUsed($user_id, $size_offset)
  {
    if (!$user_id) {
      throw new ExtendedException(1000);
    }

    $user = User::findOne($user_id);
    if (!$user) {
      throw new ExtendedException(1000);
    }

    // User
    $user->storage_used += $size_offset;
    if (!$user->validate(["storage_used"]) || !$user->save(false, ["storage_used"])) {
      throw new ExtendedException(4027, implode(", ", $user->getFirstErrors()));
    }

    // Groups up the tree
    $group = $user->group;
    while ($group && $group->id != 0) {
      $group->storage_used += $size_offset;
      if (!$group->validate(["storage_used"]) || !$group->save(false, ["storage_used"])) {
        throw new ExtendedException(4029, implode(", ", $group->getFirstErrors()));
      }
      $group = $group->parent;
    }

    if (!$group) {
      throw new ExtendedException(4028);
    }

    // Agency
    $agency = $user->agency;
    if (!$agency) {
      throw new ExtendedException(1600);
    }

    $agency->storage_used += $size_offset;
    if (!$agency->validate(["storage_used"]) || !$agency->save(false, ["storage_used"])) {
      throw new ExtendedException(4030, implode(", ", $agency->getFirstErrors()));
    }

    AdminController::SetStorageSizeUser0($user->group_id);
  }

  public static function DeleteFile(int $file_id)
  {
    if (!$file_id) {
      throw new ExtendedException(4060, null, ["type" => "logic"]);
    }

    $file = File::findOne($file_id);
    if (!$file) {
      throw new ExtendedException(4009);
    }

    $links = $file->links ?? [];

    $versions = $file->versions;
    if (!$versions && $file->complete) {
      throw new ExtendedException(4061);
    }

    $fileVersionsSize = 0;
    foreach ($versions as $version) {
      $fileVersionsSize += $version->size;
    }

    $user = $file->user;
    if (!$user) {
      throw new ExtendedException(1000);
    }

    $chunkFilesToDelete = [];

    $transaction = Yii::$app->db->beginTransaction();
    try {
      foreach ($links as $link) {
        $chunk = $link->chunk;

        if (!$chunk && $file->complete) {
          throw new ExtendedException(4044);
        }

        if (!$link->delete()) {
          $errors = implode(", ", $link->getFirstErrors());
          throw new ExtendedException(4050, $errors);
        }

        $filepath = StorageController::$baseUploadPath . "/" . StorageController::GetPathFromHash($chunk->hash) . "/" . $chunk->hash;
        if ($filepath) {
          $chunkFilesToDelete[] = [
            "path" => $filepath,
            "hash" => $chunk->hash
          ];
        }
      }

      $versionsSize = 0;
      foreach ($versions as $version) {
        $versionsSize += $version->size;
        if (!$version->delete()) {
          $errors = implode(", ", $version->getFirstErrors());
          throw new ExtendedException(4047, $errors);
        }
      }

      if (!$file->delete()) {
        $errors = implode(", ", $file->getFirstErrors());
        throw new ExtendedException(4062, $errors);
      }

      StorageController::UpdateStorageUsed($user->id, -$versionsSize);

      $transaction->commit();
    } catch (ExtendedException $e) {
      $transaction->rollBack();
      throw $e;
    }

    // Schedule chunks deletion
    Yii::$app->queue->push(new DeleteChunksJob([
      "files" => $chunkFilesToDelete,
    ]));
    throw new ExtendedException(4063, null, ["success" => true]);
  }

  public function actionUpload()
  {
    return $this->render("upload");
  }

  public function actionCopy()
  {
    return $this->render("copy");
  }

  public function actionRename()
  {
    return $this->render("rename");
  }

  public function actionMove()
  {
    return $this->render("move");
  }

  public function actionDownload()
  {
    return $this->render("download");
  }

  public function actionDelete()
  {
    return $this->render("delete");
  }

  public function actionVersions($file_id)
  {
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

    $file = File::findOne($file_id);

    if (!$file) {
      throw new NotFoundHttpException("Invalido URL");
    }

    $versions = $file->versions;
    if (!$file) {
      throw new NotFoundHttpException("Risorsa not notrovata: versione");
    }

    $device = $file->device;
    if (!$file) {
      throw new NotFoundHttpException("Risorsa not notrovata: dispositivo");
    }

    return $this->render(
      "versions",
      [
        "file" => $file,
        "versions" => $versions,
        "device" => $device
      ]
    );
  }

  public static function GetIncompleteFilePartsToLoad(ActiveRecord $existing_file, ActiveRecord $version, array $updated_file)
  {
    $links = $version->links;
    if (!$links) {
      throw new ExtendedException(4049);
    }

    $missingParts = []; // For the missing physical chunk files

    // Function for handling missing chunk ranges
    $addPart = function (array &$ranges, int $index) {
      if (empty($ranges)) {
        $ranges[] = $index;
        return;
      }

      $last = &$ranges[count($ranges) - 1];

      // Extend existing single value to range
      if (is_int($last) && $last === $index - 1) {
        $last = [$last, $index];
        return;
      }

      // Extend existing range
      if (is_array($last) && $last[1] === $index - 1) {
        $last[1] = $index;
        return;
      }

      // Otherwise start a new block
      $ranges[] = $index;
    };

    $loadedCount = 0;
    $securityIndex = 0;
    $remainingAfter = 0;
    foreach ($links as $link) {
      // The parts that are missing between the already loaded parts are saved
      while ((int)$link->part !== $securityIndex) {
        $addPart($missingParts, $securityIndex);
        $securityIndex++;
      }

      $chunk = $link->chunk;
      if (!$chunk) {
        throw new ExtendedException(4044);
      }

      $filepath = StorageController::$baseUploadPath . "/" . StorageController::GetPathFromHash($chunk->hash) . "/" . $chunk->hash;
      // The parts of which actual physical file is missing are saved
      if (!file_exists($filepath)) $addPart($missingParts, $securityIndex);
      // Strangely the only way to understand wether the part is loaded, here the loaded count is increased
      else $loadedCount++;

      $securityIndex++;
    }

    // The last part at which the upload ended
    $remainingAfter = $securityIndex;

    $isPseudoComplete = ($remainingAfter === (int)($updated_file["parts"] - 1));
    if ($isPseudoComplete) {
      // But if it is the last part and there are no missing chunks or parts then the file wasn't actually incomplete
      if (!empty($missingParts)) {
        $now = (new DateTime())->format(DateTime::ATOM);

        $existing_file->complete = true;
        $existing_file->uploaded_at = $now;
        if (
          !$existing_file->validate(["complete", "uploaded_at"]) ||
          !$existing_file->save(false, ["complete", "uploaded_at"])
        ) {
          $errors = implode(", ", $existing_file->getFirstErrors());
          throw new ExtendedException(4002, $errors);
        }

        $version = $existing_file->currentVersion;
        if (!$version) {
          throw new ExtendedException(4042);
        }

        $version->complete = true;
        $version->uploaded_at = $existing_file->uploaded_at;
        if (!$version->validate(["complete", "uploaded_at"]) || !$version->save(false, ["complete", "uploaded_at"])) {
          $errors = implode(", ", $version->getFirstErrors());
          throw new ExtendedException(4041, $errors);
        }

        throw new ExtendedException(4081, null, ["success" => true, "falsely_incomplete" => true]); // restored is missing here: TODO
      }
    }

    // If there are more parts then the parts of the actual file then it's an error
    if ($remainingAfter > $updated_file["parts"] - 1) {
      throw new ExtendedException(4082);
    }

    // Going trough the remaining parts in the file to complete and see wether the chunk for them already exists
    for ($i = $remainingAfter; $i < $updated_file["parts"]; $i++) {
      $addPart($missingParts, $i);
    }

    return [
      "missing_parts" => $missingParts,
      "loaded_count" => $loadedCount
    ];
  }

  public static function HandleExistingFileUpload(ActiveRecord $user, ActiveRecord $existing_file, array $updated_file)
  {
    $user = User::findOne($user->id);
    if (!$user) {
      throw new ExtendedException(1000);
    }

    $deletedFile = $existing_file->deleted;

    $identicFile =
      strtotime($existing_file->modified_at) == strtotime($updated_file["modified_at"]) &&
      $existing_file->size == $updated_file["size"] &&
      $existing_file->parts == $updated_file["parts"];

    $incompleteFile = $existing_file->complete === false;

    // Restoring the file from the deleted files if deleted
    if ($deletedFile) $existing_file->deleted = false;

    if ($identicFile) {
      // The identical file may be deleted 
      if ($deletedFile) {
        if (!$existing_file->validate(["deleted"]) || !$existing_file->save(false, ["deleted"])) {
          $errors = implode(", ", $existing_file->getFirstErrors());
          throw new ExtendedException(4002, $errors);
        }
      }

      // Or incomplete
      if ($incompleteFile) {
        $version = $existing_file->currentVersion;
        if (!$version) throw new ExtendedException(4042);

        // Getting the part list of chunk to file/version records to fill in and chunks to upload
        $fileChunksToLoad = StorageController::GetIncompleteFilePartsToLoad($existing_file, $version, $updated_file);

        // Returning the version_id which is needed to the subsequent requests to complete the version of the file
        // missing_chunks is sent to identify the parts for which the requests are to be sent
        // loaded_count is needed for progress status in percentage
        throw new ExtendedException(4065, null, [
          "success" => true,
          "name" => $existing_file->name,
          "size" => $existing_file->size,
          "deleted" => $existing_file->deleted,
          "uploaded_at" => $existing_file->uploaded_at,
          "created_at" => $existing_file->created_at,
          "modified_at" => $existing_file->modified_at,
          "deleted_at" => $existing_file->deleted_at,
          "restored_at" => $existing_file->restored_at,
          "folder_id" => $existing_file->folder_id,
          "device_id" => $existing_file->device_id,
          "user_id" => $existing_file->user_id,
          "version_id" => $version->id,
          "incomplete" => true,
          "missing_parts" => $fileChunksToLoad["missing_parts"],
          "loaded_count" => $fileChunksToLoad["loaded_count"],
          "restored" => $deletedFile
        ]);
      }

      // The file beign removed from deleted files is a success case
      if ($deletedFile) throw new ExtendedException(4034, null, ["success" => true, "restored" => true]);

      // When it is just the same file then it's an error
      else throw new ExtendedException(4039, null, ["type" => "logic"]);
    } else {
      // If the file is not identical then it is a new version, an update
      if ($user->storage_used + $updated_file["size"] > $user->storage_size) {
        throw new ExtendedException(4023, null, ["type" => "logic"]);
      }

      $existing_file->modified_at = $updated_file["modified_at"];
      $existing_file->size = $updated_file["size"];
      $existing_file->parts = $updated_file["parts"];
      $existing_file->complete = false;

      // Maybe add based upon wether the file is deleted or not, the "deleted" param i mean: TODO
      if (
        !$existing_file->validate(["deleted", "modified_at", "size", "parts", "complete"]) ||
        !$existing_file->save(false, ["deleted", "modified_at", "size", "parts", "complete"])
      ) {
        $errors = implode(", ", $existing_file->getFirstErrors());
        throw new ExtendedException(4002, $errors);
      }

      $version = new Version();
      $version->size = $existing_file->size;
      $version->parts = $existing_file->parts;
      $version->file_id = $existing_file->id;
      $version->complete = false;
      $version->modified_at = $existing_file->modified_at;

      if (!$version->save()) {
        $errors = implode(", ", $version->getFirstErrors());
        throw new ExtendedException(4041, $errors);
      }

      // Adding the storage used by the new version to the user, its groups and the agency
      StorageController::UpdateStorageUsed($user->id, $version->size);

      // Returning the version_id which is needed to the subsequent requests to send the updated parts of the file
      // Differently from file completion only missing_chunk is sent since there is no necessety to give a progress status given by the amount of loaded chunks
      throw new ExtendedException(4066, null, [
        "success" => true,
        "name" => $existing_file->name,
        "size" => $existing_file->size,
        "deleted" => $existing_file->deleted,
        "uploaded_at" => $existing_file->uploaded_at,
        "created_at" => $existing_file->created_at,
        "modified_at" => $existing_file->modified_at,
        "deleted_at" => $existing_file->deleted_at,
        "restored_at" => $existing_file->restored_at,
        "folder_id" => $existing_file->folder_id,
        "device_id" => $existing_file->device_id,
        "user_id" => $existing_file->user_id,
        "version_id" => $version->id,
        "new_version" => true,
        "restored" => $deletedFile
      ]);
    }
  }

  public static function HandleNewFileUpload(ActiveRecord $user, ActiveRecord $folder, array $new_file)
  {
    $user = User::findOne($user->id);
    if (!$user) {
      throw new ExtendedException(1000);
    }

    if ($user->storage_used + $new_file["size"] > $user->storage_size) {
      throw new ExtendedException(4023, null, ["type" => "logic"]);
    }

    $extension = strtolower(pathinfo($new_file["name"], PATHINFO_EXTENSION));
    $file_type = FileType::findOne(["extension" => $extension]) ?? FileType::findOne(["id" => 0]);

    $file = new File();
    $file->name = $new_file["name"];
    $file->parts = $new_file["parts"];
    $file->size = $new_file["size"];
    $file->complete = false;
    $file->modified_at = $new_file["modified_at"];
    $file->created_at = $new_file["modified_at"];
    $file->is_bigdata = $file_type->is_bigdata ?? false;
    $file->is_image = $file_type->is_image ?? false;
    $file->type_id = $file_type->id ?? 0;
    $file->folder_id = $folder->id;
    $file->device_id = $folder->device_id;
    $file->user_id = $folder->user_id;

    if (!$file->save()) {
      $errors = implode(", ", $file->getFirstErrors());
      throw new ExtendedException(4002, $errors);
    }

    $version = new Version();
    $version->size = $file->size;
    $version->parts = $file->parts;
    $version->file_id = $file->id;
    $version->complete = false;
    $version->modified_at = $file->modified_at;

    if (!$version->save()) {
      $errors = implode(", ", $version->getFirstErrors());
      throw new ExtendedException(4041, $errors);
    }

    // Adding the storage used by the new file to the user, its groups and the agency
    StorageController::UpdateStorageUsed($user->id, $version->size);

    // Returning the version_id which is needed to the subsequent requests to send the file parts
    throw new ExtendedException(4064, null, [
      "success" => true,
      "new_file" => true,
      "name" => $file->name,
      "size" => $file->size,
      "deleted" => $file->deleted,
      "uploaded_at" => $file->uploaded_at,
      "created_at" => $file->created_at,
      "modified_at" => $file->modified_at,
      "deleted_at" => $file->deleted_at,
      "restored_at" => $file->restored_at,
      "folder_id" => $file->folder_id,
      "device_id" => $file->device_id,
      "user_id" => $file->user_id,
      "version_id" => $version->id
    ]);
  }

  public function actionRegisterFiles()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    $transaction = Yii::$app->db->beginTransaction();
    try {
      $folder_id = Yii::$app->request->post("folder_id");

      // Decoding the JSON encoded files array
      $json = Yii::$app->request->post("files");
      if ($json === null) throw new ExtendedException(4077, null, ["type" => "logic"]);
      $files = json_decode($json, true);
      if (json_last_error() !== JSON_ERROR_NONE) throw new ExtendedException(4084, "JSON invalido: " . json_last_error_msg());

      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckRegisterFilesRequest($folder_id, $files, $attempts);

      $folder = Folder::findOne($folder_id);
      if (!$folder) {
        throw new ExtendedException(4001);
      }

      $user = $folder->user;
      if (!$user) {
        throw new ExtendedException(1000);
      }

      $resultData = [];
      foreach ($files as $file) {
        // Formatting the modified_at timestamp to use timezones
        $dt = (new DateTime())->setTimestamp((int)($file["modified_at"] / 1000));
        $file["modified_at"] = $dt->format(DateTime::ATOM);

        // Handling file update or new file upload
        $existingFile = File::findOne(["name" => $file["name"], "folder_id" => $folder_id]);
        try {
          if ($existingFile) StorageController::HandleExistingFileUpload($user, $existingFile, $file);
          else StorageController::HandleNewFileUpload($user, $folder, $file);
        } catch (ExtendedException $inner) {
          if ($inner->isSuccessful()) $resultData[] = $inner->getData();
          else throw $inner;
        }
      }

      throw new ExtendedException(4083, null, ["success" => true, "data" => $resultData]);
    } catch (ExtendedException $e) {
      if ($e->isSuccessful()) $transaction->commit();
      else $transaction->rollBack();
      return $e->getMessageArray();
    } catch (Throwable $e) {
      $transaction->rollBack();
      return (new ExtendedException(4090, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionUploadChunk()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    $version = null;

    $transaction = Yii::$app->db->beginTransaction();
    try {
      $version_id = Yii::$app->request->post("version_id");
      $part = Yii::$app->request->post("part");
      $chunk_file = UploadedFile::getInstanceByName("chunk");
      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckUploadChunkRequest($version_id, $part, $chunk_file, $attempts);

      $version = Version::findOne($version_id);
      if (!$version) {
        throw new ExtendedException(4042);
      }

      $file = $version->file;
      if (!$file) {
        throw new ExtendedException(4009);
      }

      if (!file_exists($chunk_file->tempName)) {
        throw new ExtendedException(4085, $chunk_file->tempName);
      }

      $upperHash = strtoupper(hash_file("sha512", $chunk_file->tempName));

      $chunk = Chunk::findOne(["hash" => $upperHash]);
      if (!$chunk) {
        $chunk = new Chunk();
        $chunk->hash = $upperHash;
        $chunk->size = $chunk_file->size;
        if (!$chunk->save()) {
          $errors = implode(", ", $chunk->getFirstErrors());
          throw new ExtendedException(4006, $errors);
        }
      }

      $link = new Link();
      $link->chunk_id = $chunk->id;
      $link->part = $part;
      $link->version_id = $version->id;
      $link->file_id = $file->id;
      $link->folder_id = $file->folder_id;
      $link->device_id = $file->device_id;
      $link->user_id = $file->user_id;
      if (!$link->save()) {
        throw new ExtendedException(4017);
      }

      $chunkUploadPath = StorageController::$baseUploadPath . "/" . StorageController::GetPathFromHash($upperHash);
      if (!is_dir($chunkUploadPath)) {
        if (!mkdir($chunkUploadPath, 0775, true)) throw new ExtendedException(4003);
      }

      if (!$chunk_file->saveAs($chunkUploadPath . "/" . $upperHash)) {
        throw new ExtendedException(4007);
      }

      throw new ExtendedException(4054, null, ["success" => true]);
    } catch (ExtendedException $e) {
      if ($e->isSuccessful()) {
        $transaction->commit();
      } else {
        $transaction->rollBack();
        if ($attempts >= 3 && !is_null($version)) {
          $version = Version::findOne($version->id);
          try {
            if ($version) StorageController::RevertVersion($version);
          } catch (ExtendedException $sinner) {
            return $sinner->getMessageArray();
          } catch (Throwable $sinner) {
            return (new ExtendedException(4124, $sinner->getMessage()))->getMessageArray();
          }
        }
      }
      return $e->getMessageArray();
    } catch (Throwable $e) {
      $transaction->rollBack();
      if ($attempts >= 3 && !is_null($version)) {
        $version = Version::findOne($version->id);
        try {
          if ($version) StorageController::RevertVersion($version);
        } catch (ExtendedException $sinner) {
          return $sinner->getMessageArray();
        } catch (Throwable $sinner) {
          return (new ExtendedException(4124, $sinner->getMessage()))->getMessageArray();
        }
      }
      return (new ExtendedException(4069, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionUploadFile()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    $fileHandle = null;

    $transaction = Yii::$app->db->beginTransaction();
    try {
      $file_blob = UploadedFile::getInstanceByName("file");
      $version_id = Yii::$app->request->post("version_id");
      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckUploadFileRequest($file_blob, $version_id, $attempts);

      $version = Version::findOne($version_id);
      if (!$version) {
        throw new ExtendedException(4042);
      }

      $file = $version->file;
      if (!$file) {
        throw new ExtendedException(4009);
      }

      $chunkSize = 2 * 1024 * 1024; // 2 MB
      $tmpPath = $file_blob->tempName;

      $chunkIndex = 0;
      try {
        $fileHandle = fopen($tmpPath, "rb");
        if ($fileHandle === false) throw new ExtendedException(4116);

        while (!feof($fileHandle)) {
          $chunkData = fread($fileHandle, $chunkSize);
          $bytesRead = strlen($chunkData);
          if ($bytesRead == 0) continue;
          $upperHash = strtoupper(hash('sha256', $chunkData));

          $chunk = Chunk::findOne(["hash" => $upperHash]);
          if (!$chunk) {
            $chunk = new Chunk();
            $chunk->hash = $upperHash;
            $chunk->size = $bytesRead;
            if (!$chunk->save()) {
              $errors = implode(", ", $chunk->getFirstErrors());
              throw new ExtendedException(4006, $errors);
            }
          }

          $link = new Link();
          $link->chunk_id = $chunk->id;
          $link->part = $chunkIndex;
          $link->version_id = $version->id;
          $link->file_id = $file->id;
          $link->folder_id = $file->folder_id;
          $link->device_id = $file->device_id;
          $link->user_id = $file->user_id;
          if (!$link->save()) {
            throw new ExtendedException(4017);
          }

          $chunkUploadPath = StorageController::$baseUploadPath . "/" . StorageController::GetPathFromHash($upperHash);
          if (!is_dir($chunkUploadPath)) {
            if (!mkdir($chunkUploadPath, 0775, true)) throw new ExtendedException(4003);
          }

          if (!file_put_contents($chunkUploadPath . "/" . $upperHash, $chunkData)) {
            throw new ExtendedException(4007);
          }

          $chunkIndex++;
        }
        throw new ExtendedException(4120, null, ["success" => true]);
      } catch (ExtendedException $inner) {
        if (!fclose($fileHandle)) throw new ExtendedException(4121);
        throw $inner;
      }
    } catch (ExtendedException $e) {
      if ($e->isSuccessful()) {
        $transaction->commit();
      } else {
        $transaction->rollBack();
        if ($attempts >= 3 && !is_null($version)) {
          $version = Version::findOne($version->id);
          try {
            if ($version) StorageController::RevertVersion($version);
          } catch (ExtendedException $sinner) {
            return $sinner->getMessageArray();
          } catch (Throwable $sinner) {
            return (new ExtendedException(4124, $sinner->getMessage()))->getMessageArray();
          }
        }
      }
      return $e->getMessageArray();
    } catch (Throwable $e) {
      $transaction->rollBack();
      if ($attempts >= 3 && !is_null($version)) {
        $version = Version::findOne($version->id);
        try {
          if ($version) StorageController::RevertVersion($version);
        } catch (ExtendedException $sinner) {
          return $sinner->getMessageArray();
        } catch (Throwable $sinner) {
          return (new ExtendedException(4124, $sinner->getMessage()))->getMessageArray();
        }
      }
      return (new ExtendedException(4119, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionValidateUploads()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    $transaction = Yii::$app->db->beginTransaction();
    try {
      // Decoding the JSON encoded files array
      $json = Yii::$app->request->post("files");
      if ($json === null) throw new ExtendedException(4077, null, ["type" => "logic"]);
      $files = json_decode($json, true);
      if (json_last_error() !== JSON_ERROR_NONE) throw new ExtendedException(4084, "JSON invalido: " . json_last_error_msg());

      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckValidateUploadsRequest($files, $attempts);

      foreach ($files as $file) {
        $version = Version::findOne($file["version_id"]);
        if (!$version) {
          throw new ExtendedException(4042);
        }

        $file = $version->file;
        if (!$file) {
          throw new ExtendedException(4009);
        }

        $now = (new DateTime())->format(DateTime::ATOM);

        $version->complete = true;
        $version->uploaded_at = $now;
        if (!$version->validate(["complete", "uploaded_at"]) || !$version->save(false, ["complete", "uploaded_at"])) {
          $errors = implode(", ", $version->getFirstErrors());
          throw new ExtendedException(4041, $errors);
        }

        $file->complete = true;
        $file->uploaded_at = $version->uploaded_at;
        if (!$file->validate(["complete", "uploaded_at"]) || !$file->save(false, ["complete", "uploaded_at"])) {
          $errors = implode(", ", $file->getFirstErrors());
          throw new ExtendedException(4002, $errors);
        }
      }

      throw new ExtendedException(4089, null, ["success" => true]);
    } catch (ExtendedException $e) {
      if ($e->isSuccessful()) {
        $transaction->commit();
      } else {
        $transaction->rollBack();
        if ($attempts >= 3) {
          foreach ($files as $file) {
            $version = Version::findOne($file["version_id"]);
            try {
              if ($version) StorageController::RevertVersion($version);
            } catch (ExtendedException $sinner) {
              return $sinner->getMessageArray();
            } catch (Throwable $sinner) {
              return (new ExtendedException(4124, $sinner->getMessage()))->getMessageArray();
            }
          }
        }
      }
      return $e->getMessageArray();
    } catch (Throwable $e) {
      $transaction->rollBack();
      if ($attempts >= 3) {
        foreach ($files as $file) {
          $version = Version::findOne($file["version_id"]);
          try {
            if ($version) StorageController::RevertVersion($version);
          } catch (ExtendedException $sinner) {
            return $sinner->getMessageArray();
          } catch (Throwable $sinner) {
            return (new ExtendedException(4124, $sinner->getMessage()))->getMessageArray();
          }
        }
      }
      return (new ExtendedException(4091, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionRevertFileUploads()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    $transaction = Yii::$app->db->beginTransaction();
    try {
      // Decoding the JSON encoded files array
      $json = Yii::$app->request->post("version_ids");
      if ($json === null) throw new ExtendedException(4077, null, ["type" => "logic"]);
      $version_ids = json_decode($json, true);
      if (json_last_error() !== JSON_ERROR_NONE) throw new ExtendedException(4084, "JSON invalido: " . json_last_error_msg());

      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckRevertFileUploadsRequest($version_ids, $attempts);

      foreach ($version_ids as $version_id) {
        $version = Version::findOne($version_id);
        if (!$version) {
          throw new ExtendedException(4042);
        }

        try {
          StorageController::RevertVersion($version);
        } catch (ExtendedException $inner) {
          if ($attempts < 3) throw $inner;
          else {
            $file = $version->file;
            if (!$file) {
              throw new ExtendedException(4009);
            }

            $version->complete = false;
            if (!$version->validate(["complete"]) || !$version->save(false, ["complete"])) {
              $errors = implode(", ", $version->getFirstErrors());
              throw new ExtendedException(4041, $errors);
            }

            $file->complete = false;
            if (!$file->validate(["complete"]) || !$file->save(false, ["complete"])) {
              $errors = implode(", ", $file->getFirstErrors());
              throw new ExtendedException(4002, $errors);
            }
          }
        }
      }

      throw new ExtendedException(4095, null, ["success" => true]);
    } catch (ExtendedException $e) {
      if ($e->isSuccessful()) $transaction->commit();
      else $transaction->rollBack();
      return $e->getMessageArray();
    } catch (Throwable $e) {
      $transaction->rollBack();
      return (new ExtendedException(4094, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionRenameFile()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    try {
      $file_id = Yii::$app->request->post("file_id");
      $name = Yii::$app->request->post("name");
      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckRenameFileRequest($file_id, $name, $attempts);

      $file = File::findOne($file_id);
      if (!$file) {
        throw new ExtendedException(4009);
      }

      if ($file->name === $name) {
        throw new ExtendedException(4036, null, ["success" => true]);
      }

      if (File::findOne(["folder_id" => $file->folder_id, "name" => $name])) {
        throw new ExtendedException(4010);
      }

      $file->name = $name;
      if (!$file->validate(["name"]) || !$file->save(false, ["name"])) {
        $errors = implode(", ", $file->getFirstErrors());
        throw new ExtendedException(4002, $errors);
      }
      throw new ExtendedException(4037, null, ["success" => true]);
    } catch (ExtendedException $e) {
      return $e->getMessageArray();
    } catch (Throwable $e) {
      return (new ExtendedException(4071, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionMoveFiles()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    $transaction = Yii::$app->db->beginTransaction();
    try {
      // Decoding the JSON encoded files array
      $json = Yii::$app->request->post("file_ids");
      if ($json === null) throw new ExtendedException(4077, null, ["type" => "logic"]);
      $file_ids = json_decode($json, true);
      if (json_last_error() !== JSON_ERROR_NONE) throw new ExtendedException(4084, "JSON invalido: " . json_last_error_msg());

      $folder_id = Yii::$app->request->post("folder_id");
      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckMoveFilesRequest($file_ids, $folder_id, $attempts);

      foreach ($file_ids as $file_id) {
        $file = File::findOne($file_id);
        if (!$file) {
          throw new ExtendedException(4042);
        }

        if ($file->folder_id == $folder_id) {
          throw new ExtendedException(4036, null, ["success" => true]);
        }

        if (File::findOne(["name" => $file->name, "folder_id" => $folder_id])) {
          throw new ExtendedException(4010);
        }

        $srcFolder = $file->folder;
        if (!$srcFolder) {
          throw new ExtendedException(4001);
        }

        $dstFolder = Folder::findOne($folder_id);
        if (!$dstFolder) {
          throw new ExtendedException(4001);
        }

        $file->folder_id = $dstFolder->id;

        $device_changed = false;
        $user_changed = false;

        if ($file->device_id !== $dstFolder->device_id) {
          $device_changed = true;
          $file->device_id = $dstFolder->device_id;
        }

        if ($file->user_id !== $dstFolder->user_id) {
          $user_changed = true;
          $file->user_id = $dstFolder->user_id;
        }

        if (!$file->validate(["folder_id", "device_id", "user_id"]) || !$file->save(false, ["folder_id", "device_id", "user_id"])) {
          $errors = implode(", ", $file->getFirstErrors());
          throw new ExtendedException(4002, $errors);
        }

        // Update links
        foreach ($file->links as $link) {
          $link->folder_id = $dstFolder->id;
          if ($device_changed) $link->device_id = $dstFolder->device_id;
          if ($user_changed) $link->user_id = $dstFolder->user_id;

          if (!$link->validate(["folder_id", "device_id", "user_id"]) || !$link->save(false, ["folder_id", "device_id", "user_id"])) {
            $errors = implode(", ", $link->getFirstErrors());
            throw new ExtendedException(4017, $errors);
          }
        }

        // User changes
        if ($dstFolder->user_id !== $srcFolder->user_id) {
          $oldUser = $srcFolder->user;
          $newUser = $dstFolder->user;

          if ($newUser->agency_id !== $oldUser->agency_id) {
            throw new ExtendedException(4031);
          }

          if ($newUser->storage_used + $file->size > $newUser->storage_size) {
            throw new ExtendedException(4023);
          }

          $oldUser->storage_used -= $file->size;
          $newUser->storage_used += $file->size;

          if (!$oldUser->validate("storage_used") || !$oldUser->save(false, ["storage_used"])) {
            $errors = implode(", ", $oldUser->getFirstErrors());
            throw new ExtendedException(4027, $errors);
          }

          if (!$newUser->validate("storage_used") || !$newUser->save(false, ["storage_used"])) {
            $errors = implode(", ", $newUser->getFirstErrors());
            throw new ExtendedException(4027, $errors);
          }

          // Group changes
          if ($newUser->group_id !== $oldUser->group_id) {
            $newGroup = $newUser->group;
            $oldGroup = $oldUser->group;

            $lastGroup = $newGroup;
            while (true) {
              if (!$lastGroup) {
                throw new ExtendedException(4028);
              }
              if ($lastGroup->id == 0 || $lastGroup->id != $oldGroup->id) {
                break;
              }
              $lastGroup->storage_used += $file->size;
              if (!$lastGroup->validate("storage_used") || !$lastGroup->save(false, ["storage_used"])) {
                $errors = implode(", ", $lastGroup->getFirstErrors());
                throw new ExtendedException(4029, $errors);
              }
              $lastGroup = $lastGroup->parent;
            }

            // Decrease from old group tree
            $lastGroup = $oldGroup;
            while (true) {
              if (!$lastGroup) {
                throw new ExtendedException(4028);
              }
              if ($lastGroup->id == 0 || $lastGroup->id != $newGroup->id) {
                break;
              }
              $lastGroup->storage_used -= $file->size;
              if (!$lastGroup->validate("storage_used") || !$lastGroup->save(false, ["storage_used"])) {
                $errors = implode(", ", $lastGroup->getFirstErrors());
                throw new ExtendedException(4029, $errors);
              }
              $lastGroup = $lastGroup->parent;
            }
          }

          if ($oldUser->id != $newUser) {
            AdminController::SetStorageSizeUser0($newUser->group_id);
          }
          AdminController::SetStorageSizeUser0($oldUser->group_id);
        }
      }

      throw new ExtendedException(4099, null, ["success" => true]);
    } catch (ExtendedException $e) {
      if ($e->isSuccessful()) $transaction->commit();
      else $transaction->rollBack();
      return $e->getMessageArray();
    } catch (Throwable $e) {
      $transaction->rollBack();
      return (new ExtendedException(4098, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionCopyFiles()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    try {
      // Decoding the JSON encoded files array
      $json = Yii::$app->request->post("file_ids");
      if ($json === null) throw new ExtendedException(4077, null, ["type" => "logic"]);
      $file_ids = json_decode($json, true);
      if (json_last_error() !== JSON_ERROR_NONE) throw new ExtendedException(4084, "JSON invalido: " . json_last_error_msg());

      $folder_id = Yii::$app->request->post("folder_id");
      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckCopyFilesRequest($file_ids, $folder_id, $attempts);

      foreach ($file_ids as $file_id) {
        $srcFile = File::findOne($file_id);
        if (!$srcFile) {
          throw new ExtendedException(4009);
        }

        $srcUser = $srcFile->user;
        if (!$srcUser) {
          throw new ExtendedException(1000);
        }

        $folder = Folder::findOne($folder_id);
        if (!$folder) {
          throw new ExtendedException(4001);
        }

        $dstUser = $folder->user;
        if (!$dstUser) {
          throw new ExtendedException(1000);
        }

        if ($dstUser->storage_used + $srcFile->size > $dstUser->storage_size) {
          throw new ExtendedException(4023);
        }

        if ($srcUser->agency_id !== $dstUser->agency_id) {
          throw new ExtendedException(4031);
        }

        // Handle naming conflicts
        $copyName = $srcFile->name;
        $pathInfo = pathinfo($copyName);
        $baseName = $pathInfo['filename'];
        $extension = isset($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '';

        if ($srcFile->folder_id == $folder_id) {
          if (File::findOne(["name" => $copyName, "folder_id" => $folder_id])) {
            $copyName = "{$baseName} - copy{$extension}";
            $i = 2;
            while (File::findOne(["name" => "{$baseName} - copy ({$i}){$extension}", "folder_id" => $folder_id])) {
              $i++;
            }
            if (File::findOne(["name" => $copyName, "folder_id" => $folder_id])) {
              $copyName = "{$baseName} - copy ({$i}){$extension}";
            }
          }
        } else {
          if (File::findOne(["name" => $copyName, "folder_id" => $folder_id])) {
            throw new ExtendedException(4010, null, ["type" => "logic"]);
          }
        }

        $now = (new DateTime())->format(DateTime::ATOM);

        // Create new File record for copy
        $dstFile = new File([
          "name" => $copyName,
          "size" => $srcFile->size,
          "parts" => $srcFile->parts,
          "complete" => $srcFile->complete,
          "uploaded_at" => $now,
          "created_at" => $srcFile->created_at,
          "modified_at" => $srcFile->modified_at,
          "is_bigdata" => $srcFile->is_bigdata,
          "is_image" => $srcFile->is_image,
          "type_id" => $srcFile->type_id,
          "folder_id" => $folder_id,
          "device_id" => $folder->device_id,
          "user_id" => $folder->user_id
        ]);

        if (!$dstFile->save()) {
          $errors = implode(", ", $dstFile->getFirstErrors());
          throw new ExtendedException(4002, $errors);
        }

        $dstVersion = new Version([
          "size" => $srcFile->size,
          "parts" => $srcFile->parts,
          "complete" => $srcFile->complete,
          "file_id" => $dstFile->id,
          "modified_at" => $dstFile->modified_at,
          "uploaded_at" => $dstFile->uploaded_at
        ]);

        if (!$dstVersion->save()) {
          $errors = implode(", ", $dstVersion->getFirstErrors());
          throw new ExtendedException(4041, $errors);
        }

        // Copy link associations
        $currentVersion = $srcFile->currentVersion;
        if (!$currentVersion) {
          throw new ExtendedException(4042);
        }
        $srcLinks = Link::findAll(["version_id" => $currentVersion->id]);

        foreach ($srcLinks as $link) {
          $linkCopy = new Link([
            "chunk_id" => $link->chunk_id,
            "version_id" => $dstVersion->id,
            "part" => $link->part,
            "file_id" => $dstFile->id,
            "folder_id" => $folder_id,
            "device_id" => $folder->device_id,
            "user_id" => $folder->user_id
          ]);

          if (!$linkCopy->save()) {
            $errors = implode(", ", $linkCopy->getFirstErrors());
            throw new ExtendedException(4017, $errors);
          }
        }

        StorageController::UpdateStorageUsed($dstUser->id, $dstVersion->size);
      }

      throw new ExtendedException(4103, null, ["success" => true]);
    } catch (ExtendedException $e) {
      return $e->getMessageArray();
    } catch (Throwable $e) {
      return (new ExtendedException(4102, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionDeleteFiles()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    try {
      // Decoding the JSON encoded files array
      $json = Yii::$app->request->post("file_ids");
      if ($json === null) throw new ExtendedException(4077, null, ["type" => "logic"]);
      $file_ids = json_decode($json, true);
      if (json_last_error() !== JSON_ERROR_NONE) throw new ExtendedException(4084, "JSON invalido: " . json_last_error_msg());
      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckDeleteFilesRequest($file_ids, $attempts);

      foreach ($file_ids as $file_id) {
        try {
          StorageController::DeleteFile($file_id);
        } catch (ExtendedException $inner) {
          if (!$inner->isSuccessful()) throw $inner;
        }
      }

      throw new ExtendedException(4107, null, ["success" => true]);
    } catch (ExtendedException $e) {
      return $e->getMessageArray();
    } catch (Throwable $e) {
      return (new ExtendedException(4106, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionDeleteVersions()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    try {
      // Decoding the JSON encoded files array
      $json = Yii::$app->request->post("version_ids");
      if ($json === null) throw new ExtendedException(4077, null, ["type" => "logic"]);
      $version_ids = json_decode($json, true);
      if (json_last_error() !== JSON_ERROR_NONE) throw new ExtendedException(4084, "JSON invalido: " . json_last_error_msg());
      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckDeleteVersionsRequest($version_ids, $attempts);

      foreach ($version_ids as $version_id) {
        $version = Version::findOne($version_id);
        if (!$version) {
          throw new ExtendedException(4042);
        }

        $links = $version->links;
        if (!$links && $version->complete) {
          throw new ExtendedException(4049);
        }

        $chunks = [];
        foreach ($links as $link) {
          $chunk = $link->chunk;
          if (!$chunk && $version->complete) {
            throw new ExtendedException(4044);
          }
          $chunks[] = $chunk;
        }

        $user = $links[0]->user;
        if (!$user) {
          throw new ExtendedException(1000);
        }

        $chunkFilesToDelete = [];

        foreach ($chunks as $chunk) {
          $filepath = StorageController::$baseUploadPath . "/" . StorageController::GetPathFromHash($chunk->hash) . "/" . $chunk->hash;
          if (file_exists($filepath)) {
            $chunkFilesToDelete[] = [
              "path" => $filepath,
              "hash" => $chunk->hash
            ];
          }
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
          foreach ($links as $link) {
            if (!$link->delete()) {
              $errors = implode(", ", $link->getFirstErrors());
              throw new ExtendedException(4050, $errors);
            }
          }

          $versionSize = $version->size;
          if (!$version->delete()) {
            $errors = implode(", ", $version->getFirstErrors());
            throw new ExtendedException(4047, $errors);
          }

          StorageController::UpdateStorageUsed($user->id, -$versionSize);

          $transaction->commit();
        } catch (ExtendedException $inner) {
          $transaction->rollBack();
          throw $inner;
        }

        // Schedule chunks deletion
        Yii::$app->queue->push(new DeleteChunksJob([
          "files" => $chunkFilesToDelete,
        ]));
      }

      throw new ExtendedException(4118, null, ["success" => true]);
    } catch (ExtendedException $e) {
      return $e->getMessageArray();
    } catch (Throwable $e) {
      return (new ExtendedException(4117, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionGetFileInfo()
  {
    Yii::$app->response->format = Response::FORMAT_JSON;

    try {
      $file_id = Yii::$app->request->post("file_id");
      $version_id = Yii::$app->request->post("version_id");
      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckGetFileInfoRequest($file_id, $version_id, $attempts);

      $file = File::findOne($file_id);
      if (!$file) {
        throw new ExtendedException(4009);
      }

      $version = null;
      if ($version_id) {
        $version = Version::findOne($version_id);
        if (!$version) {
          throw new ExtendedException(4042);
        }
      }

      $fileInfo = [
        "name" => $file->name,
        "deleted" => $file->deleted,
        "uploaded_at" => $file->uploaded_at,
        "created_at" => $file->created_at,
        "deleted_at" => $file->deleted_at,
        "is_bigdata" => $file->is_bigdata,
        "is_image" => $file->is_image,
        "folder_id" => $file->folder_id,
        "device_id" => $file->device_id,
        "user_id" => $file->user_id,
        "type_id" => $file->type_id
      ];

      $fileInfo["size"] = ($version) ? $version->size : $file->size;
      $fileInfo["parts"] = ($version) ? $version->parts : $file->parts;
      $fileInfo["complete"] = ($version) ? $version->complete : $file->complete;
      $fileInfo["uploaded_at"] = ($version) ? $version->uploaded_at : $file->uploaded_at;
      $fileInfo["modified_at"] = ($version) ? $version->modified_at : $file->modified_at;

      throw new ExtendedException(4057, null, ["success" => true, "file" => $fileInfo]);
    } catch (ExtendedException $e) {
      return $e->getMessageArray();
    } catch (Throwable $e) {
      return (new ExtendedException(4073, $e->getMessage()))->getMessageArray();
    }
  }

  public function actionDownloadChunk()
  {
    try {
      $file_id = Yii::$app->request->post("file_id");
      $version_id = Yii::$app->request->post("version_id");
      $part = Yii::$app->request->post("part");
      $attempts = Yii::$app->request->post("attempts");

      Validator::CheckDownloadChunkRequest($file_id, $version_id, $part, $attempts);

      $part = (int)$part;

      if ($version_id) {
        $link = Link::find()->where(["version_id" => $version_id, "part" => $part])->one();
      } else {
        $link = Link::find()->where(["file_id" => $file_id, "part" => $part])->orderBy(['id' => SORT_DESC])->one();
      }

      if (!$link) {
        throw new ExtendedException(4044);
      }

      $chunk = $link->chunk;
      if (!$chunk) {
        throw new ExtendedException(4044);
      }

      $filePath = StorageController::$baseUploadPath . "/" . StorageController::GetPathFromHash($chunk->hash) . "/" . $chunk->hash;

      if (!file_exists($filePath)) {
        throw new ExtendedException(4016, null, ["type" => "logic"]);
      }

      Yii::$app->response->format = Response::FORMAT_RAW;
      Yii::$app->response->headers->set('Content-Type', 'application/octet-stream');
      return file_get_contents($filePath);
    } catch (ExtendedException $e) {
      Yii::$app->response->format = Response::FORMAT_JSON;
      return $e->getMessageArray();
    } catch (Throwable $e) {
      Yii::$app->response->format = Response::FORMAT_JSON;
      return (new ExtendedException(4074, $e->getMessage()))->getMessageArray();
    }
  }
}
