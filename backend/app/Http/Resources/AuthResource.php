<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->profile;

        return [
            'id' => $this->id,
            'email' => $this->email,
            'role' => $profile?->role,
            'profile' => $profile ? [
                'id' => $profile->id,
                'business_id' => $profile->business_id,
                'branch_id' => $profile->branch_id,
                'full_name' => $profile->full_name,
                'role' => $profile->role,
                'phone' => $profile->phone,
                'avatar_url' => $profile->avatar_url,
                'active' => $profile->active,
                'pay_type' => $profile->pay_type,
                'pay_percentage' => $profile->pay_percentage,
                'base_salary' => $profile->base_salary,
                'disable_agenda' => $profile->disable_agenda,
                'is_recruiter' => (bool) ($profile->is_recruiter ?? false),
                'recruiter_commission_type' => $profile->recruiter_commission_type ?? null,
                'recruiter_commission_value' => $profile->recruiter_commission_value !== null ? (float) $profile->recruiter_commission_value : null,
                'recruiter_commission_basis' => $profile->recruiter_commission_basis ?? null,
            ] : null,
        ];
    }
}
