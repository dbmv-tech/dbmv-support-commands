<?php

namespace DBMV\SupportCommands\Listeners;

use Illuminate\Support\Facades\Artisan;

class TriggerCommandsOnRunMigrationListener
{
    /**
     * Create the event listener.
     */
    public function __construct() {}

    /**
     * Handle the event.
     */
    public function handle(object $event): void
    {
        Artisan::call('dbmv:models:update-fillable');
    }
}
