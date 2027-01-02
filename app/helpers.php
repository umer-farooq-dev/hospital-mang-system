<?php

use App\Models\AddOn;
use Carbon\Carbon;
use Stripe\Stripe;
use App\Models\User;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\Schedule;
use Carbon\CarbonPeriod;
use App\Models\BloodBank;
use App\Models\ZoomOAuth;
use App\Models\Department;
use App\Models\PatientCase;
use App\Models\FrontSetting;
use App\Models\Notification;
use App\Models\CurrencySetting;
use App\Models\DoctorDepartment;
use App\Models\MedicineBill;
use App\Models\PatientAdmission;
use App\Models\PurchaseMedicine;
use App\Models\ScheduleDay;
use App\Models\VaccinatedPatients;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use App\Repositories\SettingRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\File;
use Spatie\MediaLibrary\Exceptions\FileCannotBeAdded\FileIsTooBig;
use Spatie\MediaLibrary\Exceptions\FileCannotBeAdded\DiskDoesNotExist;
use Spatie\MediaLibrary\Exceptions\FileCannotBeAdded\FileDoesNotExist;
use Illuminate\Support\Facades\Session;
use Money\Currencies\ISOCurrencies;
use Money\Currency;
use Money\Formatter\IntlMoneyFormatter;
use Money\Money;

/**
 * @return int
 */
function getLoggedInUserId()
{
    return Auth::id();
}

/**
 * @return mixed
 */
function getCurrentVersion()
{
    if (config('app.is_version') == 'true') {
        $composerFile = file_get_contents('../composer.json');
        $composerData = json_decode($composerFile, true);

        return $composerData['version'];
    }
}

/**
 * @return User
 */
function getLoggedInUser()
{
    return Auth::user();
}

function getLoggedinDoctor()
{
    return Auth::user()->hasRole(['Doctor']);
}

function getLoggedinPatient()
{
    return Auth::user()->hasRole(['Patient']);
}

/**
 * return avatar url.
 *
 * @return string
 */
function getAvatarUrl()
{
    return 'https://ui-avatars.com/api/';
}

/**
 * return avatar full url.
 *
 * @param  int  $userId
 * @param  string  $name
 * @return string
 */
function getUserImageInitial($userId, $name)
{
    return getAvatarUrl() . "?name=$name&size=100&rounded=true&color=fff&background=" . getRandomColor($userId);
}

/**
 * return random color.
 *
 * @param  int  $userId
 * @return string
 */
function getRandomColor($userId)
{
    $colors = ['329af0', 'fc6369', 'ffaa2e', '42c9af', '7d68f0'];
    $index = $userId % 5;

    return $colors[$index];
}

/**
 * @return string|string[]
 */
function removeCommaFromNumbers($number)
{
    $result = (gettype($number) == 'string' && ! empty($number)) ? str_replace(',', '', $number) : $number;

    return $result;
}

/**
 * @param  User  $user
 * @param  string  $image
 * @return mixed
 *
 * @throws DiskDoesNotExist
 * @throws FileDoesNotExist
 * @throws FileIsTooBig
 */
function storeProfileImage($user, $image)
{
    $mediaId = $user->addMedia($image)
        ->toMediaCollection(User::COLLECTION_PROFILE_PICTURES, config('app.media_disc'));

    return $mediaId;
}

/**
 * @param  User  $user
 * @param  string  $attachment
 * @return mixed
 *
 * @throws DiskDoesNotExist
 * @throws FileDoesNotExist
 * @throws FileIsTooBig
 */
function storeAttachments($user, $attachment)
{
    $media = $user->addMedia($attachment)
        ->toMediaCollection(User::COLLECTION_MAIL_ATTACHMENTS, config('app.media_disc'));

    return $media;
}

/**
 * @param  User  $user
 * @param  string  $image
 * @return mixed
 *
 * @throws DiskDoesNotExist
 * @throws FileDoesNotExist
 * @throws FileIsTooBig
 */
function updateProfileImage($user, $image)
{
    $user->clearMediaCollection(User::COLLECTION_PROFILE_PICTURES);
    $mediaId = $user->addMedia($image)
        ->toMediaCollection(User::COLLECTION_PROFILE_PICTURES, config('app.media_disc'))->id;

    return $mediaId;
}

function getLogoUrl()
{
    static $appLogo;

    if (empty($appLogo)) {
        $appLogo = Setting::where('key', '=', 'app_logo')->first();
    }

    return $appLogo->logo_url;
}

/**
 * @return Department
 */
function getDepartments()
{
    /** @var Department $departments */
    $departments = Department::all()->pluck('name', 'id');

    return $departments;
}

/**
 * @return DoctorDepartment
 */
function getDoctorsDepartments()
{
    /** @var DoctorDepartment $doctorDepartments */
    $doctorDepartments = DoctorDepartment::all()->pluck('title', 'id')->sort();

    return $doctorDepartments;
}

/**
 * @return mixed
 */
function getAppName()
{
    static $appName;

    if (empty($appName)) {
        $appName = Setting::where('key', '=', 'app_name')->first()->value;
    }
    return $appName;
}

/**
 * @return \Illuminate\Database\Eloquent\HigherOrderBuilderProxy|mixed|string|null
 */
function getCountryCode()
{
    static $countryCode;

    if (empty($countryCode)) {
        $countryCode = Setting::where('key', '=', 'country_code')->first()->value;
    }

    return $countryCode;
}

function getISOCode()
{
    static $countryISO;

    if (empty($countryISO)) {
        $countryISO = Setting::where('key', '=', 'country_name')->first()->value;
    }

    return $countryISO;
}

/**
 * @param  array  $models
 * @param  string  $columnName
 * @param  int  $id
 * @return bool
 */
function canDelete($models, $columnName, $id)
{
    foreach ($models as $model) {
        $result = $model::where($columnName, $id)->exists();
        if ($result) {
            return true;
        }
    }

    return false;
}

/*
 * @return mixed
 */
function getCompanyName()
{
    $companyName = Setting::where('key', '=', 'company_name')->first()->value;

    return $companyName;
}

/**
 * @param  string  $columnName
 * @param  int  $id
 * @return bool
 */
function canDeletePayroll($model, $columnName, $id, $ownerType)
{
    $result = $model::where($columnName, $id)->where('owner_type', $ownerType)->exists();
    if ($result) {
        return true;
    }

    return false;
}

/**
 * @return array
 */
function getBloodGroups()
{
    return BloodBank::orderBy('blood_group')->pluck('blood_group', 'blood_group')->toArray();
}

