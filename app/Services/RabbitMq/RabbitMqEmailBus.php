<?php

namespace App\Services\RabbitMq;

use InvalidArgumentException;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMqEmailBus
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function publish(array $payload): void
    {
        $connection = app(RabbitMqConnectionFactory::class)->make();
        $channel = $connection->channel();

        $queue = (string) config('rabbitmq.email.queue', 'emails');
        $exchange = (string) config('rabbitmq.email.exchange', '');
        $exchangeType = (string) config('rabbitmq.email.exchange_type', 'direct');
        $routingKey = (string) config('rabbitmq.email.routing_key', $queue);

        $channel->queue_declare($queue, false, true, false, false);

        if ($exchange !== '') {
            $channel->exchange_declare($exchange, $exchangeType, false, true, false);
            $channel->queue_bind($queue, $exchange, $routingKey);
        }

        $message = new AMQPMessage(
            json_encode($payload, JSON_THROW_ON_ERROR),
            [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            ],
        );

        $channel->basic_publish(
            $message,
            $exchange,
            $exchange === '' ? $queue : $routingKey,
        );

        $channel->close();
        $connection->close();
    }

    /**
     * @param  callable(array<string, mixed>): void  $handler
     */
    public function consumeOne(callable $handler, ?string $queue = null): bool
    {
        $connection = app(RabbitMqConnectionFactory::class)->make();
        $channel = $connection->channel();

        $resolvedQueue = $queue ?: (string) config('rabbitmq.email.queue', 'emails');
        $channel->queue_declare($resolvedQueue, false, true, false, false);
        $message = $channel->basic_get($resolvedQueue);

        if (! $message) {
            $channel->close();
            $connection->close();

            return false;
        }

        try {
            $payload = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $exception) {
            $message->reject(false);
            $channel->close();
            $connection->close();

            throw new InvalidArgumentException('Pesan email RabbitMQ tidak valid.', previous: $exception);
        }

        if (! is_array($payload)) {
            $message->reject(false);
            $channel->close();
            $connection->close();

            throw new InvalidArgumentException('Payload email RabbitMQ harus berbentuk object JSON.');
        }

        try {
            $handler($payload);
            $message->ack();
        } catch (\Throwable $exception) {
            $message->nack(requeue: true);
            $channel->close();
            $connection->close();

            throw $exception;
        }

        $channel->close();
        $connection->close();

        return true;
    }
}
