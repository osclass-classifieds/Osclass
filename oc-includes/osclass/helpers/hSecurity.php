<?php
/*
 * Copyright 2014 Osclass
 * Copyright 2026 Osclass by OsclassPoint.com
 *
 * Osclass maintained & developed by OsclassPoint.com
 * You may not use this file except in compliance with the License.
 * You may download copy of Osclass at
 *
 *     https://osclass-classifieds.com/download
 *
 * Do not edit or add to this file if you wish to upgrade Osclass to newer
 * versions in the future. Software is distributed on an "AS IS" basis, without
 * warranties or conditions of any kind, either express or implied. Do not remove
 * this NOTICE section as it contains license information and copyrights.
 */


/**
* Helper Security
* @package Osclass
* @subpackage Helpers
* @author Osclass
*/

use OpensslCryptor\Cryptor;

if(!defined('BCRYPT_COST')) {
  define('BCRYPT_COST', 15);   // could be reduced i.e. to 8 to speed-up login time
}


/**
 * Creates a random password.
 * @param int password $length. Default to 8.
 * @return string
 */
function osc_genRandomPassword($length = 8) {
  $dict = array_merge(range('a', 'z'), range('0', '9'), range('A', 'Z'));

  // cryptographically secure, values are used as secrets and tokens
  $pass = '';
  for($i = 0; $i < $length; $i ++) {
    $pass .= $dict[random_int(0, count($dict) - 1)];
  }

  return $pass;
}

/**
 * Create a CSRF token to be placed in a form
 *
 * @since 3.1
 * @return string
 */
function osc_csrf_token_form() {
  // list($name, $token) = osc_csrfguard_generate_token();
  // return "<input type='hidden' name='CSRFName' value='".$name."' />
  // <input type='hidden' name='CSRFToken' value='".$token."' />";

  $token = osc_csrfguard_generate_token();
  return "<input type='hidden' name='octoken' value='".$token."' />";
}

/**
 * Create a CSRF token to be placed in a url
 *
 * @since 3.1
 * @return string
 */
function osc_csrf_token_url() {
  // list($name, $token) = osc_csrfguard_generate_token();
  // return 'CSRFName=' . $name . '&CSRFToken=' . $token;

  // update 420
  $token = osc_csrfguard_generate_token();
  return 'octoken=' . $token;
}

/**
 * Check if CSRF token is valid, die in other case
 *
 * @param bool $enabled false: the token is needed only when the request does not come from this site (links and ajax calls printed without a token)
 * @since 3.1
 */
function osc_csrf_check($enabled = true) {
  // update 420
  if(!$enabled && osc_request_from_own_site() === true) {
    return true;
  }

  $error  = false;
  $str_error  = '';

  if(Params::getParam('octoken') == '') {
    $str_error = _m('Probable invalid request.') ;
    $error = true;
  } else {
    $token = Params::getParam('octoken');
    if(!osc_csrfguard_validate_token($token)) {
      $str_error = _m('Invalid CSRF/Security token.');
      $error = true;
    }
  }


  if(defined('IS_AJAX') && $error && IS_AJAX === true) {
    echo json_encode(array('error' => 1, 'msg' => $str_error));
    exit;
  }

  // check ajax request
  if($error) {
    if(OC_ADMIN) {
      osc_add_flash_error_message($str_error, 'admin');
      error_log($str_error);

    } else {
      osc_add_flash_error_message($str_error);
    }

    $url = osc_get_http_referer();
    // drop session referer
    Session::newInstance()->_dropReferer();
    if($url!='' && $url !== osc_get_current_url()) {   // never back to the refused address itself
      osc_redirect_to($url);
    }

    if(OC_ADMIN) {
      osc_redirect_to( osc_admin_base_url(true) );
    } else {
      osc_redirect_to( osc_base_url(true) );
    }
  }
}

/**
 * Check if an email and/or IP are banned
 *
 * @param string $email
 * @param string $ip
 * @since 3.1
 * @return int 0: not banned, 1: email is banned, 2: IP is banned
 */
