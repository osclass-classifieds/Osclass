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


// require_once dirname(dirname(__FILE__)) . '/osclass/compatibility.php';


/**
 * @param $value
 * @param $xss_check
 *
 * @return string
 */
function _purify($value, $xss_check) {
  if(!$xss_check) {
    return $value;
  }

  $uploads_path = dirname(dirname(dirname(__FILE__))) . '/oc-content/uploads/';

  if(!file_exists($uploads_path) || !is_dir($uploads_path)) {
    return $value;
  }

  $_config = HTMLPurifier_Config::createDefault();
  $_config->set('HTML.Allowed', '');
  // $_config->set('Cache.SerializerPath', dirname(dirname(dirname(dirname(__FILE__)))) . '/oc-content/uploads/');
  $_config->set('Cache.SerializerPath', $uploads_path);

  $_purifier = new HTMLPurifier($_config);


  if(is_array($value)) {
    foreach($value as $k => &$v) {
      $v = _purify($v, $xss_check); // recursive
    }
  } else {
    $value = $_purifier->purify($value);
  }

  return $value;
}


/**
 * @param      $param
 * @param bool $htmlencode
 * @param bool $xss_check
 * @param bool $quotes_encode
 *
 * @return string
 */
function getServerParam($param, $htmlencode = false, $xss_check = true, $quotes_encode = true) {
  if($param == "") {
    return '';
  }
  if(!isset($_SERVER[ $param ])) {
    return '';
  }
  $value = _purify($_SERVER[ $param ], $xss_check);
  if($htmlencode) {
    if($quotes_encode) {
      return htmlspecialchars(stripslashes($value), ENT_QUOTES);
    } else {
      return htmlspecialchars(stripslashes($value), ENT_NOQUOTES);
    }
  }

  // 422 update
  // if(get_magic_quotes_gpc()) {
    // $value = strip_slashes_extended($value);
  // }

  return ($value);
}


/**
 * The url of the site
 *
 * @return string The url of the site
 * @since 1.2
 *
 */

function get_absolute_url() {
  $protocol = (getServerParam('HTTPS') == 'on' || getServerParam('HTTP_X_FORWARDED_PROTO') == 'https') ? 'https' : 'http';
  $pos = strpos(getServerParam('REQUEST_URI'), 'oc-includes');
  $URI = rtrim(substr(getServerParam('REQUEST_URI'), 0, $pos), '/') . '/';

  return $protocol . '://' . getServerParam('HTTP_HOST') . $URI;
}


/**
 * The relative url on the domain url
 *
 * @return string The relative url on the domain url
 * @since 1.2
 *
 */
function get_relative_url() {
  $url = Params::getServerParam('REQUEST_URI', false, false);

  return substr($url, 0, strpos($url, '/oc-includes')) . "/";
}


/**
 * Get the requirements to install Osclass
 *
 * @return array Requirements
 * @since 1.2
 *
 */
