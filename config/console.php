<?php

use yii\queue\redis\Queue;
use yii\redis\Connection;

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
  'id' => 'basic-console',
  'basePath' => dirname(__DIR__),
  'bootstrap' => [
    'log',
    'queue'
  ],
  'controllerNamespace' => 'app\commands',
  'aliases' => [
    '@bower' => '@vendor/bower-asset',
    '@npm'   => '@vendor/npm-asset',
    '@tests' => '@app/tests',
  ],
  'components' => [
    'cache' => [
      'class' => 'yii\caching\FileCache',
    ],
    'log' => [
      'targets' => [
        // Target per file (già esistente per i log normali)
        [
          'class' => 'yii\log\FileTarget',
          'levels' => ['error', 'warning', 'info'],
          'logFile' => '@app/runtime/logs/queue-job.log', // Il tuo file di log
          'categories' => ['app\*'],
        ],

        // NUOVO TARGET: Scrive i log direttamente sulla console (stdout/stderr)
        [
          'class' => 'yii\log\FileTarget',
          'levels' => ['error', 'warning', 'info'], // Quali livelli inviare all'output
          'logFile' => 'php://stdout', // Questo reindirizza l'output alla console
          'categories' => ['app\*'],
          'exportInterval' => 1, // Forza l'invio immediato ad ogni messaggio
        ],
      ],
    ],
    'db' => $db,
    'redis' => [
      'class' => Connection::class,
      'hostname' => '127.0.0.1',
      'port' => 6379,
      'database' => 0,
    ],
    'queue' => [
      'class' => Queue::class,
      'redis' => 'redis',
      'channel' => 'queue',
      'ttr' => 300,
      'attempts' => 3,
    ],
  ],
  'params' => $params
];

if (YII_ENV_DEV) {
  $config['bootstrap'][] = 'gii';
  $config['modules']['gii'] = [
    'class' => 'yii\gii\Module'
  ];
  $config['bootstrap'][] = 'debug';
  $config['modules']['debug'] = [
    'class' => 'yii\debug\Module'
  ];
}

return $config;