function osc_is_banned($email = '', $ip = null) {
  if($ip == null) {
    $ip = osc_get_ip();
  }

  //$rules = BanRule::newInstance()->listAll();

  if(osc_is_ip_banned($ip)) {
    return 2;
  } else if(osc_is_email_banned($email)) {
    return 1;
  }

  return 0;
}

/**
 * Check if IP is banned
 *
 * @param string $ip
 * @param string $rules (optional, to savetime and resources)
 * @since 3.1
 * @return boolean
 */
function osc_is_ip_banned($ip, $rules = null) {
  $ip = trim((string)$ip);

  if($ip == '') {
    return false;
  }

  if($rules === null) {
    //$rules = BanRule::newInstance()->listAll();
    $rules = BanRule::newInstance()->getIpRules();
  }

  $ip_blocks = explode('.' , $ip);

  if(count($ip_blocks) == 4) {
    foreach($rules as $rule) {
      if($rule['s_ip'] != '') {
        $blocks = explode( '.' , $rule['s_ip']);

        if(count($blocks)==4) {
          $matched = true;

          for($k=0;$k<4;$k++) {
            if(preg_match('|([0-9]+)-([0-9]+)|', $blocks[$k], $match)) {
              if($ip_blocks[$k]<$match[1] || $ip_blocks[$k]>$match[2]) {
                $matched = false;
                break;
              }
            } else if($blocks[$k] !== '*' && $blocks[$k] != $ip_blocks[$k]) {
              $matched = false;
              break;
            }
          }

          if($matched) {
            BanRule::newInstance()->increaseHit($rule['pk_i_id']);
            return true;
          }
        }
      }
    }
  }

  return false;
}

/**
 * Check if email is banned
 *
 * @param string $email
 * @param string $rules (optional, to savetime and resources)
 * @since 3.1
 * @return boolean
 */
function osc_is_email_banned($email, $rules = null) {
  $email = strtolower(trim((string)$email));

  if($email == '') {
    return false;
  }

  if($rules === null) {
    //$rules = BanRule::newInstance()->listAll();
    $rules = BanRule::newInstance()->getEmailRules();
  }

  if(is_array($rules) && count($rules) > 0) {  // update 450 - whole function
    foreach($rules as $rule) {
      $rule_email = str_replace(array('*', '|'), array('.*', "\\"), str_replace('.', "\.", strtolower(trim($rule['s_email']))));
      $rlist = array_filter(array_map('trim', explode(',', $rule_email)));

      if(is_array($rlist) && count($rlist) > 0) {
        foreach($rlist as $ritem) {
          if($ritem != '') {
            if(isset($ritem[0]) && $ritem[0] === '!') {
              $ritem = '|^((?'.$ritem.').*)$|';
            } else {
              $ritem = '|^'.$ritem.'$|';
            }

            if(preg_match($ritem, $email)) {
              //echo sprintf('Email %s banned based on rule %s', $email, $ritem) . PHP_EOL;
              BanRule::newInstance()->increaseHit($rule['pk_i_id']);
              return true;
            }
          }
        }
      }
    }
  }

  return false;
}

/**
 * Check if username is blacklisted
 *
 * @param string $username
 * @since 3.1
 * @return boolean
 */
function osc_is_username_blacklisted($username) {
  // Avoid numbers only usernames, this will collide with future users leaving the username field empty
  if(preg_replace('|(\d+)|', '', $username) == '') {
    return true;
  }

  $blacklist = explode(',', osc_username_blacklist());

  if(is_array($blacklist) && count($blacklist) > 0) {
    foreach($blacklist as $bl) {
      if(stripos($username, $bl) !== false) {
        return true;
      }
    }
  }

  return false;
}


/**
 * Verify an user's password
 *
 * @param $password plain-text
 * @param $hash
 *
 * @return bool
 * @throws \Exception
 * @hash  bcrypt/sha1
 * @since 3.3
 */
