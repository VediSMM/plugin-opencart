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

// A restricted token must send exactly one connection ID. No silent retargeting.
$scopedDraft = static fn (array $targets) => $service->submitProduct(['id'=>42, 'product_id'=>42, 'uid'=>42, 'title'=>'Title', 'name'=>'Title'], $targets, ['has_permission'=>true, 'csrf_valid'=>true] + ['action'=>'draft']);
putenv('VEDISMM_VK_ACCOUNT_ID=42');
try {
    $scopedDraft([]);
    $scopedDraft([]);
    putenv('VEDISMM_VK_ACCOUNT_ID=43');
    $scopedDraft([]);
    if ($calls[0]['body']['account_ids'] !== [42] || $calls[2]['body']['account_ids'] !== [43]
        || $calls[0]['headers']['Idempotency-Key'] !== $calls[1]['headers']['Idempotency-Key']
        || $calls[0]['headers']['Idempotency-Key'] === $calls[2]['headers']['Idempotency-Key']) {
        throw new LogicException('Invalid community draft or replay key');
    }
    foreach ([['account_ids'=>[42]], ['group_ids'=>[7]], []] as $selection) {
        if (!$selection) {
            putenv('VEDISMM_VK_ACCOUNT_ID=42x');
        }
        try {
            $scopedDraft($selection);
            throw new LogicException('Unsafe community selection accepted');
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== 'community_token_restricted') {
                throw $e;
            }
        }
    }
    if (count($calls) !== 3) {
        throw new LogicException('Invalid selection reached the API');
    }
} finally {
    putenv('VEDISMM_VK_ACCOUNT_ID');
    $calls = [];
}

