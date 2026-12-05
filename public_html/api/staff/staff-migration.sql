CREATE TABLE IF NOT EXISTS staff_profiles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    employee_number VARCHAR(64) NULL,
    department VARCHAR(100) NULL,
    designation VARCHAR(100) NULL,
    employment_type VARCHAR(32) NOT NULL DEFAULT 'full_time',
    joining_date DATE NULL,
    employment_status VARCHAR(32) NOT NULL DEFAULT 'active',
    emergency_contact VARCHAR(255) NULL,
    address TEXT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_staff_profiles_user (user_id),
    UNIQUE KEY uq_staff_profiles_employee (employee_number),
    KEY idx_staff_profiles_department_status (department, employment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_shifts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    staff_user_id INT UNSIGNED NOT NULL,
    shift_date DATE NOT NULL,
    shift_type VARCHAR(32) NOT NULL,
    start_time TIME NULL,
    end_time TIME NULL,
    department VARCHAR(100) NULL,
    assigned_location VARCHAR(255) NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'scheduled',
    notes TEXT NULL,
    assigned_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_staff_shifts_user_date (staff_user_id, shift_date),
    KEY idx_staff_shifts_department_date (department, shift_date),
    KEY idx_staff_shifts_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_attendance (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    staff_user_id INT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    check_in_at DATETIME NULL,
    check_out_at DATETIME NULL,
    attendance_status VARCHAR(32) NOT NULL DEFAULT 'present',
    late_minutes INT UNSIGNED NOT NULL DEFAULT 0,
    work_duration_minutes INT UNSIGNED NULL,
    recorded_by INT UNSIGNED NULL,
    correction_reason TEXT NULL,
    original_check_in_at DATETIME NULL,
    original_check_out_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_staff_attendance_user_date (staff_user_id, attendance_date),
    KEY idx_staff_attendance_date_status (attendance_date, attendance_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_leave_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    staff_user_id INT UNSIGNED NOT NULL,
    leave_type VARCHAR(64) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason TEXT NULL,
    approval_status VARCHAR(32) NOT NULL DEFAULT 'pending',
    approved_by INT UNSIGNED NULL,
    approval_date DATETIME NULL,
    rejection_reason TEXT NULL,
    supporting_document_url VARCHAR(500) NULL,
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_staff_leave_user_dates (staff_user_id, start_date, end_date),
    KEY idx_staff_leave_status (approval_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
