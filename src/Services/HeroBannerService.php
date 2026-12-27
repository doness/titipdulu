<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Repositories\HeroBannerRepository;

final class HeroBannerService
{
    public const CACHE_KEY_ACTIVE = 'td:cache:hero_banners_v1';
    private const CACHE_TTL_ACTIVE = 600; // 10 menit

    private ?HeroBannerRepository $repo;
    private ?AuditLogService $audit;

    public function __construct(?HeroBannerRepository $repo = null, ?AuditLogService $audit = null)
    {
        $this->repo = $repo;
        $this->audit = $audit;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activeBanners(): array
    {
        $cached = Cache::getJson(self::CACHE_KEY_ACTIVE);
        if (is_array($cached)) {
            /** @var list<array<string, mixed>> $cached */
            return $cached;
        }

        try {
            $repo = $this->repo ?? new HeroBannerRepository();
            $this->repo = $repo;
            $banners = $repo->listActiveForHome();
            Cache::setJson(self::CACHE_KEY_ACTIVE, $banners, self::CACHE_TTL_ACTIVE);
            return $banners;
        } catch (\Throwable) {
            return [];
        }
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY_ACTIVE);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allForAdmin(): array
    {
        return $this->repo->listAllForAdmin();
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @return array{ok: bool, error?: string}
     */
    public function save(?int $id, array $post, array $files, int $adminId, string $ip, string $userAgent): array
    {
        $title = trim((string) ($post['title'] ?? ''));
        $subtitle = trim((string) ($post['subtitle'] ?? ''));
        $mode = trim((string) ($post['banner_mode'] ?? 'text_overlay'));
        if (!in_array($mode, ['text_overlay', 'image_only'], true)) {
            $mode = 'text_overlay';
        }
        $bgColor = trim((string) ($post['bg_color'] ?? '#064E3B'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $bgColor)) {
            $bgColor = '#064E3B';
        }

        if (mb_strlen($title) < 2) {
            return ['ok' => false, 'error' => 'Judul banner (atau teks alt untuk mode gambar penuh) wajib diisi.'];
        }

        $ctaPrimaryLabel = trim((string) ($post['cta_primary_label'] ?? ''));
        $ctaPrimaryUrl = $this->sanitizeUrl((string) ($post['cta_primary_url'] ?? ''));
        $ctaSecondaryLabel = trim((string) ($post['cta_secondary_label'] ?? ''));
        $ctaSecondaryUrl = $this->sanitizeUrl((string) ($post['cta_secondary_url'] ?? ''));
        $sortOrder = (int) ($post['sort_order'] ?? 10);
        $isActive = !empty($post['is_active']);
        $isSponsored = !empty($post['is_sponsored']);
        $partnerName = trim((string) ($post['partner_name'] ?? ''));

        $startsAt = $this->parseDateTime((string) ($post['starts_at'] ?? ''));
        $endsAt = $this->parseDateTime((string) ($post['ends_at'] ?? ''));

        $existing = $id !== null ? $this->repo->findById($id) : null;
        $imagePath = $existing['image_path'] ?? null;

        if (!empty($files['image_file']) && (int) ($files['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = $this->storeBannerImage($files['image_file']);
            if (!$up['ok']) {
                return ['ok' => false, 'error' => (string) $up['error']];
            }
            $imagePath = $up['path'];
        }

        if ($mode === 'image_only' && empty($imagePath)) {
            return ['ok' => false, 'error' => 'Mode Banner Gambar Penuh wajib mengunggah gambar banner.'];
        }

        $payload = [
            'title' => mb_substr($title, 0, 160),
            'subtitle' => $subtitle !== '' ? mb_substr($subtitle, 0, 500) : null,
            'banner_mode' => $mode,
            'image_path' => $imagePath,
            'bg_color' => $bgColor,
            'cta_primary_label' => $ctaPrimaryLabel !== '' ? mb_substr($ctaPrimaryLabel, 0, 60) : null,
            'cta_primary_url' => $ctaPrimaryUrl !== '' ? $ctaPrimaryUrl : null,
            'cta_secondary_label' => $ctaSecondaryLabel !== '' ? mb_substr($ctaSecondaryLabel, 0, 60) : null,
            'cta_secondary_url' => $ctaSecondaryUrl !== '' ? $ctaSecondaryUrl : null,
            'sort_order' => $sortOrder,
            'is_active' => $isActive ? 'true' : 'false',
            'is_sponsored' => $isSponsored ? 'true' : 'false',
            'partner_name' => $isSponsored && $partnerName !== '' ? mb_substr($partnerName, 0, 120) : null,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ];

        if ($existing === null) {
            $newId = ($this->repo ??= new HeroBannerRepository())->create($payload);
            ($this->audit ??= new AuditLogService())->record($adminId, 'admin', 'hero_banner_created', 'hero_banner', (string) $newId, $ip, $userAgent, null, ['title' => $title, 'mode' => $mode]);
        } else {
            ($this->repo ??= new HeroBannerRepository())->update((int) $existing['id'], $payload);
            ($this->audit ??= new AuditLogService())->record($adminId, 'admin', 'hero_banner_updated', 'hero_banner', (string) $existing['id'], $ip, $userAgent, ['title' => $existing['title']], ['title' => $title, 'mode' => $mode]);
        }

        self::clearCache();
        return ['ok' => true];
    }

    public function toggle(int $id, int $adminId, string $ip, string $userAgent): void
    {
        $row = ($this->repo ??= new HeroBannerRepository())->findById($id);
        if ($row === null) {
            return;
        }
        $next = empty($row['is_active']);
        ($this->repo ??= new HeroBannerRepository())->setActive($id, $next);
        ($this->audit ??= new AuditLogService())->record($adminId, 'admin', 'hero_banner_toggled', 'hero_banner', (string) $id, $ip, $userAgent, ['is_active' => (bool) $row['is_active']], ['is_active' => $next]);
        self::clearCache();
    }

    private function sanitizeUrl(string $raw): string
    {
        $u = trim($raw);
        if ($u === '') {
            return '';
        }
        if (str_starts_with($u, '/') && !str_starts_with($u, '//')) {
            return mb_substr($u, 0, 255);
        }
        if (preg_match('#^https?://#i', $u)) {
            return mb_substr($u, 0, 255);
        }
        return '';
    }

    private function parseDateTime(string $raw): ?string
    {
        $v = trim($raw);
        if ($v === '') {
            return null;
        }
        try {
            $dt = new \DateTimeImmutable($v, new \DateTimeZone('Asia/Jakarta'));
            return $dt->format('c');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $file
     * @return array{ok: bool, path?: string, error?: string}
     */
    private function storeBannerImage(array $file): array
    {
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Gagal mengunggah gambar banner.'];
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp) || $size <= 0 || $size > 3_145_728) {
            return ['ok' => false, 'error' => 'Ukuran gambar banner maksimal 3 MB.'];
        }

        $mime = UploadService::detectMime($tmp, (string) ($file['name'] ?? ''));
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extMap[$mime])) {
            return ['ok' => false, 'error' => 'Format gambar banner harus JPG, PNG, atau WebP.'];
        }

        $dir = BASE_PATH . '/public/assets/banners';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => 'Folder public/assets/banners tidak bisa dibuat.'];
        }

        $filename = 'banner-' . bin2hex(random_bytes(8)) . '.' . $extMap[$mime];
        $dest = $dir . '/' . $filename;
        if (!move_uploaded_file($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan file gambar banner ke server.'];
        }
        @chmod($dest, 0644);

        // Multi-CDN: Prioritas Cloudinary + Backup otomatis S3/U3 Altare (DB tetap path relatif)
        $objectKey = 'banners/' . $filename;
        $cld = new CloudinaryService();
        if ($cld->isEnabled()) {
            $cld->uploadFile($dest, $objectKey);
        }
        $s3 = new S3StorageService();
        if ($s3->isEnabled()) {
            $s3->putFile($dest, $objectKey, $mime);
        }

        return ['ok' => true, 'path' => '/assets/banners/' . $filename];
    }
}