function get_requirements() {
  // Defined in oc-includes/osclass/install.php
  $php_min = (defined('PHP_MIN') ? PHP_MIN : '7.4');
  $php_max = (defined('PHP_MAX') ? PHP_MAX : '');

  $array = array();

  if($php_min <> '') {
    $array['PHP min version'] = array(
      'requirement' => sprintf(__('PHP version %s or higher'), $php_min),
      'fn' => version_compare(PHP_VERSION, $php_min . '.0', '>='),
      'solution' => sprintf(__('At least PHP %s is recommended to run Osclass. You may talk with your hosting to upgrade your PHP version (optional).'), $php_min),
      'optional' => true
    );
  }

  if($php_max <> '') {
    $array['PHP max version'] = array(
      'requirement' => sprintf(__('PHP version %s or lower'), $php_max),
      'fn' => version_compare(PHP_VERSION, $php_max . '.99', '<='),
      'solution' => sprintf(__('PHP %s is latest version supported by Osclass. You may talk with your hosting to downgrade your PHP version (optional).'), $php_max),
      'optional' => true
    );
  }

  $array['CURL extension for PHP'] = array(
    'requirement' => __('CURL extension for PHP'),
    'fn' => extension_loaded('curl'),
    'solution' => __('CURL extension is required. How to <a target="_blank" href="https://www.php.net/manual/en/curl.setup.php">install/configure</a>.')
  );

  $array['MySQLi extension for PHP'] = array(
    'requirement' => __('MySQLi extension for PHP'),
    'fn' => extension_loaded('mysqli'),
    'solution' => __('MySQLi extension is required. How to <a target="_blank" href="https://www.php.net/manual/en/mysqli.setup.php">install/configure</a>.')
  );

  $array['GD extension for PHP'] = array(
    'requirement' => __('GD extension for PHP'),
    'fn' => extension_loaded('gd'),
    'solution' => __('GD extension is required. How to <a target="_blank" href="https://www.php.net/manual/en/image.setup.php">install/configure</a>.')
  );

  $array['Folder <code>oc-content/uploads</code> exists'] = array(
    'requirement' => __('Folder <code>oc-content/uploads</code> exists'),
    'fn' => file_exists(ABS_PATH . 'oc-content/uploads/'),
    'solution' => sprintf(__('You have to create <code>uploads</code> folder, i.e.: <code>mkdir %soc-content/uploads/</code>'), ABS_PATH)
  );

  $array['Folder <code>oc-content/uploads</code> is writable'] = array(
    'requirement' => __('<code>oc-content/uploads</code> folder is writable'),
    'fn' => is_writable(ABS_PATH . 'oc-content/uploads/'),
    'solution' => sprintf(__('<code>uploads</code> folder has to be writable, i.e.: <code>chmod 0755 %soc-content/uploads/</code>'), ABS_PATH)
  );

  $array['Folder <code>oc-content/downloads</code> exists'] = array(
    'requirement' => __('Folder <code>oc-content/downloads</code> exists'),
    'fn' => file_exists(ABS_PATH . 'oc-content/downloads/'),
    'solution' => sprintf(__('You have to create <code>downloads</code> folder, i.e.: <code>mkdir %soc-content/downloads/</code>'), ABS_PATH)
  );

  $array['Folder <code>oc-content/downloads</code> is writable'] = array(
    'requirement' => __('<code>oc-content/downloads</code> folder is writable'),
    'fn' => is_writable(ABS_PATH . 'oc-content/downloads/'),
    'solution' => sprintf(__('<code>downloads</code> folder has to be writable, i.e.: <code>chmod 0755 %soc-content/downloads/</code>'), ABS_PATH)
  );

  $array['Folder <code>oc-content/languages</code> exists'] = array(
    'requirement' => __('Folder <code>oc-content/languages</code> folder exists'),
    'fn' => file_exists(ABS_PATH . 'oc-content/languages/'),
    'solution' => sprintf(__('You have to create the <code>languages</code> folder, i.e.: <code>mkdir %soc-content/languages/</code>'), ABS_PATH)
  );

  $array['Folder <code>oc-content/languages</code> is writable'] = array(
    'requirement' => __('<code>oc-content/languages</code> folder is writable'),
    'fn' => is_writable(ABS_PATH . 'oc-content/languages/'),
    'solution' => sprintf(__('<code>languages</code> folder has to be writable, i.e.: <code>chmod 0755 %soc-content/languages/</code>'), ABS_PATH)
  );

  $config_writable = false;
  $root_writable = false;
  $config_sample = false;

  if(file_exists(ABS_PATH . 'config.php')) {
    if(is_writable(ABS_PATH . 'config.php')) {
      $config_writable = true;
    }

    $array['File <code>config.php</code> is writable'] = array(
      'requirement' => __('<code>config.php</code> file is writable'),
      'fn' => $config_writable,
      'solution' => sprintf(__('<code>config.php</code> file has to be writable, i.e.: <code>chmod 0755 %sconfig.php</code>'), ABS_PATH)
   );
  } else {
    if(is_writable(ABS_PATH)) {
      $root_writable = true;
    }

    $array['Root directory is writable'] = array(
      'requirement' => __('Root directory is writable'),
      'fn' => $root_writable,
      'solution' => sprintf(__('Root folder has to be writable, i.e.: <code>chmod 0755 %s</code>'), ABS_PATH)
    );

    if(file_exists(ABS_PATH . 'config-sample.php')) {
      $config_sample = true;
    }

    $array['File <code>config-sample.php</code> exists'] = array(
      'requirement' => __('<code>config-sample.php</code> file exists'),
      'fn' => $config_sample,
      'solution' => __('<code>config-sample.php</code> file is required, you should re-download Osclass.')
    );
  }

  return $array;
}


/**
 * Check if some of the requirements to install Osclass are correct or not
 *
 * @param $array
 *
 * @return boolean Check if all the requirements are correct
 * @since 1.2
 */
function check_requirements($array) {
  foreach($array as $k => $v) {
    if($v['fn'] == false) {
      if(!isset($v['optional']) || isset($v['optional']) && $v['optional'] == false) {
        return true;      // Means at least one requirement failed
      }
    }
  }

  return false;
}


/**
 * Check if allowed to send stats to Osclass
 *
 * @return boolean Check if allowed to send stats to Osclass
 */
function reportToOsclass() {
  return $_COOKIE['osclass_save_stats'];
}


/**
 * insert/update preference allow_report_osclass
 *
 * @param $value
 */
function set_allow_report_osclass($value) {
  $values = array(
    's_section' => 'osclass',
    's_name' => 'allow_report_osclass',
    's_value' => $value,
    'e_type' => 'BOOLEAN'
 );

  Preference::newInstance()->insert($values);
}


/**
 * Install Osclass database
 *
 * @return mixed Error messages of the installation
 * @since 1.2
 *
 */
