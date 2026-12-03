<?php

namespace App\Services;

use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Collection;

class ContactMessageService
{
    /**
     * @param array<string, mixed> $validated
     */
    public function storeMessage(array $validated, ?string $ipAddress = null): ContactMessage
    {
        return ContactMessage::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'favorite_distro' => $validated['favorite_distro'],
            'message' => $validated['message'],
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * @return Collection<int, ContactMessage>
     */
    public function getLatestMessages(int $limit = 10): Collection
    {
        return ContactMessage::query()
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function findSubmittedMessage(?int $id): ?ContactMessage
    {
        if ($id === null) {
            return null;
        }

        return ContactMessage::query()->find($id);
    }
}
