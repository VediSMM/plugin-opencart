<?php

declare(strict_types=1);

namespace VediSMM\OpenCart;

final class SubmissionServiceFactory
{
    public function __construct(
        private readonly object $config,
        private readonly string $installId = 'opencart',
    ) {
    }

    /** @param null|callable(array<string,mixed>): array<string,mixed> $transport */
    public function create(mixed $transport = null): SubmissionService
    {
        $baseUrl = trim((string) $this->value('module_vedismm_api_base_url'));
        if ($baseUrl === '') {
            $baseUrl = 'https://vedismm.ru/api/v1';
        }

        return new SubmissionService(
            new VediSMMGateway(
                (string) ($this->value('vedismm_private_token') ?: $this->value('config_vedismm_api_token')),
                $baseUrl,
                $transport,
            ),
            $this->installId,
            fn (): array => [
                'vk_message_button' => $this->value('module_vedismm_vk_message_button'),
                'shorten_links' => $this->value('module_vedismm_shorten_links'),
                'add_source' => $this->value('module_vedismm_add_source'),
            ],
        );
    }

    private function value(string $key): mixed
    {
        return method_exists($this->config, 'get') ? $this->config->get($key) : null;
    }
}
