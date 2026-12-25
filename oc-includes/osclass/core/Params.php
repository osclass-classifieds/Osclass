<?php
if(!defined('ABS_PATH')) exit('ABS_PATH is not loaded. Direct access is not allowed.');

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


class Params
{
  private static $_purifier;
  private static $_config;
  private static $_request;
  private static $_server;

  public function __construct()
  {
  }

  public static function init()
  {
    self::$_request = array_merge($_GET, $_POST);

    // the address of a page is one word, a list (route[]=x) is dropped: used as a key it is a fatal error on PHP 8
    foreach(array('page', 'route') as $key) {
      if(isset(self::$_request[$key]) && !is_string(self::$_request[$key])) {
        unset(self::$_request[$key]);
      }
    }

    self::$_server  = $_SERVER;
  }

  /**
   * @param    $param
   * @param bool $htmlencode
   * @param bool $xss_check
   * @param bool $quotes_encode
   *
   * @return mixed
   */
  public static function getParam($param, $htmlencode = false, $xss_check = true, $quotes_encode = true)
  {
    if($param === '') {
      return '';
    }
    if(!isset(self::$_request[$param])) {
      return '';
    }

    $value = self::_purify(self::$_request[$param], $xss_check);

    if($htmlencode) {
      if(!is_string($value)) {
        $value = is_scalar($value) ? (string)$value : '';
      }
      if($quotes_encode) {
        return htmlspecialchars(stripslashes($value), ENT_QUOTES);
      }

      return htmlspecialchars(stripslashes($value), ENT_NOQUOTES);
    }

    //$value = strip_tags($value);
    //if(get_magic_quotes_gpc()) {
      //$value = strip_slashes_extended($value);
    //}

    return $value;
  }

  /**
   * @param $value
   * @param $xss_check
   *
   * @return string
   */
  private static function _purify($value, $xss_check)
  {
    if(!$xss_check) {
      return $value;
    }

    self::$_config = HTMLPurifier_Config::createDefault();
    self::$_config->set('HTML.Allowed', '');
    self::$_config->set('Cache.SerializerPath', osc_uploads_path());

    if(!isset(self::$_purifier)) {
      self::$_purifier = new HTMLPurifier(self::$_config);
    }

    if(is_array($value)) {
      foreach($value as $k => &$v) {
        $v = self::_purify($v, $xss_check); // recursive
      }
    } else {
      $value = self::$_purifier->purify($value);
    }

    return $value;
  }

  /**
   * Remove markup from request values. Names with quotes or markup never come from a form of the site, they are left out.
   *
   * @param $value
   * @param bool $quotes remove quotes as well
   *
   * @return array|string
   */
  private static function _removeMarkup($value, $quotes = false)
  {
    if(is_array($value)) {
      foreach($value as $k => $v) {
        if(preg_match('/[<>"\']/', (string)$k)) {
          unset($value[$k]);
        } else {
          $value[$k] = self::_removeMarkup($v, $quotes);
        }
      }
    } else if(is_string($value) && $quotes) {
      $plain = self::_purify($value, true);
      $clean = str_replace(array('"', "'", '`', '\\'), '', $plain);
      $value = ($clean !== $plain || preg_match('/["\'<>`\\\\]/', $value) ? $clean : $value);
    } else if(is_string($value) && preg_match('/<[a-z!\/?]/i', $value)) {
      $value = self::_purify($value, true);
    }

    return $value;
  }

  /**
   * Backoffice page opened by a link that is not in the backoffice: quotes and markup are removed from its address,
   * because plugins print filter values into their forms and links. Posted values and background requests stay as they are.
   *
   * @since 8.4.1
   */
  public static function cleanForeignQuery()
  {
    $dest = (isset($_SERVER['HTTP_SEC_FETCH_DEST']) ? strtolower((string)$_SERVER['HTTP_SEC_FETCH_DEST']) : '');
    $ref = (isset($_SERVER['HTTP_REFERER']) ? (string)parse_url((string)$_SERVER['HTTP_REFERER'], PHP_URL_PATH) : '');
    $base = (string)parse_url(osc_admin_base_url(), PHP_URL_PATH);

    if(osc_request_from_own_host() === true && ($dest === 'empty' || preg_match('#^' . preg_quote($base, '#') . '(index\.php)?$#D', $ref))) {
      return;
    }

    $changed = false;
    foreach(array(array_diff_key(self::$_request, $_POST), $_GET) as $is_get => $values) {
      foreach($values as $k => $v) {
        // the file parameter can hold more parameters, they are decoded later
        while($k === 'file' && is_string($v) && urldecode($v) !== $v) {
          $v = urldecode($v);
        }

        $clean = self::_removeMarkup(array($k => $v), true);
        if($clean === array($k => $v)) {
          continue;
        }

        if(!$is_get) {
          unset(self::$_request[$k]);
          self::$_request += $clean;
          continue;
        }

        unset($_GET[$k]);
        $_GET += $clean;
        $changed = true;

        if(!isset($_POST[$k])) {
          unset($_REQUEST[$k]);
          $_REQUEST += $clean;
        }
      }
    }

    // the address still has the original values: reload, Back or a form without action would send them again, then from the backoffice itself
    $uri = explode('?', (isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : ''), 2);
    if($_SERVER['REQUEST_METHOD'] === 'GET' && ($changed || preg_match('/["\'<>`\\\\]/', str_replace($base, '', urldecode($uri[0]))))) {
      osc_redirect_to(osc_admin_base_url(true) . (empty($_GET) ? '' : '?' . http_build_query($_GET, '', '&')));
    }
  }

