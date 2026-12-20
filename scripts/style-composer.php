<?php

declare(strict_types=1);

const MANIFEST = 'composer.json';

// Only the step that created this file may clean it up. Also check for edits in place.
function manifestFingerprint(): string
{
    $stat = stat(MANIFEST);
    $hash = hash_file('sha256', MANIFEST);
    if ($stat === false || $hash === false) {
        throw new RuntimeException('Cannot identify temporary composer.json');
    }

    return hash('sha256', $stat['dev'] . ':' . $stat['ino'] . ':' . $hash);
}

function prepareManifest(string $minimum): void
{
    if (!preg_match('/^[1-9][0-9]*\.(0|[1-9][0-9]*)$/D', $minimum)) {
        throw new InvalidArgumentException('Expected minimum-php-version in major.minor format');
    }
    if (is_file(MANIFEST)) {
        return;
    }

    $output = getenv('GITHUB_OUTPUT');
    if ($output === false || $output === '') {
        throw new RuntimeException('Missing GITHUB_OUTPUT');
    }
    $json = json_encode(['require' => ['php' => '>=' . $minimum]], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
    $file = fopen(MANIFEST, 'xb');
    if ($file === false) {
        throw new RuntimeException('Cannot create temporary composer.json');
    }
    try {
        try {
            if (fwrite($file, $json) !== strlen($json) || !fflush($file)) {
                throw new RuntimeException('Incomplete temporary composer.json');
            }
        } finally {
            fclose($file);
        }
        $line = 'fingerprint=' . manifestFingerprint() . "\n";
        if (file_put_contents($output, $line, FILE_APPEND) !== strlen($line)) {
            throw new RuntimeException('Cannot record temporary composer.json for cleanup');
        }
    } catch (Throwable $error) {
        unlink(MANIFEST);
        throw $error;
    }
}

function cleanupManifest(string $fingerprint): void
{
    if (!file_exists(MANIFEST)) {
        return;
    }
    if (!is_file(MANIFEST) || manifestFingerprint() !== $fingerprint) {
        throw new RuntimeException('Temporary composer.json changed, refusing to remove it');
    }
    if (!unlink(MANIFEST)) {
        throw new RuntimeException('Cannot remove temporary composer.json');
    }
}

if (is_link(MANIFEST)) {
    throw new RuntimeException('Refusing to follow composer.json symlink');
}

match ($argv[1] ?? '') {
    'prepare' => prepareManifest($argv[2] ?? ''),
    'cleanup' => cleanupManifest($argv[2] ?? ''),
    default   => throw new InvalidArgumentException('Expected prepare or cleanup')
};