function oc_install() {
  $dbhost = Params::getParam('dbhost');
  $dbname = Params::getParam('dbname');
  $username = Params::getParam('username');
  $password = Params::getParam('password', false, false);
  $tableprefix = Params::getParam('tableprefix');
  $createdb = false;
  require_once LIB_PATH . 'osclass/helpers/hSecurity.php';

  if($tableprefix == '') {
    $tableprefix = 'oc_';
  }

  if(Params::getParam('createdb') != '') {
    $createdb = true;
  }

  if($createdb) {
    $adminuser = Params::getParam('admin_username');
    $adminpwd = Params::getParam('admin_password', false, false);

    $master_conn = new DBConnectionClass($dbhost, $adminuser, $adminpwd, '', true);
    $error_num = $master_conn->getErrorConnectionLevel();
    $error_desc = $master_conn->getErrorConnectionDesc();

    if($error_num == 0) {
      $error_num = $master_conn->getErrorLevel();
      $error_desc = $comaster_connnn->getErrorDesc();
    }

    if($error_num > 0) {
      if(reportToOsclass()) {
        LogOsclassInstaller::instance()->error(sprintf(__('Cannot connect to the database. [%s] %s'), $error_num, $error_desc), __FILE__ . "::" . __LINE__);
      }

      switch($error_num) {
        case 1049:
          return array('error' => sprintf(__("The database doesn't exist. You should check the \"Create DB\" checkbox and fill in a username and password with the right privileges. <br/>[%s: %s]"), $error_num, $error_desc));
          break;
        case 1045:
          return array('error' => sprintf(__('Cannot connect to the database. Check if the DB user is correct and has required privileges. <br/>[%s: %s]'), $error_num, $error_desc));
          break;
        case 1044:
          return array('error' => sprintf(__('Cannot connect to the database. Check if the username and password are correct. <br/>[%s: %s]'), $error_num, $error_desc));
          break;
        case 2005:
          return array('error' => sprintf(__("Cannot resolve the MySQL host. Check if the host is correct. [%s] %s"), $error_num, $error_desc));
          break;
        default:
          return array('error' => sprintf(__('Cannot connect to the database. [%s] %s'), $error_num, $error_desc));
          break;

      }
    }

    $m_db = $master_conn->getOsclassDb();
    $comm = new DBCommandClass($m_db);
    // $comm->query(sprintf("CREATE DATABASE IF NOT EXISTS %s DEFAULT CHARACTER SET 'UTF8' COLLATE 'UTF8_GENERAL_CI'", $dbname));
    $comm->query(sprintf("CREATE DATABASE IF NOT EXISTS %s DEFAULT CHARACTER SET 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'", $dbname));    // Support for emoji

    $error_num = $comm->getErrorLevel();

    if($error_num > 0) {
      if(reportToOsclass()) {
        LogOsclassInstaller::instance()->error(sprintf(__("Cannot create the database. [%s] %s"), $error_num, $error_desc), __FILE__ . "::" . __LINE__);
      }

      if(in_array($error_num, array(1006, 1044, 1045))) {
        return array('error' => sprintf(__("Cannot create the database. Check if the admin username and password are correct. [%s] %s"), $error_num, $error_desc));
      }

      return array('error' => sprintf(__("Cannot create the database. [%s] %s"), $error_num, $error_desc));
    }

    unset($conn);
    unset($comm);
    unset($master_conn);
  }

  $conn = new DBConnectionClass($dbhost, $username, $password, $dbname, true);
  $error_num = $conn->getErrorConnectionLevel();
  $error_desc = $conn->getErrorConnectionDesc();

  if($error_num == 0) {
    $error_num = $conn->getErrorLevel();
    $error_desc = $conn->getErrorDesc();
  }

  if($error_num > 0) {
    if(reportToOsclass()) {
      LogOsclassInstaller::instance()->error(sprintf(__('Cannot connect to the database. [%s] %s'), $error_num, $error_desc), __FILE__ . "::" . __LINE__);
    }

    switch($error_num) {
      case 1049:
        return array('error' => sprintf(__("The database doesn't exist. You should check the \"Create DB\" checkbox and fill in a username and password with the right privileges. <br/>[%s: %s]"), $error_num, $error_desc));
        break;
      case 1045:
        return array('error' => sprintf(__('Cannot connect to the database. Check if the DB user is correct and has required privileges. <br/>[%s: %s]'), $error_num, $error_desc));
        break;
      case 1044:
        return array('error' => sprintf(__('Cannot connect to the database. Check if the username and password are correct. <br/>[%s: %s]'), $error_num, $error_desc));
        break;
      case 2005:
        return array('error' => sprintf(__("Cannot resolve the MySQL host. Check if the host is correct. [%s] %s"), $error_num, $error_desc));
        break;
      default:
        return array('error' => sprintf(__('Cannot connect to the database. [%s] %s'), $error_num, $error_desc));
        break;
    }
  }

  if(file_exists(ABS_PATH . 'config.php')) {
    if(!is_writable(ABS_PATH . 'config.php')) {
      if(reportToOsclass()) {
        LogOsclassInstaller::instance()->error(__("Cannot write config.php. Check if the file is writable."), __FILE__ . "::" . __LINE__);
      }

      return array('error' => __("Cannot write config.php. Check if the file is writable."));
    }

    create_config_file($dbname, $username, $password, $dbhost, $tableprefix);

  } else {
    if(!file_exists(ABS_PATH . 'config-sample.php')) {
      if(reportToOsclass()) {
        LogOsclassInstaller::instance()->error(__("config-sample.php doesn't exist. Check if everything is decompressed correctly."), __FILE__ . "::" . __LINE__);
      }

      return array('error' => __("config-sample.php doesn't exist. Check if everything is decompressed correctly."));
    }

    if(!is_writable(ABS_PATH)) {
      if(reportToOsclass()) {
        LogOsclassInstaller::instance()->error(__('Cannot copy config-sample.php. Check if the root directory is writable.'), __FILE__ . "::" . __LINE__);
      }

      return array('error' => __('Cannot copy config-sample.php. Check if the root directory is writable.'));
    }

    copy_config_file($dbname, $username, $password, $dbhost, $tableprefix);
  }

  require_once ABS_PATH . 'config.php';

  $sql = file_get_contents(ABS_PATH . 'oc-includes/osclass/installer/struct.sql');

  $c_db = $conn->getOsclassDb();
  $comm = new DBCommandClass($c_db);
  $comm->importSQL($sql);

  $error_num = $comm->getErrorLevel();
  $error_desc = $comm->getErrorDesc();

  if($error_num > 0) {
    if(reportToOsclass()) {
      LogOsclassInstaller::instance()->error(sprintf(__('Cannot create tables (struct.sql). [%s] %s'), $error_num, $error_desc), __FILE__ . "::" . __LINE__);
    }

    switch($error_num) {
      case 1050:
        return array('error' => __('There are tables with the same name in the database. Change the table prefix or the database and try again.'));
        break;
      default:
        return array('error' => sprintf(__('Cannot create tables (struct.sql). [%s] %s'), $error_num, $error_desc));
        break;
    }
  }

  require_once LIB_PATH . 'osclass/model/OSCLocale.php';
  $localeManager = OSCLocale::newInstance();

  $locales = osc_listLocales();
  $values = array(
    'pk_c_code' => $locales[ osc_current_admin_locale() ]['code'],
    's_name' => $locales[ osc_current_admin_locale() ]['name'],
    's_short_name' => $locales[ osc_current_admin_locale() ]['short_name'],
    's_description' => $locales[ osc_current_admin_locale() ]['description'],
    's_version' => $locales[ osc_current_admin_locale() ]['version'],
    's_author_name' => $locales[ osc_current_admin_locale() ]['author_name'],
    's_author_url' => $locales[ osc_current_admin_locale() ]['author_url'],
    's_currency_format' => $locales[ osc_current_admin_locale() ]['currency_format'],
    's_date_format' => $locales[ osc_current_admin_locale() ]['date_format'],
    'b_enabled' => 1,
    'b_enabled_bo' => 1
  );

  if(isset($locales[ osc_current_admin_locale() ]['stop_words'])) {
    $values['s_stop_words'] = $locales[ osc_current_admin_locale() ]['stop_words'];
  }

  $localeManager->insert($values);

  $required_files = array(
    ABS_PATH . 'oc-includes/osclass/installer/basic_data.sql',
    ABS_PATH . 'oc-includes/osclass/installer/pages.sql',
    ABS_PATH . 'oc-content/languages/' . osc_current_admin_locale() . '/mail.sql',
  );

  $sql = '';
  foreach($required_files as $file) {
    if(!file_exists($file)) {
      if(reportToOsclass()) {
        LogOsclassInstaller::instance()->error(sprintf(__('The file %s doesn\'t exist'), $file), __FILE__ . "::" . __LINE__);
      }

      return array('error' => sprintf(__('The file %s doesn\'t exist'), $file));
    } else {
      $sql .= file_get_contents($file);
    }
  }

  $comm->importSQL($sql);

  $error_num = $comm->getErrorLevel();

  if($error_num > 0) {
    if(reportToOsclass()) {
      LogOsclassInstaller::instance()->error(sprintf(__("Cannot insert basic configuration. Error number: %s"), $error_num), __FILE__ . "::" . __LINE__);
    }

    switch($error_num) {
      case 1471:
        return array('error' => __("Cannot insert basic configuration. This user has no INSERT privilege."));
        break;
      default:
        return array('error' => sprintf(__("Cannot insert basic configuration. Error number: %s"), $error_num));
        break;
    }
  }

  osc_set_preference('language', osc_current_admin_locale());
  osc_set_preference('admin_language', osc_current_admin_locale());
  osc_set_preference('csrf_name', 'CSRF' . mt_rand(0, mt_getrandmax()));

  oc_install_example_data();

  if(reportToOsclass()) {
    set_allow_report_osclass(true);
  } else {
    set_allow_report_osclass(false);
  }

  return false;
}


