CREATE USER IF NOT EXISTS 'app_sec'@'%' IDENTIFIED BY 'app_sec_pass';

REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'app_sec'@'%';

GRANT SELECT, INSERT, UPDATE, DELETE ON `streamingdb`.`User` TO 'app_sec'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `streamingdb`.`Content` TO 'app_sec'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `streamingdb`.`SubscriptionPlan` TO 'app_sec'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `streamingdb`.`Subscription` TO 'app_sec'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `streamingdb`.`WatchHistory` TO 'app_sec'@'%';

FLUSH PRIVILEGES;