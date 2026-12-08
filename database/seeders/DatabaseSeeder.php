<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Catalog\MenuItem;
use App\Models\Settings\ReceiptSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Everything seeded belongs to the default business (null before the business migration).
        $businessId = Business::defaultId();
        $scope      = $businessId ? ['business_id' => $businessId] : [];

        // ── Menu (same items/prices as the original dump) ───────────────────
        $menu = [
            ['Eruption',            229, 184, 'eruption.png'],
            ['Red Hot Chili Roll',  189, 152, 'redhotchili.png'],
            ['Crabby Cluck Roll',   189, 152, 'crabbycluck.png'],
            ['Cheesy Cluck Roll',   179, 144, 'cheesycluck.png'],
            ['Cheesy Shrimp Bomb',  174, 140, 'cheesyshrimp.png'],
            ['Crazy Crab',          164, 132, 'crazycrab.png'],
            ['Tori Floss Maki',     154, 124, 'torifloss.png'],
            ['Ebi Tempura Roll',    154, 124, 'ebitemp.png'],
            ['Mango Craze',         154, 124, 'mangocraze.png'],
            ['California Maki',     144, 116, 'calimaki.png'],
        ];

        foreach ($menu as [$name, $price, $discounted, $image]) {
            MenuItem::updateOrCreate(['name' => $name] + $scope, [
                'price'            => $price,
                'discounted_price' => $discounted,
                'category'         => 'sushi',
                'image'            => 'assets/images/' . $image,
            ]);
        }

        // ── Pick & Pair combo platters ──────────────────────────────────────
        $pairs = [
            ['Crabby Cluck Roll x Cheesy Cluck Roll', 195, 'crabby_x_cheesy_cluck.png'],
            ['Tori Floss Maki x Crazy Crab',          170, 'tori_x_crazy.png'],
            ['Crazy Crab x Mango Craze',              170, 'crazy_x_mango.png'],
            ['Tori Floss Maki x Mango Craze',         165, 'tori_x_mango.png'],
            ['California Maki x Crazy Crab',          165, 'cali_x_crazy.png'],
            ['Tori Floss Maki x California Maki',     160, 'tori_x_cali.png'],
            ['California Maki x Mango Craze',         160, 'cali_x_mango.png'],
        ];
        foreach ($pairs as [$name, $price, $image]) {
            MenuItem::updateOrCreate(['name' => $name] + $scope, [
                'price'            => $price,
                'discounted_price' => null,
                'category'         => 'pick-pair',
                'image'            => 'assets/images/pickpair/' . $image,
            ]);
        }

        // ── Receipt / appearance settings (single shared row, id = 1) ───────
        if (!ReceiptSetting::find(1)) {
            $settings = new ReceiptSetting(['store_name' => 'Twist & Roll']);
            $settings->id = 1;
            $settings->save();
        }

        // ── First admin account ─────────────────────────────────────────────
        if (!User::where('username', 'admin')->exists()) {
            $password = env('SEED_ADMIN_PASSWORD') ?: Str::password(14);

            $admin = User::create([
                'full_name'   => 'Admin',
                'branch_name' => 'Main Branch',
                'username'    => 'admin',
                'email'       => env('SEED_ADMIN_EMAIL', ''),
                'password'    => $password,
                'role'        => 'admin',
                'status'      => 'active',
            ] + $scope);
            $admin->update(['branch_id' => $admin->id]);
            Branch::ensureFor($admin->id, 'Main Branch');

            $this->command?->warn("Admin login created ->  username: admin   password: {$password}");
            $this->command?->warn('Change it from the Profile page after your first login.');
        }
    }
}