/**
 * Insert the example data (categories and emails) on all available locales
 *
 * @return mixed Error messages of the installation
 * @since 2.4
 *
 */
function oc_install_example_data() {
  require_once LIB_PATH . 'osclass/formatting.php';
  require LIB_PATH . 'osclass/installer/basic_data.php';
  require_once LIB_PATH . 'osclass/model/Category.php';
  $mCat = Category::newInstance();

  if(!function_exists('osc_apply_filter')) {
    /**
     * @param $dummyfilter
     * @param $str
     *
     * @return mixed
     */
    function osc_apply_filter($dummyfilter, $str) {
      return $str;
    }
  }


  foreach($categories as $category) {

    $fields['pk_i_id'] = $category['pk_i_id'];
    $fields['fk_i_parent_id'] = $category['fk_i_parent_id'];
    $fields['i_position'] = $category['i_position'];
    $fields['i_expiration_days'] = 0;
    $fields['b_enabled'] = 1;

    $aFieldsDescription[ osc_current_admin_locale() ]['s_name'] = $category['s_name'];

    $mCat->insert($fields, $aFieldsDescription);
  }

  require_once LIB_PATH . 'osclass/model/Item.php';
  require_once LIB_PATH . 'osclass/model/ItemComment.php';
  require_once LIB_PATH . 'osclass/model/ItemLocation.php';
  require_once LIB_PATH . 'osclass/model/ItemResource.php';
  require_once LIB_PATH . 'osclass/model/ItemStats.php';
  require_once LIB_PATH . 'osclass/model/User.php';
  require_once LIB_PATH . 'osclass/model/Country.php';
  require_once LIB_PATH . 'osclass/model/Region.php';
  require_once LIB_PATH . 'osclass/model/City.php';
  require_once LIB_PATH . 'osclass/model/CityArea.php';
  require_once LIB_PATH . 'osclass/model/Field.php';
  require_once LIB_PATH . 'osclass/model/Page.php';
  require_once LIB_PATH . 'osclass/model/Log.php';

  require_once LIB_PATH . 'osclass/model/CategoryStats.php';
  require_once LIB_PATH . 'osclass/model/CountryStats.php';
  require_once LIB_PATH . 'osclass/model/RegionStats.php';
  require_once LIB_PATH . 'osclass/model/CityStats.php';

  require_once LIB_PATH . 'osclass/helpers/hSecurity.php';
  require_once LIB_PATH . 'osclass/helpers/hValidate.php';
  require_once LIB_PATH . 'osclass/helpers/hUsers.php';
  require_once LIB_PATH . 'osclass/ItemActions.php';

  $mItem = new ItemActions(true);

  foreach($item as $k => $v) {
    if($k == 'description' || $k == 'title') {
      Params::setParam($k, array(osc_current_admin_locale() => $v));
    } else {
      Params::setParam($k, $v);
    }
  }

  $mItem->prepareData(true);
  $successItem = $mItem->add();

  $successPageresult = Page::newInstance()->insert(
    array(
      's_internal_name' => $page['s_internal_name'],
      'b_indelible' => 0,
      's_meta' => json_encode('')
   ),
    array(
      osc_current_admin_locale() => array(
        's_title' => $page['s_title'],
        's_text' => $page['s_text']
     )
   ));

}


