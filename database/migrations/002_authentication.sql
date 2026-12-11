CREATE TABLE login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip_address TEXT NOT NULL,
    occurred_at TEXT NOT NULL
);

CREATE INDEX login_attempts_ip_time_idx ON login_attempts(ip_address, occurred_at);
