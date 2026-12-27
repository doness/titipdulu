<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Core\Database;
use App\Core\Formatter;
use App\Repositories\GameRepository;
use App\Repositories\ListingRepository;

final class ListingService
{
    private ListingRepository $listings;
    private GameRepository $games;
    private AttributeSchemaService $schemaService;
    private SettingService $settings;
    private UploadService $uploads;

    public function __construct(
        ?ListingRepository $listings = null,
        ?GameRepository $games = null,
        ?AttributeSchemaService $schemaService = null,
        ?SettingService $settings = null,
        ?UploadService $uploads = null
    ) {
        $this->listings = $listings ?? new ListingRepository();
        $this->games = $games ?? new GameRepository();
        $this->schemaService = $schemaService ?? new AttributeSchemaService();
        $this->settings = $settings ?? new SettingService();
        $this->uploads = $uploads ?? new UploadService();
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function browse(array $query): array
    {
        $gameSlug = trim((string) ($query['game'] ?? ''));
        $selectedGame = $gameSlug !== '' ? $this->games->findBySlug($gameSlug) : null;

        $attrFilters = [];
        if ($selectedGame !== null && is_array($query['attr'] ?? null)) {
            $filterable = $this->schemaService->filterableFields($selectedGame['attribute_schema'] ?? []);
            $allowedMap = [];
            foreach ($filterable as $f) {
                $allowedMap[(string) $f['name']] = (string) ($f['type'] ?? 'text');
            }
            foreach ($query['attr'] as $k => $v) {
                $val = is_scalar($v) ? trim((string) $v) : '';
                if ($val !== '' && isset($allowedMap[$k])) {
                    $attrFilters[$k] = [
                        'value' => $val,
                        'mode' => $allowedMap[$k] === 'text' ? 'like' : 'exact',
                    ];
                }
            }
        }

        $filters = [
            'game_slug' => $selectedGame['slug'] ?? '',
            'type' => trim((string) ($query['type'] ?? '')),
            'min_price' => (int) preg_replace('/\D+/', '', (string) ($query['min_price'] ?? '')),
            'max_price' => (int) preg_replace('/\D+/', '', (string) ($query['max_price'] ?? '')),
            'city' => trim((string) ($query['city'] ?? '')),
            'q' => trim((string) ($query['q'] ?? '')),
            'sort' => trim((string) ($query['sort'] ?? 'newest')),
            'attributes' => $attrFilters,
        ];

        $page = max(1, (int) ($query['page'] ?? 1));
        $result = $this->listings->search($filters, $page, 12);
        $result['selected_game'] = $selectedGame;
        $result['filters'] = $filters;

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id, bool $incrementViews = true): ?array
    {
        $listing = $this->listings->findById($id);
        if ($listing === null) {
            return null;
        }
        if ($incrementViews && ($listing['status'] ?? '') === 'active') {
            // Buffer view_count di Valkey agar halaman listing tidak melakukan write DB per view
            \App\Core\StatBuffer::recordListingView($id);
        }
        $listing['formatted_attributes'] = $this->schemaService->formatForDisplay(
            $listing['game_attribute_schema'] ?? [],
            $listing['attributes'] ?? [],
            (string) ($listing['type'] ?? 'item')
        );
        return $listing;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function sellerListings(int $sellerId): array
    {
        return $this->listings->findBySeller($sellerId);
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @return array{ok: bool, id?: int, errors: array<string, string>}
     */
    public function create(int $sellerId, array $post, array $files): array
    {
        $validation = $this->validateListingInput($post, true);
        if (!$validation['ok']) {
            return ['ok' => false, 'errors' => $validation['errors']];
        }

        $uploadedImages = $this->processListingImages($files, 4);
        if (!$uploadedImages['ok']) {
            return ['ok' => false, 'errors' => ['images' => $uploadedImages['error']]];
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $listingId = $this->listings->create([
                'seller_id' => $sellerId,
                'game_id' => $validation['game']['id'],
                'type' => $validation['data']['type'],
                'title' => $validation['data']['title'],
                'description' => $validation['data']['description'],
                'price' => $validation['data']['price'],
                'delivery_method' => $validation['data']['delivery_method'],
                'attributes' => $validation['data']['attributes'],
                'city' => $validation['data']['city'],
                'server_name' => $validation['data']['server_name'],
                'stock' => $validation['data']['stock'],
                'unit_label' => $validation['data']['unit_label'],
                'min_order_qty' => $validation['data']['min_order_qty'],
                'ownership_declared' => true,
                'status' => 'active',
            ]);

            foreach ($uploadedImages['items'] as $idx => $img) {
                $this->listings->addImage($listingId, $img['path'], $img['mime'], $img['size'], $idx);
            }

            $pdo->commit();
            return ['ok' => true, 'id' => $listingId, 'errors' => []];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($uploadedImages['items'] as $img) {
                $this->uploads->delete($img['path']);
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @return array{ok: bool, errors: array<string, string>}
     */
    public function update(int $listingId, int $sellerId, array $post, array $files): array
    {
        $existing = $this->listings->findById($listingId);
        if ($existing === null || (int) $existing['seller_id'] !== $sellerId) {
            return ['ok' => false, 'errors' => ['form' => Copy::get('listing.err_not_found')]];
        }
        if (($existing['status'] ?? '') === 'sold') {
            return ['ok' => false, 'errors' => ['form' => Copy::get('listing.err_already_sold')]];
        }

        $post['game_id'] = (string) $existing['game_id'];
        $validation = $this->validateListingInput($post, false);
        if (!$validation['ok']) {
            return ['ok' => false, 'errors' => $validation['errors']];
        }

        $existingCount = count($existing['images'] ?? []);
        $maxNew = max(0, 4 - $existingCount);
        $uploadedImages = $this->processListingImages($files, $maxNew);
        if (!$uploadedImages['ok']) {
            return ['ok' => false, 'errors' => ['images' => $uploadedImages['error']]];
        }

        $status = in_array($post['status'] ?? '', ['active', 'paused'], true)
            ? (string) $post['status']
            : (string) $existing['status'];

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $this->listings->update($listingId, $sellerId, [
                'type' => $validation['data']['type'],
                'title' => $validation['data']['title'],
                'description' => $validation['data']['description'],
                'price' => $validation['data']['price'],
                'delivery_method' => $validation['data']['delivery_method'],
                'attributes' => $validation['data']['attributes'],
                'city' => $validation['data']['city'],
                'server_name' => $validation['data']['server_name'],
                'stock' => $validation['data']['stock'],
                'unit_label' => $validation['data']['unit_label'],
                'min_order_qty' => $validation['data']['min_order_qty'],
                'status' => $status,
            ]);

            foreach ($uploadedImages['items'] as $idx => $img) {
                $this->listings->addImage($listingId, $img['path'], $img['mime'], $img['size'], $existingCount + $idx);
            }

            $pdo->commit();
            return ['ok' => true, 'errors' => []];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($uploadedImages['items'] as $img) {
                $this->uploads->delete($img['path']);
            }
            throw $e;
        }
    }

    public function delete(int $listingId, int $sellerId): void
    {
        $this->listings->softDelete($listingId, $sellerId);
    }

    /**
     * @param array<string, mixed> $post
     * @return array{ok: bool, errors: array<string, string>, game?: array<string, mixed>, data?: array<string, mixed>}
     */
    private function validateListingInput(array $post, bool $requireOwnershipCheck): array
    {
        $errors = [];

        $gameId = (int) ($post['game_id'] ?? 0);
        $game = $gameId > 0 ? $this->games->findById($gameId) : null;
        if ($game === null) {
            $errors['game_id'] = Copy::get('listing.err_game_required');
        }

        $type = trim((string) ($post['type'] ?? ''));
        if (!in_array($type, ['item', 'akun', 'koin'], true)) {
            $errors['type'] = Copy::get('listing.err_type_required');
        }

        $title = trim((string) ($post['title'] ?? ''));
        if (mb_strlen($title) < 6 || mb_strlen($title) > 180) {
            $errors['title'] = Copy::get('listing.err_title');
        }

        $description = trim((string) ($post['description'] ?? ''));
        if (mb_strlen($description) < 15 || mb_strlen($description) > 3000) {
            $errors['description'] = Copy::get('listing.err_description');
        }

        $rawPrice = preg_replace('/\D+/', '', (string) ($post['price'] ?? '')) ?? '';
        $price = $rawPrice !== '' ? (int) $rawPrice : 0;
        $minOrder = $this->settings->int('min_order_amount', 15000);
        $maxOrder = $this->settings->int('max_order_amount', 25000000);

        $deliveryMethod = trim((string) ($post['delivery_method'] ?? ''));
        $isDigitalCat = $game !== null && UploadService::isDigitalCategory(
            (string) ($game['slug'] ?? ''),
            (string) ($game['genre'] ?? '')
        );
        if ($isDigitalCat) {
            $type = 'akun';
            $deliveryMethod = 'account_credentials';
        }

        $serverName = $isDigitalCat ? '' : trim(mb_substr((string) ($post['server_name'] ?? ''), 0, 120));
        $allowMultiStock = ($type !== 'akun') || $isDigitalCat;
        if (!$allowMultiStock) {
            $stock = 1;
            $unitLabel = 'Akun';
            $minOrderQty = 1;
        } else {
            $rawStock = preg_replace('/\D+/', '', (string) ($post['stock'] ?? '1')) ?? '1';
            $stock = max(1, min(999_999_999, (int) ($rawStock !== '' ? $rawStock : 1)));
            $unitLabel = trim(mb_substr((string) ($post['unit_label'] ?? ''), 0, 40));
            if ($unitLabel === '') {
                $unitLabel = $isDigitalCat ? 'Akun' : ($type === 'koin' ? '1K Koin' : 'pcs');
            }
            $rawMinQty = preg_replace('/\D+/', '', (string) ($post['min_order_qty'] ?? '1')) ?? '1';
            $minOrderQty = max(1, min($stock, (int) ($rawMinQty !== '' ? $rawMinQty : 1)));
        }

        if (!$allowMultiStock) {
            if ($price < $minOrder || $price > $maxOrder) {
                $errors['price'] = Copy::get('listing.err_price_range', [
                    'min' => Formatter::rupiah($minOrder),
                    'max' => Formatter::rupiah($maxOrder),
                ]);
            }
        } else {
            // Untuk Item, Koin, dan Akun Digital/SaaS multi-stok, harga satuan boleh mulai Rp 500 asalkan total stok bisa mencapai batas minimal transaksi
            if ($price < 500 || $price > $maxOrder) {
                $errors['price'] = 'Harga satuan harus antara Rp 500 sampai ' . Formatter::rupiah($maxOrder) . '.';
            } elseif (($price * $stock) < $minOrder) {
                $errors['stock'] = 'Total nilai stok (Harga Satuan x Stok) minimal ' . Formatter::rupiah($minOrder) . '.';
            }
        }
        if ($requireOwnershipCheck && empty($post['ownership_declared'])) {
            $errors['ownership_declared'] = Copy::get('listing.err_ownership');
        }

        $attributes = [];
        $city = trim((string) ($post['city'] ?? ''));

        if ($game !== null) {
            $rawAttrs = is_array($post['attributes'] ?? null) ? $post['attributes'] : [];
            $schemaCheck = $this->schemaService->validate($game, $type, $deliveryMethod, $rawAttrs);
            if (!$schemaCheck['ok']) {
                $errors = array_merge($errors, $schemaCheck['errors']);
            }
            $attributes = $schemaCheck['attributes'];
            if ($schemaCheck['city'] !== null) {
                $city = $schemaCheck['city'];
            }

            if (!empty($game['attribute_schema']['disallowed_notice']) && $requireOwnershipCheck && empty($post['confirm_non_store'])) {
                $errors['confirm_non_store'] = Copy::get('listing.err_non_store');
            }
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        [$cleanTitle] = ChatService::censorContacts($title);
        [$cleanDesc] = ChatService::censorContacts($description);
        [$cleanServer] = ChatService::censorContacts($serverName);

        return [
            'ok' => true,
            'errors' => [],
            'game' => $game,
            'data' => [
                'type' => $type,
                'title' => $cleanTitle,
                'description' => $cleanDesc,
                'price' => $price,
                'delivery_method' => $deliveryMethod,
                'attributes' => $attributes,
                'city' => $city !== '' ? $city : null,
                'server_name' => $cleanServer !== '' ? $cleanServer : null,
                'stock' => $stock,
                'unit_label' => $unitLabel,
                'min_order_qty' => $minOrderQty,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $files
     * @return array{ok: bool, error?: string, items: list<array{path: string, mime: string, size: int}>}
     */
    private function processListingImages(array $files, int $maxFiles): array
    {
        if (empty($files['images']) || !is_array($files['images']['name'] ?? null)) {
            return ['ok' => true, 'items' => []];
        }

        $names = $files['images']['name'];
        $stored = [];

        foreach ($names as $i => $name) {
            $err = (int) ($files['images']['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_NO_FILE || $name === '') {
                continue;
            }
            if (count($stored) >= $maxFiles) {
                break;
            }

            $single = [
                'name' => $name,
                'type' => $files['images']['type'][$i] ?? '',
                'tmp_name' => $files['images']['tmp_name'][$i] ?? '',
                'error' => $err,
                'size' => $files['images']['size'][$i] ?? 0,
            ];

            $res = $this->uploads->storeImage($single, 'listings');
            if (!$res['ok']) {
                foreach ($stored as $s) {
                    $this->uploads->delete($s['path']);
                }
                return ['ok' => false, 'error' => (string) $res['error'], 'items' => []];
            }

            $stored[] = [
                'path' => (string) $res['path'],
                'mime' => (string) $res['mime'],
                'size' => (int) $res['size'],
            ];
        }

        return ['ok' => true, 'items' => $stored];
    }
}
