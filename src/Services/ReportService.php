<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Repositories\ListingRepository;
use App\Repositories\ReportRepository;

final class ReportService
{
    private const ALLOWED_REASONS = [
        'akun_curian_atau_hack',
        'item_terlarang_store',
        'indikasi_penipuan',
        'deskripsi_tidak_sesuai',
        'lainnya',
    ];

    private ReportRepository $reports;
    private ListingRepository $listings;

    public function __construct(?ReportRepository $reports = null, ?ListingRepository $listings = null)
    {
        $this->reports = $reports ?? new ReportRepository();
        $this->listings = $listings ?? new ListingRepository();
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function submit(int $listingId, int $reporterId, string $reason, string $details): array
    {
        $listing = $this->listings->findById($listingId);
        if ($listing === null) {
            return ['ok' => false, 'message' => Copy::get('listing.err_not_found')];
        }
        if ((int) $listing['seller_id'] === $reporterId) {
            return ['ok' => false, 'message' => Copy::get('report.err_own_listing')];
        }
        if (!in_array($reason, self::ALLOWED_REASONS, true)) {
            return ['ok' => false, 'message' => Copy::get('report.err_reason')];
        }
        if ($this->reports->hasOpenReport($listingId, $reporterId)) {
            return ['ok' => false, 'message' => Copy::get('report.err_duplicate')];
        }

        $cleanDetails = trim($details);
        $this->reports->create($listingId, $reporterId, $reason, $cleanDetails !== '' ? mb_substr($cleanDetails, 0, 1000) : null);

        return ['ok' => true, 'message' => Copy::get('report.success')];
    }
}
