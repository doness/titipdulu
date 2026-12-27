<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;
use App\Repositories\KycRepository;
use App\Repositories\ListingRepository;
use App\Repositories\OrderRepository;
use App\Repositories\WithdrawalRepository;
use App\Services\UploadService;

/**
 * Menyajikan file dari storage/ (di luar webroot) dengan kontrol akses dan header aman.
 */
final class MediaController
{
    public function listingImage(Request $request): void
    {
        $imageId = (int) ($request->params['id'] ?? 0);
        if ($imageId <= 0) {
            http_response_code(404);
            exit;
        }

        $cacheKey = 'td:cache:listing_img:' . $imageId;
        $image = \App\Core\Cache::getJson($cacheKey);
        if (!is_array($image)) {
            $image = (new ListingRepository())->findImageById($imageId);
            if ($image === null) {
                \App\Core\Cache::setJson($cacheKey, ['missing' => true], 300);
                http_response_code(404);
                exit;
            }
            \App\Core\Cache::setJson($cacheKey, [
                'file_path' => (string) ($image['file_path'] ?? ''),
                'mime_type' => (string) ($image['mime_type'] ?? 'image/jpeg'),
                'listing_status' => (string) ($image['listing_status'] ?? ''),
            ], 86400);
        }

        if (!empty($image['missing']) || ($image['listing_status'] ?? '') === 'deleted') {
            http_response_code(404);
            exit;
        }

        $filePath = (string) $image['file_path'];
        $cleanKey = str_starts_with($filePath, 's3:') ? substr($filePath, 3) : $filePath;

        // Prioritas 1: Redirect ke Cloudinary CDN (bila aktif, sehat, dan gambar sudah terunggah)
        if (str_starts_with($cleanKey, 'listings/')) {
            $cld = new \App\Services\CloudinaryService();
            if ($cld->isPriority() && $cld->isHealthy() && $cld->hasUploaded($cleanKey)) {
                header('Cache-Control: public, max-age=31536000, immutable');
                header('Location: ' . $cld->deliveryUrl($cleanKey), true, 302);
                exit;
            }

            // Prioritas 2: Backup S3/U3 Altare
            $s3 = new \App\Services\S3StorageService();
            if ($s3->isPublicHealthy()) {
                header('Cache-Control: public, max-age=31536000, immutable');
                header('Location: ' . $s3->publicUrl($cleanKey), true, 302);
                exit;
            }
        }

        $this->streamFile($cleanKey, (string) $image['mime_type'], true);
    }

    public function kycImage(Request $request): void
    {
        $user = Session::get('auth_user');
        if (!is_array($user) || empty($user['id'])) {
            http_response_code(403);
            exit;
        }

        $kycId = (int) ($request->params['id'] ?? 0);
        $kind = (string) ($request->params['type'] ?? '');
        if ($kycId <= 0 || !in_array($kind, ['ktp', 'selfie'], true)) {
            http_response_code(404);
            exit;
        }

        $kyc = (new KycRepository())->findById($kycId);
        if ($kyc === null) {
            http_response_code(404);
            exit;
        }

        $isOwner = (int) $kyc['user_id'] === (int) $user['id'];
        $isAdmin = ($user['role'] ?? '') === 'admin' && Session::get('admin_2fa_verified') === true;
        if (!$isOwner && !$isAdmin) {
            http_response_code(403);
            exit;
        }

        $path = $kind === 'ktp' ? (string) $kyc['ktp_image_path'] : (string) ($kyc['selfie_image_path'] ?? '');
        if ($path === '') {
            http_response_code(404);
            exit;
        }

        // Catat audit log setiap kali admin membuka dokumen KTP/Selfie (kepatuhan UU PDP)
        if ($isAdmin && !$isOwner) {
            (new \App\Services\AuditLogService())->record(
                (int) $user['id'],
                'admin',
                'kyc_document_viewed',
                'kyc_verification',
                (string) $kycId,
                $request->ip(),
                $request->userAgent(),
                null,
                ['document_type' => $kind, 'owner_user_id' => (int) $kyc['user_id']]
            );
        }

        $this->streamFile($path, null, false);
    }

    public function orderEvidence(Request $request): void
    {
        $user = Session::get('auth_user');
        if (!is_array($user) || empty($user['id'])) {
            http_response_code(403);
            exit;
        }

        $code = (string) ($request->params['code'] ?? '');
        $idx = (int) ($request->params['idx'] ?? -1);
        $order = (new OrderRepository())->findByCode($code);
        if ($order === null) {
            http_response_code(404);
            exit;
        }

        $uid = (int) $user['id'];
        $isParticipant = (int) $order['buyer_id'] === $uid || (int) $order['seller_id'] === $uid;
        $isAdmin = ($user['role'] ?? '') === 'admin' && Session::get('admin_2fa_verified') === true;
        if (!$isParticipant && !$isAdmin) {
            http_response_code(403);
            exit;
        }

        $paths = is_array($order['delivery_proof_paths'] ?? null) ? $order['delivery_proof_paths'] : [];
        if (!isset($paths[$idx])) {
            http_response_code(404);
            exit;
        }

        $this->streamFile((string) $paths[$idx], null, false);
    }

