<?php

use Scrapkit\EngineeringKit\Support\Manifest;

/**
 * Runs the PostToolUse hook as Claude Code does after editing $file.
 *
 * @return array{code: int, stdout: string, stderr: string}
 */
function runFormatHook(string $file): array
{
    $process = proc_open(
        ['bash', Manifest::packagePath(Manifest::PLUGIN_PATH.'/hooks/run-hook.cmd'), 'format-file'],
        [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
        $pipes
    );

    fwrite($pipes[0], json_encode(['session_id' => 'test', 'tool_input' => ['file_path' => $file]], JSON_THROW_ON_ERROR));
    fclose($pipes[0]);

    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);

    return ['code' => proc_close($process), 'stdout' => $stdout, 'stderr' => $stderr];
}

/** A repository that has Pint, and a Prettier stand-in that uppercases the file. */
function makeFormattedProject(string $remote = 'git@github.com:Scrapkit/notification-kit.git', bool $prettierConfig = true): string
{
    $directory = makeRepository($remote);
    mkdir($directory.'/vendor/bin', 0755, true);
    mkdir($directory.'/node_modules/.bin', 0755, true);
    file_put_contents($directory.'/.gitignore', "/vendor\n/node_modules\n");

    file_put_contents($directory.'/vendor/bin/pint', sprintf(
        "<?php require %s;\n",
        var_export((string) realpath(Manifest::packagePath('vendor/laravel/pint/builds/pint')), true)
    ));

    file_put_contents($directory.'/node_modules/.bin/prettier', sprintf(<<<'BASH'
        #!/usr/bin/env bash
        [ "$1" = --find-config-path ] && exit %d
        for file; do :; done
        content="$(tr a-z A-Z < "$file")"
        printf '%%s' "$content" > "$file"
        BASH, $prettierConfig ? 0 : 1));
    chmod($directory.'/node_modules/.bin/prettier', 0755);

    return $directory;
}

const UNFORMATTED_PHP = "<?php\n\nnamespace App;\n\nuse App\\Models\\User;\n\nclass A{\n public function x( ){return 1;}\n}\n";

beforeEach(function () {
    foreach (['git', 'jq'] as $command) {
        if (trim((string) shell_exec("command -v {$command} 2>/dev/null")) === '') {
            $this->markTestSkipped("{$command} is not available");
        }
    }
});

it('declares the PostToolUse hook for file edits', function () {
    $path = Manifest::packagePath(Manifest::PLUGIN_PATH.'/hooks/hooks.json');
    $config = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

    expect($config['hooks']['PostToolUse'][0]['matcher'])->toBe('Edit|Write')
        ->and($config['hooks']['PostToolUse'][0]['hooks'][0]['command'])->toContain('format-file')
        ->and(is_executable(Manifest::packagePath(Manifest::PLUGIN_PATH.'/hooks/format-file')))->toBeTrue();
});

it('formats PHP with Pint and keeps the imports not used yet', function () {
    $project = makeFormattedProject();
    file_put_contents($project.'/A.php', UNFORMATTED_PHP);

    expect(runFormatHook($project.'/A.php')['code'])->toBe(0)
        ->and(file_get_contents($project.'/A.php'))
        ->toContain("class A\n{\n    public function x()\n")
        ->toContain('use App\Models\User;')
        ->and(glob($project.'/vendor/engineering-kit-pint.*'))->toBe([]);
});

it('keeps the rules of the project pint.json', function () {
    $project = makeFormattedProject();
    file_put_contents($project.'/pint.json', '{"preset": "empty", "rules": {"single_quote": true}}');
    file_put_contents($project.'/A.php', "<?php\n\nclass A{}\n\$a = \"b\";\n");

    runFormatHook($project.'/A.php');

    expect(file_get_contents($project.'/A.php'))->toBe("<?php\n\nclass A{}\n\$a = 'b';\n");
});

it('hands a syntax error to Claude', function () {
    $project = makeFormattedProject();
    file_put_contents($project.'/A.php', "<?php\nclass {");

    $result = runFormatHook($project.'/A.php');

    expect($result['code'])->toBe(2)
        ->and($result['stderr'])->toContain('Pint could not format A.php');
});

it('formats frontend files with Prettier', function () {
    $project = makeFormattedProject();
    file_put_contents($project.'/a.tsx', 'abc');

    expect(runFormatHook($project.'/a.tsx')['code'])->toBe(0)
        ->and(file_get_contents($project.'/a.tsx'))->toBe('ABC');
})->skip(fn () => trim((string) shell_exec('command -v node 2>/dev/null')) === '', 'node is not available');

it('leaves a file alone', function (string $remote, bool $prettierConfig, string $file) {
    $project = makeFormattedProject($remote, $prettierConfig);
    file_put_contents($project.'/'.$file, UNFORMATTED_PHP);

    expect(runFormatHook($project.'/'.$file))->toBe(['code' => 0, 'stdout' => '', 'stderr' => ''])
        ->and(file_get_contents($project.'/'.$file))->toBe(UNFORMATTED_PHP);
})->with([
    'outside Scrapkit' => ['git@github.com:someone-else/their-project.git', true, 'A.php'],
    'ignored by git' => ['git@github.com:Scrapkit/notification-kit.git', true, 'vendor/A.php'],
    'a Blade view' => ['git@github.com:Scrapkit/notification-kit.git', true, 'a.blade.php'],
    'without a Prettier config' => ['git@github.com:Scrapkit/notification-kit.git', false, 'a.ts'],
    'neither PHP nor frontend' => ['git@github.com:Scrapkit/notification-kit.git', true, 'a.md'],
]);