/**
 * Create config file from scratch
 *
 * @param string $dbname      Database name
 * @param string $username    User of the database
 * @param string $password    Password for user of the database
 * @param string $dbhost      Database host
 * @param string $tableprefix Prefix for table names
 *
 * @return mixed Error messages of the installation
 * @since 1.2
 *
 */
function create_config_file($dbname, $username, $password, $dbhost, $tableprefix) {
  $password = addslashes($password);
  $abs_url = get_absolute_url();
  $rel_url = get_relative_url();
  $config_text = <<<CONFIG
<?php
/**
* The base MySQL settings of Osclass
*/
/** MySQL database name for Osclass */
define('DB_NAME', '$dbname');

/** MySQL database username */
define('DB_USER', '$username');

/** MySQL database password */
define('DB_PASSWORD', '$password');

/** MySQL hostname */
define('DB_HOST', '$dbhost');

/** Database Table prefix */
define('DB_TABLE_PREFIX', '$tableprefix');

define('REL_WEB_URL', '$rel_url');

define('WEB_PATH', '$abs_url');

CONFIG;

  file_put_contents(ABS_PATH . 'config.php', $config_text);

  return;
}


/**
 * Create config from config-sample.php file
 *
 * @since 1.2
 */
function copy_config_file($dbname, $username, $password, $dbhost, $tableprefix) {
  $password = addslashes($password);
  $abs_url = get_absolute_url();
  $rel_url = get_relative_url();
  $config_sample = file(ABS_PATH . 'config-sample.php');

  foreach($config_sample as $line_num => $line) {
    switch(substr($line, 0, 16)) {
      case "define('DB_NAME'":
        $config_sample[ $line_num ] = str_replace("database_name", $dbname, $line);
        break;
      case "define('DB_USER'":
        $config_sample[ $line_num ] = str_replace("'username'", "'$username'", $line);
        break;
      case "define('DB_PASSW":
        $config_sample[ $line_num ] = str_replace("'password'", "'$password'", $line);
        break;
      case "define('DB_HOST'":
        $config_sample[ $line_num ] = str_replace("localhost", $dbhost, $line);
        break;
      case "define('DB_TABLE":
        $config_sample[ $line_num ] = str_replace('oc_', $tableprefix, $line);
        break;
      case "define('REL_WEB_":
        $config_sample[ $line_num ] = str_replace('rel_here', $rel_url, $line);
        break;
      case "define('WEB_PATH":
        $config_sample[ $line_num ] = str_replace('http://localhost', $abs_url, $line);
        break;
    }
  }

  $handle = fopen(ABS_PATH . 'config.php', 'w');
  foreach($config_sample as $line) {
    fwrite($handle, $line);
  }
  fclose($handle);
  chmod(ABS_PATH . 'config.php', 0666);
}


