<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Subscriber;
use App\Models\WebhookSource;
use App\Models\AlertRule;
use App\Models\Notification;

class OrganizationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Organization::factory()
            ->count(2)
            ->create()
            ->each(function ($org) {

                $projects = Project::factory()
                    ->count(2)
                    ->create([
                        'organization_id' => $org->id,
                    ]);

                foreach ($projects as $project) {
                    // --------------------
                    // Subscribers
                    // --------------------
                    $subscribers = Subscriber::factory()
                        ->count(5)
                        ->create([
                            'project_id' => $project->id,
                        ]);

                    // --------------------
                    // Webhook Sources
                    // --------------------
                    WebhookSource::factory()
                        ->count(2)
                        ->create([
                            'project_id' => $project->id,
                        ]);

                    // --------------------
                    // Alert Rules
                    // --------------------
                    $alertRules = AlertRule::factory()
                        ->count(3)
                        ->create([
                            'project_id' => $project->id,
                        ]);

                    // --------------------
                    // Notifications (linked data)
                    // --------------------
                    foreach ($alertRules as $rule) {
                        Notification::factory()
                            ->count(3)
                            ->create([
                                'project_id' => $project->id,
                                'alert_rule_id' => $rule->id,
                                'subscriber_id' => $subscribers->random()->id,
                            ]);
                    }
                }
            });
    }
}
