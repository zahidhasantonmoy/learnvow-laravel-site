<?php

namespace App\Console\Commands;

use App\Services\Bot\MetaMessengerClient;
use Illuminate\Console\Command;

class SetupMessengerProfileCommand extends Command
{
    protected $signature = 'bot:setup-messenger-profile';

    protected $description = 'Configure Facebook Messenger Greeting, Ice Breakers, and Persistent Menu for LearnVow Page.';

    public function handle(MetaMessengerClient $messenger): int
    {
        $result = $messenger->configureMessengerProfile();

        if ($result['ok']) {
            $this->info("Messenger Profile configured cleanly (HTTP {$result['status']}).");

            return self::SUCCESS;
        }

        $this->error("Failed to configure Messenger Profile (HTTP {$result['status']}): {$result['body']}");

        return self::FAILURE;
    }
}
