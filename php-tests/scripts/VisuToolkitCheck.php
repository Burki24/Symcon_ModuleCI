<?php

declare(strict_types=1);

/** Offline checks for consumers of the shared Visu Toolkit designer. */
final class VisuToolkitCheck
{
    /** Pass the unmodified form elements with an available test core. */
    public static function form(array $elements, int $core, bool $ipsView = true, bool $inherited = false): void
    {
        if ($core <= 0) {
            throw new InvalidArgumentException('Use a positive test core ID.');
        }
        foreach (['Tile', 'IPSView'] as $output) {
            $tile = $output === 'Tile';
            $prefix = ($tile ? '' : 'IPSView') . 'VisuToolkit';
            $source = $prefix . 'DesignSelection';
            $contrast = $output . 'AutoSelectionContrast';
            $fields = [];
            self::collect($elements, [$source, $contrast], $fields);
            if (!$tile && !$ipsView) {
                if ($fields !== []) {
                    throw new RuntimeException('Unexpected IPSView controls on a tile-only designer.');
                }
                continue;
            }
            if (!isset($fields[$source], $fields[$contrast]) || $fields[$source][0] !== $fields[$contrast][0] || $fields[$source][1] >= $fields[$contrast][1]) {
                throw new RuntimeException("$source must precede $contrast in the same section.");
            }
            $enabled = $tile || !$inherited;
            $picker = $fields[$source][2];
            self::control($picker, 'Select', $enabled, ['Design source', 'Gestaltungsquelle']);
            self::control($fields[$contrast][2], 'CheckBox', $enabled, [
                'Automatically correct selection text contrast (design accent)',
                'Textkontrast der Auswahl automatisch korrigieren (Design-Akzentfarbe)'
            ]);
            $choices = [];
            foreach ($picker['options'] ?? [] as $option) {
                $values = $option['value'] ?? [];
                $id = $values[0]['value'] ?? null;
                $design = $values[1]['value'] ?? null;
                if (!is_int($id) || !is_bool($design) || count($values) !== 2 || ($values[0]['name'] ?? '') !== $prefix . 'ColorSource'
                    || ($values[1]['name'] ?? '') !== $prefix . 'UseDesign' || $id < -1 || ($id <= 0 && $design)
                    || trim($option['caption'] ?? '') === '' || isset($choices[$id][(int) $design])) {
                    throw new RuntimeException("$source has an invalid or duplicate source binding.");
                }
                $choices[$id][(int) $design] = $option['caption'];
            }
            if ((!isset($choices[-1][0]) && !isset($choices[0][0])) || !isset($choices[$core][0], $choices[$core][1])
                || $choices[$core][0] === $choices[$core][1]) {
                throw new RuntimeException("$source needs distinct local, palette and design choices for core $core.");
            }
        }
    }

    /** Compare literal counts, independently of source order, formatting and line endings. */
    public static function colors(string $root): void
    {
        $file = $root . '/tests/visu-colors.txt';
        if (!is_file($file)) {
            throw new RuntimeException("Missing color inventory $file.");
        }
        $old = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $new = self::inventory($root);
        $removed = array_diff($old, $new);
        $added = array_diff($new, $old);
        if ($added || $removed) {
            $changes = array_merge(array_map(static fn ($row) => '- ' . $row, $removed), array_map(static fn ($row) => '+ ' . $row, $added));
            throw new RuntimeException("Review fixed colors against Visu Toolkit roles and tests/visu-colors.txt.\n" . implode("\n", array_slice($changes, 0, 20)));
        }
    }

    public static function inventory(string $root): array
    {
        $rows = [];
        $root = rtrim($root, '/\\');
        foreach (new DirectoryIterator($root) as $dir) {
            if ($dir->isDot() || $dir->isLink() || !$dir->isDir() || ($dir->getFilename() !== 'libs' && !is_file($dir->getPathname() . '/module.json'))) {
                continue;
            }
            $files = new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($dir->getPathname(), FilesystemIterator::SKIP_DOTS),
                static fn ($file) => !$file->isLink() && !in_array($file->getFilename(), ['helper', 'vendor', 'node_modules', '.git'], true)
            );
            foreach (new RecursiveIteratorIterator($files) as $file) {
                $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                if (!preg_match('/\.(?:php|[cm]?js|ts|css|html|json)$/i', $path) || str_contains($path, '.min.') || str_starts_with($path, 'libs/echarts/')) {
                    continue;
                }
                $text = file_get_contents($file->getPathname());
                preg_match_all('~(?:\#(?:[a-f0-9]{8}|[a-f0-9]{6}|[a-f0-9]{3,4})|\b0x(?:[a-f0-9]{8}|[a-f0-9]{6}))(?![\w-])|\b(?:rgb|hsl)a?\(\s*[-+.\d]+(?:deg)?%?(?:[\s,/]+[-+.\d]+%?){2,3}\s*\)~i', $text, $matches);
                $colors = array_map(static fn ($match) => strtolower(preg_replace('/\s+/', ' ', $match)), $matches[0]);
                foreach (array_count_values($colors) as $color => $count) {
                    $rows[] = $path . ' | ' . $color . ' | ' . $count;
                }
            }
        }
        sort($rows, SORT_STRING);
        return $rows;
    }

    private static function collect(array $items, array $names, array &$fields, string $path = ''): void
    {
        foreach (array_values($items) as $index => $item) {
            $name = $item['name'] ?? '';
            if (in_array($name, $names, true)) {
                if (isset($fields[$name])) {
                    throw new RuntimeException("Duplicate designer field $name.");
                }
                $fields[$name] = [$path, $index, $item];
            }
            foreach (['items', 'elements', 'columns'] as $key) {
                if (isset($item[$key]) && is_array($item[$key])) {
                    self::collect($item[$key], $names, $fields, "$path/$index/$key");
                }
            }
        }
    }

    private static function control(array $field, string $type, bool $enabled, array $captions): void
    {
        if (($field['type'] ?? '') !== $type || ($field['enabled'] ?? null) !== $enabled || !in_array($field['caption'] ?? '', $captions, true)) {
            throw new RuntimeException('Check type, caption and editability of ' . $field['name'] . '.');
        }
    }
}

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $root = realpath($argv[2] ?? '.');
    if (($argv[1] ?? '') !== '--inventory' || !$root || !is_file($root . '/library.json')) {
        fwrite(STDERR, "Usage: php VisuToolkitCheck.php --inventory <library root>\n");
        exit(1);
    }
    foreach (VisuToolkitCheck::inventory($root) as $row) {
        echo $row . "\n";
    }
}
