<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kafka Brokers
    |--------------------------------------------------------------------------
    | Endereço do broker Kafka dentro da notification_network do Docker
    | Em produção: endereço do Amazon MSK ou cluster Kafka dedicado
    */
    'brokers' => env('KAFKA_BROKERS', 'kafka:9092'),

    /*
    |--------------------------------------------------------------------------
    | Tópicos
    |--------------------------------------------------------------------------
    | notifications       → tópico principal de envio
    | notifications.status → status de entrega via webhooks
    | notifications.dlq   → dead letter queue (falhas após 3 tentativas)
    */
    'topics' => [
        'notifications' => env('KAFKA_TOPIC_NOTIFICATIONS', 'notifications'),
        'status'        => env('KAFKA_TOPIC_STATUS',        'notifications.status'),
        'dlq'           => env('KAFKA_TOPIC_DLQ',           'notifications.dlq'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Consumer Groups
    |--------------------------------------------------------------------------
    | Identifica o grupo de workers que consome o tópico notifications
    | O Kafka usa isso para controlar o offset de cada worker
    */
    'groups' => [
        'notifications' => env('KAFKA_GROUP_NOTIFICATIONS', 'notification-group'),
    ],
];
