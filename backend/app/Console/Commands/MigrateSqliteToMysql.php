<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrateSqliteToMysql extends Command
{
    protected $signature = 'db:migrate-sqlite
                            {--tables= : Comma-separated list of tables to migrate (default: all with data)}
                            {--chunk=1000 : Chunk size for batch inserts}
                            {--fresh : Truncate destination tables before migrating}';

    protected $description = 'Migrate data from local SQLite to MySQL';

    public function handle(): int
    {
        // Ensure SQLite connection exists
        config(['database.connections.sqlite_local' => [
            'driver' => 'sqlite',
            'database' => database_path('database.sqlite'),
            'prefix' => '',
        ]]);

        $sqlite = DB::connection('sqlite_local');
        $mysql = DB::connection('mysql');

        // Test connections
        try {
            $sqlite->getPdo();
            $this->info('✓ Connected to SQLite');
        } catch (\Exception $e) {
            $this->error('✗ SQLite connection failed: ' . $e->getMessage());
            return 1;
        }

        try {
            $mysql->getPdo();
            $this->info('✓ Connected to MySQL');
        } catch (\Exception $e) {
            $this->error('✗ MySQL connection failed: ' . $e->getMessage());
            return 1;
        }

        // Get tables to migrate
        $allTables = $sqlite->select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
        $allTables = collect($allTables)->pluck('name')->toArray();

        if ($this->option('tables')) {
            $tables = explode(',', $this->option('tables'));
        } else {
            // Only tables with data
            $tables = [];
            foreach ($allTables as $table) {
                $count = $sqlite->table($table)->count();
                if ($count > 0) {
                    $tables[] = $table;
                }
            }
        }

        // Skip system tables
        $skip = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'failed_jobs', 'job_batches'];
        $tables = array_diff($tables, $skip);

        $this->info('Tables to migrate: ' . implode(', ', $tables));
        $this->newLine();

        // Run MySQL migrations first
        $this->info('Running MySQL migrations...');
        $this->call('migrate', ['--force' => true]);
        $this->newLine();

        $chunkSize = (int) $this->option('chunk');

        // Disable foreign key checks for faster inserts
        $mysql->statement('SET FOREIGN_KEY_CHECKS=0');

        foreach ($tables as $table) {
            $this->migrateTable($sqlite, $mysql, $table, $chunkSize);
        }

        // Re-enable foreign key checks
        $mysql->statement('SET FOREIGN_KEY_CHECKS=1');

        $this->newLine();
        $this->info('✓ Migration complete!');

        return 0;
    }

    protected function migrateTable($sqlite, $mysql, string $table, int $chunkSize): void
    {
        $count = $sqlite->table($table)->count();

        if ($count === 0) {
            $this->warn("⊘ {$table}: empty, skipping");
            return;
        }

        $this->info("→ {$table}: {$count} rows");

        // Truncate if fresh
        if ($this->option('fresh')) {
            $mysql->table($table)->truncate();
        }

        // Check if destination already has data
        $existingCount = $mysql->table($table)->count();
        if ($existingCount > 0 && !$this->option('fresh')) {
            if (!$this->confirm("  {$table} already has {$existingCount} rows. Continue anyway?", false)) {
                $this->warn("  Skipped");
                return;
            }
        }

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $sqlite->table($table)->orderBy('id')->chunk($chunkSize, function ($rows) use ($mysql, $table, $bar) {
            $data = json_decode(json_encode($rows), true);

            // Insert in smaller batches to avoid packet size issues
            foreach (array_chunk($data, 100) as $batch) {
                try {
                    $mysql->table($table)->insert($batch);
                } catch (\Exception $e) {
                    $this->newLine();
                    $this->error("  Error: " . $e->getMessage());
                    // Continue with next batch
                }
            }

            $bar->advance(count($data));
        });

        $bar->finish();
        $this->newLine();
    }
}
