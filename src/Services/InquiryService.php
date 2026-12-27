<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;
use App\Repositories\InquiryRepository;
use App\Repositories\ListingRepository;

final class InquiryService
{
    private InquiryRepository $inquiries;
    private ListingRepository $listings;
    private RateLimitService $rateLimit;

    public function __construct(
        ?InquiryRepository $inquiries = null,
        ?ListingRepository $listings = null,
        ?RateLimitService $rateLimit = null
    ) {
        $this->inquiries = $inquiries ?? new InquiryRepository();
        $this->listings = $listings ?? new ListingRepository();
        $this->rateLimit = $rateLimit ?? new RateLimitService();
    }

    /**
     * @return array{ok: bool, was_censored?: bool, error?: string}
     */
    public function send(int $listingId, int $buyerId, int $senderId, string $rawBody, string $ip): array
    {
        $limit = $this->rateLimit->check('inquiry_chat', $ip . '|' . $senderId, 20, 60, 120);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => Copy::get('chat.err_rate_limited')];
        }

        $listing = $this->listings->findById($listingId);
        if ($listing === null) {
            return ['ok' => false, 'error' => Copy::get('errors.not_found_title')];
        }

        $sellerId = (int) $listing['seller_id'];
        if ($buyerId === $sellerId) {
            return ['ok' => false, 'error' => 'Kamu tidak bisa mengirim chat tanya ke listing milikmu sendiri.'];
        }
        if ($senderId !== $buyerId && $senderId !== $sellerId) {
            return ['ok' => false, 'error' => Copy::get('chat.err_forbidden')];
        }

        $body = trim($rawBody);
        if ($body === '' || mb_strlen($body) > 1000) {
            return ['ok' => false, 'error' => 'Tulis pesan antara 1 sampai 1.000 karakter.'];
        }

        [$censored, $wasCensored] = ChatService::censorContacts($body);
        $this->inquiries->create($listingId, $buyerId, $sellerId, $senderId, $body, $censored, $wasCensored);

        // Kirim notifikasi ke penerima pesan
        $recipientId = $senderId === $buyerId ? $sellerId : $buyerId;
        $linkUrl = $senderId === $buyerId
            ? '/listing/' . $listingId . '/chat?pembeli=' . $buyerId
            : '/listing/' . $listingId . '/chat';
        (new NotificationService())->notify(
            $recipientId,
            'Tanya Listing: ' . mb_substr((string) $listing['title'], 0, 60),
            mb_substr($censored, 0, 140),
            $linkUrl,
            false,
            'chat'
        );

        return ['ok' => true, 'was_censored' => $wasCensored];
    }

    public function purgeExpired(?int $days = null): int
    {
        $retentionDays = $days ?? (new SettingService())->int('chat_retention_days', 14);
        return $this->inquiries->purgeOlderThanDays(max(1, $retentionDays));
    }
}