function osc_verify_password($password , $hash) {
  // a password sent as a list, or an account without a password, never matches
  if(!is_string($password) || $password === '' || (string)$hash === '') {
    return false;
  }

  return password_verify($password, (string)$hash) || hash_equals((string)$hash, sha1($password));
}


/**
 * Hash a password in available method (bcrypt/sha1)
 *
 * @param $password plain-text
 *
 * @return string hashed password
 * @throws \Exception
 * @since 3.3
 */
function osc_hash_password($password) {
  $options = array('cost' => BCRYPT_COST);
  return password_hash($password, PASSWORD_BCRYPT, $options);
}


/**
 * Key of remember-me cookies and admin reset links. Never stored in the database, so database data alone cannot sign anybody in.
 * OSC_AUTH_KEY in config.php, otherwise built from the database login in config.php (same on every entry point and server).
 *
 * @return string
 * @since 8.4.1
 */
function osc_auth_key() {
  if(defined('OSC_AUTH_KEY') && (string)OSC_AUTH_KEY !== '') {
    return (string)OSC_AUTH_KEY;
  }

  // slow hash on purpose: a short database password must not be guessable from a cookie
  static $key = '';
  if($key === '') {
    $key = hash_pbkdf2('sha256', (defined('DB_NAME') ? DB_NAME : '') . '|' . (defined('DB_USER') ? DB_USER : '') . '|' . (defined('DB_PASSWORD') ? DB_PASSWORD : ''), 'osclass-auth-key', 20000, 64);
  }

  return $key;
}


/**
 * Value of the user "Remember me" cookie. It changes with the secret and the password, so a password change ends remembered logins.
 *
 * @param array $user user row
 *
 * @return string empty when the user has no secret
 * @since 8.4.1
 */
function osc_user_remember_token($user) {
  if(!isset($user['pk_i_id']) || (string)$user['s_secret'] === '') {
    return '';
  }

  return hash_hmac('sha256', 'user|' . (int)$user['pk_i_id'] . '|' . (string)$user['s_secret'] . '|' . (string)$user['s_password'], osc_auth_key());
}


/**
 * Value of the admin "Remember me" cookie. It changes with the secret and the password.
 *
 * @param array $admin admin row
 *
 * @return string empty when the admin has no secret
 * @since 8.4.1
 */
function osc_admin_remember_token($admin) {
  if(!isset($admin['pk_i_id']) || (string)$admin['s_secret'] === '') {
    return '';
  }

  return hash_hmac('sha256', 'admin|' . (int)$admin['pk_i_id'] . '|' . (string)$admin['s_secret'] . '|' . (string)$admin['s_password'], osc_auth_key());
}


/**
 * Code of the admin password reset link: creation time and signature. Valid for 1 hour and only once (the new password changes it).
 *
 * @param array $admin admin row
 * @param int|null $time creation time, null = now
 *
 * @return string
 * @since 8.4.1
 */
function osc_admin_reset_code($admin, $time = null) {
  $time = ($time === null ? time() : (int)$time);
  return $time . '.' . hash_hmac('sha256', 'reset|' . (int)$admin['pk_i_id'] . '|' . $time . '|' . (string)$admin['s_secret'] . '|' . (string)$admin['s_password'], osc_auth_key());
}


/**
 * Admin from a password reset link, false when the link is not valid, older than 1 hour or already used.
 *
 * @param int $admin_id
 * @param string $code
 *
 * @return array|false
 * @since 8.4.1
 */
function osc_admin_by_reset_code($admin_id, $code) {
  $code = (is_string($code) ? $code : '');
  $time = (int)substr($code, 0, (int)strpos($code, '.'));
  $admin = ((int)$admin_id > 0 ? Admin::newInstance()->findByPrimaryKey((int)$admin_id) : false);

  if(!isset($admin['pk_i_id']) || $time < time() - 3600 || $time > time() + 60 || !hash_equals(osc_admin_reset_code($admin, $time), $code)) {
    return false;
  }

  return $admin;
}


/**
 * Called on user login and password change: new session id (prevents session fixation) and a fingerprint of the password
 * stored in session, so a password change on another device ends this session.
 *
 * @param array $user user row
 *
 * @since 8.4.1
 */
