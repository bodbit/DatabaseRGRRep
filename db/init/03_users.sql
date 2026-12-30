CREATE ROLE IF NOT EXISTS 'app_rw';
GRANT SELECT, INSERT, UPDATE, DELETE ON `streamingdb`.* TO 'app_rw';

CREATE ROLE IF NOT EXISTS 'reporting_ro';
GRANT SELECT ON `streamingdb`.* TO 'reporting_ro';

CREATE USER IF NOT EXISTS 'app_user'@'%' IDENTIFIED BY 'app_sec_pass';
GRANT 'app_rw' TO 'app_user'@'%';
SET DEFAULT ROLE 'app_rw' TO 'app_user'@'%';

CREATE USER IF NOT EXISTS 'report_user'@'%' IDENTIFIED BY 'report_pass';
GRANT 'reporting_ro' TO 'report_user'@'%';
SET DEFAULT ROLE 'reporting_ro' TO 'report_user'@'%';

CREATE USER IF NOT EXISTS 'backup_user'@'%' IDENTIFIED BY 'backup_pass';
GRANT RELOAD, PROCESS, REPLICATION CLIENT, SHOW VIEW, EVENT, TRIGGER, SHOW_ROUTINE ON *.* TO 'backup_user'@'%';
GRANT SELECT ON `streamingdb`.* TO 'backup_user'@'%';

CREATE USER IF NOT EXISTS 'repl'@'%' IDENTIFIED BY 'repl_pass';
GRANT REPLICATION SLAVE ON *.* TO 'repl'@'%';

FLUSH PRIVILEGES;