/**
 * @param  string|null  $currency
 * @return string
 */
function getCurrenciesClass($currency = null)
{
    static $defaultCurrency;

    if (empty($defaultCurrency)) {
        if (! $currency) {
            $defaultCurrency = Setting::where('key', 'current_currency')->first()->value;
        }
    }

    switch ($defaultCurrency) {
        case 'inr':
            return 'fas fa-rupee-sign';
        case 'aud':
            return 'fas fa-dollar-sign';
        case 'usd':
            return 'fas fa-dollar-sign';
        case 'eur':
            return 'fas fa-euro-sign';
        case 'jpy':
            return 'fas fa-yen-sign';
        case 'gbp':
            return 'fas fa-pound-sign';
        case 'cad':
            return 'fas fa-dollar-sign';
        default:
            return 'fas fa-dollar-sign';
    }
}

/**
 * @param  string|null  $currency
 * @return string
 */
function getCurrenciesForSetting($currency = null)
{
    if (! $currency) {
        $defaultCurrency = Setting::where('key', 'current_currency')->first()->value;
    }

    switch ($currency) {
        case 'inr':
            return 'fas fa-rupee-sign';
        case 'aud':
            return 'fas fa-dollar-sign';
        case 'usd':
            return 'fas fa-dollar-sign';
        case 'eur':
            return 'fas fa-euro-sign';
        case 'jpy':
            return 'fas fa-yen-sign';
        case 'gbp':
            return 'fas fa-pound-sign';
        case 'cad':
            return 'fas fa-dollar-sign';
        default:
            return 'fas fa-dollar-sign';
    }
}

/**
 * @param  string|null  $currency
 * @return string
 */
function getCurrencyForPDF($currency = null)
{
    if (! $currency) {
        $currency = Setting::where('key', 'current_currency')->first()->value;
    }

    switch ($currency) {
        case 'inr':
            return 8377;
        case 'aud':
            return 36;
        case 'usd':
            return 36;
        case 'eur':
            return 8364;
        case 'jpy':
            return 165;
        case 'gbp':
            return 163;
        case 'cad':
            return 36;
    }
}

/**
 * @return mixed
 */
function getCurrentCurrency()
{
    /** @var Setting $currentCurrency */
    static $currentCurrency;

    if (empty($currentCurrency)) {
        $currentCurrency = Setting::where('key', 'current_currency')->first();
    }

    return $currentCurrency->value;
}


function checkValidCurrency($currency_symbol): bool
{
    try {
        $currency = new Currency(strtoupper($currency_symbol));
        $currencies = new ISOCurrencies();
        return $currencies->contains($currency);
    } catch (\Throwable $e) {
        return false;
    }
}

/**
 * Amount format from Settings > General (decimals, separators, symbol position).
 * Defaults match the original display: 2 decimals, "." and ",", symbol before.
 */
function currencyFormatSettings(): array
{
    static $format;

    if ($format === null) {
        $values = Setting::whereIn('key', ['currency_decimals', 'currency_decimal_separator', 'currency_thousands_separator', 'currency_symbol_position'])
            ->pluck('value', 'key');
        $format = [
            'decimals' => max(0, min(3, (int) $values->get('currency_decimals', 2))),
            'decimal_separator' => (string) $values->get('currency_decimal_separator', '.'),
            'thousands_separator' => (string) $values->get('currency_thousands_separator', ','),
            'symbol_position' => $values->get('currency_symbol_position') === 'after' ? 'after' : 'before',
        ];
    }

    return $format;
}

/**
 * A number shown as an amount, without symbol (e.g. "6 000" for FCFA).
 */
function formatAmount($amount): string
{
    $format = currencyFormatSettings();

    return number_format((float) $amount, $format['decimals'], $format['decimal_separator'], $format['thousands_separator']);
}

/**
 * An amount for a form field, a script or a spreadsheet: the decimals from settings, a dot, no thousands separator (6000, 1250.50).
 */
function inputAmount($amount): string
{
    return number_format((float) $amount, currencyFormatSettings()['decimals'], '.', '');
}

/**
 * A percentage without trailing zeros, with the decimal separator from settings (80%, 12,5%).
 */
function formatPercent($value): string
{
    $number = rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');

    return str_replace('.', currencyFormatSettings()['decimal_separator'], $number).'%';
}

/**
 * An amount with its currency symbol on the side chosen in settings.
 */
/** Big amounts shortened for dashboards: 609,9 K FCFA, 1,24 M FCFA (under 10 000 the full amount). */
function formatMoneyShort($amount, ?string $symbol = null): string
{
    $value = (float) $amount;
    if (abs($value) < 10000) {
        return formatMoney($value, $symbol);
    }
    [$divisor, $unit, $decimals] = abs($value) >= 1e9 ? [1e9, 'Md', 2] : (abs($value) >= 1e6 ? [1e6, 'M', 2] : [1e3, 'K', 1]);
    $separator = currencyFormatSettings()['decimal_separator'] ?? ',';
    $number = number_format($value / $divisor, $decimals, $separator, '');
    $number = str_contains($number, $separator) ? rtrim(rtrim($number, '0'), $separator) : $number;
    $symbol = $symbol ?? getCurrencySymbol();

    return trim($number.' '.$unit.' '.$symbol);
}

function formatMoney($amount, ?string $symbol = null): string
{
    $symbol = $symbol ?? getCurrencySymbol();
    $number = formatAmount($amount);
    if ($symbol === null || $symbol === '') {
        return $number;
    }

    return currencyFormatSettings()['symbol_position'] === 'after' ? $number.' '.$symbol : $symbol.' '.$number;
}

function moneyFormat($amount, $currencyCode): string
{
    return formatMoney($amount, getSymbols(strtolower($currencyCode)) ?? strtoupper($currencyCode));
}

function checkNumberFormat($amount, $symbol): string
{
    return formatMoney($amount, getSymbols($symbol) ?? getCurrencySymbol());
}



function getSymbols($symbol)
{
    // One lookup per currency code (the old cache returned the first symbol for every code).
    static $symbols = [];

    if (! array_key_exists((string) $symbol, $symbols)) {
        $symbols[(string) $symbol] = CurrencySetting::where('currency_code', $symbol)->value('currency_icon');
    }

    return $symbols[(string) $symbol];
}

/**
 * @return string[]
 */
function zeroDecimalCurrencies(): array
{
    return [
        'BIF',
        'CLP',
        'DJF',
        'GNF',
        'JPY',
        'KMF',
        'KRW',
        'MGA',
        'PYG',
        'RWF',
        'UGX',
        'VND',
        'VUV',
        'XAF',
        'XOF',
        'XPF',
    ];
}

