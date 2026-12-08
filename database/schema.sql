-- Feni Polytechnic Institute — Admission System schema (MySQL 8 / MariaDB, InnoDB, utf8mb4)
-- Statements are separated by ";" at end of line (the installer splits on that).

CREATE TABLE IF NOT EXISTS admins (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(120) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('super_admin','staff') NOT NULL DEFAULT 'staff',
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS departments (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code       VARCHAR(10)  NOT NULL,
    name_en    VARCHAR(120) NOT NULL,
    name_bn    VARCHAR(120) NOT NULL,
    seats      SMALLINT UNSIGNED NULL,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_departments_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shifts (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name_en    VARCHAR(60) NOT NULL,
    name_bn    VARCHAR(60) NOT NULL,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boards (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name_en    VARCHAR(80) NOT NULL,
    name_bn    VARCHAR(80) NOT NULL,
    sort_order SMALLINT NOT NULL DEFAULT 0,
    is_active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admission_sessions (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(60) NOT NULL,
    session_year SMALLINT UNSIGNED NOT NULL,
    fee_amount   DECIMAL(10,2) NOT NULL DEFAULT 0,
    start_date   DATE NOT NULL,
    end_date     DATE NOT NULL,
    is_active    TINYINT(1) NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS applications (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_no    VARCHAR(30) NULL,
    session_id        BIGINT UNSIGNED NOT NULL,

    name_bn           VARCHAR(120) NOT NULL,
    name_en           VARCHAR(120) NOT NULL,
    father_name_bn    VARCHAR(120) NOT NULL,
    father_name_en    VARCHAR(120) NOT NULL,
    mother_name_bn    VARCHAR(120) NOT NULL,
    mother_name_en    VARCHAR(120) NOT NULL,
    date_of_birth     DATE NOT NULL,
    gender            ENUM('male','female','other') NOT NULL,
    mobile_no         VARCHAR(15) NOT NULL,
    email             VARCHAR(120) NULL,
    present_address   VARCHAR(255) NOT NULL,
    permanent_address VARCHAR(255) NOT NULL,
    photo_path        VARCHAR(255) NULL,
    doc_confirmation_path VARCHAR(255) NULL,   -- confirmation fee screenshot
    doc_transcript_path   VARCHAR(255) NULL,   -- SSC transcript / marksheet (image or PDF)
    doc_payment_path      VARCHAR(255) NULL,   -- payment proof screenshot

    ssc_year          SMALLINT UNSIGNED NOT NULL,
    ssc_roll          VARCHAR(20) NOT NULL,
    ssc_board_id      BIGINT UNSIGNED NOT NULL,
    ssc_reg_no        VARCHAR(30) NOT NULL,
    ssc_gpa           DECIMAL(3,2) NULL,
    ssc_group         VARCHAR(30) NULL,

    department_id     BIGINT UNSIGNED NOT NULL,
    shift_id          BIGINT UNSIGNED NOT NULL,

    security_key_hash VARCHAR(255) NOT NULL,
    key_issued_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    status            ENUM('pending','under_review','approved','rejected','waitlisted') NOT NULL DEFAULT 'pending',
    payment_status    ENUM('unpaid','submitted','verified') NOT NULL DEFAULT 'unpaid',
    admin_remark      VARCHAR(500) NULL,

    deleted_at        DATETIME NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_applications_no (application_no),
    UNIQUE KEY uq_applications_ssc (session_id, ssc_year, ssc_roll),
    KEY idx_applications_login (ssc_year, ssc_roll),
    KEY idx_applications_status (status),
    KEY idx_applications_dept_shift (department_id, shift_id),
    KEY idx_applications_mobile (mobile_no),
    CONSTRAINT fk_app_session FOREIGN KEY (session_id)   REFERENCES admission_sessions(id),
    CONSTRAINT fk_app_board   FOREIGN KEY (ssc_board_id) REFERENCES boards(id),
    CONSTRAINT fk_app_dept    FOREIGN KEY (department_id) REFERENCES departments(id),
    CONSTRAINT fk_app_shift   FOREIGN KEY (shift_id)     REFERENCES shifts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS application_status_history (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    from_status    VARCHAR(20) NULL,
    to_status      VARCHAR(20) NOT NULL,
    remark         VARCHAR(500) NULL,
    admin_id       BIGINT UNSIGNED NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ash_app (application_id),
    CONSTRAINT fk_ash_app   FOREIGN KEY (application_id) REFERENCES applications(id),
    CONSTRAINT fk_ash_admin FOREIGN KEY (admin_id) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    method         VARCHAR(30) NOT NULL,
    transaction_id VARCHAR(60) NOT NULL,
    sender_number  VARCHAR(20) NULL,
    amount         DECIMAL(10,2) NOT NULL,
    paid_on        DATE NOT NULL,
    proof_path     VARCHAR(255) NULL,   -- payment proof screenshot (copied from the application)
    status         ENUM('submitted','verified','rejected') NOT NULL DEFAULT 'submitted',
    note           VARCHAR(255) NULL,
    verified_by    BIGINT UNSIGNED NULL,
    verified_at    DATETIME NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payments_txn (method, transaction_id),
    KEY idx_payments_app (application_id),
    CONSTRAINT fk_pay_app   FOREIGN KEY (application_id) REFERENCES applications(id),
    CONSTRAINT fk_pay_admin FOREIGN KEY (verified_by) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS receipts (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    receipt_no     VARCHAR(30) NOT NULL,
    payment_id     BIGINT UNSIGNED NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL,
    amount         DECIMAL(10,2) NOT NULL,
    issued_by      BIGINT UNSIGNED NULL,
    issued_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_receipts_no (receipt_no),
    UNIQUE KEY uq_receipts_payment (payment_id),
    CONSTRAINT fk_rcp_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
    CONSTRAINT fk_rcp_app     FOREIGN KEY (application_id) REFERENCES applications(id),
    CONSTRAINT fk_rcp_admin   FOREIGN KEY (issued_by) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(60) NOT NULL PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    scope      ENUM('student','admin') NOT NULL,
    identifier VARCHAR(100) NOT NULL,
    ip         VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_la_ident (scope, identifier, created_at),
    KEY idx_la_ip (scope, ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    admin_id    BIGINT UNSIGNED NULL,
    action      VARCHAR(60) NOT NULL,
    entity      VARCHAR(40) NULL,
    entity_id   BIGINT UNSIGNED NULL,
    details     TEXT NULL,
    ip          VARCHAR(45) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_al_admin (admin_id),
    KEY idx_al_entity (entity, entity_id),
    CONSTRAINT fk_al_admin FOREIGN KEY (admin_id) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
