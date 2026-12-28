<?php

namespace DBMV\SupportCommands\Providers;

use DBMV\SupportCommands\Listeners\TriggerCommandsOnRunMigrationListener;
use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use DBMV\SupportCommands\Commands\AliasMigrateCommand;
use DBMV\SupportCommands\Commands\AliasQueueCommand;
use DBMV\SupportCommands\Commands\CreatePendingObserverCommand;
use DBMV\SupportCommands\Commands\ModelUpdateFillableCommand;


class DbmvSupportCommandsServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function boot()
    {
        Event::listen(MigrationEnded::class, TriggerCommandsOnRunMigrationListener::class);
    }

    /**
     * @return void
     */
    public function register()
    {
        $this->commands([
            AliasMigrateCommand::class,
            AliasQueueCommand::class,
            CreatePendingObserverCommand::class,
            ModelUpdateFillableCommand::class,
        ]);

    }
}
