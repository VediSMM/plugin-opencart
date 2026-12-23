<?php

declare(strict_types=1);

namespace VediSMM\OpenCart;

use RuntimeException;

final class SubmissionService
{
    public function __construct(
        private readonly VediSMMGateway $gateway,
        private readonly string $installId,
        /** @var null|callable(): array<string,mixed> */
        private readonly mixed $trackingSettings = null,
    ) {
    }

    /**
     * @param array<string, mixed> $product
     * @param array{account_ids?: list<mixed>, group_ids?: list<mixed>, media_ids?: list<mixed>, shorten_links?: mixed, add_source?: mixed} $selection
     * @param array{has_permission?: bool, csrf_valid?: bool, action?: string} $context
     * @return array<string, mixed>
     */
    public function submitProduct(array $product, array $selection, array $context): array
    {
        $this->assertAuthorized($context);
        $selection = $this->withConfiguredTracking($selection);
        $action = (string) ($context['action'] ?? 'draft');
        $sourceId = (int) ($product['product_id'] ?? 0);
        $version = Normalizer::sourceVersion($product['date_modified'] ?? '', $sourceId ?: '1');
        // Only a draft may acquire a destination without an explicit selection.
        $account = getenv('VEDISMM_VK_ACCOUNT_ID');
        if ($account !== false && $account !== '') {
            $ids = $selection['account_ids'] ?? [];
            if (!preg_match('/^[1-9][0-9]{0,9}$/D', $account) || (string) (int) $account !== $account || (int) $account > 4294967295
                || !empty($selection['group_ids'])
                || ($ids !== [(int) $account] && $ids !== [$account]
                    && ($ids !== [] || ($context['action'] ?? 'draft') !== 'draft'))) {
                throw new RuntimeException('community_token_restricted', 403);
            }
            $selection['account_ids'] = [(int) $account];
        }
        $draft = ContentMapper::fromProduct($product, $selection)->toArray();
        // A settings change can produce a different draft for the same saved product.
        $version .= ':' . substr(hash('sha256', json_encode($draft, JSON_THROW_ON_ERROR)), 0, 16);
        $draftResponse = $this->gateway->createDraft($draft, Idempotency::forAction($this->installId, 'product', $sourceId, $version, 'draft'));
        $postId = (int) ($draftResponse['body']['data']['id'] ?? 0);
        $postVersion = (int) ($draftResponse['body']['data']['version'] ?? 1);
        $auditRequestId = $draftResponse['headers']['Request-Id'] ?? null;
        $result = [
            'post_id' => $postId,
            'status' => $draftResponse['body']['data']['status'] ?? 'draft',
            'audit' => ['request_id' => $auditRequestId],
        ];

        if ($action === 'publish') {
            $publishResponse = $this->gateway->publish($postId, $postVersion, Idempotency::forAction($this->installId, 'product', $sourceId, $version, 'publish'));
            $result['job_id'] = (int) ($publishResponse['body']['data']['id'] ?? 0);
            $result['status'] = $publishResponse['body']['data']['status'] ?? 'queued';
            $result['audit']['request_id'] = $publishResponse['headers']['Request-Id'] ?? $auditRequestId;
        }

        return $result;
    }

    /**
     * @param array<string,mixed> $selection
     * @return array<string,mixed>
     */
    private function withConfiguredTracking(array $selection): array
    {
        if (!is_callable($this->trackingSettings)) {
            return $selection;
        }

        $settings = ($this->trackingSettings)();
        if (!is_array($settings)) {
            return $selection;
        }
        $shortenLinks = Normalizer::checkbox($settings['shorten_links'] ?? false);
        $selection['shorten_links'] = $shortenLinks;
        $selection['vk_message_button'] = Normalizer::checkbox($settings['vk_message_button'] ?? false);
        $selection['add_source'] = $shortenLinks && Normalizer::checkbox($settings['add_source'] ?? false);

        return $selection;
    }

    /**
     * @param array{has_permission?: bool, csrf_valid?: bool} $context
     */
    private function assertAuthorized(array $context): void
    {
        if (($context['has_permission'] ?? false) !== true) {
            throw new RuntimeException('vedismm_permission_denied');
        }
        if (($context['csrf_valid'] ?? false) !== true) {
            throw new RuntimeException('vedismm_invalid_csrf');
        }
    }
}
