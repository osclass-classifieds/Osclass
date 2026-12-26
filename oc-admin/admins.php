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


class CAdminAdmins extends AdminSecBaseModel {
  //specific for this class
  private $adminManager;

  function __construct() {
    parent::__construct();

    if($this->isModerator() ) {
      if(($this->action!='edit' && $this->action!='edit_post') || Params::getParam('id')!='' && Params::getParam('id') != osc_logged_admin_id()) {
        osc_add_flash_error_message(_m("You don't have enough permissions"), 'admin');
        $this->redirectTo(osc_admin_base_url());
      }
    }

    //specific things for this class
    $this->adminManager = Admin::newInstance();
  }

  //Business Layer...
  function doModel() {
    parent::doModel();

    switch($this->action) {
      case('add'):    // callin add view
        $this->_exportVariableToView( 'admin', array());
        $this->doView('admins/frm.php');
        break;

      case('add_post'):
        if(defined('DEMO') ) {
          osc_add_flash_warning_message( _m("This action cannot be done because it is a demo site"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins');
        }

        osc_csrf_check();
        // adding a new admin
        $sPassword = Params::getParam('s_password', false, false);
        $sCurrentPassword = Params::getParam('old_password', false, false);
        $sName   = Params::getParam('s_name');
        $sEmail  = Params::getParam('s_email');
        $sUserName = Params::getParam('s_username');
        $sModeratorAccess = Params::getParam('s_moderator_access');
        $bModerator = Params::getParam('b_moderator')==0?0:1;

        // cleaning parameters
        $sPassword = strip_tags($sPassword);
        $sPassword = trim($sPassword);
        $sCurrentPassword = strip_tags($sCurrentPassword);
        $sCurrentPassword = trim($sCurrentPassword);
        $sName   = strip_tags($sName);
        $sName   = trim($sName);
        $sEmail  = strip_tags($sEmail);
        $sEmail  = trim($sEmail);
        $sUserName = strip_tags($sUserName);
        $sUserName = trim($sUserName);
        $sModeratorAccess = strip_tags($sModeratorAccess);
        $sModeratorAccess = trim(preg_replace('~[\r\n]+~', ',', $sModeratorAccess));
        $sModeratorAccess = trim($sModeratorAccess);
        $sModeratorAccess = array_map('trim', explode(',', $sModeratorAccess));
        $sModeratorAccess = array_unique($sModeratorAccess);
        $sModeratorAccess = array_filter($sModeratorAccess);
        $sModeratorAccess = implode(',', $sModeratorAccess);

        // Checks for legit data
        if(!osc_validate_email($sEmail, true) ) {
          osc_add_flash_warning_message( _m("The email is not valid"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=add');
        }
        if(!osc_validate_username($sUserName) ) {
          osc_add_flash_warning_message( sprintf(_m('%s is not valid'), __('Username')), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=add');
        }
        if($sName == '' ) {
          osc_add_flash_warning_message( sprintf(_m('%s is not valid'), __('Name')), 'admin');
          $this->redirectTo(osc_admin_base_url(true).'?page=admins&action=add');
        }
        if($sPassword == '' ) {
          osc_add_flash_warning_message( sprintf(_m('%s is not valid'), __('Password')), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=add');
        }
        $admin = $this->adminManager->findByEmail($sEmail);
        if($admin ) {
          osc_add_flash_warning_message( _m("Email already in use"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=add');
        }
        $admin = $this->adminManager->findByUsername($sUserName);
        if($admin ) {
          osc_add_flash_warning_message( _m("Username already in use"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=add');
        }


        $currentAdmin = $this->adminManager->findByPrimaryKey(osc_logged_admin_id());
        if($sCurrentPassword=="" ||
          !isset($currentAdmin["s_password"]) ||
          $currentAdmin["s_password"]=="" ||
          !osc_verify_password($sCurrentPassword, $currentAdmin['s_password'])
        ) {
          osc_add_flash_warning_message( _m("Incorrect current password"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=add');
        }

        $array = array(
          's_password'  =>  osc_hash_password($sPassword),
          's_name'    =>  $sName,
          's_email'     =>  $sEmail,
          's_username'  =>  $sUserName,
          'b_moderator'   =>  $bModerator,
          's_moderator_access'   =>  $sModeratorAccess
        );

        $isInserted = $this->adminManager->insert($array);
        $inserted_id = $this->adminManager->dao->insertedId();

        if($isInserted ) {
          // send email
          osc_run_hook('hook_email_new_admin', array(
            's_name'    => $sName,
            's_username'  => $sUserName,
            's_password'  => $sPassword,
            's_email'   => $sEmail
            )
          );
          osc_add_flash_ok_message( _m('The admin has been added'), 'admin');
        } else {
          osc_add_flash_error_message( _m('There has been an error adding a new admin'), 'admin');
        }

        if($inserted_id > 0) {
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=edit&id=' . $inserted_id);
        } else {
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins');
        }
        break;

      case('edit'):     // calling edit admin view
        $adminEdit = null;
        $adminId   = Params::getParam('id');

        if($adminId != '' ) {
          $adminEdit = $this->adminManager->findByPrimaryKey((int) $adminId);
        } elseif(Session::newInstance()->_get('adminId') != '') {
          $adminEdit = $this->adminManager->findByPrimaryKey( Session::newInstance()->_get('adminId') );
        }

        if(empty($adminEdit['pk_i_id'])) {
          osc_add_flash_error_message( _m('There is no admin with this id'), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins');
        }

        $this->_exportVariableToView("admin", $adminEdit);
        $this->doView('admins/frm.php');
        break;

      case('edit_post'):
        if(defined('DEMO') ) {
          osc_add_flash_warning_message( _m("This action cannot be done because it is a demo site"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins');
        }

        osc_csrf_check();
        // updating a new admin
        $iUpdated = 0;
        $adminId  = Params::getParam('id');

        $sPassword  = Params::getParam('s_password', false, false);
        $sPassword2   = Params::getParam('s_password2', false, false);
        $sOldPassword = Params::getParam('old_password', false, false);
        $sName    = Params::getParam('s_name');
        $sEmail     = Params::getParam('s_email');
        $sUserName  = Params::getParam('s_username');
        $sModeratorAccess = Params::getParam('s_moderator_access');
        $bModerator   = Params::getParam('b_moderator')==0?0:1;
        $sModeratorAccess = strip_tags($sModeratorAccess);
        $sModeratorAccess = trim(preg_replace('~[\r\n]+~', ',', $sModeratorAccess));
        $sModeratorAccess = trim($sModeratorAccess);
        $sModeratorAccess = array_map('trim', explode(',', $sModeratorAccess));
        $sModeratorAccess = array_unique($sModeratorAccess);
        $sModeratorAccess = array_filter($sModeratorAccess);
        $sModeratorAccess = implode(',', $sModeratorAccess);

        // cleaning parameters
        $sPassword   = strip_tags($sPassword);
        $sPassword   = trim($sPassword);
        $sPassword2  = strip_tags($sPassword2);
        $sPassword2  = trim($sPassword2);
        $sName     = strip_tags($sName);
        $sName     = trim($sName);
        $sEmail    = strip_tags($sEmail);
        $sEmail    = trim($sEmail);
        $sUserName   = strip_tags($sUserName);
        $sUserName   = trim($sUserName);

        // Checks for legit data
        if(!osc_validate_email($sEmail, true) ) {
          osc_add_flash_warning_message( _m("The email is not valid"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=edit&id=' . $adminId);
        }
        if(!osc_validate_username($sUserName) ) {
          osc_add_flash_warning_message( sprintf(_m('%s is not valid'), __('Username')), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=edit&id=' . $adminId);
        }
        if($sName == '' ) {
          osc_add_flash_warning_message( sprintf(_m('%s is not valid'), __('Name')), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=edit&id=' . $adminId);
        }

        $aAdmin = $this->adminManager->findByPrimaryKey($adminId);

        if(count($aAdmin) == 0 ) {
          osc_add_flash_error_message( _m("This admin doesn't exist"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins');
        }

        if($aAdmin['s_email'] != $sEmail ) {
          if($this->adminManager->findByEmail( $sEmail ) ) {
            osc_add_flash_warning_message( _m('Existing email'), 'admin');
            $this->redirectTo(osc_admin_base_url(true).'?page=admins&action=edit&id=' . $adminId);
          }
        }

        if($aAdmin['s_username'] != $sUserName ) {
          if($this->adminManager->findByUsername( $sUserName ) ) {
            osc_add_flash_warning_message( _m('Existing username'), 'admin');
            $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=edit&id=' . $adminId);
          }
        }

        $conditions = array('pk_i_id' => $adminId);
        $array    = array();

        if($sPassword!='') {
          if($sPassword == $sPassword2) {
            $array['s_password'] = osc_hash_password($sPassword);
          } else {
            osc_add_flash_warning_message( _m('The password could not be updated. The passwords do not match'), 'admin');
            $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=edit&id=' . $adminId);
          }
        }


        $currentAdmin = $this->adminManager->findByPrimaryKey(osc_logged_admin_id());
        if($sOldPassword=="" ||
          !isset($currentAdmin["s_password"]) ||
          $currentAdmin["s_password"]=="" ||
          !osc_verify_password($sOldPassword, $currentAdmin['s_password'])) {
          osc_add_flash_warning_message( _m("Incorrect current password"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins&action=edit&id=' . $adminId);
        }


        if($adminId!=osc_logged_admin_id()) {
          $array['b_moderator'] = $bModerator;
          $array['s_moderator_access'] = $sModeratorAccess;
        }

        $array['s_name']   = Params::getParam('s_name');
        $array['s_username'] = $sUserName;
        $array['s_email']  = $sEmail;

        $iUpdated = $this->adminManager->update($array, $conditions);

        // own password changed: this device stays signed in, the others are signed out
        if($adminId == osc_logged_admin_id()) {
          Session::newInstance()->_drop('adminPassCheck');
        }

        osc_run_hook('admin_edit_completed', $adminId, $iUpdated);

        if($iUpdated > 0 ) {
          osc_add_flash_ok_message( _m('The admin has been updated'), 'admin');
        } else {
          osc_add_flash_info_message( _m('Data has not been changed'), 'admin');
        }

        if($this->isModerator() ) {
          $this->redirectTo(osc_admin_base_url(true));
        } else {
          if($adminId > 0) {
            $this->redirectTo(osc_admin_base_url(true).'?page=admins&action=edit&id=' . $adminId);
          } else {
            $this->redirectTo(osc_admin_base_url(true).'?page=admins');
          }
        }
        break;

      case('delete'):
        if(defined('DEMO') ) {
          osc_add_flash_warning_message( _m("This action cannot be done because it is a demo site"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins');
        }
        osc_csrf_check();
        // deleting and admin
        $isDeleted = false;
        $adminId   = Params::getParam('id');

        if(!is_array($adminId) ) {
          osc_add_flash_error_message( _m("The admin id isn't in the correct format"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins');
        }

        // Verification to avoid an administrator trying to remove to itself
        if(in_array(Session::newInstance()->_get('adminId'), $adminId) ) {
          osc_add_flash_error_message( _m("The operation hasn't been completed. You're trying to remove yourself!"), 'admin');
          $this->redirectTo(osc_admin_base_url(true) . '?page=admins');
        }

        $isDeleted = $this->adminManager->deleteBatch( $adminId );

        if($isDeleted ) {
          osc_add_flash_ok_message( _m('The admin has been deleted'), 'admin');
        } else {
          osc_add_flash_error_message( _m('The admin couldn\'t be deleted'), 'admin');
        }
        $this->redirectTo(osc_admin_base_url(true) . '?page=admins');
        break;

      default:

        if(Params::getParam("action")!="") {
          osc_run_hook("admin_bulk_".Params::getParam("action"), Params::getParam('id'));
        }

        require_once osc_lib_path()."osclass/classes/datatables/AdminsDataTable.php";

        if(Params::getParam('iDisplayLength') != '') {
          Cookie::newInstance()->push('listing_iDisplayLength', Params::getParam('iDisplayLength'));
          Cookie::newInstance()->set();
        } else {
          if(Cookie::newInstance()->get_value('listing_iDisplayLength') != '') {
            Params::setParam('iDisplayLength', Cookie::newInstance()->get_value('listing_iDisplayLength'));
          } else {
            Params::setParam('iDisplayLength', 25);
          }
        }
        $this->_exportVariableToView('iDisplayLength', Params::getParam('iDisplayLength'));

        if(Params::getParam('sort') == '') {
          Params::setParam('sort', 'username');
        }

        if(Params::getParam('direction') == '') {
          Params::setParam('direction', 'asc');
        }

        $page = (int)Params::getParam('iPage');
        if($page==0) { $page = 1; }
        Params::setParam('iPage', $page);

        $params = Params::getParamsAsArray();

        $adminsDataTable = new AdminsDataTable();
        $adminsDataTable->table($params);
        $aData = $adminsDataTable->getData();

        if(count($aData['aRows']) == 0 && $page!=1) {
          $total = (int)$aData['iTotalDisplayRecords'];
          $maxPage = ceil($total / (int)$aData['iDisplayLength']);

          $url = osc_admin_base_url(true).'?'.Params::getServerParam('QUERY_STRING', false, false);

          if($maxPage==0) {
            $url = preg_replace('/&iPage=(\d)+/', '&iPage=1', $url);
            $this->redirectTo($url);
          }

          if($page > 1) {
            $url = preg_replace('/&iPage=(\d)+/', '&iPage='.$maxPage, $url);
            $this->redirectTo($url);
          }
        }

        $this->_exportVariableToView('aData', $aData);
        $this->_exportVariableToView('withFilters', $adminsDataTable->withFilters());
        $this->_exportVariableToView('aRawRows', $adminsDataTable->rawRows());

        $bulk_options = array(
          array('value' => '', 'data-dialog-content' => '', 'label' => __('Bulk actions')),
          array('value' => 'delete', 'data-dialog-content' => sprintf(__('Are you sure you want to %s the selected admins?'), strtolower(__('Delete'))), 'label' => __('Delete'))
        );

        $bulk_options = osc_apply_filter("admin_bulk_filter", $bulk_options);
        $this->_exportVariableToView('bulk_options', $bulk_options);

        $this->doView('admins/index.php');
        break;

    }
  }

  //hopefully generic...
  function doView($file) {
    osc_run_hook("before_admin_html");
    osc_current_admin_theme_path($file);
    Session::newInstance()->_clearVariables();
    osc_run_hook("after_admin_html");
  }
}

/* file end: ./oc-admin/admins.php */
