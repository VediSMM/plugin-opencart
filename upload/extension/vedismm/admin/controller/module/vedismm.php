<?php

declare(strict_types=1);

namespace Opencart\Admin\Controller\Extension\VediSMM\Module;

use Throwable;
use VediSMM\OpenCart\SubmissionServiceFactory;

require_once dirname(__DIR__, 3) . '/system/library/vedismm/bootstrap.php';

final class VediSMM extends \Opencart\System\Engine\Controller
{
    public function index(): void
    {
        $this->load->language('extension/vedismm/module/vedismm');
        $this->document->setTitle($this->language->get('heading_title'));
        $this->load->model('extension/vedismm/module/vedismm');

        if (($this->request->server['REQUEST_METHOD'] ?? 'GET') === 'POST' && $this->user->hasPermission('modify', 'extension/vedismm/module/vedismm')) {
            $this->model_extension_vedismm_module_vedismm->saveSettings($this->request->post);
            $this->session->data['success'] = $this->language->get('text_success');
            $this->response->redirect($this->url->link('extension/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module'));
            return;
        }

        $shortenLinks = self::checkbox($this->config->get('module_vedismm_shorten_links'));

        $data = [
            'action' => $this->url->link('extension/vedismm/module/vedismm', 'user_token=' . $this->session->data['user_token']),
            'cancel' => $this->url->link('extension/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module'),
            'api_base_url' => $this->config->get('module_vedismm_api_base_url') ?: 'https://vedismm.ru/api/v1',
            'status' => (bool) $this->config->get('module_vedismm_status'),
            'token_present' => (bool) $this->config->get('config_vedismm_api_token'),
            'shorten_links' => $shortenLinks,
            'add_source' => $shortenLinks && self::checkbox($this->config->get('module_vedismm_add_source')),
            'user_token' => $this->session->data['user_token'] ?? '',
            'submit_action' => $this->url->link('extension/vedismm/module/vedismm.submitProduct', 'user_token=' . ($this->session->data['user_token'] ?? '')),
        ];

        $this->response->setOutput($this->load->view('extension/vedismm/module/vedismm', $data));
    }

    public function submitProduct(): void
    {
        if (($this->request->server['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->json(['error' => 'vedismm_method_not_allowed']);
            return;
        }

        $sessionToken = (string) ($this->session->data['user_token'] ?? '');
        $submittedToken = (string) ($this->request->post['user_token'] ?? '');
        if ($sessionToken === '' || $submittedToken === '' || !hash_equals($sessionToken, $submittedToken)) {
            $this->json(['error' => 'vedismm_invalid_user_token']);
            return;
        }
        if (!$this->user->hasPermission('modify', 'extension/vedismm/module/vedismm')) {
            $this->json(['error' => 'vedismm_permission_denied']);
            return;
        }

        $productId = filter_var($this->request->post['product_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($productId === false) {
            $this->json(['error' => 'vedismm_invalid_product']);
            return;
        }

        $this->load->model('catalog/product');
        $product = $this->model_catalog_product->getProduct((int) $productId);
        if (!is_array($product) || $product === []) {
            $this->json(['error' => 'vedismm_product_not_found']);
            return;
        }

        $catalogUrl = rtrim((string) ($this->config->get('config_url') ?: ''), '/') . '/';
        $product['url'] = $catalogUrl . 'index.php?route=product/product&product_id=' . (int) $productId;
        $product['currency'] = (string) ($this->config->get('config_currency') ?: '');

        try {
            $factory = new SubmissionServiceFactory(
                $this->config,
                (string) ($this->config->get('config_encryption') ?: 'opencart'),
            );
            $result = $factory->create()->submitProduct(
                $product,
                ['account_ids' => [], 'group_ids' => [], 'media_ids' => []],
                ['has_permission' => true, 'csrf_valid' => true, 'action' => 'draft'],
            );
            $this->json(['success' => true, 'result' => $result]);
        } catch (Throwable $exception) {
            $this->json(['error' => $exception->getMessage()]);
        }
    }

    /** @param array<string,mixed> $data */
    private function json(array $data): void
    {
        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private static function checkbox(mixed $value): bool
    {
        return in_array($value, [true, 1, '1'], true);
    }
}
