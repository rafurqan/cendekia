<?php

namespace App\Services\RabbitMq;

use PhpAmqpLib\Connection\AMQPStreamConnection;

class RabbitMqConnectionFactory
{
    public function make(): AMQPStreamConnection
    {
        return new AMQPStreamConnection(
            host: (string) config('rabbitmq.host'),
            port: (int) config('rabbitmq.port'),
            user: (string) config('rabbitmq.username'),
            password: (string) config('rabbitmq.password'),
            vhost: (string) config('rabbitmq.vhost'),
            insist: false,
            login_method: 'AMQPLAIN',
            login_response: null,
            locale: 'en_US',
            connection_timeout: (float) config('rabbitmq.connection_timeout', 3.0),
            read_write_timeout: (float) config('rabbitmq.read_write_timeout', 3.0),
            context: null,
            keepalive: false,
            heartbeat: (int) config('rabbitmq.heartbeat', 0),
        );
    }
}
