<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$files = [];
foreach (['upload', 'tests'] as $directory) {
    $path = $root . '/' . $directory;
    if (!is_dir($path)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
sort($files, SORT_STRING);
foreach ($files as $file) {
    exec(PHP_BINARY . ' -l ' . escapeshellarg($file), $output, $exit);
    if ($exit !== 0) {
        echo "Lint failed: {$file}\n";
        exit(1);
    }
}

$sourceChecks = [
    'upload/extension/vedismm/system/library/vedismm/DraftInput.php' => ["'options' => [", "'shorten_links' =>", "'add_source' => \$this->shortenLinks && \$this->addSource"],
    'upload/extension/vedismm/system/library/vedismm/Normalizer.php' => ["in_array(\$value, [true, 1, '1'], true)"],
    'upload/extension/vedismm/system/library/vedismm/ContentMapper.php' => ['Normalizer::checkbox', '$shortenLinks && Normalizer::checkbox'],
    'upload/extension/vedismm/system/library/vedismm/SubmissionService.php' => ['trackingSettings', 'withConfiguredTracking'],
    'upload/extension/vedismm/system/library/vedismm/SubmissionServiceFactory.php' => ['config_vedismm_api_token', 'module_vedismm_api_base_url', 'module_vedismm_shorten_links', 'module_vedismm_add_source'],
    'upload/extension/vedismm/admin/model/module/vedismm.php' => ["'module_vedismm_shorten_links'", "'module_vedismm_add_source'", '$shortenLinks &&'],
    'upload/extension/vedismm/admin/controller/module/vedismm.php' => ['function submitProduct(', 'SubmissionServiceFactory', "hasPermission('modify'", 'hash_equals(', "getProduct(", "'csrf_valid' => true"],
    'upload/extension/vedismm/admin/view/template/module/vedismm.twig' => ['name="module_vedismm_shorten_links"', 'name="module_vedismm_add_source"', 'aria-describedby=', 'source.checked = false', 'action="{{ submit_action }}"', 'name="product_id"'],
    'upload/extension/vedismm/system/library/vedismm/bootstrap.php' => ['spl_autoload_register', "\$prefix = 'VediSMM\\\\OpenCart\\\\'"],
    'upload/extension/vedismm/admin/language/en-gb/module/vedismm.php' => ['If utm_source is absent', 'preserve existing utm_term', 'If utm_source exists', 'replace or add one utm_term'],
    'upload/extension/vedismm/admin/language/ru-ru/module/vedismm.php' => ['Если utm_source отсутствует', 'сохранить существующий utm_term', 'Если utm_source уже есть', 'заменить либо добавить один utm_term'],
    'docs/en/guide.md' => ['If `utm_source`', 'replaces every existing `utm_term`'],
    'docs/ru/guide.md' => ['Если `utm_source`', 'все существующие `utm_term` заменяются'],
];

foreach ($sourceChecks as $relativePath => $needles) {
    $source = (string) file_get_contents($root . '/' . $relativePath);
    foreach ($needles as $needle) {
        if (!str_contains($source, $needle)) {
            echo "Static contract check failed: {$relativePath} misses {$needle}\n";
            exit(1);
        }
    }
}

echo 'Static analysis checked ' . count($files) . " PHP files.\n";