function checkMinimumAmount($currency, $amount): array
{
    if ($currency == 'jpy') {
        return ['result' => ! ($amount < 65), 'amount' => 65];
    } elseif ($currency == 'amd') {
        return ['result' => ! ($amount < 195), 'amount' => 195];
    } else {
        return [];
    }
}

/**
 * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
 */
function checkRecordAccess($id)
{
    if (! getLoggedInUser()->hasRole('Admin')) {
        if (getLoggedInUser()->owner_id != $id) {
            return view('errors.404');
        }
    }
}

//totalAmount

function totalAmount()
{
    $totalSum = 0;
    $amount = Invoice::where('type', '!=', Invoice::PROFORMA)->get(); // quotes are not income

    foreach ($amount as $amounts) {
        $total = 0;
        if ($amounts['discount'] != 0) {
            $total += $amounts['amount'] - ($amounts['amount'] * $amounts['discount'] / 100);
        } else {
            $totalSum += $amounts['amount'];
        }

        $totalSum += $total;
    }

    return $totalSum;
}

// number formatted code

/**
 * @return string
 */
function formatCurrency($currencyValue)
{
    $isIndianCur = getCurrencySymbol() == '₹';
    $amountValue = $currencyValue;
    $precision = 2;
    //    $currencySuffix = ''; //thousand,lac, crore
    //    $numberOfDigits = countDigit(round($amountValue)); //this is call :)
    //    if ($numberOfDigits > 3) {
    //        if ($isIndianCur) {
    //            if ($numberOfDigits % 2 != 0) {
    //                $divider = divider($numberOfDigits - 1);
    //            } else {
    //                $divider = divider($numberOfDigits);
    //            }
    //        } else {
    //            $divider = 1000;
    //        }
    //    } else {
    //        $divider = 1;
    //    }

    //    $formattedAmount = $amountValue / $divider;
    //    $formattedAmount = number_format($formattedAmount, 2);
    //    if ($numberOfDigits == 4 || $numberOfDigits == 5) {
    //        $currencySuffix = 'k';
    //    }
    //    if ($numberOfDigits == 6 || $numberOfDigits == 7) {
    //        $currencySuffix = $isIndianCur ? 'Lac' : 'k';
    //    }
    //    if ($numberOfDigits == 8 || $numberOfDigits == 9) {
    //        $currencySuffix = $isIndianCur ? 'Cr' : 'k';
    //    }
    if ($amountValue < 900) {
        // 0 - 900
        $numberFormat = number_format($amountValue, $precision);
        $suffix = '';
    } else {
        if ($amountValue < 900000) {
            // 0.9k-850k
            $numberFormat = number_format($amountValue / 1000, $precision);
            $suffix = 'K';
        } else {
            if ($amountValue < 900000000) {
                // 0.9m-850m
                $numberFormat = number_format($amountValue / 1000000, $precision);
                $suffix = 'M';
            } else {
                if ($amountValue < 900000000000) {
                    // 0.9b-850b
                    $numberFormat = number_format($amountValue / 1000000000, $precision);
                    $suffix = 'B';
                } else {
                    // 0.9t+
                    $numberFormat = number_format($amountValue / 1000000000000, $precision);
                    $suffix = 'T';
                }
            }
        }
    }

    // Remove unecessary zeroes after decimal. "1.0" -> "1"; "1.00" -> "1"
    // Intentionally does not affect partials, eg "1.50" -> "1.50"
    if ($precision > 0) {
        $dotZero = '.' . str_repeat('0', $precision);
        $numberFormat = str_replace($dotZero, '', $numberFormat);
    }
    //  return $formattedAmount.' '.$currencySuffix;

    return $numberFormat . $suffix;
}

/**
 * @return int|string
 */
function convertCurrency($amount)
{
    // Convert Price to Crores or Millions or Thousands
    $length = strlen(round($amount));

    if (empty($amount)) {
        return 0;
    }

    if ($length == 4 || $length == 5 || $length == 6) {
        // Thousand
        $amount = $amount / 1000;
        $amount = round($amount, 2);
        $currency = $amount . ' ' . 'K';
    } elseif ($length == 7) {
        // Millions
        $amount = $amount / 1000000;
        $amount = round($amount, 2);
        $currency = $amount . ' ' . 'M';
    } elseif ($length == 8 || $length == 9) {
        // Crores
        $amount = $amount / 10000000;
        $amount = round($amount, 2);
        $currency = $amount . ' ' . 'Cr';
    } else {
        $currency = $amount;
    }

    return $currency;
}

/**
 * @return int
 */
function countDigit($number)
{
    return strlen($number);
}

/**
 * @return int|string
 */
function divider($numberOfDigits)
{
    $tens = '1';
    if ($numberOfDigits > 8) {
        return 10000000;
    }

    while (($numberOfDigits - 1) > 0) {
        $tens .= '0';
        $numberOfDigits--;
    }

    return $tens;
}

/**
 * @param  array  $input
 * @param  string  $key
 * @return string|null
 */
function preparePhoneNumber($input, $key)
{
    return (! empty($input[$key])) ? '+' . $input['prefix_code'] . $input[$key] : null;
}

/**
 * @return mixed
 */
function getDoctorDepartment($doctorDepartmentId)
{
    return DoctorDepartment::where('id', $doctorDepartmentId)->value('title');
}

/**
 * @return Collection
 */
function getPatientsList($userOwnerId)
{
    $patientCase = PatientCase::with('patient.patientUser')->where(
        'doctor_id',
        '=',
        $userOwnerId
    )->where('status', '=', 1)->get()->pluck('patient.user_id', 'id');

    $patientAdmission = PatientAdmission::with('patient.patientUser')->where(
        'doctor_id',
        '=',
        $userOwnerId
    )->where('status', '=', 1)->get()->pluck('patient.user_id', 'id');

    $arrayMerge = array_merge($patientAdmission->toArray(), $patientCase->toArray());
    $patientIds = array_unique($arrayMerge);

    $patients = Patient::with('patientUser')->whereIn('user_id', $patientIds)
        ->whereHas('patientUser', function (Builder $query) {
            $query->where('status', 1);
        })->get()->pluck('patientUser.full_name', 'id');

    return $patients;
}

/**
 * @return array
 */
