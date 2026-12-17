<?php

function get_admin($email)
{
	global $conn;

	$stmt = $conn->prepare('SELECT * FROM ' . TBL_ADMIN . ' WHERE email = :email LIMIT 1');
	$stmt->execute(array(':email' => $email));

	return $stmt->fetch(PDO::FETCH_ASSOC);
}

function login($email, $password)
{
	$admin = get_admin($email);
	
	if ($admin === false || !is_string($password)) {
		return false;
	}

	$stored_password = (string) $admin['password'];

	if (password_verify($password, $stored_password)) {
		if (password_needs_rehash($stored_password, PASSWORD_DEFAULT)) {
			table_update(TBL_ADMIN, array('password'), array('password' => password_hash($password, PASSWORD_DEFAULT)), 'id = ' . (int) $admin['id']);
		}

		return true;
	}

	// Existing MD5 hashes are accepted once and immediately upgraded. This
	// avoids locking out current administrators during the security migration.
	if (preg_match('/^[a-f0-9]{32}$/i', $stored_password) && hash_equals(strtolower($stored_password), md5($password))) {
		table_update(TBL_ADMIN, array('password'), array('password' => password_hash($password, PASSWORD_DEFAULT)), 'id = ' . (int) $admin['id']);
		return true;
	}

	return false;
}

function logout_admin()
{
	unset($_SESSION['admin']);
}

function admin_exists($email)
{
	$admin = get_admin($email);
	
	if ($admin == false) {
		return false;
	} else {
		return true;
	}
}

?>
