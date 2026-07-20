<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$calls = [];
$transport = static function (array $request) use (&$calls): array {
    $calls[] = $request;
    if ($request['path'] === '/posts') {
        return [
            'headers' => ['Request-Id' => 'fixture-draft', 'ETag' => '"v1"'],
            'body' => ['data' => ['id' => 301, 'status' => 'draft', 'version' => 1]],
        ];
    }
    if ($request['path'] === '/posts/301/publish') {
        return [
            'headers' => ['Request-Id' => 'fixture-publish'],
            'body' => ['data' => ['id' => 401, 'status' => 'queued']],
        ];
    }

    throw new RuntimeException('unexpected path ' . $request['path']);
};

$service = new \VediSMM\OpenCart\SubmissionService(
    new \VediSMM\OpenCart\VediSMMGateway('secret-token', 'https://vedismm.ru/api/v1', $transport),
    'install-abc'
);

$result = $service->submitProduct([
    'product_id' => 42,
    'name' => 'Title',
    'description' => '<p>Body</p>',
    'url' => 'https://shop.example/product/42',
    'date_modified' => '2026-07-21 01:00:00',
], ['account_ids' => ['101'], 'group_ids' => [], 'media_ids' => []], [
    'has_permission' => true,
    'csrf_valid' => true,
    'action' => 'publish',
]);

opencart_check('submission creates draft and versioned publish request',
    $result['post_id'] === 301
    && $result['job_id'] === 401
    && $calls[0]['method'] === 'POST'
    && $calls[0]['path'] === '/posts'
    && $calls[0]['headers']['Authorization'] === 'Bearer secret-token'
    && $calls[0]['headers']['Idempotency-Key'] === 'cms:install-abc:product:42:20260721010000:draft'
    && $calls[1]['path'] === '/posts/301/publish'
    && $calls[1]['headers']['Idempotency-Key'] === 'cms:install-abc:product:42:20260721010000:publish'
    && $calls[1]['body'] === ['version' => 1]
    && $result['audit']['request_id'] === 'fixture-publish'
);

foreach ([
    ['has_permission' => false, 'csrf_valid' => true, 'code' => 'vedismm_permission_denied'],
    ['has_permission' => true, 'csrf_valid' => false, 'code' => 'vedismm_invalid_csrf'],
] as $case) {
    try {
        $service->submitProduct(['product_id' => 42, 'name' => 'Title'], [], ['action' => 'draft'] + $case);
        opencart_check($case['code'], false);
    } catch (RuntimeException $exception) {
        opencart_check($case['code'], $exception->getMessage() === $case['code']);
    }
}

$modelFile = dirname(__DIR__) . '/upload/extension/vedismm/admin/model/module/vedismm.php';
$modelSource = is_file($modelFile) ? (string) file_get_contents($modelFile) : '';
opencart_check('admin model keeps API token out of exported extension settings',
    str_contains($modelSource, 'saveApiToken')
    && str_contains($modelSource, 'config_vedismm_api_token')
    && str_contains($modelSource, 'redactTokenForExport')
);

opencart_finish();
