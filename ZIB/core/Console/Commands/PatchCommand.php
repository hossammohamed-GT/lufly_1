<?php declare(strict_types=1);
namespace Core\Console\Commands;
use Core\Console\Command;
use Core\Database\Connection;
use Core\Database\DatabaseManager;
use Core\Database\Schema\SchemaBuilder;
use Core\Exceptions\DatabaseException;
final class PatchCommand extends Command
{
    protected string $name = 'db:patch';
    protected string $description = 'Apply pending additive SQL patches from database/patches (destructive SQL refused unless --force).';
    private const TABLE = 'sql_patches';
    private const DESTRUCTIVE = [
        'DROP TABLE/DATABASE/SCHEMA/COLUMN' => '/\bDROP\s+(TABLE|DATABASE|SCHEMA|COLUMN)\b/i',
        'TRUNCATE' => '/\bTRUNCATE\b/i',
        'DELETE' => '/^DELETE\b|\bDELETE\s+FROM\b/i',
        'ALTER TABLE ... DROP' => '/\bALTER\s+TABLE\b[\s\S]*?\bDROP\b/i',
    ];
    public function handle(array $args, array $options): int
    {
        $connection = $this->app->get(DatabaseManager::class)->connection();
        $schema = new SchemaBuilder($connection);
        $this->ensureTable($schema);
        $driver = $connection->driver();
        $target = $driver === 'sqlite'
            ? (string) config('database.connections.sqlite.database', 'database/lufly.sqlite')
            : (string) config('database.connections.mysql.database', 'lufly');
        $this->info("Target: {$driver} / {$target}");
        $dir = $this->app->basePath('database/patches');
        $files = [];
        if (is_dir($dir)) {
            $files = array_values(array_filter(
                scandir($dir) ?: [],
                static fn (string $f): bool => str_ends_with($f, '.sql'),
            ));
            sort($files);
        }
        $applied = array_column(
            $connection->select('SELECT patch FROM ' . self::TABLE . ' ORDER BY id'),
            'patch',
        );
        $pending = array_values(array_filter(
            $files,
            static fn (string $f): bool => !in_array($f, $applied, true),
        ));
        if ($this->option($options, 'list') === true) {
            $done = array_values(array_intersect($files, $applied));
            $this->line('Applied patches (' . count($done) . '):');
            foreach ($done as $file) {
                $this->line('  ' . $file);
            }
            $this->line('Pending patches (' . count($pending) . '):');
            foreach ($pending as $file) {
                $this->line('  ' . $file);
            }
            return 0;
        }
        if ($pending === []) {
            $this->info($files === []
                ? 'No patch files found in database/patches.'
                : 'All patches are already applied.');
            return 0;
        }
        $force = $this->option($options, 'force') === true;
        $dry = $this->option($options, 'dry-run') === true;
        if ($force && !$dry) {
            $this->info('--force: destructive statements are allowed for this run.');
        }
        foreach ($pending as $file) {
            $sql = (string) file_get_contents($dir . DIRECTORY_SEPARATOR . $file);
            $only = $this->driverDirective($sql);
            if ($only !== null && $only !== $driver) {
                $this->info("Skipped {$file} (written for {$only} only).");
                continue;
            }
            $runnable = [];
            foreach ($this->splitStatements($sql) as $statement) {
                $code = trim(str_replace(';', '', $this->scanText($statement)));
                if ($code !== '') {
                    $runnable[] = $statement;
                }
            }
            if ($runnable === []) {
                if ($dry) {
                    $this->line("Would apply {$file} (no executable statements).");
                    continue;
                }
                $this->record($connection, $file);
                $this->success("Applied: {$file} (comment-only file)");
                continue;
            }
            if (!$force) {
                foreach ($runnable as $index => $statement) {
                    $reason = $this->destructiveReason($statement);
                    if ($reason !== null) {
                        $this->error("Refused {$file} statement #" . ($index + 1) . ": {$reason}");
                        $this->error('Patches must never delete data. Edit the file, or pass --force if this is truly intended.');
                        return 1;
                    }
                }
            }
            if ($dry) {
                $this->line("Would apply: {$file} (" . count($runnable) . ' statements)');
                continue;
            }
            foreach ($runnable as $index => $statement) {
                try {
                    $connection->exec($statement);
                } catch (DatabaseException $e) {
                    if ($this->isAlreadyPresent($e->getMessage())) {
                        $this->info("  exists, skipped: {$file} statement #" . ($index + 1));
                        continue;
                    }
                    $this->error("Failed {$file} statement #" . ($index + 1) . ": " . $e->getMessage());
                    $this->error('Statements before this one were executed. Fix the file and run again - duplicates are skipped automatically.');
                    return 1;
                }
            }
            $this->record($connection, $file);
            $this->success("Applied: {$file}");
        }
        if ($dry) {
            $this->info('Dry run complete. Nothing was written.');
        }
        return 0;
    }
    private function ensureTable(SchemaBuilder $schema): void
    {
        if ($schema->hasTable(self::TABLE)) {
            return;
        }
        $schema->create(self::TABLE, function ($table): void {
            $table->id();
            $table->string_255('patch');
            $table->unique('patch');
            $table->timestamp('applied_at')->nullable();
        });
    }
    private function record(Connection $connection, string $file): void
    {
        try {
            $connection->insert(self::TABLE, [
                'patch' => $file,
                'applied_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (DatabaseException $e) {
            if (!$this->isAlreadyPresent($e->getMessage())) {
                throw $e;
            }
        }
    }
    private function driverDirective(string $sql): ?string
    {
        $head = substr($sql, 0, 1500);
        if (preg_match('/^\s*--\s*lufly:\s*driver\s*=\s*(mysql|sqlite)\b/mi', $head, $m) === 1) {
            return strtolower($m[1]);
        }
        return null;
    }
    private function splitStatements(string $sql): array
    {
        $out = [];
        $buf = '';
        $i = 0;
        $n = strlen($sql);
        while ($i < $n) {
            $ch = $sql[$i];
            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $q = $ch;
                $j = $i + 1;
                while ($j < $n) {
                    $c = $sql[$j];
                    if ($q !== '`' && $c === '\\') {
                        $j += 2;
                        continue;
                    }
                    if ($c === $q) {
                        if (($sql[$j + 1] ?? '') === $q) {
                            $j += 2;
                            continue;
                        }
                        break;
                    }
                    $j++;
                }
                $end = min($j + 1, $n);
                $buf .= substr($sql, $i, $end - $i);
                $i = $end;
                continue;
            }
            if ($ch === ';') {
                $buf .= ';';
                if (trim($buf) !== '') {
                    $out[] = $buf;
                }
                $buf = '';
                $i++;
                continue;
            }
            if ($ch === '#' || substr($sql, $i, 2) === '--') {
                $nl = strpos($sql, "\n", $i);
                $j = $nl === false ? $n : $nl;
                $buf .= substr($sql, $i, $j - $i);
                $i = $j;
                continue;
            }
            if ($ch === '/' && substr($sql, $i, 2) === '/*') {
                $e = strpos($sql, '*/', $i);
                $j = $e === false ? $n : $e + 2;
                $buf .= substr($sql, $i, $j - $i);
                $i = $j;
                continue;
            }
            $buf .= $ch;
            $i++;
        }
        if (trim($buf) !== '') {
            $out[] = $buf;
        }
        return $out;
    }
    private function scanText(string $sql): string
    {
        $out = '';
        $i = 0;
        $n = strlen($sql);
        while ($i < $n) {
            $ch = $sql[$i];
            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $q = $ch;
                $j = $i + 1;
                while ($j < $n) {
                    $c = $sql[$j];
                    if ($q !== '`' && $c === '\\') {
                        $j += 2;
                        continue;
                    }
                    if ($c === $q) {
                        if (($sql[$j + 1] ?? '') === $q) {
                            $j += 2;
                            continue;
                        }
                        break;
                    }
                    $j++;
                }
                $out .= $q . $q;
                $i = min($j + 1, $n);
                continue;
            }
            if ($ch === '#' || substr($sql, $i, 2) === '--') {
                $nl = strpos($sql, "\n", $i);
                $j = $nl === false ? $n : $nl;
                $out .= str_repeat(' ', $j - $i);
                $i = $j;
                continue;
            }
            if ($ch === '/' && substr($sql, $i, 2) === '/*') {
                $e = strpos($sql, '*/', $i);
                $j = $e === false ? $n : $e + 2;
                $out .= str_repeat(' ', $j - $i);
                $i = $j;
                continue;
            }
            $out .= $ch;
            $i++;
        }
        return $out;
    }
    private function destructiveReason(string $statement): ?string
    {
        $scanned = trim($this->scanText($statement));
        foreach (self::DESTRUCTIVE as $label => $pattern) {
            if (preg_match($pattern, $scanned) === 1) {
                return $label;
            }
        }
        return null;
    }
    private function isAlreadyPresent(string $message): bool
    {
        return preg_match(
            '/already exists|duplicate column|duplicate key|duplicate entry|unique constraint failed/i',
            $message,
        ) === 1;
    }
}
