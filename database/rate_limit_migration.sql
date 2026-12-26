CREATE TABLE IF NOT EXISTS rate_limits (
    cache_key varchar(191) NOT NULL PRIMARY KEY,
    attempts int NOT NULL DEFAULT 0,
    window_start int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;