  /**
   * @param $param
   *
   * @return bool
   */
  public static function existParam($param)
  {
    if($param === '') {
      return false;
    }
    if(!isset(self::$_request[$param])) {
      return false;
    }

    return true;
  }

  /**
   * @param    $param
   * @param bool $htmlencode
   * @param bool $xss_check
   * @param bool $quotes_encode
   *
   * @return string
   */
  public static function getServerParam($param, $htmlencode = false, $xss_check = true, $quotes_encode = true)
  {
    if($param === '') {
      return '';
    }
    if(!isset(self::$_server[$param])) {
      return '';
    }

    $value = self::_purify(self::$_server[$param], $xss_check);

    if($htmlencode) {
      if(!is_string($value)) {
        $value = is_scalar($value) ? (string)$value : '';
      }
      if($quotes_encode) {
        return htmlspecialchars(stripslashes($value), ENT_QUOTES);
      }

      return htmlspecialchars(stripslashes($value), ENT_NOQUOTES);
    }

    // if(get_magic_quotes_gpc()) {
    //   $value = strip_slashes_extended($value);
    // }

    return $value;
  }

  /**
   * @param $param
   *
   * @return bool
   */
  public static function existServerParam($param)
  {
    if($param === '') {
      return false;
    }
    if(!isset(self::$_server[$param])) {
      return false;
    }

    return true;
  }

  /**
   * @param bool $xss_check
   *
   * @return string
   */
  public static function getServerParamsAsArray($xss_check = true)
  {
    $value = self::_purify(self::$_server, $xss_check);

    // if(get_magic_quotes_gpc()) {
    //   return strip_slashes_extended($value);
    // }

    return $value;
  }

  /**
   * @param $param
   *
   * @return array
   */
  public static function getFiles($param)
  {
    if(isset($_FILES[$param])) {
      return $_FILES[$param];
    }

    return array();
  }

  /**
   * @param $key
   * @param $value
   */
  public static function setParam($key, $value)
  {
    self::$_request[$key] = $value;
  }

  /**
   * @param $key
   */
  public static function unsetParam($key)
  {
    unset(self::$_request[$key]);
  }

  /**
   * return void
   */
  public static function _view()
  {
    print_r(self::getParamsAsArray());
  }

  /**
   * @param string $what
   * @param bool   $htmlencode
   * @param bool   $xss_check
   * @param bool   $quotes_encode
   *
   * @return array|string
   */
  public static function getParamsAsArray($what = '', $htmlencode = false, $xss_check = true, $quotes_encode = true)
  {
    switch($what) {
      case('get'):
        $value = $_GET;
        break;

      case('post'):
        $value = $_POST;
        break;

      case('cookie'):
        return $_COOKIE;
        break;

      case('files'):
        return $_FILES;
        break;

      case('request'): // This should not be called, as it depends on server's configuration
        return $_REQUEST;
        break;

      default:
        $value = self::$_request;
        break;
    }

    $value = self::_purify($value, $htmlencode); // $xss_check, $quotes_encode );

    // Front-office: markup sent in an address or by a form of another site is removed, the same way as in getParam()
    if($xss_check && is_array($value) && !(defined('OC_ADMIN') && OC_ADMIN)) {
      $posted = ($what !== 'get' && !empty($_POST) && osc_request_from_own_site() !== false ? array_intersect_key($value, $_POST) : array());
      $value = array_replace(self::_removeMarkup($value), $posted);
    }

    // if(get_magic_quotes_gpc()) {
    //   return strip_slashes_extended($value);
    // }

    return $value;
  }
}

/* file end: ./oc-includes/osclass/core/Params.php */
