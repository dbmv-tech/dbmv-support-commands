<?php

namespace Meanify\SupportCommands\Commands;

use Illuminate\Console\Command;
use Meanify\SupportCommands\ConsoleHelpers\SelectOptionTrait;
use Meanify\SupportCommands\ConsoleHelpers\Styles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Formatter\OutputFormatterStyle;
use Symfony\Component\Process\Process;

class AliasMigrateCommand extends Command
{
    use SelectOptionTrait;

    protected $signature = 'meanify:alias:migrate {--force : Execute without prompt} {--rollback : Alias for rollback migrations}';

    protected $description = 'Run the complex migrate command with a simplified alias';

    public function handle()
    {
        try
        {
            // Set styles
            $this->output->getFormatter()->setStyle('title', Styles::custom(Styles::$OUTPUT_BRIGHT_COLOR_WHITE));
            $this->output->getFormatter()->setStyle('option', Styles::custom(Styles::$OUTPUT_BRIGHT_COLOR_YELLOW, '', [Styles::$OUTPUT_OPTION_BOLD]));
            $this->output->getFormatter()->setStyle('fg-yellow', Styles::foregroundYellow());
            $this->output->getFormatter()->setStyle('bg-yellow', Styles::custom(Styles::$OUTPUT_COLOR_BLACK, Styles::$OUTPUT_BRIGHT_COLOR_YELLOW, [Styles::$OUTPUT_OPTION_BOLD]));
            $this->output->getFormatter()->setStyle('bg-success', Styles::custom(Styles::$OUTPUT_COLOR_BLACK, Styles::$OUTPUT_BRIGHT_COLOR_GREEN, [Styles::$OUTPUT_OPTION_BOLD]));
            $this->output->getFormatter()->setStyle('bg-info', Styles::custom(Styles::$OUTPUT_COLOR_BLACK, Styles::$OUTPUT_BRIGHT_COLOR_CYAN, [Styles::$OUTPUT_OPTION_BOLD]));
            $this->output->getFormatter()->setStyle('fg-gray', Styles::foregroundGray());

            // Step 1: Select the directory

            // List all directories and subdirectories recursively
            $base_path   = database_path('migrations');
            $directories = ['' => $base_path];

            foreach ($this->getRecursiveDirectoriesFromPath($base_path) as $dir)
            {
                $migration_files = File::files($dir);
                $migration_count = count($migration_files);

                if ($migration_count > 0)
                {
                    $directories[str_replace($base_path.'/', '', $dir)] = $dir;
                }
            }

            if (empty($directories))
            {
                $this->error('No directories found in database/migrations.');

                return;
            }

            // Prepare the list of options with counts
            $choices = [];

            foreach ($directories as $name => $directory)
            {
                $migration_files       = File::files($directory);
                $migration_count       = count($migration_files);
                $option_name           = 'database/migrations'.($name ? '/' : '').$name;
                $choices[$option_name] = "$option_name/*.php ({$migration_count} migrations)";
            }

            $directory_selected = $this->selectOption(array_values($choices), 'Select the directory where the migrations will be executed:');
            $directory_path     = explode('/*.php', $directory_selected)[0];

            $migration_files = File::files(base_path($directory_path));

            if (empty($migration_files))
            {
                $this->error('No migration files found in the selected directory.');

                return;
            }

            // Create an array of file names and prepend the "All migrations" option
            $migration_choices = ['All migrations'];

            foreach ($migration_files as $file)
            {
                $migration_choices[] = $file->getFilename();
            }

            // Use the selectOption helper to let the user pick "All migrations" or a specific file
            $selected_option = $this->selectOption($migration_choices, 'Select the migration to run:');

            $migration_path = str_replace(base_path(), '', $directory_path.($selected_option !== 'All migrations' ? '/'.$selected_option : ''));

            // Step 3: Check if the migration was already run and remove it from the migrations table if needed
            if ($selected_option !== 'All migrations' && ! $this->option('rollback'))
            {
                if ($this->checkMigrationHasBeenExecuted($selected_option))
                {
                    $migration_name = pathinfo($selected_option, PATHINFO_FILENAME);

                    $choice = $this->choice(
                        'This migration has already been executed. What do you want to do?',
                        ['Yes', 'No'],
                        0
                    );

                    if ($choice === 'Yes')
                    {
                        $this->manuallyMigrationRollback($migration_path);

                        $this->line('<bg-success> OK </bg-success> <fg-gray>The migration record has been removed. Running migration again...</fg-gray>');
                        $this->line('');
                    } else
                    {
                        $this->line('<fg-gray>Rolling back aborted and skipping command</fg-gray>');

                        return 0;
                    }
                }
            }

            // Build the command string
            $command = 'php artisan migrate';

            if ($this->option('rollback'))
            {
                if ($selected_option === 'All migrations')
                {
                    // Rollback all migrations in the selected directory
                    foreach ($migration_files as $file)
                    {
                        $migration_path = base_path($directory_path.'/'.$file->getFilename());

                        $this->manuallyMigrationRollback($migration_path);
                    }
                } else
                {
                    $migration_path = base_path($directory_path.'/'.$selected_option);

                    $this->manuallyMigrationRollback($migration_path);
                }
            }

            // Add --path to the command string
            $command .= ' --path='.str_replace(base_path().'/', '', $migration_path);

            // Add --force if it's present
            if ($this->option('force'))
            {
                $command .= ' --force';
            } elseif (env('APP_ENV') == 'production')
            {
                $choice = $this->choice(
                    'You are in production. Are you sure you want to run this migration with the --force option?',
                    ['Yes', 'No'],
                    0
                );

                if ($choice === 'Yes')
                {
                    $command .= ' --force';
                }
            }

            $style = new OutputFormatterStyle('white', 'blue', ['bold']);
            $this->output->getFormatter()->setStyle('info', $style);
            $this->line('<bg-info> INFO </bg-info> <fg-gray>Running migrate with command:</fg-gray> <title>'.$command.'</title>');
            $this->line('');

            $process = Process::fromShellCommandline($command);
            $process->setTimeout(null);

            $process->run(function($type, $buffer) {
                if ($type === Process::ERR)
                {
                    $this->output->write("<error>$buffer</error>");
                } else
                {
                    $this->output->write($buffer);
                }
            });

            if (! $process->isSuccessful())
            {
                return 1;
            }

            return 0;
        } catch (\Throwable $e)
        {
            dd($e);
        }
    }

