<?php

use yii\base\Model;

class GetErrors
{
    /**
     * Summary of GetClearErrors
     * permette di ottenere gli errori del model che ha fallito il save sul db
     * @param Model $model
     * @return string
     */
    public static function GetClearErrors($model)
    {
        $modelErrors = $model->getErrors();
        // Formattta gli errori per un messaggio chiaro
        $errorDetail = '';
        foreach ($modelErrors as $attribute => $errors) {
            $errorDetail .= " [{$attribute}: " . implode(', ', $errors) . ']';
        }

        return $errorDetail;
    }
}