function is_osclass_installed() {
  if(!file_exists(ABS_PATH . 'config.php')) {
    return false;
  }

  if(class_exists('DBConnectionClass')) {
    require_once ABS_PATH . 'config.php';     // Results in conflict on WEB_PATH constant that is already defined

    $conn = new DBConnectionClass(osc_db_host(), osc_db_user(), osc_db_password(), osc_db_name());
    $c_db = $conn->getOsclassDb();
    $comm = new DBCommandClass($c_db);
    $rs = $comm->query(sprintf("SELECT * FROM %st_preference WHERE s_name = 'osclass_installed'", DB_TABLE_PREFIX));

    // only a missing table means a new site, any other database error keeps installer closed
    if($rs == false) {
      return ($comm->getErrorLevel() != 1146);
    }

    if($rs->numRows() != 1) {
      return false;
    }
  } else {
    return false;
  }

  return true;
}


function finish_installation($password) {
  require_once LIB_PATH . 'osclass/model/Admin.php';
  require_once LIB_PATH . 'osclass/model/Category.php';
  require_once LIB_PATH . 'osclass/model/Item.php';
  require_once LIB_PATH . 'osclass/helpers/hPlugins.php';
  require_once LIB_PATH . 'osclass/classes/Plugins.php';

  $data = array();

  $mAdmin = new Admin();

  $mPreference = Preference::newInstance();
  $mPreference->insert(
    array(
      's_section' => 'osclass'
   ,
      's_name' => 'osclass_installed'
   ,
      's_value' => '1'
   ,
      'e_type' => 'BOOLEAN'
   )
 );

  $admin = $mAdmin->findByPrimaryKey(1);

  $data['s_email'] = $admin['s_email'];
  $data['admin_user'] = $admin['s_username'];
  $data['password'] = $password;

  return $data;
}


/**
 * Menus
 */
function display_database_config() {
  ?>
    <form action="install.php" method="post">
      <input type="hidden" name="step" value="3"/>
      <div class="form-table">
        <table>
          <tbody>
          <tr>
            <th align="left"><label for="dbhost"><?php _e('Host'); ?></label></th>
            <td><input type="text" id="dbhost" name="dbhost" value="localhost" size="25" required/></td>
            <td class="small"><?php _e('Server name or IP where the database engine resides'); ?></td>
          </tr>
          <tr>
            <th align="left"><label for="dbname"><?php _e('Database name'); ?></label></th>
            <td><input type="text" id="dbname" name="dbname" value="osclass" size="25" required/></td>
            <td class="small"><?php _e('The name of the database you want to run Osclass in'); ?></td>
          </tr>
          <tr>
            <th align="left"><label for="username"><?php _e('User Name'); ?></label></th>
            <td><input type="text" id="username" name="username" size="25" required/></td>
            <td class="small"><?php _e('Your MySQL username'); ?></td>
          </tr>
          <tr>
            <th align="left"><label for="password"><?php _e('Password'); ?></label></th>
            <td><input type="password" id="password" name="password" value="" size="25" autocomplete="off" required/>
            </td>
            <td class="small"><?php _e('Your MySQL password'); ?></td>
          </tr>
          <tr>
            <th align="left"><label for="tableprefix"><?php _e('Table prefix'); ?></label></th>
            <td><input type="text" id="tableprefix" name="tableprefix" value="oc_" size="25"/></td>
            <td class="small"><?php _e('If you want to run multiple Osclass installations in a single database, change this'); ?></td>
          </tr>
          </tbody>
        </table>
        <div id="advanced_install" class="shrink">
          <div class="text">
            <span><?php _e('Advanced settings'); ?></span>
          </div>
        </div>
        <script type="text/javascript">
          $(document).ready(function () {
            $('#advanced_install').click(function () {
              $('#more-options').toggle();
              if($('#advanced_install').attr('class') == 'shrink') {
                $('#advanced_install').removeClass('shrink');
                $('#advanced_install').addClass('expanded');
              } else {
                $('#advanced_install').addClass('shrink');
                $('#advanced_install').removeClass('expanded');
              }
            });
            $('#createdb').on('click', function () {
              if($("#createdb").is(':checked')) {
                if($("#admin_username").attr("value") == '') {
                  $("#admin_username").attr("value", $("#username").attr("value"));
                }
                ;
                if($("#admin_password").attr("value") == '') {
                  $("#admin_password").attr("value", $("#password").attr("value"));
                  $("#password_copied").show();
                }
                ;
              } else {
                $("#password_copied").hide();
              }
              ;
            });
            $("#password_copied").hide();
          });
        </script>
        <div style="clear:both;"></div>
        <table id="more-options" style="display:none;">
          <tbody>
          <tr>
            <th></th>
            <td><input type="checkbox" id="createdb" name="createdb" onclick="db_admin();" value="1"/><label for="createdb"><?php _e('Create DB'); ?></label></td>
            <td class="small"><?php _e('Check here if the database is not created and you want to create it now'); ?></td>
          </tr>
          <tr id="admin_username_row">
            <th align="left"><label for="admin_username"><?php _e('DB admin username'); ?></label></th>
            <td><input type="text" id="admin_username" name="admin_username" size="25" disabled="disabled"/></td>
            <td></td>
          </tr>
          <tr id="admin_password_row">
            <th align="left"><label for="admin_password"><?php _e('DB admin password'); ?></label></th>
            <td><input type="password" id="admin_password" name="admin_password" value="" size="25" disabled="disabled" autocomplete="off"/>
            <td class="small"><?php _e('Password copied from above'); ?></td>
          </tr>
          </tbody>
        </table>
      </div>
  <div class="clear"></div>
  <p class="margin25t">
    <input type="submit" class="btn btn-primary" name="submit" value="Next"/>
  </p>
      <div class="clear"></div>
    </form>
  <?php
}