    /**
     * @return bool
     */
    private function checkMigrationHasBeenExecuted($migration_path)
    {
        $migration_name = pathinfo($migration_path, PATHINFO_FILENAME);

        $migration_record = DB::table('migrations')->where('migration', $migration_name)->first();

        return $migration_record !== null;
    }

    /**
     * @return void
     */
    private function manuallyMigrationRollback($migration_path)
    {
        if (file_exists($migration_path))
        {
            $migration_filename = basename($migration_path);

            if (! $this->checkMigrationHasBeenExecuted($migration_path))
            {
                $this->line('<bg-info> INFO </bg-info> <fg-gray>The migration has not been executed, therefore no rollback is available: '.$migration_filename.'</fg-gray>');
                $this->line('');
            } else
            {
                $migration_instance = require $migration_path;

                if (method_exists($migration_instance, 'down'))
                {
                    $this->line('<bg-yellow> WARNING </bg-yellow> <fg-gray>Rolling back the migration: '.$migration_filename.'</fg-gray>');
                    $this->line('');

                    sleep(1);

                    $migration_instance->down();

                    $migration_name = pathinfo($migration_path, PATHINFO_FILENAME);

                    DB::table('migrations')->where('migration', $migration_name)->delete();

                    $this->line('<bg-success> OK </bg-success> Migration '.$migration_filename.' rolled back and record removed successfully.');
                    $this->line('');
                    sleep(1);
                } else
                {
                    $this->error("The 'down' method does not exist for the migration: ".$migration_filename);
                    $this->line('');
                }
            }
        } else
        {
            $this->error('Migration file not found: '.$migration_path);
            $this->line('');
        }
    }

    /**
     * @param $path
     * @return array
     */
    protected function getRecursiveDirectoriesFromPath($path)
    {
        $directories = File::directories($path); // Get the directories in the current path

        // Iterate over each directory and recursively fetch subdirectories
        foreach ($directories as $directory)
        {
            $subdirectories = $this->getRecursiveDirectoriesFromPath($directory);
            $directories    = array_merge($directories, $subdirectories); // Merge subdirectories with the parent
        }

        return $directories;
    }
}