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

        $sessionToken = (string) ($this->session->data['user_token'] ?? '');
        if (($this->request->server['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$this->user->hasPermission('modify', 'extension/vedismm/module/vedismm')
                || $sessionToken === '' || !hash_equals($sessionToken, (string) ($this->request->post['user_token'] ?? ''))) {
                $this->json(['error' => $this->language->get('error_permission')]);
                return;
            }
            $url = rtrim(trim((string) ($this->request->post['module_vedismm_api_base_url'] ?? '')), '/');
            $current = rtrim((string) ($this->config->get('module_vedismm_api_base_url') ?: 'https://vedismm.ru/api/v1'), '/');
            if (!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https'
                || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_QUERY) !== null
                || parse_url($url, PHP_URL_FRAGMENT) !== null
                || ($url !== $current && trim((string) ($this->request->post['module_vedismm_api_token'] ?? '')) === '')) {
                $this->json(['error' => $this->language->get('error_url')]);
                return;
            }
            $this->model_extension_vedismm_module_vedismm->saveSettings($this->request->post);
            $this->session->data['success'] = $this->language->get('text_success');
            $this->json(['redirect' => $this->url->link('extension/vedismm/module/vedismm', 'user_token=' . $sessionToken, true)]);
            return;
        }

        $shortenLinks = self::checkbox($this->config->get('module_vedismm_shorten_links'));

        $data = [
            'header' => $this->load->controller('common/header'),
            'column_left' => $this->load->controller('common/column_left'),
            'footer' => $this->load->controller('common/footer'),
            'success' => $this->session->data['success'] ?? '',
            'action' => $this->url->link('extension/vedismm/module/vedismm', 'user_token=' . $this->session->data['user_token']),
            'cancel' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module'),
            'api_base_url' => $this->config->get('module_vedismm_api_base_url') ?: 'https://vedismm.ru/api/v1',
            'status' => (bool) $this->config->get('module_vedismm_status'),
            'token_present' => (bool) ($this->config->get('vedismm_private_token') ?: $this->config->get('config_vedismm_api_token')),
            'vk_message_button' => self::checkbox($this->config->get('module_vedismm_vk_message_button')),
            'shorten_links' => $shortenLinks,
            'add_source' => $shortenLinks && self::checkbox($this->config->get('module_vedismm_add_source')),
            'user_token' => $this->session->data['user_token'] ?? '',
            'submit_action' => $this->url->link('extension/vedismm/module/vedismm.submitProduct', 'user_token=' . ($this->session->data['user_token'] ?? '')),
        ];

        unset($this->session->data['success']);
        $this->response->setOutput($this->load->view('extension/vedismm/module/vedismm', $data));
    }

    public function submitProduct(): void
    {
        $this->load->language('extension/vedismm/module/vedismm');
        if (($this->request->server['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->json(['error' => $this->language->get('error_permission')]);
            return;
        }

        $sessionToken = (string) ($this->session->data['user_token'] ?? '');
        $submittedToken = (string) ($this->request->post['user_token'] ?? '');
        if ($sessionToken === '' || $submittedToken === '' || !hash_equals($sessionToken, $submittedToken)) {
            $this->json(['error' => $this->language->get('error_permission')]);
            return;
        }
        if (!$this->user->hasPermission('modify', 'extension/vedismm/module/vedismm')) {
            $this->json(['error' => $this->language->get('error_permission')]);
            return;
        }

        if (!$this->config->get('module_vedismm_status')
            || !($this->config->get('vedismm_private_token') ?: $this->config->get('config_vedismm_api_token'))) {
            $this->json(['error' => $this->language->get('error_setup')]);
            return;
        }

        $productId = filter_var($this->request->post['product_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($productId === false) {
            $this->json(['error' => $this->language->get('error_product')]);
            return;
        }

        $this->load->model('catalog/product');
        $product = $this->model_catalog_product->getProduct((int) $productId);
        if (!is_array($product) || $product === []) {
            $this->json(['error' => $this->language->get('error_product')]);
            return;
        }

        $catalogUrl = rtrim((string) ($this->config->get('config_url') ?: HTTP_CATALOG), '/') . '/';
        $product['url'] = $catalogUrl . 'index.php?route=product/product&product_id=' . (int) $productId;
        $product['stock_label'] = $this->language->get('text_stock');
        $product['currency'] = (string) ($this->config->get('config_currency') ?: '');

        try {
            $factory = new SubmissionServiceFactory(
                $this->config,
                substr(hash('sha256', $catalogUrl), 0, 24),
            );
            $result = $factory->create()->submitProduct(
                $product,
                ['account_ids' => [], 'group_ids' => [], 'media_ids' => []],
                ['has_permission' => true, 'csrf_valid' => true, 'action' => 'draft'],
            );
            if (($result['post_id'] ?? 0) <= 0 || ($result['status'] ?? '') !== 'draft') {
                $this->json(['error' => $this->language->get('error_submit')]);
                return;
            }
            $this->json(['success' => $this->language->get('text_draft'), 'result' => $result]);
        } catch (Throwable $exception) {
            $message = match ($exception->getCode()) {
                401, 403 => 'error_token',
                422 => 'error_product',
                default => 'error_submit',
            };
            $this->json(['error' => $this->language->get($message)]);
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
