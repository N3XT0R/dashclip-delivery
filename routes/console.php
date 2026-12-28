<?php


use App\Console\Commands;
use App\Services\DistributionScheduleService;
use App\Enum\CommandExitCodeEnum;
use Illuminate\Support\Facades\Schedule;

/*
 * Commands that change shared data take a lock per command, so a scheduled start and the same step
 * inside the weekly run never work at the same time. A skipped start ends with ALREADY_RUNNING and
 * is logged; the lock expires after an hour if a run is aborted.
 */
$isolated = ['--isolated' => CommandExitCodeEnum::ALREADY_RUNNING->value];

# general
Schedule::command(Commands\WeeklyRun::class, $isolated)
    ->weeklyOn(DistributionScheduleService::WEEKDAY, DistributionScheduleService::TIME);

Schedule::command(Commands\AssignExpire::class, $isolated)
    ->dailyAt('03:00');

Schedule::command(Commands\MarkDistributedVideosCommand::class, $isolated)
    ->dailyAt('03:30');

# Inactivity
Schedule::command(Commands\NotifyInactiveUsersCommand::class)->dailyAt('09:00');

# Downloads, collected so that several of them reach the submitter in one message
Schedule::command(Commands\NotifyVideoDownloadsCommand::class, $isolated)->everyFifteenMinutes();

# horizon
Schedule::command('horizon:snapshot')->everyFiveMinutes();

# Ingest
Schedule::command(Commands\AssignUploader::class, $isolated)->everyTenMinutes();
Schedule::command(Commands\AssignVideosToTeams::class, $isolated)->everyFifteenMinutes();

# Dropbox
Schedule::command(Commands\RefreshDropboxToken::class)
    ->everyMinute();

# Mail
Schedule::command(Commands\ScanMailReplies::class, $isolated)->everyTenMinutes();

# Blog
Schedule::command(Commands\PublishScheduledPostsCommand::class)->everyMinute()->withoutOverlapping();

# Cleanup
Schedule::command(Commands\CleanUpDatabaseCommand::class)->dailyAt('02:00');
Schedule::command(Commands\CleanFfmpegTmpCommand::class)->hourly();
Schedule::command(Commands\CleanExpiredZipsCommand::class)->hourly()->withoutOverlapping();
Schedule::command(Commands\PurgeDeletedVideosCommand::class)->dailyAt('04:00')->withoutOverlapping();

# Accounts: after assign:expire, before the weekly distribution
Schedule::command(Commands\FinishAccountDeletionsCommand::class, $isolated)->dailyAt('03:15');

# WebDAV ingest
Schedule::command(Commands\IngestWebDavCommand::class, $isolated)->everyFifteenMinutes();
Schedule::command(Commands\CleanWebDavNonZipCommand::class)->hourly();

# video processing
Schedule::command(Commands\VideoProcessing\RequeueStaleRunningCommand::class, $isolated)->everyFifteenMinutes();
Schedule::command(Commands\VideoProcessing\RequeueFailedVideosCommand::class, $isolated)->everyFifteenMinutes();
Schedule::command(Commands\VideoProcessing\RequeueNeverRanVideosCommand::class, $isolated)->everyFifteenMinutes();
Schedule::command(Commands\VideoProcessing\RequeueMissingIngestStepsCommand::class, $isolated)->daily();