function getCurrencies()
{
    //    $currencyPath = file_get_contents(storage_path().'/currencies/defaultCurrency.json');
    //    $currenciesData = json_decode($currencyPath, true);
    $currenciesData = CurrencySetting::all();
    $currencies = [];

    foreach ($currenciesData as $currency) {
        $convertCode = strtolower($currency['currency_code']);
        $currencies[$convertCode] = [
            'symbol' => $currency['currency_icon'],
            'name' => $currency['currency_name'],
        ];
    }

    return $currencies;
}

/**
 * @return mixed
 */
function getCurrencySymbol()
{
    //    $currencyPath = file_get_contents(storage_path().'/currencies/defaultCurrency.json');
    //    $currenciesData = json_decode($currencyPath, true)['currencies'];
    static $currencyCode;

    if (empty($currencyCode)) {
        $currencyCode = getSymbols(getCurrentCurrency());
    }

    return $currencyCode;
}

/**
 * @return array
 */
/**
 * Where to go after saving a form. Forms opened from the Reception Desk return there.
 */
function afterSaveUrl(string $default, array $deskParameters = []): string
{
    return request('from') === 'reception-desk' && canAccessRoute('reception-desk.index')
        ? route('reception-desk.index', $deskParameters)
        : $default;
}

function getSettingValue()
{
    return Setting::all()->keyBy('key');
}

function defaultSetLanguage()
{
    return app()->setLocale('en');
}

/**
 * @return mixed
 */
/** All front settings once per request. */
function frontSetting($key = null, $default = null)
{
    static $all;
    $all ??= FrontSetting::pluck('value', 'key')->toArray();

    if ($key === null) {
        return $all;
    }

    return ($all[$key] ?? '') !== '' ? $all[$key] : $default;
}

/** Languages of the whole system (website, login, admin), the default one first. Chosen in Front CMS > Languages. */
function websiteLanguages(): array
{
    $known = array_keys(User::LANGUAGES);
    $default = in_array(frontSetting('website_default_lang'), $known, true) ? frontSetting('website_default_lang') : 'fr';
    $others = array_intersect(explode(',', (string) frontSetting('website_languages', 'fr,en')), $known);

    return array_values(array_unique(array_merge([$default], $others)));
}

/** Favicon of the hospital (Settings > General), on the current domain. */
function brandFavicon(): string
{
    $value = (string) (Setting::where('key', 'favicon')->value('value') ?? '');
    $path = ltrim((string) parse_url($value, PHP_URL_PATH), '/');

    return asset($path !== '' && is_file(public_path($path)) ? $path : 'web/img/favicon.png');
}

/** URL of a file uploaded in Front CMS, or null. */
function frontFile($key)
{
    $value = frontSetting($key);
    if (! $value) {
        return null;
    }

    // uploads are saved with the domain of the day; keep only the path so a new domain still works
    return str_starts_with($value, 'http') ? asset(ltrim(parse_url($value, PHP_URL_PATH), '/')) : $value;
}

/** Uploaded website picture, or the theme picture until the hospital uploads its own. */
function frontImage($key, $themeFile)
{
    return frontFile($key) ?: asset('web_front/kliniko/img/'.$themeFile);
}

/** CSS variables of the website colours (admin controlled). */
function frontThemeCss(): string
{
    $map = [
        'theme_color_primary' => ['--vs-theme-color1', '--vs-theme-color3', '--vs-theme-color4'],
        'theme_color_secondary' => ['--vs-theme-color2'],
        'theme_color_dark' => ['--vs-theme-color5'],
        'theme_color_accent' => ['--vs-yellow-color'],
        'theme_color_title' => ['--vs-title-color'],
    ];
    $css = '';
    foreach ($map as $key => $vars) {
        $hex = frontSetting($key);
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', (string) $hex)) {
            continue;
        }
        $rgb = implode(', ', array_map('hexdec', str_split(substr($hex, 1), 2)));
        foreach ($vars as $var) {
            $css .= "$var: $hex; $var-rgb: $rgb; ";
        }
    }

    return ':root { '.$css.'}';
}

function getFrontSettingValue($type, $key)
{
    return FrontSetting::whereType($type)->where('key', $key)->value('value');
}

function setStripeApiKey()
{
    Stripe::setApiKey(getPaymentCredentials('stripe_secret'));
}

/**
 * @return string
 */
function getFileName($fileName, $attachment)
{
    $fileNameExtension = $attachment->getClientOriginalExtension();

    $newName = $fileName . '-' . time();

    return $newName . '.' . $fileNameExtension;
}

/**
 * @param  array  $data
 */
function addNotification($data)
{
    $notificationRecord = [
        'type' => $data[0],
        'user_id' => $data[1],
        'notification_for' => $data[2],
        'title' => $data[3],
    ];

    if ($user = User::find($data[1])) {
        Notification::create($notificationRecord);
    }
}

/**
 * @param  array  $role
 * @return Notification[]|Builder[]|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Query\Builder[]|Collection
 */
function getNotification($role)
{
    // Users without a built-in role (custom roles) get notifications addressed like admins,
    // the same way User::getOwnerType() files them.
    $notificationFor = Notification::NOTIFICATION_FOR[$role] ?? Notification::NOTIFICATION_FOR[Notification::ADMIN];

    return Notification::whereUserId(Auth::id())->whereNotificationFor($notificationFor)->where(
        'read_at',
        null
    )->orderByDesc('created_at')->toBase()->get();
}

/**
 * @param  array  $data
 * @return array
 */
function getAllNotificationUser($data)
{
    return array_filter($data, function ($key) {
        return $key != getLoggedInUserId();
    }, ARRAY_FILTER_USE_KEY);
}

/**
 * @param  array  $notificationFor
 * @return string
 */
function getNotificationIcon($notificationFor)
{
    switch ($notificationFor) {
        case 1:
            return 'fas fa-calendar-check';
        case 2:
            return 'fas fa-file-invoice';
        case 3:
            return 'fa fa-rupee-sign';
        case 7:
        case 4:
            return 'fas fa-notes-medical';
        case 5:
            return 'fas fa-stethoscope';
        case 8:
        case 6:
            return 'fas fa-prescription';
        case 9:
            return 'fas fa-diagnoses';
        case 10:
            return 'fas fa-chart-pie';
        case 11:
            return 'fas fa-money-bill-wave';
        case 12:
            return 'fas fa-user-injured';
        case 13:
            return 'fa fa-briefcase-medical';
        case 14:
            return 'fa fa-users';
        case 15:
            return 'fa fa-clipboard';
        case 16:
            return 'fas fa-user-plus';
        case 17:
            return 'fas fa-ambulance';
        case 18:
            return 'fas fa-box';
        case 19:
            return 'fas fa-wallet';
        case 20:
            return 'fas fa-money-check';
        case 21:
            return 'fa fa-video';
        case 22:
            return 'fa fa-file-video';
        default:
            return 'fa fa-inbox';
    }
}

