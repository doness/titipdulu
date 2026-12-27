<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Core\Session;
use App\Repositories\KycRepository;

final class KycService
{
    private KycRepository $kyc;
    private UploadService $uploads;
    private AuditLogService $audit;

    public function __construct(
        ?KycRepository $kyc = null,
        ?UploadService $uploads = null,
        ?AuditLogService $audit = null
    ) {
        $this->kyc = $kyc ?? new KycRepository();
        $this->uploads = $uploads ?? new UploadService();
        $this->audit = $audit ?? new AuditLogService();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function latestForUser(int $userId): ?array
    {
        return $this->kyc->latestForUser($userId);
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @return array{ok: bool, errors: array<string, string>}
     */
    public function submit(int $userId, string $role, array $post, array $files, string $ip, string $userAgent): array
    {
        $latest = $this->kyc->latestForUser($userId);
        if ($latest !== null && in_array($latest['status'] ?? '', ['pending', 'approved'], true)) {
            return ['ok' => false, 'errors' => ['form' => Copy::get('kyc.err_already_submitted')]];
        }

        $fullName = trim((string) ($post['full_name'] ?? ''));
        $nik = preg_replace('/\D+/', '', (string) ($post['nik'] ?? '')) ?? '';
        $bankCode = strtoupper(trim((string) ($post['bank_code'] ?? '')));
        $resolvedBank = $bankCode !== '' ? \App\Core\PayoutProviders::resolveProviderName('bank', $bankCode) : null;
        $bankName = $resolvedBank ?? trim((string) ($post['bank_name'] ?? ''));
        $bankAccountNumber = preg_replace('/\D+/', '', (string) ($post['bank_account_number'] ?? '')) ?? '';
        $bankAccountName = trim((string) ($post['bank_account_name'] ?? ''));

        $errors = [];
        if (mb_strlen($fullName) < 3 || mb_strlen($fullName) > 150) {
            $errors['full_name'] = Copy::get('kyc.err_full_name');
        }
        if (strlen($nik) !== 16) {
            $errors['nik'] = Copy::get('kyc.err_nik');
        }
        if (mb_strlen($bankName) < 2 || mb_strlen($bankName) > 80) {
            $errors['bank_name'] = Copy::get('kyc.err_bank_name');
        }
        if (strlen($bankAccountNumber) < 6 || strlen($bankAccountNumber) > 30) {
            $errors['bank_account_number'] = Copy::get('kyc.err_bank_number');
        }
        if (mb_strlen($bankAccountName) < 3 || mb_strlen($bankAccountName) > 120) {
            $errors['bank_account_name'] = Copy::get('kyc.err_bank_holder');
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $ktpRes = $this->uploads->storeKycDocument($files['ktp_image'] ?? [], 'kyc');
        if (!$ktpRes['ok']) {
            return ['ok' => false, 'errors' => ['ktp_image' => (string) $ktpRes['error']]];
        }

        $requireSelfie = (new SettingService())->bool('kyc_require_selfie', true);
        $selfieFile = $files['selfie_image'] ?? [];
        $selfieUploaded = is_array($selfieFile) && (int) ($selfieFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $selfiePath = null;

        if ($requireSelfie || $selfieUploaded) {
            $selfieRes = $this->uploads->storeKycDocument($selfieFile, 'kyc');
            if (!$selfieRes['ok']) {
                $this->uploads->delete((string) $ktpRes['path']);
                return ['ok' => false, 'errors' => ['selfie_image' => (string) $selfieRes['error']]];
            }
            $selfiePath = (string) $selfieRes['path'];
        }

        // NIK di-hash dengan SHA-256 sehingga tidak tersimpan mentah di database
        $nikHash = hash('sha256', $nik);

        try {
            $kycId = $this->kyc->createAndUpdateUser(
                $userId,
                $fullName,
                $nikHash,
                (string) $ktpRes['path'],
                $selfiePath,
                $bankName,
                $bankAccountNumber,
                $bankAccountName
            );

            // Sinkronkan ke multi-rekening user_payout_accounts jika user belum punya rekening tersimpan
            $payoutRepo = new \App\Repositories\PayoutAccountRepository();
            if ($payoutRepo->listByUser($userId) === []) {
                $pCode = $bankCode !== '' ? $bankCode : (preg_replace('/[^A-Z0-9]+/', '_', strtoupper($bankName)) ?: 'BANK');
                $payoutRepo->create($userId, 'bank', $pCode, $bankName, $bankAccountNumber, $bankAccountName, true);
            }
        } catch (\Throwable $e) {
            $this->uploads->delete((string) $ktpRes['path']);
            if ($selfiePath !== null) {
                $this->uploads->delete($selfiePath);
            }
            throw $e;
        }

        // Perbarui status sesi user
        $authUser = Session::get('auth_user');
        if (is_array($authUser)) {
            $authUser['kyc_status'] = 'pending';
            if (($authUser['role'] ?? '') === 'buyer') {
                $authUser['role'] = 'seller';
            }
            Session::set('auth_user', $authUser);
        }

        $this->audit->record(
            $userId,
            $role,
            'kyc_submitted',
            'kyc_verification',
            (string) $kycId,
            $ip,
            $userAgent,
            null,
            ['status' => 'pending', 'bank_name' => $bankName]
        );

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Admin menyetujui atau menolak pengajuan KYC penjual.
     *
     * @return array{ok: bool, error?: string}
     */
    public function review(int $kycId, int $adminId, string $decision, string $note, string $ip, string $userAgent): array
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return ['ok' => false, 'error' => Copy::get('errors.server_error')];
        }

        $pdo = \App\Core\Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM kyc_verifications WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $kycId]);
            $kyc = $stmt->fetch();
            if (!is_array($kyc) || ($kyc['status'] ?? '') !== 'pending') {
                $pdo->rollBack();
                return ['ok' => false, 'error' => Copy::get('admin.err_kyc_not_pending')];
            }

            $updKyc = $pdo->prepare('
                UPDATE kyc_verifications
                SET status = :status, reviewed_by = :admin_id, review_note = :note, reviewed_at = NOW(), updated_at = NOW()
                WHERE id = :id
            ');
            $updKyc->execute([
                'id' => $kycId,
                'status' => $decision,
                'admin_id' => $adminId,
                'note' => trim($note) !== '' ? mb_substr(trim($note), 0, 500) : null,
            ]);

            $userKycStatus = $decision === 'approved' ? 'verified' : 'rejected';
            $updUser = $pdo->prepare('UPDATE users SET kyc_status = :ks, updated_at = NOW() WHERE id = :uid');
            $updUser->execute(['ks' => $userKycStatus, 'uid' => (int) $kyc['user_id']]);

            $pdo->commit();

            $this->audit->record(
                $adminId,
                'admin',
                'kyc_' . $decision,
                'kyc_verification',
                (string) $kycId,
                $ip,
                $userAgent,
                ['status' => 'pending'],
                ['status' => $decision, 'user_id' => (int) $kyc['user_id']]
            );

            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
