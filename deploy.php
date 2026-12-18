<?php

declare(strict_types=1);

namespace Deployer;

/*
 * Workplace: Deployer 8 on All-Inkl KAS (docs/02-architecture/architecture-overview.md §7).
 *
 *   vendor/bin/dep deploy staging
 *   vendor/bin/dep deploy live
 *   vendor/bin/dep rollback live
 *
 * The code is uploaded as `git archive` (local_archive), so the server needs no
 * GitHub access. Frontend assets are built in CI or DDEV and uploaded.
 *
 * Host details are never committed. They come from environment variables:
 *   DEPLOY_HOST, DEPLOY_USER, DEPLOY_BASE_PATH (absolute path of the domain folder)
 *   DEPLOY_SSH_KEY (optional path to a private key; otherwise ssh-agent)
 * Locally they can be stored in the git-ignored .env.deploy.local.
 */

require 'recipe/symfony.php';
require_once __DIR__.'/tools/deploy/SshIdentityConfigurator.php';
require_once __DIR__.'/tools/deploy/DatabaseErrorMasker.php';

$localEnv = __DIR__.'/.env.deploy.local';
if (is_file($localEnv)) {
    foreach (file($localEnv, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if (!str_starts_with(trim($line), '#') && str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            if (false === getenv(trim($key))) {
                putenv(trim($key).'='.trim($value, " \t\"'"));
            }
        }
    }
}

$env = static function (string $name): string {
    $value = getenv($name);
    if (false === $value || '' === $value) {
        throw error("Environment variable {$name} is not set (see .env.deploy.local or CI secrets).");
    }

    return $value;
};

set('application', 'workplace');
set('repository', 'git@github.com:ayesil/workplace.ydevs.de.git');
set('update_code_strategy', 'local_archive');
set('keep_releases', 5);
set('allow_anonymous_stats', false);
set('default_timeout', 900);

set('bin/php', '/usr/bin/php85');
set('bin/composer', '/usr/bin/php85 /usr/bin/composer');
set('composer_options', '--no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader --classmap-authoritative');

// KAS has no ACL or sudo.
set('writable_mode', 'chmod');
set('writable_chmod_mode', '0750');

set('shared_dirs', ['var/log', 'var/share', 'var/storage']);
set('shared_files', ['.env.local']);
set('writable_dirs', ['var', 'var/cache', 'var/log', 'var/share', 'var/storage']);

$configure = static function (string $name, string $stage) use ($env): void {
    $host = host($name)
        ->setHostname($env('DEPLOY_HOST'))
        ->setRemoteUser($env('DEPLOY_USER'))
        ->set('labels', ['stage' => $stage])
        ->set('branch', 'main')
        ->set('deploy_path', rtrim($env('DEPLOY_BASE_PATH'), '/').'/'.$stage);

    $key = getenv('DEPLOY_SSH_KEY');
    \Workplace\Deploy\SshIdentityConfigurator::configure($host, false === $key ? null : $key);
};

$configure('staging', 'staging');
$configure('live', 'live');

desc('Build frontend assets (CI: npm, local: inside DDEV)');
task('build:assets', static function (): void {
    $npm = false !== getenv('CI') ? 'npm --prefix frontend' : 'ddev exec -d /var/www/html/frontend npm';
    runLocally("{$npm} ci --no-audit --no-fund && {$npm} run build", timeout: 600);
})->once();

desc('Upload built frontend assets');
task('deploy:assets', static function (): void {
    upload(__DIR__.'/public/app/', '{{release_path}}/public/app/');
    // Builds in containers create 0600 files; the web server must read them.
    run('chmod -R u=rwX,go=rX {{release_path}}/public/app');
});

desc('Build Storybook for staging');
task('build:storybook', static function (): void {
    $npm = false !== getenv('CI') ? 'npm --prefix frontend' : 'ddev exec -d /var/www/html/frontend npm';
    runLocally("{$npm} run storybook:build", timeout: 600);
})->once()->select('stage=staging');

/*
 * Storybook on staging (S02-O02). The whole staging folder is behind the KAS
 * Verzeichnisschutz (runbook §2), so /storybook/ needs no own password.
 */
desc('Upload Storybook to /storybook/ on staging');
task('deploy:storybook', static function (): void {
    upload(__DIR__.'/frontend/storybook-static/', '{{release_path}}/public/storybook/');
    $htaccess = implode("\n", [
        'DirectoryIndex index.html',
        // The root rules would send /storybook/ (a directory, not a file) to Symfony.
        '<IfModule mod_rewrite.c>',
        '    RewriteEngine Off',
        '</IfModule>',
        '<IfModule mod_headers.c>',
        '    Header always set X-Robots-Tag "noindex, nofollow"',
        '</IfModule>',
    ]);
    run('printf %s '.escapeshellarg($htaccess."\n").' > {{release_path}}/public/storybook/.htaccess');
    run('chmod -R u=rwX,go=rX {{release_path}}/public/storybook');
})->select('stage=staging');

desc('Refuse to deploy when the shared .env.local is missing or unsafe');
task('deploy:check_env', static function (): void {
    $file = '{{deploy_path}}/shared/.env.local';
    run("{{bin/php}} {{release_path}}/tools/deploy/check-runtime-environment.php {$file}");

    run("chmod 600 {$file}");
});

desc('Reset OPcache by touching the front controller (no CLI access to FPM)');
task('deploy:opcache', static function (): void {
    run('touch {{current_path}}/public/index.php');
});

/**
 * Runs a console command whose failure output may contain database
 * credentials and prints only a generic message instead (S01-O06).
 */
$runMasked = static function (string $step, string $command): void {
    try {
        run($command);
    } catch (Exception\RunException $exception) {
        throw error(\Workplace\Deploy\DatabaseErrorMasker::message($step, $exception->getExitCode(), $exception->getOutput().$exception->getErrorOutput()));
    }
};

desc('Run database migrations without showing connection details');
task('database:migrate', static function () use ($runMasked): void {
    $runMasked('database:migrate', 'cd {{release_or_current_path}} && {{bin/console}} doctrine:migrations:migrate --allow-no-migration {{console_options}}');
});

desc('Sync registered permissions and template roles (S01-B24)');
task('deploy:permissions', static function () use ($runMasked): void {
    $runMasked('deploy:permissions', 'cd {{release_path}} && {{bin/console}} app:permissions:sync --env=prod --no-interaction');
});

desc('Smoke test the published release');
task('deploy:smoke', static function () use ($runMasked): void {
    run('cd {{current_path}} && {{bin/console}} about --env=prod > /dev/null');
    $runMasked('deploy:smoke', 'cd {{current_path}} && {{bin/console}} doctrine:migrations:up-to-date --env=prod');
});

desc('Deploys Workplace');
task('deploy', [
    'deploy:prepare',
    'deploy:check_env',
    'deploy:vendors',
    'deploy:assets',
    'deploy:storybook',
    'deploy:cache:clear',
    'database:migrate',
    'deploy:permissions',
    'deploy:publish',
    'deploy:opcache',
    'deploy:smoke',
]);

before('deploy', 'build:assets');
before('deploy', 'build:storybook');
after('deploy:failed', 'deploy:unlock');
