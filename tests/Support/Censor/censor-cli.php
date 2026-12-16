<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$args = getopt(
    '',
    ['worker',
     'input:',
     'output:',
     'model:',
     'columns:',
     'rows:',
     'frame-step:',
     'confidence:',
     'margin:',
     'threads:']
);

// Keep a pipe open to the worker: EOF also arrives when the production timeout kills this CLI.
if (!isset($args['worker'])) {
    $worker = proc_open(
        [PHP_BINARY, __FILE__, '--worker', ...array_slice($argv, 1)],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => STDERR],
        $pipes
    );
    echo stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[0]);
    exit(proc_close($worker));
}

exit(runWorker($args));

/**
 * Run media processing while supervising the lifetime of its caller.
 *
 * @param array<string, string|false> $args received CLI arguments
 */
function runWorker(array $args): int
{
    $settings = json_decode(file_get_contents($args['model']), true, flags: JSON_THROW_ON_ERROR);
    $output = $args['output'];
    $temporary = $output.'.processing.mp4';
    $progress = $output.'.progress';
    $statePath = $output.'.state.json';
    $mode = $settings['mode'];
    file_put_contents($output.'.arguments.json', json_encode($args, JSON_THROW_ON_ERROR));
    $command = [$settings['ffmpeg'], '-nostdin', '-y', '-loglevel', 'error', '-threads', '1', '-filter_threads', '1'];
    if ($mode === 'timeout') {
        array_push($command, '-stream_loop', '-1');
    }
    array_push(
        $command,
        '-i',
        $args['input'],
        '-an',
        '-vf',
        $mode === 'timeout' ? 'scale=1920:1080,boxblur=10:2' : 'boxblur=10:2',
        '-threads',
        '1'
    );
    if ($mode === 'timeout') {
        // Emit frames immediately instead of buffering the encoder's lookahead until after the timeout.
        array_push($command, '-t', '3600', '-preset', 'ultrafast', '-tune', 'zerolatency');
    }
    array_push($command, '-stats_period', '0.05', '-progress', $progress, '-c:v', 'libx264', '-f', 'mp4', $temporary);
    $process = new Process($command);
    $process->setTimeout(null);
    $process->start();
    $pid = $process->getPid();
    $state = ['pid' => $pid, 'status' => 'running', 'frames' => 0];
    file_put_contents($statePath, json_encode($state, JSON_THROW_ON_ERROR));
    stream_set_blocking(STDIN, false);
    $stopped = false;
    try {
        while ($process->isRunning()) {
            fread(STDIN, 1);
            if (feof(STDIN)) {
                $stopped = true;
                $process->stop(0.2);
                break;
            }
            usleep(10000);
        }
        if (is_file($progress)) {
            preg_match_all('/^frame=(\d+)/m', file_get_contents($progress), $matches);
            $state['frames'] = $matches[1] === [] ? 0 : (int)end($matches[1]);
        }
        if ($stopped) {
            $state['status'] = 'stopped';
            $state['error'] = $process->getErrorOutput();
            return 124;
        }
        if (!$process->isSuccessful()) {
            $state['status'] = 'failed';
            fwrite(STDERR, $process->getErrorOutput());
            return 1;
        }
        $probe = new Process([$settings['ffprobe'], '-v', 'error', '-select_streams', 'v:0', '-count_frames',
            '-show_entries', 'stream=nb_read_frames', '-of', 'csv=p=0', $temporary]);
        $probe->mustRun();
        $frames = (int)trim($probe->getOutput());
        rename($temporary, $output);
        $report = json_encode(['frames' => $frames, 'regions' => $frames], JSON_THROW_ON_ERROR);
        if ($mode === 'malformed-report') {
            $report = substr($report, 0, -1);
        } elseif ($mode === 'empty-output') {
            file_put_contents($output, '');
        } elseif ($mode === 'missing-output') {
            unlink($output);
        }
        $state['status'] = 'completed';
        $state['frames'] = $frames;
        echo $report;

        return 0;
    } finally {
        if ($process->isRunning()) {
            $process->stop(0.2);
        }
        foreach ([$temporary, $progress] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        file_put_contents($statePath, json_encode($state, JSON_THROW_ON_ERROR));
    }
}
