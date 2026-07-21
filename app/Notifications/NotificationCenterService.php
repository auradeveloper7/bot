<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * Read/unread operations for the authenticated user's own notifications only.
 */
final class NotificationCenterService
{
    /**
     * @return Collection<int, DatabaseNotification>
     */
    public function listForUser(User $actor, int $limit = 50, ?int $storeId = null): Collection
    {
        $query = $actor->notifications();
        if ($storeId !== null) {
            $query->where('data->store_id', $storeId);
        }

        return $query
            ->limit(max(1, min(100, $limit)))
            ->get();
    }

    public function unreadCount(User $actor, ?int $storeId = null): int
    {
        $query = $actor->unreadNotifications();
        if ($storeId !== null) {
            $query->where('data->store_id', $storeId);
        }

        return (int) $query->count();
    }

    public function markRead(User $actor, string $notificationId, ?int $storeId = null): DatabaseNotification
    {
        $notification = $actor->notifications()->whereKey($notificationId)->first();
        if ($notification === null) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($storeId !== null && ! $this->notificationBelongsToStore($notification, $storeId)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return $notification->refresh();
    }

    public function markAllRead(User $actor, ?int $storeId = null): int
    {
        $query = $actor->unreadNotifications();
        if ($storeId !== null) {
            $query->where('data->store_id', $storeId);
        }

        $unread = $query->get();
        foreach ($unread as $notification) {
            $notification->markAsRead();
        }

        return $unread->count();
    }

    private function notificationBelongsToStore(DatabaseNotification $notification, int $storeId): bool
    {
        $data = is_array($notification->data) ? $notification->data : [];

        return isset($data['store_id']) && (int) $data['store_id'] === $storeId;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(DatabaseNotification $notification): array
    {
        $data = is_array($notification->data) ? $notification->data : [];
        $payload = NotificationPayload::fromDatabaseArray([
            'title' => (string) ($data['title'] ?? 'Notification'),
            'message' => (string) ($data['message'] ?? ''),
            'category' => (string) ($data['category'] ?? 'system'),
            'action_url' => $data['action_url'] ?? null,
            'store_id' => $data['store_id'] ?? null,
            'reference_type' => $data['reference_type'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'audience' => $data['audience'] ?? null,
        ]);

        return array_merge($payload->toDatabaseArray(), [
            'id' => $notification->id,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ]);
    }
}
