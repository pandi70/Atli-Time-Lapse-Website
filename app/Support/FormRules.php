<?php

namespace App\Support;

/**
 * Shared validation rules for every form on the site and in the admin.
 *
 * The same limits are mirrored in the HTML (minlength / maxlength / pattern),
 * so the browser catches most mistakes before the form is submitted.
 */
class FormRules
{
    /** Letters (any language), spaces, dot, apostrophe, hyphen. */
    public const PERSON_NAME = "/^[\pL\pM\s.'\-]+$/u";

    /** Letters, digits and common business punctuation. */
    public const ORG_NAME = "/^[\pL\pM\pN\s.,&'()\-\/@+#]+$/u";

    /** Letters, spaces and . ' - (cities, countries). */
    public const PLACE = "/^[\pL\pM\s.'\-]+$/u";

    /** Optional +, then digits with spaces, dashes or brackets; 10–15 digits in total. */
    public const PHONE = '/^(?=(?:\D*\d){10,15}\D*$)\+?[0-9\s\-()]+$/';

    public const POSTAL_CODE = '/^[A-Za-z0-9\s\-]{3,10}$/';

    public const SERIAL = '/^[A-Za-z0-9\-\/]+$/';

    public const INVOICE = '/^[A-Za-z0-9\-\/#.]+$/';

    /** name@domain.tld: no spaces, one @, a dot in the domain and a 2+ letter ending. */
    public const EMAIL = '/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9](?:[A-Za-z0-9\-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9\-]*[A-Za-z0-9])?)*\.[A-Za-z]{2,}$/';

    /** Mobile: optional + and country code, 10–15 digits; spaces and hyphens allowed. */
    public const MOBILE = '/^(?=(?:\D*\d){10,15}\D*$)\+?[0-9][0-9\s\-]*$/';

    public const NAME_MAX = 40;

    public const SLUG = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const SKU = '/^[A-Za-z0-9\-_.\/]+$/';

    /** HTML pattern equivalents (the browser adds ^…$ and uses the "v" flag). */
    public const HTML = [
        'person' => "[\\p{L}\\p{M}\\s.'\\-]+",
        'org' => "[\\p{L}\\p{M}\\p{N}\\s.,&'\\(\\)\\-\\/@+#]+",
        'place' => "[\\p{L}\\p{M}\\s.'\\-]+",
        'phone' => '\\+?[0-9\\s\\-\\(\\)]{10,20}',
        'mobile' => '\\+?[0-9][0-9\\s\\-]{9,19}',
        'email' => '[A-Za-z0-9._%+\\-]+@[A-Za-z0-9\\-]+(\\.[A-Za-z0-9\\-]+)*\\.[A-Za-z]{2,}',
        'postal' => '[A-Za-z0-9\\s\\-]{3,10}',
        'serial' => '[A-Za-z0-9\\-\\/]+',
        'invoice' => '[A-Za-z0-9\\-\\/#.]+',
        'slug' => '[a-z0-9]+(-[a-z0-9]+)*',
        'sku' => '[A-Za-z0-9\\-_.\\/]+',
    ];

    public static function personName(bool $required = true): array
    {
        return [self::req($required), 'string', 'min:2', 'max:'.self::NAME_MAX, 'regex:'.self::PERSON_NAME];
    }

    /** Mobile number: 10–15 digits, optional +country code. */
    public static function mobile(bool $required = true): array
    {
        return [self::req($required), 'string', 'max:20', 'regex:'.self::MOBILE];
    }

    public static function orgName(bool $required = true): array
    {
        return [self::req($required), 'string', 'min:2', 'max:150', 'regex:'.self::ORG_NAME];
    }

    public static function email(bool $required = true): array
    {
        return [self::req($required), 'string', 'max:150', 'email:rfc,strict,filter', 'regex:'.self::EMAIL, 'not_regex:/\.\.|@.*@/'];
    }

    public static function phone(bool $required = true): array
    {
        return [self::req($required), 'string', 'max:20', 'regex:'.self::PHONE];
    }

    public static function place(bool $required = true): array
    {
        return [self::req($required), 'string', 'min:2', 'max:100', 'regex:'.self::PLACE];
    }

    public static function message(bool $required = true, int $min = 10, int $max = 5000): array
    {
        return [self::req($required), 'string', 'min:'.$min, 'max:'.$max];
    }

    public static function url(bool $required = false): array
    {
        return [self::req($required), 'string', 'url:http,https', 'max:255'];
    }

    /** Hidden "leave this empty" field; bots that fill every input get rejected. */
    public static function honeypot(): array
    {
        return ['nullable', 'prohibited'];
    }

    public static function messages(): array
    {
        return [
            'name.regex' => 'The name may only contain letters, spaces, dots, apostrophes and hyphens.',
            'first_name.regex' => 'The first name may only contain letters, spaces, dots, apostrophes and hyphens.',
            'last_name.regex' => 'The last name may only contain letters, spaces, dots, apostrophes and hyphens.',
            '*.email' => 'Please enter a valid email address, e.g. name@company.com.',
            'email.regex' => 'Please enter a valid email address, e.g. name@company.com.',
            'business_email.regex' => 'Please enter a valid email address, e.g. name@company.com.',
            '*.not_regex' => 'Please enter a valid email address, e.g. name@company.com.',
            'first_name.max' => 'The first name may not be longer than :max characters.',
            'last_name.max' => 'The last name may not be longer than :max characters.',
            'phone.regex' => 'Please enter a valid mobile number with 10 to 15 digits, e.g. +91 98765 43210.',
            'whatsapp.regex' => 'Please enter a valid WhatsApp number with 10 to 15 digits.',
            'company.regex' => 'The company name contains characters that are not allowed.',
            'company_name.regex' => 'The company name contains characters that are not allowed.',
            'purchased_from.regex' => 'The seller name contains characters that are not allowed.',
            'country.regex' => 'The country may only contain letters, spaces, dots and hyphens.',
            'city.regex' => 'The city may only contain letters, spaces, dots and hyphens.',
            'postal_code.regex' => 'The postal code must be 3 to 10 letters, digits, spaces or hyphens.',
            'serial_number.regex' => 'The serial number may only contain letters, digits, hyphens and slashes.',
            'invoice_number.regex' => 'The invoice number may only contain letters, digits and - / # .',
            'slug.regex' => 'The slug may only contain lowercase letters, digits and single hyphens (e.g. atl4500g).',
            'sku.regex' => 'The SKU may only contain letters, digits and - _ . /',
            '*.url' => 'Please enter a full web address starting with http:// or https://.',
            'purchase_date.before_or_equal' => 'The purchase date cannot be in the future.',
            'purchase_date.after_or_equal' => 'The purchase date must be on or after 1 January 2018.',
            'message.min' => 'Please write at least :min characters so we can help you properly.',
            'requirements.min' => 'Please describe your requirements in at least :min characters.',
            'hp_website.prohibited' => 'Your submission could not be accepted. Please try again.',
        ];
    }

    private static function req(bool $required): string
    {
        return $required ? 'required' : 'nullable';
    }
}
