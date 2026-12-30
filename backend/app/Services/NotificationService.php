<?php

namespace App\Services;

use App\Models\Rental;
use App\Models\Repair;
use App\Models\Subscription;
use App\Models\User;
use App\Support\AppSettings;
use Illuminate\Support\Carbon;

class NotificationService
{
    /**
     * @return list<array{id: string, type: string, title: string, detail: string, badge: string, tone: string, to: string}>
     */
    public function forUser(User $user): array
    {
        return [
            ...($user->canAccess('subscriptions') ? $this->subscriptions() : []),
            ...($user->canAccess('laptop-rental') ? $this->rentals() : []),
            ...($user->canAccessAny(['repaired-assets', 'complete-repaired']) ? $this->repairs() : []),
        ];
    }

    /**
     * @return list<array{id: string, type: string, title: string, detail: string, badge: string, tone: string, to: string}>
     */
    private function subscriptions(): array
    {
        $windows = AppSettings::get('subscription_reminder_days', [30, 14, 7]);
        $window = is_array($windows) ? (int) ($windows[0] ?? 30) : 30;

        return Subscription::query()
            ->where('status', '!=', 'discontinued')
            ->whereNotNull('next_due_on')
            ->whereDate('next_due_on', '<=', today()->addDays($window)->toDateString())
            ->orderBy('next_due_on')
            ->limit(20)
            ->get()
            ->map(function (Subscription $subscription) {
                $days = $this->daysUntil($subscription->next_due_on);

                return [
                    'id' => 'subscription-'.$subscription->id,
                    'type' => 'subscription',
                    'title' => $subscription->name,
                    'detail' => $days < 0
                        ? 'Langganan terlambat '.$subscription->vendor
                        : 'Langganan jatuh tempo '.$subscription->next_due_on?->toDateString(),
                    'badge' => $this->badge($days),
                    'tone' => $days < 0 || $days <= 7 ? 'error' : 'warning',
                    'to' => '/subscriptions',
                ];
            })
            ->all();
    }

    /**
     * @return list<array{id: string, type: string, title: string, detail: string, badge: string, tone: string, to: string}>
     */
    private function rentals(): array
    {
        return Rental::query()
            ->with('asset:id,code,name')
            ->where('status', 'active')
            ->whereDate('due_on', '<=', today()->addDays(3)->toDateString())
            ->orderBy('due_on')
            ->limit(20)
            ->get()
            ->map(function (Rental $rental) {
                $days = $this->daysUntil($rental->due_on);
                $asset = $rental->asset;

                return [
                    'id' => 'rental-'.$rental->id,
                    'type' => 'rental',
                    'title' => $asset?->name ?: 'Laptop rental',
                    'detail' => trim(($asset?->code ?: 'Rental').' · '.$rental->borrower.($days < 0 ? ' · terlambat dikembalikan' : ' · jatuh tempo')),
                    'badge' => $this->badge($days),
                    'tone' => $days < 0 ? 'error' : 'warning',
                    'to' => '/laptop-rental',
                ];
            })
            ->all();
    }

    /**
     * @return list<array{id: string, type: string, title: string, detail: string, badge: string, tone: string, to: string}>
     */
    private function repairs(): array
    {
        return Repair::query()
            ->with('asset:id,code,name')
            ->where('status', '!=', 'completed')
            ->orderBy('estimated_done_on')
            ->orderByDesc('started_on')
            ->limit(20)
            ->get()
            ->map(function (Repair $repair) {
                $days = $repair->estimated_done_on ? $this->daysUntil($repair->estimated_done_on) : null;
                $asset = $repair->asset;
                $overdue = $days !== null && $days < 0;

                return [
                    'id' => 'repair-'.$repair->id,
                    'type' => 'repair',
                    'title' => $asset?->name ?: 'Perangkat perbaikan',
                    'detail' => trim(($asset?->code ?: 'Servis').' · '.$repair->vendor.($overdue ? ' · perkiraan selesai terlewat' : ' · sedang diperbaiki')),
                    'badge' => $days === null ? 'Servis' : $this->badge($days),
                    'tone' => $overdue || $repair->status === 'unrepairable' ? 'error' : 'warning',
                    'to' => '/repaired-assets',
                ];
            })
            ->all();
    }

    private function daysUntil(?Carbon $date): int
    {
        if (! $date) {
            return 0;
        }

        return (int) today()->diffInDays($date, false);
    }

    private function badge(int $days): string
    {
        if ($days < 0) {
            return '+'.abs($days).' hari';
        }

        if ($days === 0) {
            return 'Hari ini';
        }

        return $days.' hari';
    }
}
