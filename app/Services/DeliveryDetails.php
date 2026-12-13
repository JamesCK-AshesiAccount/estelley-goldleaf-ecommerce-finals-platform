<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\ValidationException;

// I used AI explanations and suggestions to help with this part: validation. Collect delivery information, not medical details.
final class DeliveryDetails
{
    public static function validate(array $input): array
    {
        $data = [];
        $errors = [];
        foreach (['recipient_name' => [2, 100], 'phone' => [9, 25], 'address' => [8, 300], 'city' => [2, 100], 'delivery_notes' => [0, 500]] as $key => [$min, $max]) {
            $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
            $data[$key] = $value;
            if ((isset($input[$key]) && !is_string($input[$key])) || mb_strlen($value) < $min || mb_strlen($value) > $max || preg_match('/[\x00-\x1f\x7f]/', $value)) {
                $errors[$key] = 'Please check ' . str_replace('_', ' ', $key) . '.';
            }
        }
        if (!preg_match('/^\+?[0-9][0-9 ()-]{7,23}$/D', $data['phone'])
            || strlen(preg_replace('/[^0-9]/', '', $data['phone'])) < 9) $errors['phone'] = 'Enter a valid delivery contact number.';
        if (($input['region'] ?? null) !== 'Greater Accra') $errors['region'] = 'Delivery is currently limited to Greater Accra.';
        $data['region'] = 'Greater Accra';
        if ($errors) throw new ValidationException($errors);
        return $data;
    }
}
