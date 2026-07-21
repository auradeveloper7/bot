<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use Illuminate\Validation\ValidationException;

/**
 * Allow-listed safe notification payload (V1).
 */
final class NotificationPayload
{
    /** @var list<string> */
    private const ROOT_KEYS = [
        'title',
        'message',
        'category',
        'action_url',
        'store_id',
        'reference_type',
        'reference_id',
        'audience',
    ];

    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly NotificationCategory $category,
        public readonly ?string $actionUrl = null,
        public readonly ?int $storeId = null,
        public readonly ?string $referenceType = null,
        public readonly ?int $referenceId = null,
        public readonly ?string $audience = null,
    ) {
        $this->assertSafe();
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabaseArray(): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'category' => $this->category->value,
            'action_url' => $this->actionUrl,
            'store_id' => $this->storeId,
            'reference_type' => $this->referenceType,
            'reference_id' => $this->referenceId,
            'audience' => $this->audience,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromDatabaseArray(array $data): self
    {
        foreach (array_keys($data) as $key) {
            if (! in_array($key, self::ROOT_KEYS, true)) {
                throw ValidationException::withMessages([
                    'notification' => 'Notification payload contains disallowed keys.',
                ]);
            }
        }

        $category = NotificationCategory::tryFrom((string) ($data['category'] ?? ''));
        if ($category === null) {
            throw ValidationException::withMessages([
                'notification' => 'Invalid notification category.',
            ]);
        }

        return new self(
            title: (string) ($data['title'] ?? ''),
            message: (string) ($data['message'] ?? ''),
            category: $category,
            actionUrl: isset($data['action_url']) && is_string($data['action_url']) ? $data['action_url'] : null,
            storeId: isset($data['store_id']) && is_numeric($data['store_id']) ? (int) $data['store_id'] : null,
            referenceType: isset($data['reference_type']) && is_string($data['reference_type']) ? $data['reference_type'] : null,
            referenceId: isset($data['reference_id']) && is_numeric($data['reference_id']) ? (int) $data['reference_id'] : null,
            audience: isset($data['audience']) && is_string($data['audience']) ? $data['audience'] : null,
        );
    }

    private function assertSafe(): void
    {
        $title = trim($this->title);
        $message = trim($this->message);
        if ($title === '' || mb_strlen($title) > 160) {
            throw ValidationException::withMessages([
                'title' => 'Notification title is required (max 160).',
            ]);
        }
        if ($message === '' || mb_strlen($message) > 1000) {
            throw ValidationException::withMessages([
                'message' => 'Notification message is required (max 1000).',
            ]);
        }

        if ($this->actionUrl !== null) {
            $url = trim($this->actionUrl);
            if ($url === '' || mb_strlen($url) > 500 || ! str_starts_with($url, '/')) {
                throw ValidationException::withMessages([
                    'action_url' => 'action_url must be a relative path starting with /.',
                ]);
            }
            if (preg_match('/[\s\\\\]/', $url) === 1) {
                throw ValidationException::withMessages([
                    'action_url' => 'action_url is invalid.',
                ]);
            }
        }

        if ($this->referenceType !== null) {
            $type = trim($this->referenceType);
            if ($type === '' || mb_strlen($type) > 64 || ! preg_match('/^[a-z_]+$/', $type)) {
                throw ValidationException::withMessages([
                    'reference_type' => 'reference_type is invalid.',
                ]);
            }
        }
    }
}