function osc_set_user_session_secret($user) {
  if(session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
    session_regenerate_id(true);
  }

  Session::newInstance()->_set('userPassCheck', osc_user_session_check($user));
}


/**
 * Session fingerprint of a user: user id and a hash of the stored password. It changes only when the password changes.
 *
 * @param array $user user row
 *
 * @return string
 * @since 8.4.1
 */
function osc_user_session_check($user) {
  return (int)(isset($user['pk_i_id']) ? $user['pk_i_id'] : 0) . ':' . hash('sha256', (string)(isset($user['s_password']) ? $user['s_password'] : ''));
}


/**
 * New user secret after a password change: other devices (sessions and remember-me cookies) are logged out, current device stays logged in.
 * A user who has not activated the account yet keeps the secret: the activation link in the email is built from it.
 *
 * @param int $user_id
 * @param string $context change, reset, admin
 *
 * @return string new secret
 * @since 8.4.1
 */
function osc_rotate_user_secret($user_id, $context = '') {
  $user = User::newInstance()->findByPrimaryKey((int)$user_id);
  if(!isset($user['pk_i_id'])) {
    return '';
  }

  if((int)$user['b_active'] !== 1) {
    return (string)$user['s_secret'];
  }

  $user['s_secret'] = osc_genRandomPassword(32);
  User::newInstance()->update(array('s_secret' => $user['s_secret']), array('pk_i_id' => (int)$user['pk_i_id']));

  // keep current device logged in
  if(!OC_ADMIN && osc_logged_user_id() == $user['pk_i_id']) {
    osc_set_user_session_secret($user);

    if(Cookie::newInstance()->get_value('oc_userSecret') != '') {
      Cookie::newInstance()->push('oc_userId', $user['pk_i_id']);
      Cookie::newInstance()->push('oc_userSecret', osc_user_remember_token($user));
      Cookie::newInstance()->set();
    }
  }

  osc_run_hook('user_password_changed', $user['pk_i_id'], $context);
  return $user['s_secret'];
}


/**
 * Ends the "Remember me" login of this browser on logout: when its cookie is still valid, the secret is replaced,
 * so a copy of the cookies stops working. Other "Remember me" devices of the account sign in again at their next visit.
 * The session id is renewed. A browser without the remember cookie changes nothing on the account.
 *
 * @param string $scope user or admin
 *
 * @return void
 * @since 8.4.1
 */
function osc_logout_end_remember($scope = 'user') {
  $admin = ($scope === 'admin');
  $id = (int)Cookie::newInstance()->get_value($admin ? 'oc_adminId' : 'oc_userId');
  $token = (string)Cookie::newInstance()->get_value($admin ? 'oc_adminSecret' : 'oc_userSecret');

  if($id > 0 && $token !== '') {
    $model = ($admin ? Admin::newInstance() : User::newInstance());
    $row = $model->findByPrimaryKey($id);
    $valid = (isset($row['pk_i_id']) && hash_equals($admin ? osc_admin_remember_token($row) : osc_user_remember_token($row), $token));

    // a user who has not activated the account yet keeps the secret: the activation link in the email is built from it
    $pending = (!$admin && isset($row['b_active']) && (int)$row['b_active'] !== 1);

    if($valid && osc_apply_filter('logout_rotate_remember_secret', !$pending, $scope, $row)) {
      $new = osc_genRandomPassword(32);
      $model->update(array('s_secret' => $new), array('pk_i_id' => (int)$row['pk_i_id']));

      osc_run_hook('remember_secret_rotated', $scope, (int)$row['pk_i_id']);
    }
  }

  if(session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
    session_regenerate_id(true);
  }
}


/**
 * Logout links are plain GET links, so a foreign page must not be able to trigger them (image tag, redirect).
 * Allowed: a request from our own origin (Sec-Fetch-Site same-origin or none), or a Referer of our own host, or a browser that sends neither.
 * Filter logout_request_allowed switches the check off or widens it.
 *
 * @return bool
 * @since 8.4.1
 */