$result = $service->submitProduct([
    'product_id' => 42,
    'name' => 'Title',
    'description' => '<p>Body</p>',
    'url' => 'https://shop.example/product/42',
    'date_modified' => '2026-07-21 01:00:00',
], [
    'account_ids' => ['101'],
    'group_ids' => [],
    'media_ids' => [],
    'shorten_links' => '1',
    'add_source' => '1',
], [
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
    && $calls[0]['headers']['X-VediSMM-Client'] === 'plugin-opencart'
    && preg_match('/^cms:install-abc:product:42:20260721010000:[0-9a-f]{16}:draft$/', $calls[0]['headers']['Idempotency-Key']) === 1
    && $calls[1]['path'] === '/posts/301/publish'
    && preg_match('/^cms:install-abc:product:42:20260721010000:[0-9a-f]{16}:publish$/', $calls[1]['headers']['Idempotency-Key']) === 1
    && $calls[1]['body'] === ['version' => 1]
    && $result['audit']['request_id'] === 'fixture-publish'
);

opencart_check('gateway receives only nested tracking fields',
    ($calls[0]['body']['options']['tracking'] ?? null) === [
        'shorten_links' => true,
        'add_source' => true,
    ]
    && !array_key_exists('shorten_links', $calls[0]['body'])
    && !array_key_exists('add_source', $calls[0]['body']));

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

$controllerSource = (string) file_get_contents(dirname(__DIR__) . '/upload/extension/vedismm/admin/controller/module/vedismm.php');
$templateSource = (string) file_get_contents(dirname(__DIR__) . '/upload/extension/vedismm/admin/view/template/module/vedismm.twig');
opencart_check('admin model strictly normalizes and clamps tracking settings',
    str_contains($modelSource, "in_array(\$value, [true, 1, '1'], true)")
    && str_contains($modelSource, "'module_vedismm_shorten_links'")
    && str_contains($modelSource, "'module_vedismm_add_source'")
    && str_contains($modelSource, '$shortenLinks &&'));

opencart_check('native settings form exposes accessible dependent tracking checkboxes',
    str_contains($controllerSource, "'shorten_links'")
    && str_contains($controllerSource, "'add_source'")
    && str_contains($templateSource, 'name="module_vedismm_shorten_links"')
    && str_contains($templateSource, 'name="module_vedismm_add_source"')
    && substr_count($templateSource, 'value="1"') >= 2
    && substr_count($templateSource, 'aria-describedby=') >= 2
    && str_contains($templateSource, 'disabled')
    && str_contains($templateSource, 'source.checked = false')
    && str_contains($templateSource, 'source.disabled = !shorten.checked')
    && str_contains($templateSource, 'name="user_token"'));

$configuredCases = [
    ['shorten' => 0, 'source' => 0, 'expected' => ['shorten_links' => false, 'add_source' => false]],
    ['shorten' => 0, 'source' => 1, 'expected' => ['shorten_links' => false, 'add_source' => false]],
    ['shorten' => 1, 'source' => 0, 'expected' => ['shorten_links' => true, 'add_source' => false]],
    ['shorten' => 1, 'source' => 1, 'expected' => ['shorten_links' => true, 'add_source' => true]],
    ['shorten' => 'on', 'source' => 'true', 'expected' => ['shorten_links' => false, 'add_source' => false]],
];
foreach ($configuredCases as $configuredCase) {
    $configuredRequests = [];
    $configuredTransport = static function (array $request) use (&$configuredRequests): array {
        $configuredRequests[] = $request;
        return [
            'headers' => ['Request-Id' => 'configured-draft'],
            'body' => ['data' => ['id' => 901, 'status' => 'draft', 'version' => 1]],
        ];
    };
    $config = new class([
        'config_vedismm_api_token' => 'configured-token',
        'module_vedismm_api_base_url' => 'https://configured.example/api/v1',
        'module_vedismm_shorten_links' => $configuredCase['shorten'],
        'module_vedismm_add_source' => $configuredCase['source'],
    ]) {
        /** @param array<string,mixed> $values */
        public function __construct(private readonly array $values) {}
        public function get(string $key): mixed { return $this->values[$key] ?? null; }
    };
    $configuredService = (new \VediSMM\OpenCart\SubmissionServiceFactory($config, 'install-configured'))
        ->create($configuredTransport);
    $configuredService->submitProduct([
        'product_id' => 77,
        'name' => 'Configured product',
        'url' => 'https://shop.example/product/77',
    ], [
        'account_ids' => ['101'],
        'shorten_links' => false,
        'add_source' => false,
    ], [
        'has_permission' => true,
        'csrf_valid' => true,
        'action' => 'draft',
    ]);
    $configuredBody = $configuredRequests[0]['body'] ?? [];
    opencart_check(
        'saved OpenCart tracking settings reach the gateway: ' . var_export([$configuredCase['shorten'], $configuredCase['source']], true),
        ($configuredBody['options']['tracking'] ?? null) === $configuredCase['expected']
        && ($configuredBody['account_ids'] ?? null) === [101]
        && ($configuredBody['link'] ?? null) === 'https://shop.example/product/77'
        && ($configuredRequests[0]['base_url'] ?? null) === 'https://configured.example/api/v1'
        && ($configuredRequests[0]['headers']['Authorization'] ?? null) === 'Bearer configured-token'
        && !array_key_exists('shorten_links', $configuredBody)
        && !array_key_exists('add_source', $configuredBody),
        $configuredBody,
    );
}

if (!class_exists('Opencart\\System\\Engine\\Controller')) {
    eval(<<<'PHP'
namespace Opencart\System\Engine;
class Controller
{
    public mixed $language;
    public mixed $load;
    public mixed $request;
    public mixed $user;
    public mixed $session;
    public mixed $config;
    public mixed $response;
    public mixed $model_catalog_product;
}
PHP);
}

final class OpenCartTestStream
{
    public mixed $context;
    /** @var array<int,array<string,mixed>> */
    public static array $requests = [];
    private string $response = '';
    private int $position = 0;
    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        self::$requests[] = ['url' => $path, 'options' => stream_context_get_options($this->context)];
        $this->response = '{"data":{"id":909,"status":"draft","version":1}}';
        return true;
    }
    public function stream_read(int $count): string
    {
        $chunk = substr($this->response, $this->position, $count);
        $this->position += strlen($chunk);
        return $chunk;
    }
    public function stream_eof(): bool { return $this->position >= strlen($this->response); }
    /** @return array<string,int> */
    public function stream_stat(): array { return ['size' => strlen($this->response)]; }
}
if (!in_array('vedismmtest', stream_get_wrappers(), true)) {
    stream_wrapper_register('vedismmtest', OpenCartTestStream::class);
}

