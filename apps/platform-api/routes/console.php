<?php

use App\Console\DomainCommands;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

foreach (DomainCommands::schedule() as $command => $rpc) {
    Artisan::command($command, function () use ($rpc): void {
        $this->info($rpc);
    })->purpose('Call domain RPC '.$rpc);

    Schedule::command($command)->daily()->withoutOverlapping()->onOneServer();
}

Schedule::command('files:refresh-public-urls')->daily()->withoutOverlapping()->onOneServer();
