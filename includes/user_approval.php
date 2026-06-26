<?php

function ensure_user_approval_schema(mysqli $conn): void
{
    static $checked = false;

    if ($checked) {
        return;
    }
    $checked = true;

    $hasApprovalStatus = false;
    $hasApprovedAt = false;
    $hasRejectedAt = false;

    $result = $conn->query("SHOW COLUMNS FROM users");
    if ($result instanceof mysqli_result) {
        while ($column = $result->fetch_assoc()) {
            $field = $column['Field'] ?? '';
            if ($field === 'approval_status') {
                $hasApprovalStatus = true;
            } elseif ($field === 'approved_at') {
                $hasApprovedAt = true;
            } elseif ($field === 'rejected_at') {
                $hasRejectedAt = true;
            }
        }
        $result->close();
    }

    if (!$hasApprovalStatus) {
        $conn->query(
            "ALTER TABLE users
             ADD COLUMN approval_status ENUM('approved','pending','rejected')
             NOT NULL DEFAULT 'approved' AFTER role"
        );
    }

    if (!$hasApprovedAt) {
        $conn->query(
            "ALTER TABLE users
             ADD COLUMN approved_at TIMESTAMP NULL DEFAULT NULL AFTER approval_status"
        );
    }

    if (!$hasRejectedAt) {
        $conn->query(
            "ALTER TABLE users
             ADD COLUMN rejected_at TIMESTAMP NULL DEFAULT NULL AFTER approved_at"
        );
    }

    $conn->query(
        "UPDATE users
         SET approval_status = 'approved',
             approved_at = COALESCE(approved_at, created_at, NOW()),
             rejected_at = NULL
         WHERE role = 'admin'"
    );

    $conn->query(
        "UPDATE users
         SET approved_at = COALESCE(approved_at, created_at, NOW())
         WHERE approval_status = 'approved' AND approved_at IS NULL"
    );
}
