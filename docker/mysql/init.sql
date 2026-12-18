-- Runs once, when the MySQL volume is first created. vendigo is created by MYSQL_DATABASE; this adds the test database.
CREATE DATABASE IF NOT EXISTS vendigo_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON vendigo_test.* TO 'vendigo'@'%';
FLUSH PRIVILEGES;
