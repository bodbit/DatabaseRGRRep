SELECT user, host, plugin,
       (authentication_string = '' OR authentication_string IS NULL) AS empty_password
FROM mysql.user
ORDER BY user, host;

SELECT user, host, priv
FROM mysql.global_priv
WHERE JSON_EXTRACT(priv, '$.File_priv') = 'Y'
   OR JSON_EXTRACT(priv, '$.Super_priv') = 'Y';

SHOW GRANTS FOR CURRENT_USER();
SHOW VARIABLES LIKE 'local_infile';
SHOW VARIABLES LIKE 'require_secure_transport';
SHOW VARIABLES LIKE 'skip_name_resolve';