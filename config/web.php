<?php

use yii\symfonymailer\Mailer;
use yii\queue\redis\Queue;
use yii\redis\Cache;
use yii\redis\Connection;

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
  'id' => 'basic',
  'name' => 'Portal',
  'basePath' => dirname(__DIR__),
  'bootstrap' => [
    'log',
    'queue'
  ],
  'aliases' => [
    '@bower' => '@vendor/bower-asset',
    '@npm'   => '@vendor/npm-asset',
    '@www'   => '@app/..'
  ],
  'components' => [
    'request' => [
      'cookieValidationKey' => '_6hP4lFHYG85_QUyGQz7DwQR2JoWgVUP'
    ],
    'idProtector' => [
      'class' => 'app\components\IdProtector'
    ],
    'user' => [
      'identityClass' => 'app\models\User',
      'enableAutoLogin' => true
    ],
    'errorHandler' => [
      'errorAction' => 'site/error'
    ],
    'mailer' => [
      'class' => Mailer::class,
      'viewPath' => '@app/mail',
      'useFileTransport' => true,
      'transport' => [
        'dsn' => 'smtp://127.0.0.1:1025'
      ]
    ],
    'log' => [
      'traceLevel' => YII_DEBUG ? 3 : 0,
      'targets' => [
        [
          'class' => 'yii\log\FileTarget',
          'levels' => ['error', 'warning']
        ],

        [
          'class' => 'yii\log\FileTarget',
          'levels' => ['info', 'error'], // Cattura i tuoi Yii::info e Yii::error
          'categories' => [
            'app\jobs\DeleteFilesJob', // Cattura i messaggi specifici di questo Job (vedi punto 2)
            'yii\queue\*',             // Cattura i messaggi generici della coda
          ],
          // Logga anche i messaggi info usati nel tuo codice (__METHOD__ = app\jobs\DeleteFilesJob::execute)
          'logFile' => '@runtime/logs/queue_jobs.log',
          'logVars' => [], // Non includere _GET/_POST per i job da console
          'exportInterval' => 1, // Forza la scrittura su file ad ogni messaggio (utile per i Job)
        ],

        [
          'class' => 'yii\log\FileTarget',
          'levels' => ['info', 'error', 'warning'],
          'categories' => [
            'app\jobs\DeleteChunksJob', 
            'yii\queue\*',             
          ],
          
          'logFile' => '@runtime/logs/queue_job.log',
          'logVars' => [],
          'exportInterval' => 1,
        ]
      ]
    ],
    'redis' => [
      'class' => Connection::class,
      'hostname' => '127.0.0.1',
      'port' => 6379,
      'database' => 0
    ],
    'queue' => [
      'class' => Queue::class,
      'redis' => 'redis',
      'channel' => 'queue',
      'ttr' => 300,
      'attempts' => 3
    ],
    'cache' => [
      'class' => Cache::class,
      'redis' => 'redis'
    ],
    'db' => $db,
    'urlManager' => [
      'enablePrettyUrl' => true,
      'showScriptName' => false,
      'rules' => [
        'storage/versions/file/<file_id:\d+>' => 'storage/versions'
      ]
    ]
  ],
  'params' => $params
];

if (YII_ENV_DEV) {
  $config['bootstrap'][] = 'debug';
  $config['modules']['debug'] = [
    'class' => 'yii\debug\Module'
  ];

  $config['bootstrap'][] = 'gii';
  $config['modules']['gii'] = [
    'class' => 'yii\gii\Module'
  ];
}

return $config;