function display_target() {
  require_once LIB_PATH . 'osclass/helpers/hUtils.php';
  $country_list = osc_file_get_contents_json(osc_get_locations_json_url());
  $country_list = $country_list['children'];

  $internet_error = false;

  $country_ip = '';
  if(preg_match('|([a-z]{2})-([A-Z]{2})|', Params::getServerParam('HTTP_ACCEPT_LANGUAGE'), $match)) {
    $country_ip = $match[2];
  }

  if(!isset($country_list[0]) || !isset($country_list[0]['name'])) {
    $internet_error = true;
  }
  ?>
    <form id="target_form" name="target_form" action="#" method="post" onsubmit="return false;">
      <div class="form-table">
        <h2 class="title"><?php _e('Admin user'); ?></h2>
        <table class="admin-user">
          <tbody>
          <tr>
            <th><label for="admin_user"><?php _e('Username'); ?></label></th>
            <td>
              <input size="25" id="admin_user" name="s_name" type="text" value="admin"/>
            </td>
            <td>
              <span id="admin-user-error" class="error" aria-hidden="true" style="display:none;"><?php _e('Admin user is required'); ?></span>
            </td>
          </tr>
          <tr>
            <th><label for="s_passwd"><?php _e('Password'); ?></label></th>
            <td>
              <input size="25" class="password_test" name="s_passwd" id="s_passwd" type="password" value="" autocomplete="off"/>
            </td>
            <td></td>
          </tr>
          </tbody>
        </table>
        <div class="admin-user">
    <?php _e('A password will be automatically generated for you if you leave this blank.'); ?>
          <img src="<?php echo get_absolute_url() ?>oc-includes/images/question.png" class="question-skip vtip" title="<?php echo osc_esc_html(__('You can modify username and password if you like, just change the input value.')); ?>" />
        </div>
        <h2 class="title"><?php _e('Contact information'); ?></h2>
        <table class="contact-info">
          <tbody>
          <tr>
            <th><label for="webtitle"><?php _e('Web title'); ?></label></th>
            <td><input type="text" id="webtitle" name="webtitle" size="25"/></td>
            <td></td>
          </tr>
          <tr>
            <th><label for="email"><?php _e('Contact email'); ?></label></th>
            <td><input type="text" id="email" name="email" size="25" required/></td>
            <td><span id="email-error" class="error" style="display:none;"><?php _e('Put your email here'); ?></span></td>
          </tr>
          </tbody>
        </table>
        <h2 class="title"><?php _e('Location'); ?></h2>
        <p class="space-left-25 left no-bottom loc-text"><?php _e('Choose a country where your target users are located'); ?>.</p>
        <div class="clear"></div>
        <div id="location">
          <?php if(!$internet_error) { ?>
            <input type="hidden" id="skip-location-input" name="skip-location-input" value="0"/>
            <div id="country-box">
              <select name="locationsql" id="locationsql">
                <option value="skip"><?php _e("Skip location"); ?></option>
                <!-- <option value="all"><?php _e("International"); ?></option> -->
                <?php foreach($country_list as $c) { ?>
                <?php /* BUG: */ if($c['name'] == '') continue; ?>
                  <option value="<?php echo $c['file']; ?>" <?php if(substr($c['file'], 0, 2) == $country_ip) {
          echo 'selected="selected"';
        } ?>><?php echo $c['name']; ?></option>
        <?php } ?>
              </select>
            </div>
    <?php } else { ?>
            <div class="flash error inp">
      <?php _e('No internet connection. You can continue the installation and insert countries later.'); ?>
              <input type="hidden" id="skip-location-input" name="skip-location-input" value="1"/>
            </div>
    <?php } ?>
        </div>
      </div>
      <div class="clear"></div>
      <p class="margin25t">
        <a href="#" class="btn btn-primary" onclick="validate_form();">Next</a>
      </p>
      <div class="clear"></div>
    </form>
    <div id="lightbox" style="display:none;">
      <div class="center">
        <img src="<?php echo get_absolute_url(); ?>oc-includes/images/loading.gif"
           alt="<?php echo osc_esc_html(__("Loading...")); ?>" title=""/>
      </div>
    </div>
  <?php
}


