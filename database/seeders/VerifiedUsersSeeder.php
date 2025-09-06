<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class VerifiedUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $maleNames = [
            'Aarav Sharma', 'Rohan Koirala', 'Prakash Adhikari', 'Kiran Thapa',
            'Dipesh Shrestha', 'Sandeep Poudel', 'Manish Gurung', 'Sunil KC',
            'Ramesh Bista', 'Bikash Dahal'
        ];

        $femaleNames = [
            'Anita Shrestha', 'Sita Poudel', 'Nisha Koirala', 'Rita Adhikari',
            'Kavita Sharma', 'Mina Thapa', 'Pooja Gurung', 'Sanjana Bista',
            'Bimala KC', 'Anjana Dahal'
        ];

        $faker = \Faker\Factory::create();

        // Insert Male Users
        foreach ($maleNames as $name) {
            $username = strtolower(str_replace(' ', '', $name));
            User::create([
                'fullname' => $name,
                'username' => $username,
                'email' => $username . '@example.com',
                'password' => Hash::make('password'),
                'gender' => 'male',
                'age' => rand(20, 35),
                'verification_photo' => null,
                'profile' => null,
                'coverphoto' => null,
                'purpose' => 'friendship',
                'job' => $faker->jobTitle,
                'interests' => implode(',', $faker->words(3)),
                'education' => $faker->randomElement(['BCA', 'BBA', 'BIT', 'MBA']),
                'about' => $faker->sentence(8),
                'is_verified' => true,
                'is_admin' => false,
                'is_suspended' => false,
                'is_premium' => false,
                'premium_plan' => null,
                'premium_expiry' => null,
            ]);
        }

        // Insert Female Users
        foreach ($femaleNames as $name) {
            $username = strtolower(str_replace(' ', '', $name));
            User::create([
                'fullname' => $name,
                'username' => $username,
                'email' => $username . '@example.com',
                'password' => Hash::make('password'),
                'gender' => 'female',
                'age' => rand(20, 35),
                'verification_photo' => null,
                'profile' => null,
                'coverphoto' => null,
                'purpose' => 'relationship',
                'job' => $faker->jobTitle,
                'interests' => implode(',', $faker->words(3)),
                'education' => $faker->randomElement(['BCA', 'BBA', 'BIT', 'MBA']),
                'about' => $faker->sentence(8),
                'is_verified' => true,
                'is_admin' => false,
                'is_suspended' => false,
                'is_premium' => false,
                'premium_plan' => null,
                'premium_expiry' => null,
            ]);
        }
    }
}
