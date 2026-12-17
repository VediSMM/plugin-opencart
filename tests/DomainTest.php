<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$root = dirname(__DIR__);
$requiredFiles = [
    'install.json',
    'upload/extension/vedismm/admin/controller/module/vedismm.php',
    'upload/extension/vedismm/admin/model/module/vedismm.php',
    'upload/extension/vedismm/admin/view/template/module/vedismm.twig',
    'upload/extension/vedismm/admin/language/en-gb/module/vedismm.php',
    'upload/extension/vedismm/admin/language/ru-ru/module/vedismm.php',
    'upload/extension/vedismm/system/library/vedismm/SubmissionServiceFactory.php',
];
foreach ($requiredFiles as $file) {
    opencart_check("{$file} exists", is_file($root . '/' . $file));
}

$classes = [
    'VediSMM\\OpenCart\\ContentMapper',
    'VediSMM\\OpenCart\\DraftInput',
    'VediSMM\\OpenCart\\Idempotency',
    'VediSMM\\OpenCart\\Normalizer',
    'VediSMM\\OpenCart\\SubmissionService',
    'VediSMM\\OpenCart\\SubmissionServiceFactory',
    'VediSMM\\OpenCart\\VediSMMGateway',
];
foreach ($classes as $class) {
    opencart_check("{$class} exists", class_exists($class));
}
if (array_filter($classes, static fn (string $class): bool => !class_exists($class)) !== []) {
    opencart_finish();
}

$mapped = \VediSMM\OpenCart\ContentMapper::fromProduct([
    'product_id' => '42',
    'name' => '  OpenCart &amp; VediSMM  ',
    'description' => '&lt;p&gt;Hello&nbsp;&lt;strong&gt;catalog&lt;/strong&gt;&lt;/p&gt;',
    'meta_description' => '',
    'price' => '1200.0000',
    'currency' => 'RUB',
    'quantity' => '5',
    'url' => 'https://shop.example/product/42',
    'image' => 'https://shop.example/image/cache/catalog/demo.jpg',
    'date_modified' => '2026-07-21 01:00:00',
], ['account_ids' => ['101', '101'], 'group_ids' => ['201'], 'media_ids' => ['301']])->toArray();

opencart_check('product mapper normalizes DraftInput',
    $mapped['title'] === 'OpenCart & VediSMM'
    && str_contains($mapped['content'], 'Hello catalog')
    && !str_contains($mapped['content'], '<p>')
    && str_contains($mapped['content'], '1200.00 RUB')
    && $mapped['link'] === 'https://shop.example/product/42'
    && $mapped['account_ids'] === [101]
    && $mapped['group_ids'] === [201]
    && $mapped['media_ids'] === [301]
);

opencart_check('product tracking options default to explicit false values',
    ($mapped['options']['tracking'] ?? null) === [
        'shorten_links' => false,
        'add_source' => false,
    ]);
opencart_check('OpenCart request body contains only canonical PostCreateRequest fields',
    array_keys($mapped) === [
        'title', 'content', 'link', 'account_ids', 'group_ids', 'media_ids', 'options',
    ],
    array_keys($mapped));

$direct = new \VediSMM\OpenCart\DraftInput(
    'Title',
    'Body',
    'https://shop.example/original?utm_source=editor',
    [],
    [],
    [],
    [],
    true,
    true,
);
$directPayload = $direct->toArray();
opencart_check('direct DraftInput exposes nested tracking options without rewriting its link',
    ($directPayload['options']['tracking'] ?? null) === [
        'shorten_links' => true,
        'add_source' => true,
    ]
    && $directPayload['link'] === 'https://shop.example/original?utm_source=editor'
    && !array_key_exists('shorten_links', $directPayload)
    && !array_key_exists('add_source', $directPayload));

$clamped = new \VediSMM\OpenCart\DraftInput('Title', 'Body', null, [], [], [], [], false, true);
opencart_check('DraftInput clamps source attribution when shortening is off',
    ($clamped->toArray()['options']['tracking'] ?? null) === [
        'shorten_links' => false,
        'add_source' => false,
    ]);

foreach ([true, 1, '1'] as $value) {
    $tracking = \VediSMM\OpenCart\ContentMapper::fromProduct(
        ['product_id' => 42, 'name' => 'Title'],
        ['shorten_links' => $value, 'add_source' => $value],
    )->toArray()['options']['tracking'] ?? null;
    opencart_check('product mapper accepts the native checked value ' . var_export($value, true), $tracking === [
        'shorten_links' => true,
        'add_source' => true,
    ]);
}

foreach (['true', 'on', 'yes', 2, '0', false, null] as $value) {
    $tracking = \VediSMM\OpenCart\ContentMapper::fromProduct(
        ['product_id' => 42, 'name' => 'Title'],
        ['shorten_links' => $value, 'add_source' => true],
    )->toArray()['options']['tracking'] ?? null;
    opencart_check('product mapper rejects non-native truthy value ' . var_export($value, true), $tracking === [
        'shorten_links' => false,
        'add_source' => false,
    ]);
}

$category = \VediSMM\OpenCart\ContentMapper::fromCategory([
    'category_id' => 7,
    'name' => ' Summer ',
    'description' => '<p>Season launch</p>',
    'url' => 'https://shop.example/summer',
], ['account_ids' => [], 'group_ids' => ['201'], 'media_ids' => []])->toArray();
opencart_check('category mapper supports non-product catalog content',
    $category['title'] === 'Summer'
    && $category['content'] === 'Season launch'
    && $category['group_ids'] === [201]);

$categoryTracking = \VediSMM\OpenCart\ContentMapper::fromCategory(
    ['category_id' => 7, 'name' => 'Summer', 'url' => 'https://shop.example/summer'],
    ['shorten_links' => '1', 'add_source' => '1'],
)->toArray();
opencart_check('category mapper uses the same nested tracking contract',
    ($categoryTracking['options']['tracking'] ?? null) === [
        'shorten_links' => true,
        'add_source' => true,
    ]
    && $categoryTracking['link'] === 'https://shop.example/summer'
    && !array_key_exists('shorten_links', $categoryTracking)
    && !array_key_exists('add_source', $categoryTracking));

opencart_check('idempotency key uses OpenCart catalog resource',
    \VediSMM\OpenCart\Idempotency::forAction('install-abc', 'product', 42, '20260721010000', 'draft') === 'cms:install-abc:product:42:20260721010000:draft');

$buttonDraft = \VediSMM\OpenCart\ContentMapper::fromProduct([], ['vk_message_button' => '1'])->toArray();
$plainDraft = \VediSMM\OpenCart\ContentMapper::fromProduct([], ['vk_message_button' => '0'])->toArray();
opencart_check('VK community button is opt-in, top-level and independent of link tracking',
    ($buttonDraft['vk_message_button'] ?? false) === true && !isset($plainDraft['vk_message_button'])
    && !isset($buttonDraft['options']['tracking']['vk_message_button'])
    && $buttonDraft['options'] === $plainDraft['options']);

opencart_finish();
