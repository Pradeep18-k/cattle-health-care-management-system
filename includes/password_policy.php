<?php

const PASSWORD_POLICY_MESSAGE = 'Password must be at least 8 characters and include at least one uppercase letter, one lowercase letter, one digit, and one special character.';
const PASSWORD_POLICY_PATTERN = '(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}';

function is_valid_password_policy(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password)
        && preg_match('/[^A-Za-z0-9]/', $password);
}