/**
 * @return string[]
 */
function getLanguages()
{
    // only the languages the hospital switched on (default French + English); User::LANGUAGES is the full catalogue
    return array_intersect_key(User::LANGUAGES, array_flip(websiteLanguages()));
}

/**
 * @return mixed|null
 */
function checkLanguageSession()
{

    $enabled = websiteLanguages();
    if (Session::has('languageName') && in_array(Session::get('languageName'), $enabled, true)) {
        return Session::get('languageName');
    }

    $settings = App::make(SettingRepository::class)->getSyncList();

    return in_array($settings['default_lang'] ?? null, $enabled, true) ? $settings['default_lang'] : $enabled[0];
}

/**
 * @return mixed
 */
function getCurrentLoginUserLanguageName()
{
    // the user's language, unless it was switched off in Front CMS (then the default one)
    $languages = websiteLanguages();

    return in_array(Auth::user()->language, $languages, true) ? Auth::user()->language : $languages[0];
}

/**
 * @return mixed|null
 */
function getCurrentLanguageName()
{
    return getLanguages()[checkLanguageSession()] ?? User::LANGUAGES[checkLanguageSession()] ?? 'French';
}

/*
 * @param $input
 *
 * @param  null  $vaccinatedPatient
 * @param  null  $isCreate
 * @return bool
 */
function checkVaccinatePatientValidation($input, $vaccinatedPatient = null, $isCreate = null)
{
    $patients = VaccinatedPatients::where('patient_id', $input['patient_id'])->get();
    $returnValue = false;
    if ($isCreate) {
        if ($input['patient_id'] != $vaccinatedPatient->patient_id) {
            $patients = VaccinatedPatients::where('patient_id', '!=', $vaccinatedPatient->patient_id)->get();
        }
    }

    foreach ($patients as $patient) {
        if (
            $input['patient_id'] == $patient->patient_id &&
            $input['vaccination_id'] == $patient->vaccination_id &&
            $input['dose_number'] == $patient->dose_number
        ) {
            $returnValue = true;
            break;
        }
    }

    return $returnValue;
}

function removeFile($model, $mediaCollection)
{
    $model->clearMediaCollection($mediaCollection);
}

/**
 * @return array
 */
function getSchedulesTimingSlot()
{
    $period = new CarbonPeriod('00:00', '15 minutes', '24:00'); // for create use 24 hours format later change format
    $slots = [];
    foreach ($period as $item) {
        $slots[$item->format('H:i')] = $item->format('H:i');
    }

    return $slots;
}

/**
 * @return false|string
 */
function getMenuLinks($menu)
{
    //ipd opd routes
    if ($menu == User::MAIN_IPD) {
        $defaultRoute = route('ipd.patient.index');
        $subMenus = ['IPD Patients'];
    }

    //ipd opd routes
    if ($menu == User::MAIN_OPD) {
        $defaultRoute = route('opd.patient.index');
        $subMenus = ['OPD Patients'];
    }

    //bed management routes
    if ($menu == User::MAIN_BED_MGT) {
        $defaultRoute = route('bed-assigns.index');
        $subMenus = ['Bed Types', 'Beds', 'Bed Assigns'];
    }
    //billing module
    if ($menu == User::MAIN_BILLING_MGT) {
        $defaultRoute = route('accounts.index');
        $subMenus = [
            'Accounts',
            'Employee Payrolls',
            'Invoices',
            'Payments',
            'Payment Reports',
            'Advance Payments',
            'Bills',
            'manual-billing-payments'
        ];
    }
    //blood bank module
    if ($menu == User::MAIN_BLOOD_BANK_MGT) {
        $defaultRoute = route('blood-banks.index');
        $subMenus = ['Blood Banks', 'Blood Donors', 'Blood Donations', 'Blood Issues'];
    }
    //document module
    if ($menu == User::MAIN_DOCUMENT) {
        $defaultRoute = route('documents.index');
        $subMenus = ['Documents', 'Document Types'];
    }
    //doctor module
    if ($menu == User::MAIN_DOCTOR) {
        $defaultRoute = route('doctors.index');
        $subMenus = ['Doctors', 'Departments', 'Schedules'];
    }

    //doctor module
    if ($menu == User::MAIN_PRESCRIPTION) {
        $defaultRoute = route('prescriptions.index');
        $subMenus = ['Prescriptions'];
    }

    //diagnosis module
    if ($menu == User::MAIN_DIAGNOSIS) {
        $defaultRoute = route('diagnosis.category.index');
        $subMenus = ['Diagnosis Categories', 'Diagnosis Tests'];
    }
    //finance module
    if ($menu == User::MAIN_FINANCE) {
        $defaultRoute = route('incomes.index');
        $subMenus = ['Income', 'Expense'];
    }
    //    Front Office
    if ($menu == User::MAIN_FRONT_OFFICE) {
        $defaultRoute = route('call_logs.index');
        $subMenus = ['Call Logs', 'Visitors', 'Postal', 'Receive', 'Postal', 'Dispatch'];
    }
    // Hospital Charge
    if ($menu == User::MAIN_HOSPITAL_CHARGE) {
        $defaultRoute = route('charge-categories.index');
        $subMenus = ['Charge Categories', 'Charges', 'Doctor OPD Charges'];
    }
    // Inventory
    if ($menu == User::MAIN_INVENTORY) {
        $defaultRoute = route('item-categories.index');
        $subMenus = ['Items Categories', 'Items', 'Item Stocks', 'Issued Items'];
    }
    // live Consolation
    if ($menu == User::MAIN_LIVE_CONSULATION) {
        $defaultRoute = route('live.consultation.index');
        $subMenus = ['Live Consultations', 'Live Meetings'];
    }
    // medicines
    if ($menu == User::MAIN_MEDICINES) {
        $defaultRoute = route('categories.index');
        $subMenus = ['Medicines', 'Medicine Brands', 'Medicine Categories'];
    }
    // patient case
    if ($menu == User::MAIN_PATIENT_CASE) {
        $defaultRoute = route('patients.index');
        $subMenus = ['Patients', 'Cases', 'Case Handlers', 'Patient Admissions'];
    }
    // Pathology
    if ($menu == User::MAIN_PATHOLOGY) {
        $defaultRoute = route('pathology.category.index');
        $subMenus = ['Pathology Categories', 'Pathology Tests', 'Pathology Units', 'Pathology Parameters'];
    }
    // Report
    if ($menu == User::MAIN_REPORT) {
        $defaultRoute = route('birth-reports.index');
        $subMenus = ['Birth Reports', 'Death Reports', 'Investigation Reports', 'Operation Reports'];
    }
    // Radiology
    if ($menu == User::MAIN_RADIOLOGY) {
        $defaultRoute = route('radiology.category.index');
        $subMenus = ['Radiology Categories', 'Radiology Tests'];
    }
    // Service
    if ($menu == User::MAIN_SERVICE) {
        $defaultRoute = route('services.index');
        $subMenus = ['Insurances', 'Packages', 'Services', 'Ambulances', 'Ambulance Calls'];
    }
    // Sms/Mail
    if ($menu == User::MAIN_SMS_MAIL) {
        $defaultRoute = route('sms.index');
        $subMenus = ['SMS', 'Mail'];
    }

    //doctor role bed management routes
    if ($menu == User::MAIN_DOCTOR_BED_MGT) {
        $defaultRoute = route('bed-assigns.index');
        $subMenus = ['Bed Assigns'];
    }
    //    document doctore
    if ($menu == User::MAIN_DOCTOR_PATIENT_CASE) {
        $defaultRoute = route('patients.index');
        $subMenus = ['Patient Admissions'];
    }
    if ($menu == User::MAIN_CASE_MANGER_PATIENT_CASE) {
        $defaultRoute = route('patient-cases.index');
        $subMenus = ['Cases', 'Patient Admissions'];
    }
    if ($menu == User::MAIN_CASE_MANGER_SERVICE) {
        $defaultRoute = route('ambulances.index');
        $subMenus = ['Ambulances', 'Ambulance Calls'];
    }
    if ($menu == User::MAIN_ACCOUNT_MANAGER_MGT) {
        $defaultRoute = route('accounts.index');
        $subMenus = ['Accounts', 'Employee Payrolls', 'Invoices', 'Payments', 'Bills'];
    }
    if ($menu == User::MAIN_VACCINATION_MGT) {
        $defaultRoute = route('vaccinated-patients.index');
        $subMenus = ['Vaccinated Patients', 'Vaccinations'];
    }

    $allDisabled = \App\Models\Module::whereIn('name', $subMenus)
        ->where('is_active', true)
        ->get()
        ->filter(fn ($module) => canAccessRoute($module->route))
        ->values();

    if ($allDisabled->isEmpty()) {
        return false;
    }
    // the pharmacy opens on its product list when it is available
    if ($menu == User::MAIN_MEDICINES && ($products = $allDisabled->firstWhere('name', 'Medicines'))) {
        return route($products->route);
    }

    if ($allDisabled->count() != 2) {
        return route($allDisabled->last()->route);
    }
    if ($defaultRoute = route('accounts.index')) {
        return route($allDisabled->last()->route);
    }
    return $defaultRoute;
}

