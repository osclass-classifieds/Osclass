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


class AdminSecBaseModel extends SecBaseModel
{
  public $moderator_access = array();   // pages, plugin files and routes a moderator may open

  public function __construct()
  {
    parent::__construct();

    $this->trimGetParams();

    $admin = Admin::newInstance()->findByPrimaryKey(osc_logged_admin_id());

    $this->moderator_access = osc_apply_filter( 'moderator_access', array('items','comments','media','login','admins','ajax','stats','main',''));
    if(isset($admin['s_moderator_access']) && trim($admin['s_moderator_access']) <> '') {
      $this->moderator_access = array_merge($this->moderator_access, array_filter(explode(',', $admin['s_moderator_access'])));
    }

    // plugin page of a moderator: only opening it, no other plugin action, and the route wins over the file as in renderplugin
    $plugin_page = (Params::existParam('route') ? Params::getParam('route') : Params::getParam('file'));

    // themes save their settings with these parameters on every admin page
    $theme_change = (Params::getParam('theme_action') != '' || Params::getParam('action_specific') != '');

    // check if is moderator and can enter to this page
    if($this->isModerator() && (
      (!in_array($this->page, $this->moderator_access) && !($this->page == 'plugins' && $this->action == 'renderplugin' && $plugin_page != '' && in_array($plugin_page, $this->moderator_access)))
      || ($theme_change && !in_array('appearance', $this->moderator_access))
    )) {
      osc_add_flash_error_message( _m( "You don't have enough permissions to access this section" ) , 'admin' );

      $url = (@$_SERVER['HTTP_REFERER'] <> '' ? $_SERVER['HTTP_REFERER'] : osc_admin_base_url());
      $this->redirectTo($url);
    }

    // safe mode: nobody can add, update or remove files of the site or run SQL files, not even an administrator
    if(osc_is_safe_mode()) {
      $blocked = array(
        'plugins' => array('add', 'add_post', 'uninstall', 'uninstall_all', 'delete', 'delete_all', 'error_plugin'),
        'appearance' => array('add', 'add_post', 'delete'),
        'languages' => array('add', 'add_post', 'delete'),
        'translations' => array('edit_post', 'update_from_source', 'remove', 'copy'),
        'tools' => array('import', 'import_post'),
        'locations' => array('locations_import'),
        'ajax' => array('upgrade', 'market', 'languages-plugins', 'languages-themes', 'locations_import')
      );

      $action = ($this->page == 'plugins' && $this->action == 'bulk_actions' ? Params::getParam('bulk_actions') : $this->action);

      if(is_string($this->page) && isset($blocked[$this->page]) && in_array($action, $blocked[$this->page], true)) {
        if($this->page == 'ajax') {
          echo json_encode(array('error' => 6, 'message' => osc_safe_mode_message()));
          exit;
        }

        osc_add_flash_warning_message(osc_safe_mode_message(), 'admin');
        $this->redirectTo(osc_admin_base_url(true) . '?page=' . $this->page);
      }
    }

    osc_csrf_check_foreign_change();
    osc_run_hook( 'init_admin' );

    $config_version = str_replace('.', '', OSCLASS_VERSION);
    $config_version = preg_replace('|-.*|', '', $config_version);

    if($config_version > osc_get_preference('version')) {
      if(get_class($this) === 'CAdminTools') {
      } else {
        if(get_class( $this ) !== 'CAdminUpgrade' ) {
        $this->redirectTo( osc_admin_base_url( true ) . '?page=upgrade' );
        }
      }
    }

    // show donation successful
    if(Params::getParam('donation') === 'successful' ) {
      osc_add_flash_ok_message(_m('Thank you very much for your donation'), 'admin');
    }

    // enqueue scripts
    osc_enqueue_script('jquery');
    osc_enqueue_script('jquery-ui-backoffice');
    osc_enqueue_script('admin-osc');
    osc_enqueue_script('admin-ui-osc');
  }

  /**
   * @return bool
   */
  public function isLogged()
  {
    return osc_is_admin_user_logged_in();
  }

  /**
   * @return bool
   */
  public function isModerator()
  {
    return osc_is_moderator();
  }

  public function logout()
  {
    //destroying session
    $locale = Session::newInstance()->_get('oc_adminLocale');
    Session::newInstance()->session_destroy();
    Session::newInstance()->_drop('adminId');
    Session::newInstance()->_drop('adminUserName');
    Session::newInstance()->_drop('adminName');
    Session::newInstance()->_drop('adminEmail');
    Session::newInstance()->_drop('adminLocale');
    Session::newInstance()->session_start();
    Session::newInstance()->_set('oc_adminLocale', $locale);

    Cookie::newInstance()->pop('oc_adminId');
    Cookie::newInstance()->pop('oc_adminSecret');
    Cookie::newInstance()->pop('oc_adminLocale');
    Cookie::newInstance()->set();
  }

  public function showAuthFailPage()
  {
    if(Params::getParam('page') === 'ajax') {
      echo json_encode(array('error' => 1, 'msg' => __('Session timed out')));
      exit;
    } else {
      // Session::newInstance()->session_start();
      // Session::newInstance()->_setReferer(osc_base_url() . preg_replace('|^' . REL_WEB_URL . '|', '', Params::getServerParam('REQUEST_URI', false, false)));

      Cookie::newInstance()->_setRefererHistory();
      Session::newInstance()->_setReferer(osc_get_http_referer());


      header( 'Location: ' . osc_admin_base_url( true) . '?page=login' );
      exit;
    }
  }

  //hopefully generic...

  /**
   * @param $file
   */
  public function doView( $file )
  {
    osc_run_hook( 'before_admin_html' );
    osc_current_admin_theme_path($file);
    Session::newInstance()->_clearVariables();
    osc_run_hook( 'after_admin_html' );
  }

  // Trim leading and trailing whitespace on GET params used by admin filters and ajax.
  private function trimGetParams()
  {
    if(!is_array($_GET) || empty($_GET)) {
      return;
    }

    foreach($_GET as $key => $value) {
      $trimmed = $this->trimGetValue($value);
      $_GET[$key] = $trimmed;
      if(!isset($_POST[$key])) {
        Params::setParam($key, $trimmed);
      }
    }
  }

  // Recursively trim string values, including nested GET arrays.
  private function trimGetValue($value)
  {
    if(is_array($value)) {
      foreach($value as $k => $v) {
        $value[$k] = $this->trimGetValue($v);
      }
      return $value;
    }
    if(is_string($value)) {
      return trim($value);
    }
    return $value;
  }
}

/* file end: ./oc-includes/osclass/core/AdminSecBaseModel.php */
