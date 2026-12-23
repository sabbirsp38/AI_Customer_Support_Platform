<?php

namespace Database\Seeders;

use App\Actions\Organizations\CreateOrganization;
use App\Jobs\IngestSourceJob;
use App\Models\Bot;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Source;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlanSeeder::class);

        $password = Hash::make(config('app.seed_password', 'Password123!'));

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => $password,
                'email_verified_at' => now(),
                'is_super_admin' => true,
            ],
        );

        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@example.com'],
            ['name' => 'Olivia Owner', 'password' => $password, 'email_verified_at' => now()],
        );

        $member = User::query()->updateOrCreate(
            ['email' => 'member@example.com'],
            ['name' => 'Marcus Member', 'password' => $password, 'email_verified_at' => now()],
        );

        $adminMember = User::query()->updateOrCreate(
            ['email' => 'team-admin@example.com'],
            ['name' => 'Amara Admin', 'password' => $password, 'email_verified_at' => now()],
        );

        $agent = User::query()->updateOrCreate(
            ['email' => 'agent@example.com'],
            ['name' => 'Alex Agent', 'password' => $password, 'email_verified_at' => now()],
        );

        $create = app(CreateOrganization::class);

        if (! $admin->organizations()->exists()) {
            $create->handle($admin, 'Platform');
        }

        $acme = $owner->organizations()->where('slug', 'acme')->first() ?? $create->handle($owner, 'Acme Inc', 'acme');
        $acme->update(['plan_key' => 'business']);

        $acme->memberships()->firstOrCreate(['user_id' => $member->id], ['role' => Membership::ROLE_MEMBER]);
        $acme->memberships()->firstOrCreate(['user_id' => $adminMember->id], ['role' => Membership::ROLE_ADMIN]);
        $acme->memberships()->firstOrCreate(['user_id' => $agent->id], ['role' => Membership::ROLE_AGENT]);

        if ($acme->projects()->doesntExist()) {
            foreach ([
                ['Website redesign', 'Refresh the marketing site and pricing page.', 'active'],
                ['Mobile onboarding', 'Improve the first-run experience.', 'active'],
                ['Data export', 'Allow customers to export their data.', 'completed'],
            ] as [$name, $description, $status]) {
                Project::query()->create([
                    'organization_id' => $acme->id,
                    'name' => $name,
                    'description' => $description,
                    'status' => $status,
                    'created_by' => $owner->id,
                ]);
            }
        }

        $bot = Bot::query()->firstOrCreate(
            ['organization_id' => $acme->id, 'name' => 'Acme Support'],
            [
                'public_key' => 'pk_acme_support_demo',
                'settings' => array_merge(Bot::defaultSettings(), [
                    'welcome_message' => 'Hi! I am Acme\'s AI assistant. Ask about shipping, refunds or hours.',
                    'instructions' => 'Be concise and cite the help center.',
                ]),
                'allowed_domains' => ['localhost', '127.0.0.1'],
                'embedding_model' => config('ai.embedding_model'),
                'embedding_dim' => config('ai.embedding_dim'),
                'created_by' => $owner->id,
            ],
        );
        if ($bot->public_key !== 'pk_acme_support_demo') {
            $bot->update(['public_key' => 'pk_acme_support_demo']);
        }

        $faqs = [
            ['Shipping times', 'How long does shipping take?', 'Standard shipping takes 3 to 5 business days. Express shipping arrives in 1 to 2 business days.'],
            ['Refund policy', 'What is the refund policy?', 'You can request a refund within 30 days of delivery if the item is unused and in original packaging.'],
            ['Support hours', 'When is support available?', 'Human support is available Monday to Friday, 9am to 6pm Eastern Time. The AI assistant is available 24/7.'],
            ['Order tracking', 'How do I track my order?', 'Open the shipping confirmation email and click the tracking link. Tracking numbers appear within 24 hours of shipment.'],
            ['International shipping', 'Do you ship internationally?', 'Yes, Acme ships to Canada, the United Kingdom and Australia. International delivery takes 7 to 14 business days.'],
        ];

        foreach ($faqs as [$name, $question, $answer]) {
            $source = Source::query()->firstOrCreate(
                ['bot_id' => $bot->id, 'name' => $name],
                [
                    'organization_id' => $acme->id,
                    'type' => 'faq',
                    'status' => 'queued',
                    'metadata' => ['question' => $question, 'answer' => $answer],
                ],
            );
            if ($source->status !== 'ready') {
                IngestSourceJob::dispatchSync($source->id);
            }
        }

        if (! $member->organizations()->where('owner_id', $member->id)->exists()) {
            $create->handle($member, 'Marcus Studio');
        }
    }
}
