<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NotificationTemplate;

class NotificationTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Death template
        NotificationTemplate::firstOrCreate(
            ['name' => 'Default Death Template', 'type' => 'death', 'template_for' => 'death_template'],
            [
                'subject' => 'Condolences - {name}',
                'email_body' => "We are deeply saddened to announce the passing of {name}.\n\n{message}\n\nOur prayers are with the family during this time of grief.",
                'push_body' => 'Death Announcement: {name}',
                'sms_body' => 'Death Announcement: {name}. {message}',
                'placeholders' => ['name', 'message', 'date'],
                'is_default' => true,
                'is_active' => true,
            ]
        );

        // Other template for birthday, promotion, transfer, convention
        NotificationTemplate::firstOrCreate(
            ['name' => 'Default General Template', 'type' => 'general', 'template_for' => 'other_template'],
            [
                'subject' => '{title}',
                'email_body' => "{message}",
                'push_body' => '{title}: {message}',
                'sms_body' => '{title}: {message}',
                'placeholders' => ['title', 'message'],
                'is_default' => true,
                'is_active' => true,
            ]
        );

        NotificationTemplate::firstOrCreate(
            ['name' => 'Birthday Template', 'type' => 'birthday', 'template_for' => 'other_template'],
            [
                'subject' => 'Happy Birthday {name}!',
                'email_body' => "Happy Birthday {name}!\n\n{message}\n\nWishing you many more years of blessing.",
                'push_body' => 'Happy Birthday {name}!',
                'sms_body' => 'Happy Birthday {name}!',
                'placeholders' => ['name', 'message'],
                'is_default' => false,
                'is_active' => true,
            ]
        );

        NotificationTemplate::firstOrCreate(
            ['name' => 'Promotion Template', 'type' => 'promotion', 'template_for' => 'other_template'],
            [
                'subject' => 'Congratulations on your Promotion, {name}!',
                'email_body' => "Congratulations {name}!\n\n{message}\n\nWe celebrate this well-deserved promotion with you.",
                'push_body' => 'Congratulations {name} on your promotion!',
                'sms_body' => 'Congratulations {name} on your promotion!',
                'placeholders' => ['name', 'message'],
                'is_default' => false,
                'is_active' => true,
            ]
        );

        NotificationTemplate::firstOrCreate(
            ['name' => 'Transfer Template', 'type' => 'transfer', 'template_for' => 'other_template'],
            [
                'subject' => 'Transfer Announcement',
                'email_body' => "Transfer Notice:\n\n{message}",
                'push_body' => 'Transfer: {message}',
                'sms_body' => 'Transfer: {message}',
                'placeholders' => ['message', 'name'],
                'is_default' => false,
                'is_active' => true,
            ]
        );

        NotificationTemplate::firstOrCreate(
            ['name' => 'Convention Template', 'type' => 'convention', 'template_for' => 'other_template'],
            [
                'subject' => 'Convention Announcement',
                'email_body' => "Convention Notice:\n\n{message}",
                'push_body' => 'Convention: {title}',
                'sms_body' => 'Convention: {title}',
                'placeholders' => ['title', 'message'],
                'is_default' => false,
                'is_active' => true,
            ]
        );
    }
}
