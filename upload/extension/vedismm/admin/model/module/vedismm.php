<?php

declare(strict_types=1);

namespace Opencart\Admin\Model\Extension\VediSMM\Module;

final class VediSMM extends \Opencart\System\Engine\Model
{
    /**
     * @param array<string, mixed> $data
     */
    public function saveSettings(array $data): void
    {
        $this->load->model('setting/setting');
        $shortenLinks = self::checkbox($data['module_vedismm_shorten_links'] ?? false);
        $settings = [
            'module_vedismm_vk_message_button' => (int) self::checkbox($data['module_vedismm_vk_message_button'] ?? false),
            'module_vedismm_status' => (int) ($data['module_vedismm_status'] ?? 0),
            'module_vedismm_api_base_url' => trim((string) ($data['module_vedismm_api_base_url'] ?? 'https://vedismm.ru/api/v1')),
            'module_vedismm_shorten_links' => (int) $shortenLinks,
            'module_vedismm_add_source' => (int) ($shortenLinks && self::checkbox($data['module_vedismm_add_source'] ?? false)),
        ];
        $this->model_setting_setting->editSetting('module_vedismm', $settings);

        $token = trim((string) ($data['module_vedismm_api_token'] ?? ''));
        if ($token !== '') {
            $this->saveApiToken($token);
        }
    }

    public function saveApiToken(string $token): void
    {
        $this->load->model('setting/setting');
        $this->model_setting_setting->editSetting('vedismm_private', ['vedismm_private_token' => $token]);
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public function redactTokenForExport(array $settings): array
    {
        unset($settings['vedismm_private_token'], $settings['config_vedismm_api_token'], $settings['module_vedismm_api_token']);

        return $settings;
    }

    private static function checkbox(mixed $value): bool
    {
        return in_array($value, [true, 1, '1'], true);
    }
}
