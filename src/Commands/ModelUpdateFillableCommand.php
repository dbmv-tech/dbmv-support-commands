<?php

namespace Meanify\SupportCommands\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class ModelUpdateFillableCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'meanify:models:update-fillable';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update the $fillable property of all models based on database columns';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $model_path = app_path('Models');

        $models = File::allFiles($model_path);

        foreach ($models as $model)
        {
            $model_name  = pathinfo($model, PATHINFO_FILENAME);
            $model_class = "App\\Models\\$model_name";

            if (class_exists($model_class))
            {
                $reflection = new \ReflectionClass($model_class);

                if (! $reflection->isAbstract())
                {
                    $this->updateFillable($model_class);
                }
            }
        }

        $this->info('Fillable attributes updated for all models.');
    }

    /**
     * @return void
     */
    protected function updateFillable($model_class)
    {
        $model = new $model_class;

        if ($model->getConnectionName() != 'nosql')
        {
            $reflection = new \ReflectionClass($model_class);

            if (! $reflection->isAbstract())
            {
                $table = $model->getTable();

                if (Schema::connection($model->getConnectionName())->hasTable($table))
                {
                    $columns = array_diff(Schema::connection($model->getConnectionName())->getColumnListing($table), ['id', 'deleted_at']);

                    $fillable_content = "[\n";

                    foreach ($columns as $column)
                    {
                        $fillable_content .= "        '$column',\n";
                    }

                    $fillable_content .= '    ]';
                } else
                {
                    $fillable_content = '[]';
                }

                $file_path = $reflection->getFileName();

                $content = file_get_contents($file_path);

                $new_content = preg_replace(
                    '/protected \$fillable = \[(.*?)\];/s',
                    "protected \$fillable = $fillable_content;",
                    $content
                );

                file_put_contents($file_path, $new_content);
            }
        }
    }
}