define('HTTP_CATALOG', 'https://shop.example/');
$controllerFile = dirname(__DIR__) . '/upload/extension/vedismm/admin/controller/module/vedismm.php';
require_once $controllerFile;
$controllerClass = 'Opencart\\Admin\\Controller\\Extension\\VediSMM\\Module\\VediSMM';
$nativeController = new $controllerClass();
$nativeController->language = new class {
    public function get(string $key): string { return $key; }
};
$nativeController->load = new class {
    public function language(string $route): void {}
    public function model(string $route): void {}
};
$nativeController->request = (object) [
    'server' => ['REQUEST_METHOD' => 'POST'],
    'post' => ['product_id' => '77', 'user_token' => 'native-user-token'],
    'get' => [],
];
$permissionUser = new class {
    public bool $allowed = true;
    public function hasPermission(string $action, string $route): bool
    {
        return $this->allowed && $action === 'modify' && $route === 'extension/vedismm/module/vedismm';
    }
};
$nativeController->user = $permissionUser;
$nativeController->session = (object) ['data' => ['user_token' => 'native-user-token']];
$nativeController->config = new class {
    /** @var array<string,mixed> */
    private array $values = [
        'module_vedismm_status' => 1,
        'vedismm_private_token' => 'native-config-token',
        'module_vedismm_api_base_url' => 'vedismmtest://api/v1',
        'module_vedismm_shorten_links' => 1,
        'module_vedismm_add_source' => 1,
        'config_currency' => 'RUB',
        'config_encryption' => 'install-native',
    ];
    public function get(string $key): mixed { return $this->values[$key] ?? null; }
};
$nativeController->model_catalog_product = new class {
    /** @return array<string,mixed> */
    public function getProduct(int $productId): array
    {
        return [
            'product_id' => $productId,
            'name' => 'Native OpenCart product',
            'description' => '<p>Native body</p>',
            'price' => '1200.00',
            'quantity' => 5,
            'date_modified' => '2026-08-13 17:00:00',
        ];
    }
};
$nativeController->response = new class {
    /** @var array<int,string> */
    public array $headers = [];
    public string $output = '';
    public function addHeader(string $header): void { $this->headers[] = $header; }
    public function setOutput(string $output): void { $this->output = $output; }
};

if (method_exists($nativeController, 'submitProduct')) {
    $nativeController->submitProduct();
}
$nativeRequest = OpenCartTestStream::$requests[0] ?? [];
$nativeBody = json_decode((string) ($nativeRequest['options']['http']['content'] ?? ''), true);
$nativeResponse = json_decode($nativeController->response->output, true);
opencart_check('native OpenCart submit route loads product and reaches configured service factory',
    method_exists($nativeController, 'submitProduct')
    && ($nativeRequest['url'] ?? null) === 'vedismmtest://api/v1/posts'
    && str_contains((string) ($nativeRequest['options']['http']['header'] ?? ''), 'Authorization: Bearer native-config-token')
    && ($nativeBody['title'] ?? null) === 'Native OpenCart product'
    && ($nativeBody['link'] ?? null) === 'https://shop.example/index.php?route=product/product&product_id=77'
    && ($nativeBody['options']['tracking'] ?? null) === ['shorten_links' => true, 'add_source' => true]
    && ($nativeResponse['success'] ?? '') === 'text_draft'
    && !str_contains((string) ($nativeRequest['options']['http']['header'] ?? ''), 'install-native')
    && ($nativeResponse['result']['post_id'] ?? null) === 909
    && !array_key_exists('shorten_links', $nativeBody ?? [])
    && !array_key_exists('add_source', $nativeBody ?? []),
    ['request' => $nativeRequest, 'response' => $nativeResponse]);

$permissionUser->allowed = false;
$nativeController->submitProduct();
opencart_check('native OpenCart modify permission blocks outbound submission', count(OpenCartTestStream::$requests) === 1);
$permissionUser->allowed = true;
$nativeController->request->post['user_token'] = 'forged-token';
$nativeController->submitProduct();
opencart_check('native OpenCart user_token blocks forged outbound submission', count(OpenCartTestStream::$requests) === 1);

$templateSource = (string) file_get_contents(dirname(__DIR__) . '/upload/extension/vedismm/admin/view/template/module/vedismm.twig');
opencart_check('settings screen exposes explicit product draft action with native token',
    str_contains($templateSource, 'action="{{ submit_action }}"')
    && str_contains($templateSource, 'name="product_id"')
    && str_contains($templateSource, 'name="user_token"'));

opencart_finish();
