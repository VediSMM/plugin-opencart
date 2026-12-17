<?php

declare(strict_types=1);

namespace VediSMM\OpenCart;

final class ContentMapper
{
    /**
     * @param array<string, mixed> $product
     * @param array{account_ids?: list<mixed>, group_ids?: list<mixed>, media_ids?: list<mixed>, shorten_links?: mixed, add_source?: mixed, vk_message_button?: mixed} $selection
     */
    public static function fromProduct(array $product, array $selection): DraftInput
    {
        $title = Normalizer::text($product['name'] ?? 'OpenCart product');
        $description = Normalizer::text(($product['meta_description'] ?? '') ?: ($product['description'] ?? ''));
        $price = trim((string) ($product['price'] ?? ''));
        $price = preg_replace('/^(\d+\.\d{2}\d*?)0+$/', '$1', $price) ?? $price;
        $currency = trim((string) ($product['currency'] ?? ''));
        $quantity = trim((string) ($product['quantity'] ?? ''));
        $shortenLinks = Normalizer::checkbox($selection['shorten_links'] ?? false);
        $details = [];
        if ($description !== '') {
            $details[] = $description;
        }
        if ($price !== '') {
            $details[] = trim($price . ' ' . $currency);
        }
        if ($quantity !== '') {
            $details[] = ($product['stock_label'] ?? 'In stock') . ': ' . $quantity;
        }

        return new DraftInput(
            $title,
            implode("\n\n", $details) ?: $title,
            Normalizer::nullableUrl($product['url'] ?? null),
            Normalizer::ids($selection['account_ids'] ?? []),
            Normalizer::ids($selection['group_ids'] ?? []),
            Normalizer::ids($selection['media_ids'] ?? []),
            [
                'cms' => 'opencart',
                'source_type' => 'product',
                'source_id' => (string) ($product['product_id'] ?? ''),
                'image' => Normalizer::nullableUrl($product['image'] ?? null),
                'source_version' => Normalizer::sourceVersion($product['date_modified'] ?? '', $product['product_id'] ?? '1'),
            ],
            $shortenLinks,
            $shortenLinks && Normalizer::checkbox($selection['add_source'] ?? false),
            Normalizer::checkbox($selection['vk_message_button'] ?? false),
        );
    }

    /**
     * @param array<string, mixed> $category
     * @param array{account_ids?: list<mixed>, group_ids?: list<mixed>, media_ids?: list<mixed>, shorten_links?: mixed, add_source?: mixed, vk_message_button?: mixed} $selection
     */
    public static function fromCategory(array $category, array $selection): DraftInput
    {
        $title = Normalizer::text($category['name'] ?? 'OpenCart category');
        $content = Normalizer::text($category['description'] ?? '') ?: $title;
        $shortenLinks = Normalizer::checkbox($selection['shorten_links'] ?? false);

        return new DraftInput(
            $title,
            $content,
            Normalizer::nullableUrl($category['url'] ?? null),
            Normalizer::ids($selection['account_ids'] ?? []),
            Normalizer::ids($selection['group_ids'] ?? []),
            Normalizer::ids($selection['media_ids'] ?? []),
            [
                'cms' => 'opencart',
                'source_type' => 'category',
                'source_id' => (string) ($category['category_id'] ?? ''),
                'source_version' => Normalizer::sourceVersion($category['date_modified'] ?? '', $category['category_id'] ?? '1'),
            ],
            $shortenLinks,
            $shortenLinks && Normalizer::checkbox($selection['add_source'] ?? false),
            Normalizer::checkbox($selection['vk_message_button'] ?? false),
        );
    }
}