function osc_logout_request_allowed() {
  $site = (isset($_SERVER['HTTP_SEC_FETCH_SITE']) ? strtolower((string)$_SERVER['HTTP_SEC_FETCH_SITE']) : '');
  $ref = (isset($_SERVER['HTTP_REFERER']) ? (string)$_SERVER['HTTP_REFERER'] : '');

  return (bool)osc_apply_filter('logout_request_allowed', (osc_request_from_own_site(true) !== false), $site, $ref);
}


/**
 * The first page after sign-in was asked for before it, maybe by a link on another site, so it must not change anything without a token.
 *
 * @return bool
 * @since 8.4.1
 */
function osc_first_page_after_login() {
  static $first = null;

  if($first === null) {
    $dest = (isset($_SERVER['HTTP_SEC_FETCH_DEST']) ? strtolower((string)$_SERVER['HTTP_SEC_FETCH_DEST']) : '');
    $first = (($dest === '' || $dest === 'document') && Session::newInstance()->_get('oc_after_login') == 1);

    if($first) {
      Session::newInstance()->_drop('oc_after_login');
    }
  }

  return $first;
}


/**
 * Did the request come from this site? The browser says it itself, old browsers and plain http addresses send only the referrer.
 *
 * @param bool $typed also accept a typed address or bookmark; a link opened from an email program or a document looks the same, so not for changes
 * @return bool|null true: own page, false: link or form from elsewhere, null: the browser did not say
 * @since 8.4.1
 */
function osc_request_from_own_site($typed = false) {
  if(osc_first_page_after_login()) {
    return false;
  }

  $site = (isset($_SERVER['HTTP_SEC_FETCH_SITE']) ? strtolower((string)$_SERVER['HTTP_SEC_FETCH_SITE']) : '');
  $ref = (isset($_SERVER['HTTP_REFERER']) ? (string)$_SERVER['HTTP_REFERER'] : '');

  if($site !== '') {
    return ($site === 'same-origin' || $site === 'same-site' || ($typed && $site === 'none'));
  }

  if($ref === '') {
    return null;
  }

  // own host, its www form or a subdomain of the site (subdomain categories, countries, languages)
  $host = preg_replace('/^www\./', '', strtolower((string)parse_url($ref, PHP_URL_HOST)));
  foreach(array(osc_base_url(), osc_admin_base_url()) as $own_url) {
    $own = preg_replace('/^www\./', '', strtolower((string)parse_url($own_url, PHP_URL_HOST)));
    if($own !== '' && $host !== '' && ($host === $own || substr($host, -strlen('.' . $own)) === '.' . $own)) {
      return true;
    }
  }

  return false;
}


/**
 * As osc_request_from_own_site(), but a page on another subdomain does not count: the backoffice has one address, with or without www.
 *
 * @return bool|null
 * @since 8.4.1
 */
function osc_request_from_own_host() {
  $own = osc_request_from_own_site();

  if($own !== true || (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && strtolower((string)$_SERVER['HTTP_SEC_FETCH_SITE']) === 'same-origin')) {
    return $own;
  }

  $host = preg_replace('/^www\./', '', strtolower((string)parse_url((isset($_SERVER['HTTP_REFERER']) ? (string)$_SERVER['HTTP_REFERER'] : ''), PHP_URL_HOST)));

  return ($host !== '' && $host === preg_replace('/^www\./', '', strtolower((string)parse_url(osc_admin_base_url(), PHP_URL_HOST))));
}


/**
 * Settings pages of plugins and themes: a change sent from another site needs a valid token, whatever the page checks itself.
 * Call it when all parameters are known (also those hidden in the file parameter).
 *
 * @since 8.4.1
 */
function osc_csrf_check_foreign_change() {
  Params::cleanForeignQuery();

  if(osc_request_from_own_host() !== false) {
    return;
  }

  $change = ($_SERVER['REQUEST_METHOD'] === 'POST');
  foreach((array)Params::getParamsAsArray() as $name => $value) {
    $change = ($change || ($value !== '' && ($value === 'done' || preg_match('/^(what|.*_action.*|action_.*|(delete|remove|approve|activate|deactivate|enable|disable|uninstall|reset|clear|clean)([_A-Z].*)?)$/D', (string)$name))));
  }

  if($change) {
    osc_csrf_check();
  }
}


