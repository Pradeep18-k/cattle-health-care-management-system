<?php

function next_vaccination_date(?string $vaccinationDate): ?DateTimeImmutable
{
    if (!$vaccinationDate) {
        return null;
    }

    $datePart = substr($vaccinationDate, 0, 10);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $datePart);
    $errors = DateTimeImmutable::getLastErrors();

    if (!$date || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return null;
    }

    return $date->modify('+6 months');
}

function format_next_vaccination_date(?string $vaccinationDate): string
{
    $nextDate = next_vaccination_date($vaccinationDate);

    return $nextDate ? $nextDate->format('d M Y') : '-';
}