function redirectToDashboard(): string
{
    $user = Auth::user();
    if ($user->hasRole('Admin')) {
        return 'dashboard';
    } elseif ($user->hasRole(['Receptionist'])) {
        return 'appointments';
    } elseif ($user->hasRole(['Doctor', 'Case Manager', 'Lab Technician', 'Pharmacist'])) {
        return 'employee/doctor';
    } elseif ($user->hasRole(['Patient'])) {
        return 'appointments';
    } elseif ($user->hasRole(['Nurse'])) {
        return 'bed-types';
    } elseif ($user->hasRole(['Accountant'])) {
        return 'accounts';
    }

    // Custom role: the first active module list page its permissions allow
    // (pages open to all staff, like the notice board, are the fallback).
    $module = \App\Models\Module::where('is_active', true)->orderBy('id')->get()
        ->first(function ($module) {
            $route = \Illuminate\Support\Facades\Route::getRoutes()->getByName($module->route);

            return $route
                && (\App\Utils\RouteAccess::permission($route)[1] ?? null) === 'list'
                && ! \App\Utils\RouteAccess::isOpenToStaff(\App\Utils\RouteAccess::defaultRoles($route) ?? [])
                && canAccessRoute($module->route);
        });
    if ($module) {
        return ltrim(parse_url(route($module->route), PHP_URL_PATH), '/');
    }

    return 'employee/notice-board';
}

/**
 * @return array
 */
function roles()
{
    return Department::orderBy('name')->pluck('name', 'id')->toArray();
}

function checkDoctorSchedule()
{
    if (getLoggedInUser()->hasRole('Doctor')) {
        $checkDoctorId = Doctor::where('user_id', getLoggedInUserId())->first();

        return Schedule::where('doctor_id', $checkDoctorId->id)->get();
    }
}

/**
 * return avatar full url.
 *
 * @param  int  $userId
 * @param  string  $name
 */
function getApiUserImageInitial($userId, $name): string
{
    return getAvatarUrl() . "?name=$name&size=100&rounded=true&color=fff&background=" . getRandomColor($userId);
}

function generateUniquePurchaseNumber()
{
    return generateCustomSerialNumber(PurchaseMedicine::class, 'purchase_no');

}

function generateUniqueBillNumber()
{
    return generateCustomSerialNumber(MedicineBill::class, 'bill_number');
}

function getCurrencyFormat($amount): string
{
    return formatMoney($amount);
}

/**
 * @return bool
 */
function canAccessRecord($model, $id)
{
    $recordExists = $model::where('id', $id)->exists();

    if ($recordExists) {
        return true;
    }

    return false;
}

function getDoctorSchedule()
{
    $schedule =  Schedule::with('doctor')->where('doctor_id', getLoggedInUser()->owner_id)->first();
    $scheduleDay = ScheduleDay::whereDoctorId(getLoggedInUser()->owner_id)->first();
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $doctor = Doctor::whereUserId(getLoggedInUserId())->first();

    if (empty($schedule) || !isset($schedule)) {
        $schedule = Schedule::create([
            'doctor_id' => $doctor->id,
            'per_patient_time' => '01:00:00',
        ]);
    }

    if (!isset($scheduleDay) || empty($scheduleDay)) {
        foreach ($days as $scheduleDay) {
            ScheduleDay::create([
                'doctor_id' => $doctor->id,
                'schedule_id' => $schedule->id,
                'available_on' => $scheduleDay,
                'available_from' => '10:00:00',
                'available_to' => '19:30:00',
            ]);
        }
    }

    return $schedule->id;
}