    public function transferProof(Request $request): void
    {
        $user = Session::get('auth_user');
        if (!is_array($user) || empty($user['id'])) {
            http_response_code(403);
            exit;
        }

        $wdId = (int) ($request->params['id'] ?? 0);
        $wd = (new WithdrawalRepository())->findById($wdId);
        if ($wd === null || empty($wd['transfer_proof_path'])) {
            http_response_code(404);
            exit;
        }

        $isOwner = (int) $wd['user_id'] === (int) $user['id'];
        $isAdmin = ($user['role'] ?? '') === 'admin' && Session::get('admin_2fa_verified') === true;
        if (!$isOwner && !$isAdmin) {
            http_response_code(403);
            exit;
        }

        $this->streamFile((string) $wd['transfer_proof_path'], null, false);
    }

    public function chatImage(Request $request): void
    {
        $user = Session::get('auth_user');
        if (!is_array($user) || empty($user['id'])) {
            http_response_code(403);
            exit;
        }

        $msgId = (int) ($request->params['id'] ?? 0);
        if ($msgId <= 0) {
            http_response_code(404);
            exit;
        }

        $msg = (new \App\Repositories\MessageRepository())->findByIdWithOrder($msgId);
        if ($msg === null || empty($msg['attachment_path'])) {
            http_response_code(404);
            exit;
        }

        $uid = (int) $user['id'];
        $isParticipant = (int) $msg['buyer_id'] === $uid || (int) $msg['seller_id'] === $uid;
        $isAdmin = ($user['role'] ?? '') === 'admin' && Session::get('admin_2fa_verified') === true;
        if (!$isParticipant && !$isAdmin) {
            http_response_code(403);
            exit;
        }

        $this->streamFile((string) $msg['attachment_path'], null, false);
    }

    private function streamFile(string $relativePath, ?string $mimeType, bool $publicCache): void
    {
        $uploads = new UploadService();
        $fullPath = $uploads->absolutePath($relativePath);
        if ($fullPath === null) {
            // Fallback baca dari backup privat terenkripsi S3/U3 bila file lokal tidak tersedia
            $s3 = new \App\Services\S3StorageService();
            $cleanRel = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');
            $encKey = str_ends_with(strtolower($cleanRel), '.enc') ? 'private/' . $cleanRel : 'private/' . $cleanRel . '.enc';
            $cipher = $s3->isEnabled() ? $s3->getObject($encKey) : null;
            if (is_string($cipher) && $cipher !== '') {
                try {
                    $plain = \App\Core\Crypto::decrypt($cipher);
                    $sepPos = strpos($plain, "\0");
                    if ($sepPos !== false) {
                        $decMime = substr($plain, 0, $sepPos);
                        $decBytes = substr($plain, $sepPos + 1);
                        header('Content-Type: ' . $decMime);
                        header('Content-Length: ' . (string) strlen($decBytes));
                        header('X-Content-Type-Options: nosniff');
                        header('Content-Disposition: inline');
                        header('Cache-Control: private, no-store, max-age=0');
                        echo $decBytes;
                        exit;
                    }
                } catch (\Throwable) {
                    // Jatuh ke 404
                }
            }
            http_response_code(404);
            exit;
        }

        if (str_ends_with(strtolower($fullPath), '.enc')) {
            $encoded = file_get_contents($fullPath);
            if ($encoded === false) {
                http_response_code(404);
                exit;
            }
            try {
                $plain = \App\Core\Crypto::decrypt($encoded);
            } catch (\Throwable) {
                http_response_code(500);
                exit;
            }
            $sepPos = strpos($plain, "\0");
            if ($sepPos === false) {
                http_response_code(500);
                exit;
            }
            $mimeType = substr($plain, 0, $sepPos);
            $bytes = substr($plain, $sepPos + 1);

            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . (string) strlen($bytes));
            header('X-Content-Type-Options: nosniff');
            header('Content-Disposition: inline');
            header('Cache-Control: private, no-store, max-age=0');
            echo $bytes;
            exit;
        }

        if ($mimeType === null || $mimeType === '') {
            $mimeType = \App\Services\UploadService::detectMime($fullPath);
        }

        $lowerPath = strtolower($fullPath);
        $isDownloadDoc = str_ends_with($lowerPath, '.txt') || str_ends_with($lowerPath, '.xlsx');
        if (str_ends_with($lowerPath, '.xlsx')) {
            $mimeType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        } elseif (str_ends_with($lowerPath, '.txt')) {
            $mimeType = 'text/plain; charset=UTF-8';
        }

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . (string) filesize($fullPath));
        header('X-Content-Type-Options: nosniff');
        if ($isDownloadDoc) {
            header('Content-Disposition: attachment; filename="' . basename($fullPath) . '"');
        } else {
            header('Content-Disposition: inline');
        }
        if ($publicCache) {
            header('Cache-Control: public, max-age=31536000, immutable');
        } else {
            header('Cache-Control: private, no-store, max-age=0');
        }

        readfile($fullPath);
        exit;
    }
}