function display_database_error($error, $step) {
  ?>
      <p class="flash error"><?php echo $error['error'] ?></p>
      <p class="margin25t"><a href="<?php echo get_absolute_url(); ?>oc-includes/osclass/install.php?step=<?php echo $step; ?>" class="btn btn-secondary"><?php _e('Go back'); ?></a></p>
      <div class="clear bottom"></div>
  <?php
}


function ping_search_engines($bool) {
  $mPreference = Preference::newInstance();
  if($bool == 1) {
    $mPreference->insert(
      array(
        's_section' => 'osclass',
        's_name' => 'ping_search_engines',
        's_value' => '1',
        'e_type' => 'BOOLEAN'
     )
   );
    // GOOGLE
    osc_doRequest('http://www.google.com/webmasters/sitemaps/ping?sitemap=' . urlencode(osc_search_url(array('sFeed' => 'rss'))), array());
    // BING
    osc_doRequest('http://www.bing.com/webmaster/ping.aspx?siteMap=' . urlencode(osc_search_url(array('sFeed' => 'rss'))), array());
    // YAHOO!
    //osc_doRequest('http://search.yahooapis.com/SiteExplorerService/V1/ping?sitemap=' . urlencode(osc_search_url(array('sFeed' => 'rss'))), array());
  } else {
    $mPreference->insert(
      array(
        's_section' => 'osclass',
        's_name' => 'ping_search_engines',
        's_value' => '0',
        'e_type' => 'BOOLEAN'
     )
   );
  }
}


// Ping osclass-classifieds install stats via osc_doRequest (max 5s)
function osc_ping_install_stats($email) {
  try {
    if(!function_exists('osc_doRequest') || !function_exists('osc_osclass_installed_url')) {
      return false;
    }

    $site_url = get_absolute_url();
    $host = parse_url($site_url, PHP_URL_HOST);
    if($host == '' || $host === false) {
      return false;
    }

    $version = '';
    if(defined('OSCLASS_VERSION')) {
      $version = OSCLASS_VERSION;
    }

    $ip = '';
    if(function_exists('osc_get_ip')) {
      $ip = (string)osc_get_ip();
    }

    $payload = array(
      'domain' => substr((string)$host, 0, 253),
      'url' => substr((string)$site_url, 0, 512),
      'email' => substr((string)$email, 0, 128),
      'ip' => substr($ip, 0, 45),
      'version' => substr((string)$version, 0, 32)
    );

    $sent = osc_doRequest(osc_osclass_installed_url(), $payload, 5);
    return ($sent !== false && (int)$sent > 0);
  } catch(Exception $e) {
    return false;
  } catch(Throwable $e) {
    return false;
  }
}


function display_finish($password) {
  $data = finish_installation($password);
  ?>
  <?php if(Params::getParam('error_location') == 1) { ?>
    <script type="text/javascript">
      setTimeout(function() {
        $('.error-location').fadeOut('slow');
      }, 5000);
    </script>
    <div class="flash error imp"><?php _e('The selected location could not be installed'); ?></div>
  <?php } ?>

  <h2><?php _e('Congratulations!'); ?></h2>
  <div class="row"><?php _e("Osclass has been installed. Were you expecting more steps? Sorry to disappoint you!"); ?><br/><?php echo sprintf(__('An email with the oc-admin password has been sent to %s'), $data['s_email']); ?></div>
  <div style="clear:both;"></div>
  <div class="form-table finish">
    <table>
      <tbody>
      <tr>
        <th><span class="label-like"><?php _e('Username'); ?>:</span></th>
        <td>
          <div class="s_name">
            <span style="float:left;"><?php echo $data['admin_user']; ?></span>
          </div>
        </td>
      </tr>
      <tr>
        <th><span class="label-like"><?php _e('Password'); ?>:</span></th>
        <td>
          <div class="s_passwd">
            <span style="float: left;"><?php echo osc_esc_html($data['password']); ?></span>
          </div>
        </td>
      </tr>
      </tbody>
    </table>
  </div>

  <div style="clear:both;"></div>

  <div class="row cron-setup"><?php echo sprintf(__("Don't forget to setup %s and %s after installation."), '<a target="_blank" href="https://docs.osclass-classifieds.com/cron-setup-i82">CRON</a>', '<a target="_blank" href="https://docs.osclass-classifieds.com/configure-mail-server-i67">' . __('Mail server') . '</a>'); ?></div>

  <p class="margin25t buttons-complete">
    <a target="_blank" href="<?php echo get_absolute_url() ?>oc-admin/index.php" class="btn btn-primary"><?php _e('Go to backoffice'); ?></a>
    <a target="_blank" href="<?php echo get_absolute_url() ?>" class="btn btn-secondary"><?php _e('Explore frontoffice'); ?></a>
  </p>
  <?php
  osc_ping_install_stats($data['s_email']);
}
