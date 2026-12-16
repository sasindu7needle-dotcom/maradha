<?php

namespace App\Console\Commands;

use App\Services\Health;
use Illuminate\Console\Command;

class CheckSite extends Command
{
    protected $signature = 'site:check';

    protected $description = 'List what must be fixed before the site goes live, and what is broken now';

    public function handle(Health $health): int
    {
        ['must' => $must, 'should' => $should] = $health->beforeLaunch();
        $now = $health->problems();

        foreach (['Must fix before going live' => $must, 'Not working right now' => $now, 'Worth doing' => $should] as $heading => $items) {
            if ($items) {
                $this->newLine();
                $this->line("<options=bold>{$heading}</>");
                array_map(fn (string $item) => $this->line("  - {$item}"), $items);
            }
        }

        $this->newLine();

        if ($must || $now) {
            $this->error('Not ready.');

            return self::FAILURE;
        }

        $this->info('Ready.');

        return self::SUCCESS;
    }
}
