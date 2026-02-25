<?php
#echo password_hash("Admin123!", PASSWORD_DEFAULT);
echo password_hash("Admin1964", PASSWORD_DEFAULT);


#In Data base in phpMyadmin SQL
/*
INSERT INTO users (name,email,password_hash,role,is_active,created_at,updated_at)
VALUES ('Admin','admin@local.dev','COLLE_HASH_ICI','admin',1,NOW(),NOW());
*/
/**************************************************
INSERT INTO users (name,email,password_hash,role,is_active,created_at,updated_at)
VALUES ('Admin','admin@local.dev','$2y$10$Oa1s.yihKRhV4H2lMgm4qe5XwBj6JqtF5dEr3uqNX3LEo5/Mxy7gC','admin',1,NOW(),NOW());

*********/