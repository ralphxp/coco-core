<?php

namespace Codizium\Core\Console;

use Illuminate\Console\Command;

class GenerateCSecureKeysCommand extends Command
{
    protected $signature = 'csecure:generate-key {--show : Only display the generated key without writing to .env}';

    protected $description = 'Generate the CS_SERVER_SECRET_KEY (server only; browsers get per-session keys via the _csk cookie)';

    public function handle(): int
    {
        $key = bin2hex(random_bytes(32));

        if ($this->option('show')) {
            $this->line("CS_SERVER_SECRET_KEY={$key}");

            return self::SUCCESS;
        }

        $envPath = base_path('.env');

        if (! file_exists($envPath)) {
            $this->error('.env file not found.');

            return self::FAILURE;
        }

        $contents = file_get_contents($envPath);
        if ($contents === false) {
            $this->error('Unable to read .env file.');

            return self::FAILURE;
        }

        $contents = $this->upsertEnvValue($contents, 'CS_SERVER_SECRET_KEY', $key);
        // Older versions also wrote a VITE_ copy, which Vite builds into the public JavaScript. Remove it.
        $contents = (string) preg_replace('/^VITE_CS_SERVER_SECRET_KEY=.*\R?/m', '', $contents);

        if (file_put_contents($envPath, $contents) === false) {
            $this->error('Unable to write updated keys to .env.');

            return self::FAILURE;
        }

        $this->info('CS_SERVER_SECRET_KEY written to .env.');
        $this->warn('If config is cached, run php artisan config:clear. Rebuild front-end assets if an old VITE_ key was removed.');

        return self::SUCCESS;
    }

    protected function upsertEnvValue(string $contents, string $key, string $value): string
    {
        $pattern = "/^{$key}=.*$/m";
        $line = "{$key}={$value}";

        if (preg_match($pattern, $contents) === 1) {
            return (string) preg_replace($pattern, $line, $contents);
        }

        return rtrim($contents) . PHP_EOL . $line . PHP_EOL;
    }
}
