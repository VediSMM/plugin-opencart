<?php

declare(strict_types=1);

namespace Opencart\Admin\Controller\Extension\VediSMM\Module;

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
        ];

        $this->response->setOutput($this->load->view('extension/vedismm/module/vedismm', $data));
    }

    private static function checkbox(mixed $value): bool
    {
        return in_array($value, [true, 1, '1'], true);
    }
}
