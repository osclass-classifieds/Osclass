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


class AdminBaseModel extends BaseModel
{
  public function __construct()
  {
    parent::__construct();

    // sign-in page: themes and plugins save their settings on init_admin, so a visitor must not run it
    if(osc_is_admin_user_logged_in() && !osc_is_moderator()) {
      osc_csrf_check_foreign_change();
      osc_run_hook( 'init_admin' );
    }

    osc_run_hook( 'init_admin_insecure' );
  }

  public function doModel() {}

  /**
   * @param $file
   */
  public function doView( $file ) {}
}

/* file end: ./oc-includes/osclass/core/AdminBaseModel.php */
