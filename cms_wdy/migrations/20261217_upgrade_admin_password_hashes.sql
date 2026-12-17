-- Password hashes created by password_hash() require more space than legacy MD5.
ALTER TABLE `admin` MODIFY `password` varchar(255) DEFAULT NULL;
