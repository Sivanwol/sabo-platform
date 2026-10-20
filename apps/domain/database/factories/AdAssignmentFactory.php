<?php

namespace Database\Factories;

use App\Models\AdAssignment;
use App\Models\ApplicantLead;
use App\Models\PublishedAd;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdAssignment>
 */
class AdAssignmentFactory extends Factory
{
    protected $model = AdAssignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'published_ad_id' => PublishedAd::factory(),
            'applicant_lead_id' => ApplicantLead::factory(),
            'courier_user_id' => User::factory()->withCourierProfile(),
            'status' => 'won',
        ];
    }
}
