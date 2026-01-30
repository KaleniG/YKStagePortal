<?php

namespace app\jobs;

use app\models\Chunk;
use Yii;
use yii\base\BaseObject;
use yii\queue\JobInterface;

class DeleteChunksJob extends BaseObject implements JobInterface
{
  public $files = [];

  public function execute($queue)
  {
    foreach ($this->files as $file) {
      try {
         Yii::info("Avvio DeleteChunksJob.", __METHOD__);
        $chunk = Chunk::findOne(["hash" => $file["hash"]]);
        if (!$chunk) {
          Yii::warning("Chunk not found: " . $file["hash"], __METHOD__);
          continue;
        }

        if ($chunk->linkCount === 0) {
          if (!$chunk->delete()) {
            $errors = implode(', ', $chunk->getFirstErrors());
            Yii::error("Failed to delete DB chunk {$file['hash']}: $errors", __METHOD__);
            continue;
          }

          if (file_exists($file["path"])) {
            if (!unlink($file["path"])) {
              Yii::error("Failed to delete file: " . $file["path"], __METHOD__);
            } else {
              Yii::info("Deleted file successfully: " . $file["path"], __METHOD__);
            }
          }
        }
      } catch (\Throwable $e) {
        Yii::error("DeleteChunksJob error: " . $e->getMessage() . " " . $e->getTraceAsString(), __METHOD__);
      }
    }
  }
}
