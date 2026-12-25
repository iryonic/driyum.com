<?php
/**
 * Shared Industry-Standard Shipping & Contact Validation for Checkout & Payment APIs.
 */

function driyum_indian_states_list(): array {
    return [
        'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
        'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka',
        'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya',
        'Mizoram', 'Nagaland', 'Odisha', 'Punjab', 'Rajasthan', 'Sikkim',
        'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand',
        'West Bengal', 'Andaman and Nicobar Islands', 'Chandigarh',
        'Dadra and Nagar Haveli and Daman and Diu', 'Delhi',
        'Jammu & Kashmir', 'Ladakh', 'Lakshadweep', 'Puducherry',
    ];
}

function driyum_normalize_spaces(string $value): string {
    return trim(preg_replace('/\s+/', ' ', $value));
}

function driyum_normalize_indian_phone(string $phone): string {
    $digits = preg_replace('/\D+/', '', $phone);
    if (strlen($digits) === 12 && strpos($digits, '91') === 0) {
        return substr($digits, 2);
    }
    if (strlen($digits) === 11 && strpos($digits, '0') === 0) {
        return substr($digits, 1);
    }
    return $digits;
}

function driyum_validate_shipping_data(array $input): array {
    $errors = [];

    $email = strtolower(trim((string)($input['email'] ?? '')));
    $phone_raw = driyum_normalize_spaces((string)($input['phone'] ?? ''));
    $first_name = driyum_normalize_spaces((string)($input['first_name'] ?? ''));
    $last_name = driyum_normalize_spaces((string)($input['last_name'] ?? ''));
    $address = driyum_normalize_spaces((string)($input['address'] ?? ''));
    $city = driyum_normalize_spaces((string)($input['city'] ?? ''));
    $state = driyum_normalize_spaces((string)($input['state'] ?? ''));
    $zip = preg_replace('/\s+/', '', (string)($input['zip'] ?? ''));

    // 1. Email
    if ($email === '') {
        $errors['email'] = 'Email address is required for order updates and invoices.';
    } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address (e.g. name@example.com).';
    }

    // 2. Indian Mobile Number
    $phone_digits = driyum_normalize_indian_phone($phone_raw);
    if ($phone_raw === '') {
        $errors['phone'] = 'Mobile number is required for courier coordination.';
    } elseif (!preg_match('/^[6-9][0-9]{9}$/', $phone_digits) || preg_match('/^(\d)\1{9}$/', $phone_digits)) {
        $errors['phone'] = 'Enter a valid 10-digit Indian mobile number starting with 6–9.';
    }

    // 3. First & Last Name
    $name_len = function (string $s): int {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
    };

    if ($first_name === '') {
        $errors['first_name'] = 'First name is required.';
    } elseif ($name_len($first_name) < 2 || $name_len($first_name) > 60 || !preg_match('/^[\p{L}][\p{L}\s\'.-]{1,59}$/u', $first_name) || preg_match_all('/\p{L}/u', $first_name) < 2) {
        $errors['first_name'] = 'Enter a valid first name (letters only, at least 2 characters).';
    }

    if ($last_name === '') {
        $errors['last_name'] = 'Last name is required.';
    } elseif ($name_len($last_name) < 2 || $name_len($last_name) > 60 || !preg_match('/^[\p{L}][\p{L}\s\'.-]{1,59}$/u', $last_name) || preg_match_all('/\p{L}/u', $last_name) < 2) {
        $errors['last_name'] = 'Enter a valid last name (letters only, at least 2 characters).';
    }

    // 4. Street Address
    if ($address === '') {
        $errors['address'] = 'Street address is required.';
    } elseif ($name_len($address) < 8 || $name_len($address) > 250 || !preg_match('/\p{L}{2,}/u', $address)) {
        $errors['address'] = 'Enter a complete delivery address (house/flat no., street & locality, min 8 characters).';
    }

    // 5. City
    if ($city === '') {
        $errors['city'] = 'City or town is required.';
    } elseif ($name_len($city) < 2 || $name_len($city) > 80 || !preg_match('/^[\p{L}][\p{L}\s\'.-]{1,79}$/u', $city)) {
        $errors['city'] = 'Enter a valid city or town name.';
    }

    // 6. State / UT
    if ($state === '') {
        $errors['state'] = 'State or Union Territory is required.';
    } elseif ($name_len($state) < 2 || $name_len($state) > 80 || !preg_match('/^[\p{L}][\p{L}\s&\'.-]{1,79}$/u', $state)) {
        $errors['state'] = 'Enter a valid State or Union Territory name.';
    }

    // 7. Indian 6-digit PIN Code
    if ($zip === '') {
        $errors['zip'] = '6-digit PIN code is required to calculate delivery options.';
    } elseif (!preg_match('/^[1-9][0-9]{5}$/', $zip)) {
        $errors['zip'] = 'Enter a valid 6-digit Indian PIN code (first digit 1–9).';
    }

    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'summary_error' => !empty($errors) ? reset($errors) : '',
        'clean' => [
            'email' => $email,
            'phone' => $phone_raw !== '' ? $phone_raw : $phone_digits,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'address' => $address,
            'city' => $city,
            'state' => $state,
            'zip' => $zip,
        ],
    ];
}
