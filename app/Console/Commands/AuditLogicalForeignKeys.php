<?php

namespace App\Console\Commands;

use App\Services\Backup\LogicalForeignKeyAudit;
use Illuminate\Console\Command;

/**
 * Runs the logical foreign key audit on its own.
 *
 * docs/04-foreign-keys.md describes "a nightly audit that detects orphans". The audit itself
 * (App\Services\Backup\LogicalForeignKeyAudit) already exists, but it only ran as the last step of
 * db:backup, which needs mysqldump and pg_dump. Those tools are not in the production container
 * image, so on Kubernetes the nightly audit never ran. This command is the audit without the
 * backup, so a CronJob can run it every night.
 *
 * Exit codes: 0 = no orphans, 1 = orphans found, 2 = a check could not run (a database was
 * unreachable) and no orphans were found. Both 1 and 2 fail the Kubernetes Job, so it shows up.
 */
class AuditLogicalForeignKeys extends Command
{
    protected $signature = 'db:audit-orphans {--json : Print the result as JSON instead of text}';

    protected $description = 'Count orphaned logical foreign keys across the five databases';

    public function handle(LogicalForeignKeyAudit $audit): int
    {
        $results = $audit->run();

        $orphans = array_sum(array_map(fn ($count) => is_int($count) ? $count : 0, $results));
        $skipped = count(array_filter($results, fn ($count) => $count === null));

        if ($this->option('json')) {
            $this->line(json_encode([
                'checks' => $results,
                'orphans' => $orphans,
                'skipped' => $skipped,
            ], JSON_PRETTY_PRINT));
        } else {
            foreach ($results as $label => $count) {
                $this->line(sprintf('%-72s %s', $label, $count === null ? 'skipped (database unreachable)' : $count));
            }
            $this->line('');
            $this->line(sprintf('%d orphan(s) in %d check(s), %d skipped', $orphans, count($results), $skipped));
        }

        // With --json only the JSON goes to the output, so a script can parse it. The exit code
        // still says whether the audit passed.
        $quiet = (bool) $this->option('json');

        if ($audit->hasOrphans($results)) {
            $quiet || $this->error('Logical foreign key orphans were found.');

            return self::FAILURE;
        }

        if ($skipped > 0) {
            $quiet || $this->warn('Some checks could not run.');

            return 2;
        }

        $quiet || $this->info('No logical foreign key orphans.');

        return self::SUCCESS;
    }
}
