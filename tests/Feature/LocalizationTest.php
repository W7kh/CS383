<?php

namespace Tests\Feature;

use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_and_arabic_message_files_have_the_same_keys(): void
    {
        $en = array_keys(Arr::dot(require lang_path('en/messages.php')));
        $ar = array_keys(Arr::dot(require lang_path('ar/messages.php')));

        $this->assertSame([], array_values(array_diff($en, $ar)), 'Keys missing in Arabic');
        $this->assertSame([], array_values(array_diff($ar, $en)), 'Keys missing in English');
    }

    public function test_every_messages_key_used_in_views_exists_in_both_languages(): void
    {
        $missing = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all("/__\\('(messages\\.[a-z0-9_.]+)'/", $file->getContents(), $matches);

            foreach (array_unique($matches[1]) as $key) {
                // keys ending with "." are completed at runtime (e.g. 'messages.roles.'.$role)
                if (str_ends_with($key, '.')) {
                    continue;
                }
                foreach (['en', 'ar'] as $locale) {
                    if (! Lang::has($key, $locale, false)) {
                        $missing[] = "{$locale}: {$key} ({$file->getRelativePathname()})";
                    }
                }
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_arabic_validation_messages_use_arabic_field_names(): void
    {
        $car = Car::factory()->create();
        $this->get('/lang/ar');

        $this->from("/cars/{$car->id}")
            ->get('/cars?pickup_date='.now()->subDay()->toDateString().'&return_date='.now()->toDateString())
            ->assertSessionHasErrors(['pickup_date' => 'يجب أن يكون حقل تاريخ الاستلام تاريخًا مساويًا لـ اليوم أو بعده.']);
    }

    public function test_arabic_login_failure_message(): void
    {
        $this->get('/lang/ar');

        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'بيانات الدخول غير صحيحة.']);
    }

    public function test_password_reset_page_is_translated(): void
    {
        $this->get('/lang/ar');

        $this->get('/password/reset')->assertOk()->assertSee('إعادة تعيين كلمة المرور')->assertSee('dir="rtl"', false);
    }
}
