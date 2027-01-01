<?php

declare(strict_types=1);

require_once __DIR__ . '/../php-tests/scripts/VisuToolkitCheck.php';

function expectDesignerFailure(callable $run): void
{
    try {
        $run();
    } catch (RuntimeException) {
        return;
    }
    throw new LogicException('A broken designer passed the check.');
}

function designerFixture(bool $tile, bool $enabled): array
{
    $prefix = ($tile ? '' : 'IPSView') . 'VisuToolkit';
    $options = [];
    foreach ([[-1, false], [0, false], [17, false], [17, true]] as $i => [$id, $design]) {
        $options[] = ['caption' => 'Choice ' . $i, 'value' => [
            ['name' => $prefix . 'ColorSource', 'value' => $id],
            ['name' => $prefix . 'UseDesign', 'value' => $design]
        ]];
    }
    return [
        ['name' => $prefix . 'DesignSelection', 'type' => 'Select', 'enabled' => $enabled, 'caption' => 'Gestaltungsquelle', 'options' => $options],
        ['name' => ($tile ? 'Tile' : 'IPSView') . 'AutoSelectionContrast', 'type' => 'CheckBox', 'enabled' => $enabled, 'caption' => 'Textkontrast der Auswahl automatisch korrigieren (Design-Akzentfarbe)']
    ];
}

$tile = designerFixture(true, true);
$both = [['items' => $tile], ['items' => designerFixture(false, false)]];
VisuToolkitCheck::form($tile, 17, false);
VisuToolkitCheck::form($both, 17, true, true);
VisuToolkitCheck::form(array_merge($tile, designerFixture(false, true)), 17);
expectDesignerFailure(fn () => VisuToolkitCheck::form($both, 17));
expectDesignerFailure(fn () => VisuToolkitCheck::form($both, 17, false));
expectDesignerFailure(fn () => VisuToolkitCheck::form($tile, 17));
expectDesignerFailure(fn () => VisuToolkitCheck::form($tile, 18, false));
expectDesignerFailure(fn () => VisuToolkitCheck::form(array_reverse($tile), 17, false));
expectDesignerFailure(fn () => VisuToolkitCheck::form(array_merge($tile, $tile), 17, false));
expectDesignerFailure(fn () => VisuToolkitCheck::form([['items' => [$tile[0]]], $tile[1]], 17, false));
foreach ([
    [1 => ['type' => 'Label']],
    [0 => ['caption' => 'Other']],
    [1 => ['enabled' => false]],
    [0 => ['options' => [3 => ['value' => [1 => ['name' => 'IPSViewVisuToolkitUseDesign']]]]]],
    [0 => ['options' => [3 => ['value' => [1 => ['value' => 1]]]]]],
    [0 => ['options' => [3 => $tile[0]['options'][2]]]]
] as $change) {
    expectDesignerFailure(fn () => VisuToolkitCheck::form(array_replace_recursive($tile, $change), 17, false));
}
unset($tile[0]['options'][0], $tile[0]['options'][1]);
expectDesignerFailure(fn () => VisuToolkitCheck::form($tile, 17, false));

$root = sys_get_temp_dir() . '/designer-' . bin2hex(random_bytes(8));
mkdir($root);
foreach (['tests', 'Demo', 'libs', 'libs/helper'] as $folder) {
    mkdir($root . '/' . $folder);
}
try {
    file_put_contents($root . '/Demo/module.json', '{}');
    file_put_contents($root . '/libs/helper/source.php', '#123');
    file_put_contents($root . '/Demo/vendor.min.js', '#abc');
    file_put_contents($root . '/Demo/app.css', '#AbC #abc #1234 #11223344 rgba(0, 0, 0, .5) #12345 var(--accent)');
    file_put_contents($root . '/libs/style.php', '0x123456');
    file_put_contents($root . '/tests/visu-colors.txt', "Demo/app.css | #1234 | 1\r\nDemo/app.css | #11223344 | 1\r\nDemo/app.css | #abc | 2\r\nDemo/app.css | rgba(0, 0, 0, .5) | 1\r\nlibs/style.php | 0x123456 | 1\r\n");
    VisuToolkitCheck::colors($root);
    foreach (['0x123456 0x123456', '0x654321', '', '0x123456 #00aa00'] as $value) {
        file_put_contents($root . '/libs/style.php', $value);
        expectDesignerFailure(fn () => VisuToolkitCheck::colors($root));
    }
} finally {
    foreach (['Demo/module.json', 'libs/helper/source.php', 'Demo/vendor.min.js', 'Demo/app.css', 'libs/style.php', 'tests/visu-colors.txt'] as $file) {
        if (is_file($root . '/' . $file)) {
            unlink($root . '/' . $file);
        }
    }
    foreach (['libs/helper', 'libs', 'Demo', 'tests', ''] as $folder) {
        rmdir($root . '/' . $folder);
    }
}