function isZoomTokenExpire()
{
    $isExpired = false;
    $zoomOAuth = ZoomOAuth::where('user_id', Auth::id())->first();
    $currentTime = Carbon::now();

    if (! isset($zoomOAuth) || $zoomOAuth->updated_at < $currentTime->subMinutes(57)) {
        $isExpired = true;
    }

    return $isExpired;
}

function getWeekDate(): string
{
    $date = Carbon::now();
    $startOfWeek = $date->startOfWeek()->subDays(1);
    $startDate = $startOfWeek->format('Y-m-d');
    $endOfWeek = $startOfWeek->addDays(6);
    $endDate = $endOfWeek->format('Y-m-d');

    return $startDate . ' - ' . $endDate;
}

function getPaymentCredentials($key)
{
    $credentialValue = '';

    $query = Setting::pluck('value', 'key')->toArray();

    if (!empty($query)) {
        $credentialValue = $query[$key];
    }

    return $credentialValue;
}

if (!function_exists('getPaymentTypes')) {
    function getPaymentTypes()
    {
        $paymentTypeArray = [];
        $stripeCheck = getPaymentCredentials('stripe_enable');
        $razorpayCheck = getPaymentCredentials('razorpay_enable');
        $flutterwaveCheck = getPaymentCredentials('flutterwave_enable');
        $phonePayCheck = getPaymentCredentials('phone_pe_enable');
        $paystackCheck = getPaymentCredentials('paystack_enable');

        if (!empty($stripeCheck)) {
            $paymentTypeArray[0] = 'Stripe';
        }
        if (!empty($razorpayCheck)) {
            $paymentTypeArray[2] = 'Razorpay';
        }

        if (!empty($flutterwaveCheck)) {
            $paymentTypeArray[8] = 'FlutterWave';
        }
        if (!empty($phonePayCheck)) {
            $paymentTypeArray[5] = 'PhonePe';
        }

        if (!empty($paystackCheck)) {
            $paymentTypeArray[3] = 'Paystack';
        }
        $paymentTypeArray[1] = 'Manually';

        return $paymentTypeArray;
    }
}

if (!function_exists('getIpdPaymentTypes')) {
    function getIpdPaymentTypes()
    {
        $ipdPaymentTypes = [];
        $stripe = getPaymentCredentials('stripe_enable');
        $razorpay = getPaymentCredentials('razorpay_enable');
        $flutterwave = getPaymentCredentials('flutterwave_enable');
        $phonePay = getPaymentCredentials('phone_pe_enable');
        $paystack = getPaymentCredentials('paystack_enable');

        if (!empty($stripe)) {
            $ipdPaymentTypes[3] = 'Stripe';
        }
        if (!empty($razorpay)) {
            $ipdPaymentTypes[4] = 'Razorpay';
        }
        if (!empty($paystack)) {
            $ipdPaymentTypes[6] = 'Paystack';
        }
        if (!empty($phonePay)) {
            $ipdPaymentTypes[5] = 'PhonePe';
        }
        if (!empty($flutterwave)) {
            $ipdPaymentTypes[8] = 'FlutterWave';
        }
        return \App\Models\PaymentMethod::options() + $ipdPaymentTypes;
    }
}

if (!function_exists('getPurchaseMedicinePaymentTypes')) {
    function getPurchaseMedicinePaymentTypes()
    {
        $paymentTypeArray = [];
        $stripeCheck = getPaymentCredentials('stripe_enable');
        $razorpayCheck = getPaymentCredentials('razorpay_enable');
        $paystackCheck = getPaymentCredentials('paystack_enable');
        $phonePe = getPaymentCredentials('phone_pe_enable');
        $flutterWave = getPaymentCredentials('flutterwave_enable');

        $paymentTypeArray[0] = 'Cash';
        $paymentTypeArray[1] = 'Cheque';

        if (!empty($stripeCheck)) {
            $paymentTypeArray[5] = 'Stripe';
        }
        if (!empty($razorpayCheck)) {
            $paymentTypeArray[2] = 'Razorpay';
        }
        if (!empty($paystackCheck)) {
            $paymentTypeArray[3] = 'Paystack';
        }
        if (!empty($phonePe)) {
            $paymentTypeArray[4] = 'PhonePe';
        }
        if (!empty($flutterWave)) {
            $paymentTypeArray[6] = 'FlutterWave';
        }

        return $paymentTypeArray;
    }
}
if (!function_exists('getAppointmentPaymentTypes')) {
    function getAppointmentPaymentTypes()
    {
        $ipdPaymentTypes = [];
        $stripe = getPaymentCredentials('stripe_enable');
        $razorpay = getPaymentCredentials('razorpay_enable');
        $paypal = getPaymentCredentials('paypal_enable');
        $phonePe = getPaymentCredentials('phone_pe_enable');
        $flutterwave = getPaymentCredentials('flutterwave_enable');
        $payStack = getPaymentCredentials('paystack_enable');

        // Counter methods from Settings > Master Lists, then the enabled gateways.
        $ipdPaymentTypes = \App\Models\PaymentMethod::options();

        if (!empty($stripe)) {
            $ipdPaymentTypes[3] = 'Stripe';
        }
        if (!empty($razorpay)) {
            $ipdPaymentTypes[4] = 'Razorpay';
        }
        if (!empty($flutterwave)) {
            $ipdPaymentTypes[8] = 'FlutterWave';
        }
        if (!empty($phonePe)) {
            $ipdPaymentTypes[7] = 'PhonePe';
        }
        if (!empty($paypal)) {
            $ipdPaymentTypes[5] = 'Paypal';
        }
        if (!empty($payStack)) {
            $ipdPaymentTypes[9] = 'PayStack';
        }

        return $ipdPaymentTypes;
    }
}

if (!function_exists('getEditAppointmentPaymentTypes')) {
    function getEditAppointmentPaymentTypes($currentCode = null)
    {
        $types = \App\Models\PaymentMethod::options([], $currentCode);
        // Appointments saved before the list existed may hold the old "Other" (6).
        if ((int) $currentCode === \App\Models\Appointment::OTHER) {
            $types[\App\Models\Appointment::OTHER] = 'Other';
        }

        return $types;
    }
}

/**
 * @return array
 */
function getPayPalSupportedCurrencies()
{
    return [
        'AUD',
        'BRL',
        'CAD',
        'CNY',
        'CZK',
        'DKK',
        'EUR',
        'HKD',
        'HUF',
        'ILS',
        'JPY',
        'MYR',
        'MXN',
        'TWD',
        'NZD',
        'NOK',
        'PHP',
        'PLN',
        'GBP',
        'RUB',
        'SGD',
        'SEK',
        'CHF',
        'THB',
        'USD',
    ];
}


