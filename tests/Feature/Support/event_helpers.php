<?php

use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\CommunityRole;
use App\Models\MusicCategory;
use App\Models\User;

// Helper bersama untuk EventTest & EventTaskTest (dimuat lewat require_once).

if (! function_exists('eventCommunity')) {
    /**
     * Buat komunitas dengan seorang owner (Ketua), lalu tambahkan member aktif
     * dengan role tertentu lewat eventMember().
     */
    function eventCommunity(): Community
    {
        $category = MusicCategory::firstOrCreate(['name' => 'String']);
        $owner = User::factory()->create();

        $community = Community::factory()->create([
            'owner_id' => $owner->users_id,
            'category_id' => $category->music_categories_id,
        ]);

        eventMember($community, 'Ketua', $owner);

        return $community;
    }
}

if (! function_exists('eventMember')) {
    function eventMember(Community $community, string $roleName, ?User $user = null): User
    {
        $user ??= User::factory()->create();
        $role = CommunityRole::firstOrCreate(['role_name' => $roleName], ['description' => $roleName]);

        CommunityMember::create([
            'community_id' => $community->communities_id,
            'user_id' => $user->users_id,
            'role_id' => $role->community_roles_id,
            'join_date' => now(),
            'status' => 'Active',
        ]);

        return $user;
    }
}

if (! function_exists('eventPayload')) {
    function eventPayload(array $overrides = []): array
    {
        return [
            'title' => 'Jam Session Akbar',
            'description' => 'Main bareng semua anggota.',
            'location' => 'Studio Utama',
            'start_at' => now()->addDays(3)->toIso8601String(),
            'end_at' => now()->addDays(3)->addHours(2)->toIso8601String(),
            'max_participants' => 10,
            ...$overrides,
        ];
    }
}

