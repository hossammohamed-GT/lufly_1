<?php declare(strict_types=1);
namespace Core\Console\Commands;
use Core\Console\Command;
use Core\Database\DatabaseManager;
use Core\Database\Schema\SchemaBuilder;
final class MediaTouchCommand extends Command
{
    protected string $name = 'media:touch';
    protected string $description = 'Create empty placeholder files for media paths missing on disk (fresh checkouts / CI).';
    public function handle(array $args, array $options): int
    {
        $connection = $this->app->get(DatabaseManager::class)->connection();
        $schema = new SchemaBuilder($connection);
        if (!$schema->hasTable('media')) {
            $this->error('Table [media] not found. Run `php cli migrate` first.');
            return 1;
        }
        $rows = $connection->select(
            "SELECT DISTINCT path FROM media WHERE path IS NOT NULL AND path <> '' AND COALESCE(status, '') <> 'missing'",
        );
        $created = 0;
        $present = 0;
        $skipped = 0;
        foreach ($rows as $row) {
            $path = trim((string) $row['path']);
            if ($path === '' || str_contains($path, '://')) {
                $skipped++;
                continue;
            }
            $clean = ltrim($path, '/');
            if ($clean === '' || str_contains($clean, '..')) {
                $skipped++;
                continue;
            }
            $publicFile = $this->app->basePath('public/' . $clean);
            $rootFile = $this->app->basePath($clean);
            if (is_file($publicFile) || is_file($rootFile)) {
                $present++;
                continue;
            }
            $dir = dirname($publicFile);
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                $skipped++;
                continue;
            }
            if (touch($publicFile)) {
                $created++;
            } else {
                $skipped++;
            }
        }
        $this->success("media:touch: {$created} created, {$present} already present, {$skipped} skipped.");
        return 0;
    }
}
