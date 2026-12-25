<?php

declare(strict_types=1);

namespace App\Console\Commands\VideoProcessing;

use App\Exceptions\Video\VideoFingerprintException;
use App\Services\Video\Similarity\VideoFingerprintService;
use App\Services\Video\Similarity\VideoSimilarityDetectionService;
use App\Services\Video\Similarity\VideoSimilarityService;
use Illuminate\Console\Command;

/**
 * Compares sample files with each other to judge hits, false alarms and cost of the similarity
 * check before relying on it. Nothing is stored.
 */
final class VideoSimilarityTrialCommand extends Command
{
    protected $signature = 'videos:similarity-trial {files* : Local video files to compare with each other}';

    protected $description = 'Compare sample videos with the similarity check and print scores and timings';

    public function handle(VideoFingerprintService $fingerprints, VideoSimilarityService $similarity): int
    {
        $files = $this->argument('files');
        $prints = [];

        foreach ($files as $file) {
            $started = hrtime(true);
            try {
                $prints[$file] = $fingerprints->fingerprint($file);
            } catch (VideoFingerprintException $exception) {
                $this->error(basename($file).': '.$exception->getMessage());

                return self::FAILURE;
            }
            $this->line(sprintf('%s: %d frames in %d ms', basename($file), count($prints[$file]), (hrtime(true) - $started) / 1_000_000));
        }

        $rows = [];
        foreach ($files as $index => $first) {
            foreach (array_slice($files, $index + 1) as $second) {
                $started = hrtime(true);
                $score = $similarity->score($prints[$first], $prints[$second]);
                $rows[] = [
                    basename($first),
                    basename($second),
                    number_format($score, 3),
                    $score >= VideoSimilarityDetectionService::THRESHOLD ? 'match' : '-',
                    number_format((hrtime(true) - $started) / 1_000_000, 2),
                ];
            }
        }

        $this->table(['First', 'Second', 'Score', 'Result', 'Compare ms'], $rows);

        return self::SUCCESS;
    }
}
