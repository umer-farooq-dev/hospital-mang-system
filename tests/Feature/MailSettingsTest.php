<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key');
            $t->text('value')->nullable();
            $t->timestamps();
        });
    }

    public function test_saved_mail_server_replaces_the_env_one(): void
    {
        config(['mail.driver' => 'smtp', 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'env-host']);
        Setting::applyMailSettings();
        $this->assertSame('env-host', config('mail.mailers.smtp.host'), 'nothing saved: the .env server stays');

        foreach (['mail_mailer' => 'smtp', 'mail_host' => 'mail.clinic.test', 'mail_port' => '587', 'mail_username' => 'contact@clinic.test',
            'mail_password' => Crypt::encryptString('s3cret'), 'mail_encryption' => '', 'mail_from_address' => 'contact@clinic.test', 'mail_from_name' => 'Clinic'] as $key => $value) {
            Setting::create(['key' => $key, 'value' => $value]);
        }
        Setting::applyMailSettings();

        $this->assertNull(config('mail.driver'), 'the legacy key would make Laravel ignore mail.mailers');
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('contact@clinic.test', app('mail.manager')->mailer()->getSymfonyTransport()->getUsername());
        $this->assertSame('mail.clinic.test', config('mail.mailers.smtp.host'));
        $this->assertSame('s3cret', config('mail.mailers.smtp.password'));
        $this->assertNull(config('mail.mailers.smtp.encryption'));
        $this->assertSame('contact@clinic.test', config('mail.from.address'));
        $this->assertSame('Clinic', config('mail.from.name'));
        $this->assertTrue(config('mail.mailers.smtp.verify_peer'));

        Setting::where('key', 'mail_host')->update(['value' => 'localhost']);
        Setting::applyMailSettings();
        $this->assertFalse(config('mail.mailers.smtp.verify_peer'), 'same machine: the certificate is not checked against localhost');
    }
}