/**
 * @param $alert
 *
 * @return string
 */
function osc_encrypt_alert( $alert ) {
  $string = osc_genRandomPassword(32) . $alert;
  osc_set_alert_private_key(); // renew private key and
  osc_set_alert_public_key();  // public key
  $key = hash( 'sha256' , osc_get_alert_private_key(), true);

  if(function_exists('openssl_digest') && function_exists('openssl_encrypt') && function_exists('openssl_decrypt') && in_array('aes-256-ctr', openssl_get_cipher_methods(true)) && in_array('sha256', openssl_get_md_methods(true))) {
    return Cryptor::Encrypt($string, $key, 0);
  }

  // COMPATIBILITY
  while(strlen($string) % 32 != 0) {
    $string .= "\0";
  }

  $cipher = new phpseclib\Crypt\Rijndael();
  $cipher->disablePadding();
  $cipher->setBlockLength(256);
  $cipher->setKey($key);
  $cipher->setIV($key);
  return $cipher->encrypt($string);
}


/**
* @param $string
*
* @return string
* @throws \Exception
*/
function osc_decrypt_alert($string) {
  $key = hash('sha256', osc_get_alert_private_key(), true);

  if(function_exists('openssl_digest') && function_exists('openssl_encrypt') && function_exists('openssl_decrypt') && in_array('aes-256-ctr', openssl_get_cipher_methods(true)) && in_array('sha256', openssl_get_md_methods(true))) {
    return trim(substr(Cryptor::Decrypt($string, $key, 0), 32));
  }

  // COMPATIBILITY
  $cipher = new phpseclib\Crypt\Rijndael();
  $cipher->disablePadding();
  $cipher->setBlockLength(256);
  $cipher->setKey($key);
  $cipher->setIV($key);
  return trim(substr($cipher->decrypt($string), 32));
}


function osc_set_alert_public_key() {
  if(!View::newInstance()->_exists('alert_public_key')) {
    Session::newInstance()->_set('alert_public_key', osc_random_string(32) );
  }
}


/**
 * @return string
 */
function osc_get_alert_public_key() {
  return Session::newInstance()->_get('alert_public_key');
}

function osc_set_alert_private_key() {
  if(!View::newInstance()->_exists('alert_private_key')) {
    Session::newInstance()->_set('alert_private_key', osc_random_string(32) );
  }
}


/**
 * @return string
 */
function osc_get_alert_private_key() {
  return Session::newInstance()->_get('alert_private_key');
}


/**
 * @param $length
 *
 * @return bool|string
 */
function osc_random_string( $length ) {
  $buffer = '';
  $buffer_valid = false;

  if(function_exists('openssl_random_pseudo_bytes')) {
    $buffer = openssl_random_pseudo_bytes($length);
    if($buffer) {
      $buffer_valid = true;
    }
  }

  if(!$buffer_valid && is_readable('/dev/urandom')) {
    $f  = fopen( '/dev/urandom' , 'rb' );
    $read = strlen($buffer);
    while($read < $length) {
      $buffer .= fread($f, $length - $read);
      $read = strlen($buffer);
    }
    fclose($f);
    if($read >= $length) {
      $buffer_valid = true;
    }
  }

  if(!$buffer_valid || strlen($buffer) < $length) {
    $bl = strlen($buffer);
    for($i = 0; $i < $length; $i++) {
      if($i < $bl) {
      $buffer[ $i ] ^= chr( mt_rand( 0 , 255 ) );
      } else {
      $buffer .= chr(mt_rand(0, 255));
      }
    }
  }

  if(!$buffer_valid) {
    $buffer = osc_genRandomPassword(2*$length);
  }
  return substr(str_replace('+', '.', base64_encode($buffer)), 0, $length);
}
