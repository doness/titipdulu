<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Copy;

/**
 * Validasi dan pemformatan atribut listing secara dinamis berdasarkan games.attribute_schema.
 */
final class AttributeSchemaService
{
    /**
     * @param array<string, mixed> $game Baris game terhidrasi (allowed_delivery_methods & attribute_schema berupa array)
     * @param array<string, mixed> $rawAttributes Input dari $_POST['attributes']
     * @return array{ok: bool, attributes: array<string, mixed>, errors: array<string, string>, city: ?string}
     */
    public function validate(array $game, string $type, string $deliveryMethod, array $rawAttributes): array
    {
        $errors = [];
        $cleaned = [];

        $allowedMethods = is_array($game['allowed_delivery_methods'] ?? null)
            ? $game['allowed_delivery_methods']
            : [];

        if (!in_array($deliveryMethod, $allowedMethods, true)) {
            $errors['delivery_method'] = Copy::get('listing.err_delivery_not_allowed');
        }

        if ($type === 'akun' && $deliveryMethod !== 'account_credentials') {
            $errors['delivery_method'] = Copy::get('listing.err_akun_must_credentials');
        }
        if (($type === 'item' || $type === 'koin') && $deliveryMethod === 'account_credentials') {
            $errors['delivery_method'] = Copy::get('listing.err_item_no_credentials');
        }

        $schema = is_array($game['attribute_schema'] ?? null) ? $game['attribute_schema'] : [];
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : [];

        // Pertama, bersihkan semua nilai mentah
        foreach ($fields as $field) {
            $name = (string) ($field['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $rawVal = $rawAttributes[$name] ?? '';
            $cleaned[$name] = is_scalar($rawVal) ? trim((string) $rawVal) : '';
        }

        // Kedua, validasi aturan per field (termasuk show_for_types dan required_when)
        foreach ($fields as $field) {
            $name = (string) ($field['name'] ?? '');
            $label = (string) ($field['label'] ?? $name);
            $fieldType = (string) ($field['type'] ?? 'text');
            if ($name === '') {
                continue;
            }

            if (is_array($field['show_for_types'] ?? null) && !in_array($type, $field['show_for_types'], true)) {
                unset($cleaned[$name]);
                continue;
            }

            $value = (string) ($cleaned[$name] ?? '');
            $isRequired = !empty($field['required']);

            if (!$isRequired && is_array($field['required_when'] ?? null)) {
                $depField = (string) ($field['required_when']['field'] ?? '');
                $depIn = is_array($field['required_when']['in'] ?? null) ? $field['required_when']['in'] : [];
                $depVal = (string) ($cleaned[$depField] ?? '');
                if ($depField !== '' && in_array($depVal, $depIn, true)) {
                    $isRequired = true;
                }
            }

            if ($isRequired && $value === '') {
                $errors['attr_' . $name] = Copy::get('listing.err_attr_required', ['label' => $label]);
                continue;
            }

            if ($value === '') {
                unset($cleaned[$name]);
                continue;
            }

            if ($fieldType === 'select') {
                $validValues = [];
                foreach (($field['options'] ?? []) as $opt) {
                    if (is_array($opt) && isset($opt['value'])) {
                        $validValues[] = (string) $opt['value'];
                    }
                }
                if (!in_array($value, $validValues, true)) {
                    $errors['attr_' . $name] = Copy::get('listing.err_attr_invalid', ['label' => $label]);
                }
            } elseif ($fieldType === 'number') {
                if (!preg_match('/^\d+$/', $value)) {
                    $errors['attr_' . $name] = Copy::get('listing.err_attr_number', ['label' => $label]);
                } else {
                    $num = (int) $value;
                    if (isset($field['min']) && $num < (int) $field['min']) {
                        $errors['attr_' . $name] = Copy::get('listing.err_attr_min', [
                            'label' => $label,
                            'min' => (string) (int) $field['min'],
                        ]);
                    }
                    if (isset($field['max']) && $num > (int) $field['max']) {
                        $errors['attr_' . $name] = Copy::get('listing.err_attr_max', [
                            'label' => $label,
                            'max' => (string) (int) $field['max'],
                        ]);
                    }
                    $cleaned[$name] = $num;
                }
            } elseif ($fieldType === 'text' && mb_strlen($value) > 150) {
                $errors['attr_' . $name] = Copy::get('listing.err_attr_too_long', ['label' => $label]);
            } elseif ($fieldType === 'textarea' && mb_strlen($value) > 600) {
                $errors['attr_' . $name] = Copy::get('listing.err_attr_too_long', ['label' => $label]);
            }
        }

        $city = isset($cleaned['city']) && is_string($cleaned['city']) && $cleaned['city'] !== ''
            ? $cleaned['city']
            : null;

        return [
            'ok' => $errors === [],
            'attributes' => $cleaned,
            'errors' => $errors,
            'city' => $city,
        ];
    }

    /**
     * Mengubah attributes JSONB menjadi pasangan label => nilai yang ramah dibaca sesuai attribute_schema.
     *
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $attributes
     * @return list<array{label: string, value: string}>
     */
    public function formatForDisplay(array $schema, array $attributes, ?string $listingType = null): array
    {
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : [];
        $rows = [];

        foreach ($fields as $field) {
            $name = (string) ($field['name'] ?? '');
            if ($name === '' || !array_key_exists($name, $attributes) || $attributes[$name] === '' || $attributes[$name] === null) {
                continue;
            }
            if ($listingType !== null && is_array($field['show_for_types'] ?? null) && !in_array($listingType, $field['show_for_types'], true)) {
                continue;
            }

            $label = (string) ($field['label'] ?? $name);
            $val = (string) $attributes[$name];

            if (($field['type'] ?? '') === 'select' && is_array($field['options'] ?? null)) {
                foreach ($field['options'] as $opt) {
                    if (is_array($opt) && (string) ($opt['value'] ?? '') === $val) {
                        $val = (string) ($opt['label'] ?? $val);
                        break;
                    }
                }
            }

            $rows[] = ['label' => $label, 'value' => $val];
        }

        return $rows;
    }

    /**
     * Mengambil daftar field yang ditandai filterable: true untuk panel filter jelajah.
     *
     * @param array<string, mixed> $schema
     * @return list<array<string, mixed>>
     */
    public function filterableFields(array $schema): array
    {
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : [];
        $result = [];
        foreach ($fields as $field) {
            if (!empty($field['filterable'])) {
                $result[] = $field;
            }
        }
        return $result;
    }
}
