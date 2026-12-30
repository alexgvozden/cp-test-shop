<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SetupCommand extends Command
{
    protected $signature = 'shop:setup';

    protected $description = 'Wait for the database, run migrations, and seed an empty shop database';

    public function handle(): int
    {
        $attempts = 0;
        $connected = false;

        while ($attempts < 30) {
            try {
                DB::connection()->getPdo();
                $connected = true;
                break;
            } catch (Throwable $exception) {
                $attempts++;
                if ($attempts === 1) {
                    $this->line('Waiting for the database...');
                }
                sleep(2);
            }
        }

        if (! $connected) {
            $this->error('Could not connect to the database.');

            return self::FAILURE;
        }

        $this->call('migrate', ['--force' => true]);

        if (User::query()->count() === 0) {
            $this->line('Seeding the shop data...');
            $this->call('db:seed', ['--force' => true]);
        }

        return self::SUCCESS;
    }
}
