<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand as LaravelServeCommand;

/**
 * "php artisan serve", with links you can click.
 *
 * With SERVER_HOST=0.0.0.0 (in .env) the server answers both this computer and phones on the same Wi-Fi
 * (so the QR codes open on a phone), but Laravel then prints "http://0.0.0.0:8000", which no browser opens.
 * This prints the two addresses that do work instead: one for this computer, one for the phone.
 */
class ServeCommand extends LaravelServeCommand
{
    protected function flushOutputBuffer()
    {
        if (! $this->serverRunningHasBeenDisplayed && str_contains($this->outputBuffer, 'Development Server (http')) {
            $this->serverRunningHasBeenDisplayed = true;   // Laravel's own "0.0.0.0" line is skipped

            $port = $this->port();
            $this->components->info('Server running.');
            if (in_array($this->host(), ['0.0.0.0', '::'], true)) {
                $this->line("  <fg=gray>This computer</>   <options=bold>http://127.0.0.1:{$port}</>");
                $phone = parse_url((string) config('salla.public_url'), PHP_URL_HOST);
                if ($phone && ! in_array($phone, ['127.0.0.1', 'localhost'], true)) {
                    $this->line("  <fg=gray>Phone (Wi-Fi)</>   <options=bold>http://{$phone}:{$port}</>");
                }
            } else {
                $this->line("  <options=bold>http://{$this->host()}:{$port}</>");
            }
            $this->newLine();
            $this->comment('  <fg=yellow;options=bold>Press Ctrl+C to stop the server</>');
            $this->newLine();
        }

        parent::flushOutputBuffer();
    }
}
