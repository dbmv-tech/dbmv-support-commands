<?php

namespace Meanify\SupportCommands\Commands;

use Meanify\SupportCommands\ConsoleHelpers\Styles;
use Illuminate\Console\Command;
use Symfony\Component\Console\Formatter\OutputFormatterStyle;
use Symfony\Component\Process\Process;

class AliasQueueCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'meanify:alias:queue {--daemon : Run with --daemon mode}
                                                {--memory-limit= : Memory limit in MB}
                                                {--tries= : Number of attempts per job before failing}
                                                {--timeout= : Maximum execution time per job (in seconds)}
                                                {--sleep= : Sleep time between job checks (in seconds)}
                                                {--backoff= : Backoff time before retrying a failed job}
                                                {--jobs= : Queue(s) to be processed (e.g. default,email)}
                                            ';


    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run the complex queue command with a simplified alias';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $params  = '';
        $daemon  = $this->option('daemon') ?? env('QUEUE_DAEMON', true);
        $memory  = $this->option('memory-limit') ?? env('QUEUE_MEMORY_LIMIT', 256);
        $tries   = $this->option('tries') ?? env('QUEUE_TRIES', 3);
        $timeout = $this->option('timeout') ?? env('QUEUE_TIMEOUT', null);
        $sleep   = $this->option('sleep') ?? env('QUEUE_SLEEP', null);
        $backoff = $this->option('backoff') ?? env('QUEUE_BACKOFF', null);
        $jobs    = $this->option('jobs') ?? env('QUEUE_JOBS', 'default');

        $params .= " --memory=$memory";
        $params .= " --tries=$tries";
        $params .= " --queue=$jobs";

        $params_queue_substr = " --queue=$jobs";
        $queue_items         = explode(',', $jobs);

        if ($daemon === true)
        {
            $params .= ' --daemon';
        }

        if (! $timeout != null and $timeout != '')
        {
            $params .= " --timeout=$timeout";
        }

        if (! $sleep != null and $sleep != '')
        {
            $params .= " --sleep=$sleep";
        }

        if (! $backoff != null and $backoff != '')
        {
            $params .= " --backoff=$backoff";
        }

        $command = 'php artisan queue:work'.$params;

        $display = str_replace($params_queue_substr, ' --queue=<warning>[check queue list]</warning>', $command);

        $this->output->getFormatter()->setStyle('fg-gray', Styles::foregroundGray());
        $style = new OutputFormatterStyle('white', Styles::$OUTPUT_COLOR_BLUE, ['bold']);
        $this->output->getFormatter()->setStyle('info', $style);
        $style = new OutputFormatterStyle(Styles::$OUTPUT_BRIGHT_COLOR_YELLOW, null, ['bold']);
        $this->output->getFormatter()->setStyle('warning', $style);
        $this->line('');
        $this->line('    <info> INFO </info> Running jobs with command: '.$display);
        $this->line('');
        $this->line('    <fg-gray> '.$command.' </fg-gray>');
        $this->line('');
        $this->line('    <info> INFO </info> Total queues: '.count($queue_items).' ');
        $this->line('');

        foreach ($queue_items as $index => $item)
        {
            $this->line('    <warning>'.($index + 1).') </warning> '.$item);
        }
        $this->line('');

        $process = Process::fromShellCommandline($command);
        $process->setTimeout(null);

        $process->run(function($type, $buffer) {
            if ($type === Process::ERR)
            {
                $this->output->write("    <error>$buffer</error>");
            } else
            {
                $this->output->write('  '.$buffer);
            }
        });

        if (! $process->isSuccessful())
        {
            return 1;
        }

        return 0;
    }
}