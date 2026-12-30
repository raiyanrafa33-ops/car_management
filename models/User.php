<?php
// MODEL: user (account) er data niye kaj kore. Data thake data/users.json e
class User {

    private $file;

    function __construct() {
        $this->file = __DIR__ . "/../data/users.json";
    }

    // shob user return kore
    function getAll() {
        if (!file_exists($this->file)) {
            return array();
        }
        $users = json_decode(file_get_contents($this->file), true);
        if ($users == null) {
            return array();
        }
        return $users;
    }

    // username diye user khuje
    function findByUsername($username) {
        foreach ($this->getAll() as $user) {
            if (strtolower($user["username"]) == strtolower($username)) {
                return $user;
            }
        }
        return null;
    }

    // notun account banay, userID auto toiri hoy
    function create($name, $username, $email, $password) {
        $users = $this->getAll();

        $user = array(
            "id"       => count($users) + 1,                      // userID
            "name"     => $name,
            "username" => $username,
            "email"    => $email,
            "password" => password_hash($password, PASSWORD_DEFAULT)  // password hash kore rakhe
        );

        $users[] = $user;
        file_put_contents($this->file, json_encode($users, JSON_PRETTY_PRINT));
        return $user;
    }

    // login check: username + password mile kina
    function checkLogin($username, $password) {
        $user = $this->findByUsername($username);
        if ($user != null && password_verify($password, $user["password"])) {
            return $user;
        }
        return null;
    }
}
?>
