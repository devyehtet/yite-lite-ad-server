<?php

namespace Database\Seeders;

use App\Models\Ad;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipping demo ads in production.');
            return;
        }
        $ads = [
            ['advertiser' => 'Yite Lite (house ad)', 'title' => 'ပန်းပွင့် Theme အသစ်တွေ 🌸', 'body' => 'Settings → Flower themes မှာ ကြည့်ပါ', 'cta' => 'ကြည့်မယ်', 'icon' => '🌸', 'color' => '#EC6A92', 'weight' => 5],
            ['advertiser' => 'Demo Beauty', 'title' => '[Demo] သနပ်ခါး Glow Set', 'body' => 'Women 18 to 34 · beauty/fashion', 'cta' => 'ဝယ်မယ်', 'icon' => '💄', 'color' => '#D81B60',
                'genders' => ['female'], 'ages' => ['18-24', '25-34'], 'interests' => ['beauty', 'fashion'], 'weight' => 20],
            ['advertiser' => 'Demo Sports', 'title' => '[Demo] ဘောလုံးပွဲ Live', 'body' => 'Men · sports', 'cta' => 'ကြည့်မယ်', 'icon' => '⚽', 'color' => '#2E7D32',
                'genders' => ['male'], 'interests' => ['sports'], 'weight' => 20],
            ['advertiser' => 'Demo Transfer', 'title' => '[Demo] ထိုင်း → မြန်မာ ငွေလွှဲ', 'body' => 'Thailand & Malaysia · money transfer', 'cta' => 'Open', 'icon' => '💸', 'color' => '#1565C0',
                'interests' => ['remittance'], 'countries' => ['th', 'my'], 'weight' => 30],
            ['advertiser' => 'Demo Food', 'title' => '[Demo] မုန့်ဟင်းခါး Delivery', 'body' => 'Food lovers · Burmese keyboard', 'cta' => 'မှာမယ်', 'icon' => '🍜', 'color' => '#EF6C00',
                'interests' => ['food'], 'languages' => ['my'], 'weight' => 15],

            ['advertiser' => 'Demo Phones', 'title' => '[Demo] ဖုန်းအသစ် ၁၂.၁၂ Sale 📱', 'body' => 'ဖုန်းတိုင်း ၁၅% အထိ လျှော့', 'cta' => 'ကြည့်မယ်', 'icon' => '📱', 'color' => '#3949AB', 'weight' => 12],
            ['advertiser' => 'Demo Academy', 'title' => '[Demo] English စကားပြော အခမဲ့', 'body' => 'အွန်လိုင်း သင်တန်း ၄ ပတ်', 'cta' => 'စာရင်းသွင်း', 'icon' => '📚', 'color' => '#00897B', 'weight' => 10],
            ['advertiser' => 'Demo Games', 'title' => '[Demo] ဂိမ်း Top up ဘောနပ် 🎮', 'body' => 'ဒီအပတ် Diamond ၂ ဆ', 'cta' => 'ဖြည့်မယ်', 'icon' => '🎮', 'color' => '#6A1B9A', 'weight' => 10],
            ['advertiser' => 'Demo Shop', 'title' => '[Demo] ဈေးဝယ်ပွဲတော် 🛍️', 'body' => 'ပို့ခ အခမဲ့ · ၅၀,၀၀၀ ကျပ်နှင့်အထက်', 'cta' => 'ဝယ်မယ်', 'icon' => '🛍️', 'color' => '#C2185B', 'weight' => 10],
            ['advertiser' => 'Demo Music', 'title' => '[Demo] ဒီအပတ် သီချင်းအသစ်များ', 'body' => 'Top 20 Playlist', 'cta' => 'နားထောင်မယ်', 'icon' => '🎵', 'color' => '#5E35B1', 'weight' => 8],
            ['advertiser' => 'Demo Travel', 'title' => '[Demo] ရန်ကုန် → ဘန်ကောက် လက်မှတ် ✈️', 'body' => 'တစ်ကြောင်း ၁၂၀,၀၀၀ ကျပ်မှ စ', 'cta' => 'ရှာမယ်', 'icon' => '✈️', 'color' => '#0277BD', 'weight' => 8],

            ['advertiser' => 'Demo Tea', 'title' => '[Demo] မနက်ခင်း လက်ဖက်ရည် ၁ ခွက်ဝယ် ၁ ခွက်လက်ဆောင် ☕', 'body' => 'မနက် ၁၁ နာရီ မတိုင်ခင်', 'cta' => 'မှာမယ်', 'icon' => '☕', 'color' => '#6D4C41', 'dayparts' => ['morning'], 'weight' => 15],
            ['advertiser' => 'Demo Lunch', 'title' => '[Demo] နေ့လယ်စာ ၂၀% လျှော့ 🍱', 'body' => '၁၁ နာရီမှ ၂ နာရီ', 'cta' => 'မှာမယ်', 'icon' => '🍱', 'color' => '#F57C00', 'dayparts' => ['lunch'], 'weight' => 15],
            ['advertiser' => 'Demo Movies', 'title' => '[Demo] ဒီည ရုပ်ရှင်ကြည့်မလား 🎬', 'body' => 'ကားသစ် ၃ ကား', 'cta' => 'ကြည့်မယ်', 'icon' => '🎬', 'color' => '#283593', 'dayparts' => ['evening', 'night'], 'weight' => 15],

            ['advertiser' => 'Demo Jobs', 'title' => '[Demo] ထိုင်းမှာ အလုပ်ရှာနေလား 💼', 'body' => 'စက်ရုံ / စားသောက်ဆိုင် အလုပ်များ', 'cta' => 'ကြည့်မယ်', 'icon' => '💼', 'color' => '#455A64', 'countries' => ['th'], 'interests' => ['jobs'], 'weight' => 20],
            ['advertiser' => 'Demo SIM', 'title' => '[Demo] ပြည်ပ SIM · မြန်မာ ဖုန်းခ သက်သာ', 'body' => 'ထိုင်း / မလေး / စင်ကာပူ', 'cta' => 'Open', 'icon' => '📶', 'color' => '#00838F', 'countries' => ['th', 'my', 'sg'], 'weight' => 15],
        ];
        foreach ($ads as $a) {
            Ad::updateOrCreate(['title' => $a['title']], $a + ['url' => 'https://example.com/yitelite-demo']);
        }
    }
}
