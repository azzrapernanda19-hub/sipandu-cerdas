<?php

namespace App\Core;

/**
 * Validator sederhana untuk input form.
 *
 * Contoh:
 *   $errors = Validator::make($_POST, [
 *       'nama' => 'required|min:3',
 *       'email' => 'required|email',
 *   ]);
 */
class Validator
{
    /**
     * @param array<string,mixed>  $data
     * @param array<string,string> $rules
     * @return array<string,string>
     */
    public static function make(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $rulesList = explode('|', $ruleString);

            foreach ($rulesList as $rule) {
                [$ruleName, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $error = self::apply($field, $value, $ruleName, $param, $data);
                if ($error !== null) {
                    $errors[$field] = $error;
                    break; // satu error per field cukup
                }
            }
        }
        return $errors;
    }

    private static function apply(string $field, $value, string $rule, ?string $param, array $data): ?string
    {
        $label = ucwords(str_replace(['_', '-'], ' ', $field));

        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                    return "{$label} wajib diisi.";
                }
                break;

            case 'email':
                if ($value !== '' && $value !== null && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return "{$label} harus berupa email yang valid.";
                }
                break;

            case 'numeric':
                if ($value !== '' && $value !== null && ! is_numeric($value)) {
                    return "{$label} harus berupa angka.";
                }
                break;

            case 'integer':
                if ($value !== '' && $value !== null && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    return "{$label} harus berupa bilangan bulat.";
                }
                break;

            case 'min':
                if ($value !== '' && $value !== null && mb_strlen((string) $value) < (int) $param) {
                    return "{$label} minimal {$param} karakter.";
                }
                break;

            case 'max':
                if ($value !== '' && $value !== null && mb_strlen((string) $value) > (int) $param) {
                    return "{$label} maksimal {$param} karakter.";
                }
                break;

            case 'in':
                $allowed = explode(',', (string) $param);
                if ($value !== '' && $value !== null && ! in_array((string) $value, $allowed, true)) {
                    return "{$label} tidak valid.";
                }
                break;

            case 'confirmed':
                $confirm = $data[$field . '_confirmation'] ?? null;
                if ((string) $value !== (string) $confirm) {
                    return "Konfirmasi {$label} tidak cocok.";
                }
                break;

            case 'unique':
                // unique:tabel,kolom[,id_kecuali,kolom_id]
                $parts = array_pad(explode(',', (string) $param), 4, null);
                [$table, $column, $exceptId, $idColumn] = $parts;
                $column = $column ?: $field;
                $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = ?";
                $params = [$value];
                if ($exceptId && $idColumn) {
                    $sql .= " AND {$idColumn} <> ?";
                    $params[] = $exceptId;
                }
                $count = (int) Database::scalar($sql, $params);
                if ($count > 0) {
                    return "{$label} sudah dipakai, gunakan yang lain.";
                }
                break;
        }

        return null;
    }
}
