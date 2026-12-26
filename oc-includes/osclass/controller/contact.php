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


/**
 * Class CWebContact
 */
class CWebContact extends BaseModel {
  public function __construct() {
    parent::__construct();
    osc_run_hook('init_contact');
  }

  //Business Layer...
  public function doModel() {
    switch($this->action) {
      case('contact_post'):   //contact_post
        if(osc_web_contact_form_disabled()) {
          osc_add_flash_warning_message(_m('Sorry, the contact form is disabled'));
          $this->redirectTo(osc_base_url());
        }

        osc_csrf_check();
        $yourName = Params::getParam('yourName');
        $yourEmail = Params::getParam('yourEmail');
        $subject = Params::getParam('subject');
        $message = Params::getParam('message');

        if(osc_recaptcha_enabled() && osc_recaptcha_private_key() != '') {
          if(!osc_check_recaptcha()) {
            osc_add_flash_error_message(_m('Recaptcha validation has failed'));
            Session::newInstance()->_setForm('yourName', $yourName);
            Session::newInstance()->_setForm('yourEmail', $yourEmail);
            Session::newInstance()->_setForm('subject', $subject);
            Session::newInstance()->_setForm('message_body', $message);

            $this->redirectTo(osc_contact_url());
            return false; // BREAK THE PROCESS, THE RECAPTCHA IS WRONG
          }
        }

        $banned = osc_is_banned($yourEmail);
        if($banned == 1) {
          osc_add_flash_error_message(_m('Your current email is not allowed'));
          $this->redirectTo(osc_contact_url());

        } else if($banned == 2) {
          osc_add_flash_error_message(_m('Your current IP is not allowed'));
          $this->redirectTo(osc_contact_url());
        }

        $user = User::newInstance()->findByEmail($yourEmail);

        if(isset($user['b_active']) && ($user['b_active']==0 || $user['b_enabled']==0)) {
          osc_add_flash_error_message(_m('Your current email is not allowed'));
          $this->redirectTo(osc_contact_url());
        }

        if(!osc_validate_email($yourEmail)) {
          osc_add_flash_error_message(_m('The email is not valid'));
          Session::newInstance()->_setForm('yourName', $yourName);
          Session::newInstance()->_setForm('subject', $subject);
          Session::newInstance()->_setForm('message_body', $message);
          $this->redirectTo(osc_contact_url());
        }

        $message_name = sprintf(__('Name: %s'), $yourName);
        $message_email = sprintf(__('Email: %s'), $yourEmail);
        $message_subject = sprintf(__('Subject: %s'), $subject);
        $message_body = sprintf(__('Message: %s'), $message);
        $message_date = sprintf(__('Date: %s at %s'), date('l F d, Y'), date('g:i a'));
        $message_IP = sprintf(__('IP Address: %s'), osc_get_ip());
        $message = <<<MESSAGE
{$message_name}
{$message_email}
{$message_subject}
{$message_body}

{$message_date}
{$message_IP}
MESSAGE;

        $params = array(
          'from' => _osc_from_email_aux(),
          'to' => osc_contact_email(),
          'to_name' => osc_page_title(),
          'reply_to' => $yourEmail,
          'subject' => '[' . osc_page_title() . '] ' . __('Contact') . ' - ' . $subject,
          'body' => nl2br($message),
          'yourName' => $yourName,
          'yourEmail' => $yourEmail,
          'contact_subject' => $subject
        );

        $error = false;

        if(osc_contact_attachment()) {
          $attachment = Params::getFiles('attachment');

          if(!empty($attachment) && isset($attachment['error']) && $attachment['error'] == UPLOAD_ERR_OK) {
            $resourceName = $attachment['name'];
            $tmpName = $attachment['tmp_name'];
            $resourceType = $attachment['type'];

            if(function_exists('mime_content_type')){
              $resourceType = mime_content_type($tmpName);
            }

            if(function_exists('finfo_open')){
              $finfo = finfo_open(FILEINFO_MIME);
              $output = finfo_file($finfo, $tmpName);
              if(PHP_VERSION_ID < 80100) { finfo_close($finfo); }

              $output = explode('; ', $output);

              if(is_array($output)) {
                $output = $output[0];
              }

              $resourceType = $output;
            }

            // Check mime file - make sure it's not executable
            if(in_array($resourceType, osc_allowed_mime_types())) {
              $emailAttachment = array('path' => $tmpName, 'name' => $resourceName);
              $error = false;

            } else {
              $error = true;      // wrong mime type
            }
          }
        }


        if(!$error) {
          if(isset($emailAttachment)) {
            $params['attachment'] = $emailAttachment;
          }

          osc_run_hook('pre_contact_post', $params);

          if(osc_apply_filter('contact_send_mail', true, $params)) {
            osc_sendMail(osc_apply_filter('contact_params', $params));
            osc_add_flash_ok_message(_m('Your email has been sent. Thank you for contacting us!'));
          } else if(osc_report_web_contact_created()) {
            osc_add_flash_ok_message(_m('Your message has been sent properly. Thank you for contacting us!'));
          }

          if(isset($tmpName)) {
            @unlink($tmpName);
          }

        } else {
          osc_add_flash_error_message(_m('Error: Attachment has incorrect extension or mime type'));
        }

        $this->redirectTo(osc_contact_url());
        break;

      default:        //contact
        if(osc_web_contact_form_disabled()) {
          osc_add_flash_warning_message(_m('Sorry, the contact form is disabled'));
          $this->redirectTo(osc_base_url());
        }

        $this->doView('contact.php');
    }
  }

  //hopefully generic...

  /**
   * @param $file
   *
   * @return mixed|void
   */
  public function doView($file) {
    osc_run_hook('before_html');
    osc_current_web_theme_path($file);
    Session::newInstance()->_clearVariables();
    osc_run_hook('after_html');
  }
}

/* file end: ./contact.php */
