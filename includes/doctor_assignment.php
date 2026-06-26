<?php

function normalize_area_name(string $value): string
{
    $value = preg_replace('/\s+/', ' ', trim($value));
    return strtolower((string) $value);
}

function find_assigned_vet_for_area(mysqli $conn, string $district, string $taluk = ''): ?array
{
    $district_normalized = normalize_area_name($district);
    $taluk_normalized = normalize_area_name($taluk);

    if ($district_normalized === '') {
        return null;
    }

    $stmt = $conn->prepare(
        "SELECT daa.assignment_id,
                daa.district,
                daa.taluk,
                daa.vet_id,
                u.name AS vet_name,
                d.clinic_name
         FROM doctor_area_assignments daa
         JOIN users u ON daa.vet_id = u.user_id
         LEFT JOIN doctors d ON d.user_id = u.user_id
         WHERE daa.district_normalized = ?
           AND u.role = 'vet'
           AND (daa.taluk_normalized = ? OR daa.taluk_normalized = '')
         ORDER BY CASE WHEN daa.taluk_normalized = ? THEN 0 ELSE 1 END,
                  daa.assignment_id DESC
         LIMIT 1"
    );
    $stmt->bind_param('sss', $district_normalized, $taluk_normalized, $taluk_normalized);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    return $result;
}
