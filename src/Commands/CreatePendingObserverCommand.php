<?php

namespace Meanify\SupportCommands\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class CreatePendingObserverCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'meanify:observers:create';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create default observers for all models if not exists';


    /**
     * Execute the console command.
     */
    public function handle()
    {
        $directory = new RecursiveDirectoryIterator(base_path('app/Models'));
        $iterator  = new RecursiveIteratorIterator($directory);

        foreach ($iterator as $file)
        {
            if ($file->getExtension() === 'php' && ! in_array($file->getFilename(), ['AbstractNonRelationalModel.php', 'AbstractRelationalModel.php']))
            {
                $base_path = str_replace(base_path().'/', '', $file->getPathname());
                $base_path = str_replace('/'.$file->getFilename(), '', $base_path);

                if ($base_path == 'app/Models')
                {
                    $observer_file_name = str_replace('.php', 'Observer.php', $file->getFilename());
                    $observer_path      = base_path('app/Observers/'.$observer_file_name);

                    if (! File::exists($observer_path))
                    {
                        $model_name    = str_replace('.php', '', $file->getFilename());
                        $observer_name = $model_name.'Observer';

                        Artisan::call("make:observer $observer_name --model=$model_name");

                        $this->warn("Created $observer_name for $model_name Model");
                    }
                }
            }
        }

        $this->info('Finished!');
    }
}