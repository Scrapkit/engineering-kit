<?php

use Illuminate\Filesystem\Filesystem;
use Scrapkit\EngineeringKit\Support\Manifest;
use Scrapkit\EngineeringKit\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

/**
 * Remove every file the kit commands manage from the Testbench skeleton so
 * each test starts from a pristine application.
 */
function cleanupKitFiles(): void
{
    $files = new Filesystem;

    $targets = array_keys(Manifest::copies() + Manifest::legacyCopies());
    $targets[] = 'CLAUDE.md';
    $targets[] = '.claude/settings.json';

    foreach ($targets as $target) {
        $files->delete(base_path($target));
    }

    foreach (['.claude/commands', '.claude', '.github/ISSUE_TEMPLATE', '.github', 'docs/rfc', 'docs'] as $dir) {
        $path = base_path($dir);

        if ($files->isDirectory($path) && $files->files($path) === [] && $files->directories($path) === []) {
            $files->deleteDirectory($path);
        }
    }
}

/** A git repository with $remote as its origin. */
function makeRepository(string $remote): string
{
    $directory = sys_get_temp_dir().'/engineering-kit-hook-'.bin2hex(random_bytes(6));
    mkdir($directory, 0755, true);

    shell_exec(sprintf(
        'git -C %s init --quiet && git -C %s remote add origin %s',
        escapeshellarg($directory),
        escapeshellarg($directory),
        escapeshellarg($remote)
    ));

    return $directory;
}
