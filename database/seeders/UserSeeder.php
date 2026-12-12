<?php

namespace Database\Seeders;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo accounts (local testing only):
 *   admin@salla.jo     / Salla@2026   (admin dashboard)
 *   customer@salla.jo  / Salla@2026   (customer with orders)
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Salla Admin',
            'email' => 'admin@salla.jo',
            'password' => 'Salla@2026',
            'role' => 'admin',
            'phone' => '0790000000',
            'city' => 'Amman',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Lina Haddad',
            'email' => 'customer@salla.jo',
            'password' => 'Salla@2026',
            'phone' => '0791234567',
            'city' => 'Amman',
            'address' => 'Abdoun, Prince Hashem St, Bldg 14',
            'email_verified_at' => now(),
        ]);

        $customers = [
            ['Omar Khalil', 'Amman'], ['Sara Mansour', 'Amman'], ['Yazan Abu Ghosh', 'Irbid'],
            ['Dana Nasser', 'Amman'], ['Hala Qasem', 'Zarqa'], ['Kareem Odeh', 'Amman'],
            ['Rania Saleh', 'Aqaba'], ['Tareq Hijazi', 'Salt'], ['Noor Barakat', 'Amman'],
            ['Ahmad Jaber', 'Madaba'], ['Leen Azzam', 'Amman'], ['Faris Shami', 'Irbid'],
        ];

        foreach ($customers as $i => [$name, $city]) {
            User::create([
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)) . '@example.com',
                'password' => 'Salla@2026',
                'phone' => '07' . (9 - $i % 3) . sprintf('%07d', 1234567 + $i * 4111),
                'city' => $city,
                'created_at' => now()->subDays(100 - $i * 6),
                'email_verified_at' => now(),
            ]);
        }

        // Newsletter sign-ups from the footer (some are customers, most are guests).
        $emails = ['lina.h@example.com', 'omar.khalil@example.com', 'r.saleh@example.com', 'dana.nasser@example.com',
            'hello.maya@example.com', 'k.odeh@example.com', 'noor.b@example.com', 'events@zainco.example.com',
            'hr@amman-tech.example.com', 'yara.s@example.com', 'fadi.m@example.com', 'leen.azzam@example.com'];
        foreach ($emails as $i => $email) {
            NewsletterSubscriber::create([
                'email' => $email,
                'locale' => $i % 3 === 0 ? 'en' : 'ar',
                'created_at' => now()->subDays(60 - $i * 5),
            ]);
        }

        // The demo customer's occasions calendar (one is coming soon, to show the reminder).
        $customer = User::where('email', 'customer@salla.jo')->first();
        $soon = today()->addDays(5);
        foreach ([
            ['person_name' => 'Mama', 'relation' => 'mum', 'type' => 'birthday', 'month' => $soon->month, 'day' => $soon->day, 'note' => 'Loves white tulips and Arabic coffee'],
            ['person_name' => 'Omar & Sara', 'relation' => 'brother', 'type' => 'anniversary', 'month' => today()->addMonths(2)->month, 'day' => 14, 'note' => null],
            ['person_name' => 'Yara', 'relation' => 'best friend', 'type' => 'graduation', 'month' => 6, 'day' => 20, 'note' => 'Engineering, UJ'],
        ] as $occasion) {
            $customer->occasions()->create($occasion + ['remind_days' => 7]);
        }
    }
}