function getSelectedPaymentGateway($keyName)
{
    $key = $keyName;
    static $settingValues;

    if (isset($settingValues[$key])) {
        return $settingValues[$key];
    }
    /** @var Setting $setting */
    $setting = Setting::where('key', '=', $keyName)->first();

    if (isset($setting->value) && $setting->value !== '') {
        $settingValues[$key] = $setting->value;
    } else {
        $envKey = strtoupper($key);
        $settingValues[$key] = env($envKey);
    }

    return $settingValues[$key];
}

function getPayStackSupportedCurrencies()
{
    return ['USD', 'GHS', 'NGN', 'ZAR', 'KES'];
}

function getFlutterWaveSupportedCurrencies()
{
    return ['GBP', 'CAD', 'XAF', 'CLP', 'COP', 'EGP', 'EUR', 'GHS', 'GNF', 'KES', 'MWK', 'MAD', 'NGN', 'RWF', 'SLL', 'STD', 'ZAR', 'TZS', 'UGX', 'USD', 'XOF', 'ZMW'];
}

if (!function_exists('getGoogleJsonFilePath')) {
    function getGoogleJsonFilePath()
    {
        $googleJsonFilePath = Doctor::whereUserId(Auth::id())->value('google_json_file_path');

        if (!empty($googleJsonFilePath)) {
            return $googleJsonFilePath;
        }

        return null;
    }
}


if (!function_exists('localization')) {
    function localization($translate_key, $data)
    {
        if (is_string($data)) {
            return __('messages.' . $translate_key . '.' . $data);
        } else {
            $translatedDataArr = collect($data)->map(function ($value) use ($translate_key) {
                return __('messages.' . $translate_key . '.' . $value);
            });
            return $translatedDataArr;
        }
    }
}

if (!function_exists('billStatus')) {
    function billStatus()
    {
        $paymentStatus = [
            1 => __('messages.bill.approved'),
            2 => __('messages.bill.rejected'),
        ];
        return $paymentStatus;
    }
}

if (!function_exists('moduleExists')) {
    function moduleExists($moduleName)
    {
        $addOn = AddOn::where('name', $moduleName)->where('status', 1)->first();
        if (File::exists(base_path('Modules/' . $moduleName . '/composer.json')) && $addOn) {
            return true;
        }

        return false;
    }
}

if (!function_exists('isModuleInstalled')) {
    function isModuleInstalled($moduleName)
    {
        if (File::exists(base_path('Modules/' . $moduleName . '/composer.json'))) {
            return true;
        }

        return false;
    }
}

if (!function_exists('generateCustomSerialNumber')) {
    function generateCustomSerialNumber($modelClass, $fieldName)
    {
        // patients, consultations, stays, pharmacy bills and purchases: PREFIX-YEAR-0001 (Settings > General)
        $yearly = [\App\Models\Patient::class => 'patient', \App\Models\OpdPatientDepartment::class => 'opd', \App\Models\IpdPatientDepartment::class => 'ipd',
            MedicineBill::class => 'pharmacy_bill', PurchaseMedicine::class => 'purchase'];
        if (isset($yearly[$modelClass])) {
            return \App\Utils\DocumentNumber::next($yearly[$modelClass], $modelClass, $fieldName);
        }

        $settings = Setting::pluck('value', 'key')->toArray();

        $customSrNoEnable = $settings['custom_sr_no_enable'] ?? 0;
        $customPrefixRaw = trim($settings['custom_serial_prefix'] ?? '');

        preg_match('/\d+$/', $customPrefixRaw, $matches);
        $customStartNumber = $matches[0] ?? '1';

        $customPrefix = preg_replace('/\d+$/', '', $customPrefixRaw);

        if ($customSrNoEnable && !empty($customPrefix)) {

            $latestRecord = $modelClass::where($fieldName, 'LIKE', $customPrefix . '%')
                ->orderByRaw("CAST(REGEXP_SUBSTR($fieldName, '[0-9]+$') AS UNSIGNED) DESC")
                ->first();

            if ($latestRecord) {
                $latestNumber = $latestRecord->$fieldName;

                if (preg_match('/(\d+)$/', $latestNumber, $matches)) {
                    $numberPart = $matches[1];
                    $numberLength = strlen($numberPart);

                    $incrementedNumber = str_pad(
                        ((int)$numberPart + 1),
                        $numberLength,
                        '0',
                        STR_PAD_LEFT
                    );

                    $newSerial = preg_replace('/(\d+)$/', $incrementedNumber, $latestNumber);
                } else {
                    $newSerial = $customPrefix . $customStartNumber;
                }
            } else {
                $newSerial = $customPrefix . $customStartNumber;
            }
        } else {
            if ($modelClass === MedicineBill::class) {
                do {
                    $code = random_int(1000, 9999);
                } while ($modelClass::where($fieldName, '=', 'BIL' . $code)->exists());

                return 'BIL' . $code;
            } else {
                do {
                    $newSerial = strtoupper(Str::random(8));
                } while ($modelClass::where($fieldName, $newSerial)->exists());
            }
        }

        return $newSerial;
    }
}

if (! function_exists('canAccessRoute')) {
    /**
     * Whether the logged-in user may open the named route, according to the
     * permissions set on the Roles screen. Used to hide menu items and buttons.
     */
    function canAccessRoute(string $routeName): bool
    {
        $route = \Illuminate\Support\Facades\Route::getRoutes()->getByName($routeName);
        $user = Auth::user();

        return $route !== null && $user !== null && \App\Utils\RouteAccess::allows($user, $route);
    }
}

if (! function_exists('hasCustomRole')) {
    /**
     * True for users whose role was created on the Roles screen (no built-in role).
     * They get the full menu, filtered by their permissions.
     */
    function hasCustomRole(): bool
    {
        $user = Auth::user();

        return $user !== null && ! $user->hasAnyRole(\App\Utils\RouteAccess::builtInRoles());
    }
}

/** A new password typed on a staff edit form replaces the old one; left empty, the current one is kept. */
function applyNewPassword(?User $user, array &$input): void
{
    $password = $input['password'] ?? null;
    unset($input['password'], $input['password_confirmation']);
    if ($user && filled($password)) {
        $user->forceFill(['password' => \Illuminate\Support\Facades\Hash::make($password)])->save();
    }
}

if (! function_exists('versionedAsset')) {
    /**
     * Link to a public file with its change time (?v=...), so browsers may keep it for a long
     * time and still fetch the new file right after an update.
     */
    function versionedAsset(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }
}
