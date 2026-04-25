<?php

namespace App\Console\Commands;

use App\Services\RabbitMq\RabbitMqEmailBus;
use App\Services\RabbitMq\RabbitMqEmailMessageHandler;
use Illuminate\Console\Command;

class ConsumeRabbitMqEmailsCommand extends Command
{
    protected $signature = 'rabbitmq:consume-emails {--queue=} {--once : Consume only one email message if available} {--sleep=2 : Seconds to wait before polling again when queue is empty}';

    protected $description = 'Consume queued email messages from RabbitMQ and send them through Laravel mail.';

    public function handle(RabbitMqEmailBus $bus, RabbitMqEmailMessageHandler $handler): int
    {
        $queue = $this->option('queue');
        $once = (bool) $this->option('once');
        $sleepSeconds = max(1, (int) $this->option('sleep'));

        if ($once) {
            return $this->consumeOnce($bus, $handler, $queue);
        }

        $this->info('RabbitMQ email consumer berjalan. Tekan Ctrl+C untuk berhenti.');

        while (true) {
            $result = $this->consumeOnce($bus, $handler, $queue, quietWhenEmpty: true);

            if ($result !== self::SUCCESS) {
                return $result;
            }

            sleep($sleepSeconds);
        }
    }

    protected function consumeOnce(
        RabbitMqEmailBus $bus,
        RabbitMqEmailMessageHandler $handler,
        ?string $queue,
        bool $quietWhenEmpty = false,
    ): int {
        $consumed = $bus->consumeOne(
            handler: function (array $payload) use ($handler): void {
                $handler->handle($payload);
            },
            queue: $queue,
        );

        if (! $consumed) {
            if (! $quietWhenEmpty) {
                $this->info('Belum ada pesan email di RabbitMQ.');
            }

            return self::SUCCESS;
        }

        $this->info('Satu pesan email RabbitMQ berhasil diproses.');

        return self::SUCCESS;
    }
}
