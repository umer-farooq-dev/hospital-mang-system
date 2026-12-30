<?php

namespace App\Repositories;

use App\Models\Setting;
use Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
/**
 * Class SettingRepository
 *
 * @version February 19, 2020, 1:45 pm UTC
 */
class SettingRepository extends BaseRepository
{
    protected $fieldSearchable = [
        'app_name',
        'app_logo',
    ];

    public function getFieldsSearchable()
    {
        return $this->fieldSearchable;
    }

    public function model()
    {
        return Setting::class;
    }

    public function getSyncList()
    {
        return Setting::pluck('value', 'key')->toArray();
    }

    public function updateSetting($input)
    {

        if (isset($input['app_logo']) && ! empty($input['app_logo'])) {

            $setting = Setting::where('key', '=', 'app_logo')->first();
            $setting->clearMediaCollection(Setting::PATH);
            $setting->addMedia($input['app_logo'])->toMediaCollection(Setting::PATH, config('app.media_disc'));
            $setting = $setting->refresh();
            $setting->update(['value' => $setting->logo_url]);
        }
        // logo printed at the left of report letterheads (e.g. the foundation's), or none
        $foundation = Setting::firstOrCreate(['key' => 'foundation_logo'], ['value' => '']);
        if (isset($input['foundation_logo']) && ! empty($input['foundation_logo'])) {
            $foundation->clearMediaCollection(Setting::PATH);
            $foundation->addMedia($input['foundation_logo'])->toMediaCollection(Setting::PATH, config('app.media_disc'));
            $foundation->refresh()->update(['value' => $foundation->logo_url]);
        } elseif (! empty($input['foundation_logo_remove'])) {
            $foundation->clearMediaCollection(Setting::PATH);
            $foundation->update(['value' => '']);
        }
        if (isset($input['favicon']) && ! empty($input['favicon'])) {

            $setting = Setting::where('key', '=', 'favicon')->first();
            $setting->clearMediaCollection(Setting::PATH);
            $setting->addMedia($input['favicon'])->toMediaCollection(Setting::PATH, config('app.media_disc'));
            $setting = $setting->refresh();
            $setting->update(['value' => $setting->logo_url]);
        }

        $input['hospital_phone'] = preparePhoneNumber($input, 'hospital_phone');
        $country_code = Setting::where('key', '=', 'country_code')->first();

        if ($country_code->value == $input['country_code']) {
            $input['country_code'] = $country_code->value;
        } else {
            $input['country_code'] = '+'.$input['country_code'];
        }
        $input['current_currency'] = $input['current_currency'];
        $input['open_ai_enable'] = isset($input['open_ai_enable']) ? 1 : 0;
        $input['custom_sr_no_enable'] = isset($input['custom_sr_no_enable']) ? 1 : 0;
        // Validation skips whitespace-only strings, so keep only an exact allowed separator.
        if (array_key_exists('currency_thousands_separator', $input)) {
            $separator = (string) $input['currency_thousands_separator'];
            $input['currency_thousands_separator'] = array_key_exists($separator, Setting::THOUSANDS_SEPARATORS)
                ? $separator
                : (trim($separator) === '' && $separator !== '' ? ' ' : ',');
        }

        $settingInputArray = Arr::only($input, [
            'app_name', 'company_name', 'hospital_email', 'hospital_phone', 'hospital_from_day', 'hospital_from_time',
            'hospital_address', 'current_currency', 'facebook_url', 'twitter_url', 'instagram_url', 'linkedIn_url', 'about_us', 'country_code', 'country_name','default_lang',
            'open_ai_enable','open_ai_key','model_name','custom_sr_no_enable','custom_serial_prefix',
            'currency_decimals', 'currency_decimal_separator', 'currency_thousands_separator', 'currency_symbol_position',
            'letterhead_title',
        ]);
        // document number prefixes (PREFIX-YEAR-0001): letters and digits only
        foreach (array_keys(\App\Utils\DocumentNumber::KINDS) as $kind) {
            $key = \App\Utils\DocumentNumber::settingKey($kind);
            $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($input[$key] ?? '')));
            if ($prefix !== '') {
                $settingInputArray[$key] = substr($prefix, 0, 10);
            }
        }

        foreach ($settingInputArray as $key => $value) {
            $setting = Setting::where('key', '=', $key)->first();
            if ($setting) {
                $setting->update(['value' => $value]);
            } else {
                Setting::create([
                    'key' => $key,
                    'value' => $value,
                ]);
            }
            Setting::where('key', $key)->update(['value' => $value]);
        }

        $language = $input['default_lang'];
        Session::put('languageName', $language);
    }
}
