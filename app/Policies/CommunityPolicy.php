<?php

namespace App\Policies;

use App\Models\Community;
use App\Models\User;

class CommunityPolicy
{
    /**
     * Owner komunitas selalu boleh mengelola.
     */
    public function manage(User $user, Community $community): bool
    {
        if ($community->owner_id === $user->users_id) {
            return true;
        }

        return $this->hasManagingRole($user, $community);
    }

    /**
     * Boleh mereview submission (practice/challenge) di komunitas ini.
     * Berbeda dengan manage(): Staff juga diberi wewenang moderasi/review
     * (lihat menu "Challenge Review" & "Member Verification" di CLAUDE.md),
     * meski tidak boleh membuat Main Quest/Daily Mission/Challenge baru.
     */
    public function review(User $user, Community $community): bool
    {
        if ($this->manage($user, $community)) {
            return true;
        }

        return $community->members()
            ->where('user_id', $user->users_id)
            ->where('status', 'Active')
            ->whereHas('role', function ($query) {
                $query->where('role_name', 'Staff');
            })
            ->exists();
    }

    /**
     * Boleh melihat & ikut kegiatan komunitas (mis. Event): owner atau
     * member berstatus Active di komunitas ini, apa pun role-nya.
     */
    public function participate(User $user, Community $community): bool
    {
        if ($community->owner_id === $user->users_id) {
            return true;
        }

        return $community->members()
            ->where('user_id', $user->users_id)
            ->where('status', 'Active')
            ->exists();
    }

    /**
     * Cek apakah user adalah Ketua / Wakil Ketua komunitas terkait.
     */
    protected function hasManagingRole(User $user, Community $community): bool
    {
        return $community->members()
            ->where('user_id', $user->users_id)
            ->where('status', 'Active')
            ->whereHas('role', function ($query) {
                $query->whereIn('role_name', ['Ketua', 'Wakil Ketua']);
            })
            ->exists();
    }

        public function manageEvent(User $user, Community $community): bool
    {
        return $this->hasCommunityRole($user, $community, ['Ketua', 'Wakil Ketua']);
    }

    public function reviewEventTask(User $user, Community $community): bool
    {
        return $this->hasCommunityRole($user, $community, ['Ketua', 'Wakil Ketua', 'Staff']);
    }

    private function hasCommunityRole(User $user, Community $community, array $roles): bool
    {
        // Pemilik komunitas diperlakukan sebagai Ketua.
        if ((int) $community->owner_id === (int) $user->users_id) {
            return in_array('Ketua', $roles, true);
        }
    
        return \App\Models\CommunityMember::where('community_id', $community->communities_id)
            ->where('user_id', $user->users_id)
            ->where('status', 'Active')
            ->whereHas('role', fn ($q) => $q->whereIn('role_name', $roles))
            ->exists();
    }

}
