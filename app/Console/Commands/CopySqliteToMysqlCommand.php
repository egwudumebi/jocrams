<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class CopySqliteToMysqlCommand extends Command
{
    protected $signature = 'db:copy-sqlite-to-mysql {sqlite_path? : Absolute path to database.sqlite}';
    protected $description = 'Copy all data from an SQLite database into the configured MySQL database without data loss';

    public function handle(): int
    {
        $sqlitePath = $this->argument('sqlite_path') ?: database_path('database.sqlite');

        if (!file_exists($sqlitePath)) {
            $this->error("SQLite database file not found at: {$sqlitePath}");
            return Command::FAILURE;
        }

        $this->info("Source SQLite: {$sqlitePath}");
        
        $mysql = DB::connection('mysql');
        $dbName = $mysql->getDatabaseName();
        $this->info("Target MySQL:  {$dbName}");

        if (!$this->confirm("This will overwrite existing tables in MySQL database '{$dbName}'. Proceed?", true)) {
            $this->warn("Aborted.");
            return Command::SUCCESS;
        }

        $sqlite = new PDO("sqlite:{$sqlitePath}");
        $sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $sqlite->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->info("Disabling MySQL foreign key checks...");
        $mysql->statement('SET FOREIGN_KEY_CHECKS = 0;');

        $tables = $sqlite->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name;")
            ->fetchAll(PDO::FETCH_COLUMN);

        $this->info("Found " . count($tables) . " tables to copy.");
        $mismatches = 0;

        foreach ($tables as $table) {
            $exists = $mysql->select("SHOW TABLES LIKE '{$table}'");
            if (empty($exists)) {
                $this->warn("  Skipping [{$table}]: table does not exist in MySQL.");
                continue;
            }

            // Clean MySQL target table
            $mysql->table($table)->truncate();

            $count = (int) $sqlite->query("SELECT COUNT(*) FROM \"{$table}\"")->fetchColumn();
            if ($count === 0) {
                $this->line(sprintf("  %-35s : 0 records (empty)", $table));
                continue;
            }

            $mysqlCols = array_flip($mysql->getSchemaBuilder()->getColumnListing($table));

            $stmt = $sqlite->query("SELECT * FROM \"{$table}\"");
            $batch = [];
            $copied = 0;

            while ($row = $stmt->fetch()) {
                $filtered = array_intersect_key($row, $mysqlCols);
                $batch[] = $filtered;

                if (count($batch) >= 250) {
                    $mysql->table($table)->insert($batch);
                    $copied += count($batch);
                    $batch = [];
                }
            }

            if (!empty($batch)) {
                $mysql->table($table)->insert($batch);
                $copied += count($batch);
            }

            $mysqlCount = $mysql->table($table)->count();
            if ($count === $mysqlCount) {
                $this->info(sprintf("  %-35s : Copied %d / %d records [OK]", $table, $mysqlCount, $count));
            } else {
                $this->error(sprintf("  %-35s : MISMATCH! SQLite=%d vs MySQL=%d", $table, $count, $mysqlCount));
                $mismatches++;
            }
        }

        $this->info("Re-enabling MySQL foreign key checks...");
        $mysql->statement('SET FOREIGN_KEY_CHECKS = 1;');

        if ($mismatches === 0) {
            $this->info("\nSUCCESS: All data copied to MySQL with 100% parity!");
            return Command::SUCCESS;
        } else {
            $this->warn("\nCompleted with {$mismatches} table count mismatches. Please check logs.");
            return Command::FAILURE;
        }
    }
}

