<?php

namespace Meanify\SupportCommands\Providers;

use Meanify\SupportCommands\Listeners\TriggerCommandsOnRunMigrationListener;
use Illuminate\Database\Events\MigrationEnded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Meanify\SupportCommands\Commands\AliasMigrateCommand;
use Meanify\SupportCommands\Commands\AliasQueueCommand;
use Meanify\SupportCommands\Commands\CreatePendingObserverCommand;
use Meanify\SupportCommands\Commands\ModelUpdateFillableCommand;


class MeanifySupportCommandsServiceProvider extends ServiceProvider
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
